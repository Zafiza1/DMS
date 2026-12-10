# ADR-0005: ERP Pull Adapter — Scheduled, Idempotent Intake with a Mock ERP First

| Field | Value |
|---|---|
| Status | Proposed (needs approval record with the S5 re-approval; extends ADR-0003) |
| Date | 2026-12-10 |
| Deciders | system-architect (pending human approval) |
| Related | CR-0001 CR-01 (FR-006, FR-006a..e), SYSTEM-FLOW v0.5 UF-16, SD-03, Q-5, Q-7; ADR-0003 (integration strategy); ADR-0001; OQ-7, OQ-10 |

## Context
CR-0001 (APR-0008, D-4) makes ERP intake a Must: DMS pulls SO (delivery `DLV`) and PO (pickup `PUP`) documents on a schedule (default every 15 min) and on demand ("Sync now"), one Distribution Request per ERP document. The ERP name and API are unknown (OQ-7, Q5), so the pull must be built and tested against a mock now and connected to the real ERP later without touching the sync logic.

Forces:
- ADR-0003: the ERP is an external system behind an anti-corruption adapter; an ERP outage must never block manual intake or planning.
- Pulling is idempotent (FR-006a): key = ERP system + doc type + doc no; revision is an attribute that must increase; two runs never overlap.
- One bad document must not stop the run (FR-006c); every run is logged; failed runs raise a banner.
- ERP payloads are untrusted input; the endpoint and credentials are secrets, configured only by the Super Admin.
- Zero-cost mode: no paid queue, scheduler, or integration platform. Stack is Laravel 13 with the database queue driver (ARCHITECTURE §2).
- Scale is small (20 to 100 requests a day), so throughput is not a driver; correctness and observability are.
- Push-back to ERP (status, POD) is out of scope (OQ-10, FR-054, Phase 5) and keeps using the ADR-0003 outbox.

## Options Considered
### Option 1: Pull adapter behind an interface in the `Integrations` module, run by the Laravel scheduler and database queue, with a DB-backed run log and a fixture-based mock (chosen)
- Pros: no new infrastructure; the sync engine is independent from the ERP protocol; the mock exercises the full pipeline (idempotency, revisions, failures) in CI; the real connector is one class plus a mapper; all state (cursor, lock, runs) is queryable by the UI.
- Cons: polling latency (up to 15 min, "Sync now" mitigates); the database lock needs a stale-lock rule; the mock can drift from the real ERP (mitigated by one contract test suite run against both).

### Option 2: Wait for the ERP API spec, build the whole thing then
- Pros: no rework of the mapping.
- Cons: blocks a Must requirement on an unanswered question; idempotency, revision, failure isolation and logging are ERP-independent and would be built late and untested.

### Option 3: ERP pushes to DMS (webhook) instead of DMS pulling
- Pros: near real time.
- Cons: contradicts the approved decision (pull, D-4); needs ERP-side changes and an inbound endpoint exposed to the ERP network; a missed webhook has no catch-up without a pull anyway. Kept only as a possible later addition on top of the same idempotent upsert.

### Option 4: Message broker or integration platform (Kafka, n8n, Airbyte and similar)
- Pros: richer retry and monitoring.
- Cons: new infrastructure to run and secure for 100 documents a day; violates the "single deployable" stance of ADR-0002 without a need.

## Decision
**Option 1.** The details below are binding for backend, database and security work.

### D1. Adapter interface and mock ERP
`App\Domain\Integrations\Erp\ErpSourceAdapter` (interface, in the `Integrations` module):
- `fetchChanges(?ErpCursor $since, int $limit): ErpPage`: documents changed after the cursor in ascending `changedAt` order (ties broken by doc no), plus `nextCursor` and `hasMore`. Pages of at most 100 documents.
- `ping(): void`: cheap reachability and authentication check used by the Super Admin "Test connection" action.

`ErpDocument` is an immutable DTO that the adapter produces and nothing else may bypass: `system`, `docType` (`SO`, `PO`, others per config), `docNo`, `revision` (int), `changedAt`, `isCancelled`, `neededBy`, partner (`code`, `name`), `lines[]` (`itemCode`, `description`, `qty`, `uom`, `weightKg`), `remarks`, `rawHash` (SHA-256 of the canonical payload, used for change detection and debugging). The DTO uses DMS names; all ERP naming stays inside the adapter (anti-corruption, ADR-0003).

Implementations, chosen by `config/erp.php` (`ERP_DRIVER=mock|http`):
- `MockErpAdapter` (default until OQ-7 is answered): reads JSON fixtures from `backend/tests/Fixtures/erp/` in tests and from `storage/app/erp-mock/` in dev and demo. The mock is stateful per fixture set so a test can script "run 1 returns revision 1, run 2 returns revision 2".
- `HttpErpAdapter` (later): the only class that knows the real endpoint, authentication and payload shape.

Mock fixture set (each is a CR-0001 scenario): valid SO (known location, weights), valid PO, malformed document (missing doc no, negative qty, wrong types), incomplete PO (unknown supplier partner code), same document at revision 1, 2 and 1 again, cancelled document, unknown doc type, oversize payload, ERP timeout (sleep above 30 s), ERP 500, ERP 401, mixed page (valid, malformed, valid).

Document-type mapping (`SO` to `DLV`, `PO` to `PUP`, others) lives in `config/erp.php` and is covered by a test. Partner code to location uses `locations.erp_partner_code` (FR-008).

### D2. Scheduler and execution (zero-cost)
- Laravel scheduler entry `Schedule::job(new RunErpSync(trigger: 'schedule'))->everyFifteenMinutes()` (interval configurable, minimum 5 min). The server cron runs `php artisan schedule:run` every minute (the standard Laravel setup, already needed by the daily readiness job UF-19). No scheduled run when no active ERP connection is configured.
- Execution is a queued job on the existing database queue (`queue:work` under the process supervisor already planned in ARCHITECTURE §9). Job: `timeout 600 s`, `tries 1` (retry logic is inside the run, D4), dedicated queue name `erp`. The worker runs with `--queue=erp,default` so ERP sync cannot starve notifications and vice versa. The schedule entry is registered in `routes/console.php` (Laravel 13 location), and tests use `Queue::fake()` to assert the dispatch on the `erp` queue (new work; nothing of this exists in the code base today).
- "Sync now": `POST /integrations/erp/sync` (Admin, Manager) creates a `queued` run row and dispatches the same job with `trigger = manual` and the user id. The HTTP call returns `202` with the run id; the UI polls `GET /integrations/erp/sync-runs/{id}`. If a run is already `running` or `queued`, the endpoint returns `409 SYNC_IN_PROGRESS` ("Sinkronisasi sedang berjalan"). Rate limit 6 per minute per user.
- Because the scheduler can fire while the previous run is still running, the lock (D3) is the real guard, not the cron interval.

### D3. Sync lock and cursor
- Lock: Laravel atomic lock `Cache::lock('erp-sync:{system}', ttl 900)` on the database cache store (atomic locks are supported there). The run row also holds `heartbeat_at`, updated every page. A lock whose TTL has expired (crashed worker) is taken over, and the dead run is closed as `failed` with reason `RUN_ABANDONED`. A scheduled run that cannot get the lock is skipped quietly (no run row spam beyond a debug log); a manual run that cannot get it returns 409 as above.
- Lock implementation (S5 review F5): the lock sits in a small class `ErpSyncLock` with an injectable clock, so the stale-lock takeover is unit-tested with a fake clock; the real atomic lock is proven by a CI test on PostgreSQL (not SQLite).
- Fencing (S5 review M9): every cursor write, run-item write and status change is made with the run id and a `WHERE run_id = <current owner run>` check on `erp_sync_state` (or an equivalent compare-and-set). A worker whose run was taken over and closed as `RUN_ABANDONED` therefore cannot move the cursor or overwrite the log.
- Cursor: table `erp_sync_cursors` with one row per ERP system: `last_changed_at`, `last_doc_key`. Pages are read with a small overlap (`last_changed_at` minus 5 minutes) to absorb ERP clock skew and commit-order effects; the idempotent upsert makes re-reading harmless (it is counted `skipped`).
- Advance rule (a refinement of "last successful change timestamp" in FR-006c and UF-16 step 7): the cursor advances to the change time of the last document in the **contiguous successful prefix** of the run. A document that failed holds the cursor back so it is retried on the next run; otherwise a failure at 10:05 followed by successes at 10:06 would skip the failed document forever. A document that has failed in 5 consecutive runs is **quarantined** (`erp_sync_failures.quarantined_at`), no longer holds the cursor, and stays visible in the sync log with its reason until the ERP document changes (a new revision resets it). This is flagged as open question Q-8 because it clarifies, and slightly extends, the wording of FR-006c; the design here is the default until the product owner answers.
- Cursor guards (S5 review H1): (1) `changedAt` must be at most now + 10 minutes; a document further in the future is `failed` (`CHANGED_AT_IN_FUTURE`) and never moves the cursor, so a bad ERP clock or a hostile payload cannot push the cursor ahead and hide real documents. (2) The adapter verifies ascending `changedAt` order inside and across pages; an out-of-order page fails the run (`ERP_ORDER_VIOLATION`) without moving the cursor. (3) Per-run caps: at most 20 pages and 2,000 documents (configurable); when the cap is hit the run ends `partial` with the cursor at the last contiguous success and the next run continues. (4) The cursor never moves backwards and never beyond the last contiguous success.

### D4. Timeout, retry, backoff
- HTTP client (Laravel `Http`, Guzzle): connect timeout 10 s, total timeout 30 s per request (FR-006c).
- Up to 3 retries per request for transient failures only: connection error, timeout, HTTP 429 (honour `Retry-After` up to 60 s), HTTP 5xx. Backoff 2 s, 8 s, 30 s plus up to 20 percent jitter. No retry for 4xx other than 429 (a 401 or 403 fails the run with `ERP_AUTH_FAILED`; a 400 fails with `ERP_BAD_REQUEST`).
- Redirects are not followed.
- After the retries are exhausted the run ends `failed` with reason `ERP_UNREACHABLE` or `ERP_TIMEOUT`; the cursor and all existing requests are untouched; manual intake, validation and planning are unaffected (ADR-0003).

### D5. Idempotency key and revision handling
- Key: `(erp_system, erp_doc_type, erp_doc_no)`, unique among requests that have `source = erp`. `erp_doc_no` is normalised before use (trim, collapse inner whitespace, uppercase; the original is kept in a display column) so `so-1001 ` and `SO-1001` are the same document (S5 review L3). Implemented as three columns on `distribution_requests` with a partial unique index plus `erp_revision` (int) and `erp_payload_hash`. Laravel's schema builder has no partial index, so the migration creates it with `DB::statement('CREATE UNIQUE INDEX ... WHERE source = ''erp''')` (PostgreSQL) and the down migration drops it (S5 review F6). The database constraint is the guarantee; the code does an upsert inside the transaction and treats a unique-violation (SQLSTATE 23505) race as "existing" and re-reads it.
- Decision table, evaluated per document in its own transaction under a row lock on the existing request:

| Existing request | ERP revision vs stored | Cancelled in ERP | Result |
|---|---|---|---|
| none | n/a | no | Create. Complete mapping: `in_review`, `entered_by = system`. Incomplete: `draft` with warning `ERP_NEEDS_COMPLETION` listing the fields (FR-006b). Priority `normal` (Q-7) |
| none | n/a | yes | Skip, reason `CANCELLED_BEFORE_IMPORT` (nothing to cancel) |
| `draft`, `in_review`, `revision` | higher | no | Update from the document, store revision. If a human has edited or completed it (`last_human_edit_at` set), keep the human edits, store the new revision as pending in the warning, raise `ERP_REVISION_AVAILABLE` ("Revisi ERP baru tersedia") to Admins (SYSTEM-FLOW UF-16 step 5, Q-5) |
| `validated` or later | higher | no | No change; warning `ERP_REVISION_AFTER_VALIDATION` to Supervisors and Manager |
| any | equal or lower | no | Skip, reason `STALE_REVISION` |
| any non-terminal | any | yes | No automatic change; warning `ERP_DOCUMENT_CANCELLED`; Distribution decides (cancel the request or keep it) |
| terminal (`closed`, `rejected`, `cancelled`) | any | any | Skip, reason `REQUEST_TERMINAL` |

- ERP-origin warnings are stored in `request_warnings` (one open row per request and code, so repeated runs do not repeat the notification).
- A document that carries the same key but fails validation never creates or changes a request (D7).

### D6. Per-document failure isolation
Each document is processed in its own database transaction inside a `try/catch`. Any exception, validation failure or constraint violation marks that document `failed` with a stable reason code and a short, redacted message, and processing continues. Only infrastructure failures that make further progress pointless (ERP unreachable, lock lost, database down) end the run early. Run status: `succeeded` (no failures), `partial` (some failed, some processed), `failed` (nothing processed or the run aborted).

### D7. Untrusted payload validation
- The adapter enforces a maximum response size of 5 MB measured **on the stream while reading** and again on the **decompressed** size (a gzip bomb is cut off at 5 MB decompressed; `Accept-Encoding` decompression is bounded, not delegated blindly), a page size of 100 documents, and parses with `json_decode` at depth 16 (deeper is a failed run `PAYLOAD_INVALID`); a non-JSON content type is a failed run (S5 review M8).
- Every document is validated by a dedicated form-style validator before it can touch a model: types, required keys, string lengths (code 100, name 255, remarks 2000), `qty` numeric greater than 0 and at most 1,000,000 with at most 3 decimals, `weightKg` numeric greater than 0 and at most 1,000,000 (line total), at most 500 lines, `revision` a non-negative integer, dates parseable and plausible (not before 2000, not more than 5 years ahead). Control characters are stripped; no HTML is interpreted anywhere (the UI escapes output). Unknown fields are dropped, never mass-assigned: the mapper builds the request from an explicit list.
- Unknown doc types are skipped with `UNMAPPED_DOC_TYPE`; they are not failures.
- The sync log stores the reason and the document key, never the full payload (it can contain commercial data); the sanitized snapshot used for revision diffing is stored on the request, not in the log.

### D8. Sync run log
Tables `erp_sync_runs` (id, system, trigger `schedule|manual`, triggered_by, started_at, finished_at, status, read, created, updated, skipped, failed, warnings, error_code, error_message, cursor_before, cursor_after, heartbeat_at) and `erp_sync_run_items` (run_id, doc type, doc no, revision, outcome `created|updated|skipped|failed|warning`, reason_code, request_id). Visible to all four web roles (`GET /integrations/erp/sync-runs`), and so is the quarantine list (it is part of the sync log, S5 review L2); only `super_admin` and `manager` may retry a quarantined document (`POST /integrations/erp/quarantine/{id}/retry`, which clears the quarantine and failure counter so the next run re-reads it; audited, S5 review M9). `error_message` stores only a stable error code plus a fixed text from a closed list, never exception text or ERP-supplied text (S5 review M8); per-document detail goes in `reason_code` and, for validation failures, the field names only. The warning banner for Admin and Manager shows while the most recent finished run is `failed` or `partial` or a quarantined document exists. Retention: runs 180 days, items 90 days, by a nightly prune job.

### D9. Secrets and connection settings
- Table `erp_connections` holds `system`, `base_url`, `auth_type` (`api_key` or `bearer`, extended when the real spec arrives), `secret` (Laravel `encrypted` cast, `APP_KEY`), `is_active`, `interval_minutes`. Only the Super Admin can read or change it (`PUT /integrations/erp/connection`). The secret is write-only: reads return `hasSecret: true` and a "changed at" time, never the value or part of it. It never appears in logs, exceptions, audit payloads (audit stores "secret changed") or the sync log; the HTTP client's debug logging is disabled.
- `base_url` rules (SSRF control, S5 review M7): HTTPS required outside development, no credentials in the URL, redirects off, TLS verification is never disabled (no `verify=false` option exists, not even in dev config), and the host must match an allow-list in server environment (`ERP_ALLOWED_HOSTS`, set by devops, not editable in the UI). **An empty allow-list denies everything.** Ports are restricted to an allow-list (default 443; others only if listed with the host). At request time the host is resolved once and the connection is **pinned to the resolved IP** (no second DNS lookup, so DNS rebinding cannot swap the target); loopback, link-local (including 169.254.169.254), multicast, unspecified and IPv6 internal ranges (`::1`, `fc00::/7`, `fe80::/10`, IPv4-mapped forms) are always refused. The ERP is expected on the company network, so RFC1918 ranges are allowed only for an allow-listed host that resolves into them. When the `base_url` host changes, the stored secret is discarded and the Super Admin must re-enter it, so credentials are never sent to a newly chosen host; the change is audited.
- For development and CI, `.env` may set the secret directly with the mock driver; production uses the database record. Rotating the secret is a Super Admin action; it is audited.
- Production guard (S5 review M8): the application refuses to boot the scheduler or accept "Sync now" when `APP_ENV=production` and `ERP_DRIVER=mock` unless `ERP_ALLOW_MOCK_IN_PRODUCTION=true` is set explicitly (for the pre-go-live demo); a startup check and a health-endpoint field `erpDriver` make the mode visible, and the status banner shows "ERP: data contoh (mock)" whenever the mock is active.

### D10. How the real connector plugs in later
1. Obtain the ERP API spec (OQ-7) and record the answer in this ADR's follow-up.
2. Implement `HttpErpAdapter` and its `ErpPayloadMapper` (ERP JSON to `ErpDocument`); set `ERP_DRIVER=http`.
3. Extend `config/erp.php` (doc-type map, field map, authentication type).
4. Run `ErpSourceAdapterContractTest` (a test class parametrised over adapters) against the mock and against recorded real fixtures. The sync engine, run log, decision table and UI are unchanged. If the ERP cannot provide a "changed since" query, the adapter falls back to a full window fetch (last N days) and relies on the idempotent upsert, with no engine change.
5. A separate task, not part of this CR. If the real revision is not an integer, the mapper converts it to a monotonic integer (for example from the change timestamp).

## Consequences
### Positive
- The full intake pipeline is built and verified with no dependency on the unknown ERP; the real connector is a contained task.
- The idempotency guarantee sits in the database, so overlapping or repeated runs cannot create duplicates.
- Failures are visible (run log, banner) and isolated; nothing blocks manual work.
- No new infrastructure or paid service.

### Negative / Trade-offs
- Up to 15 minutes of latency, mitigated by "Sync now".
- The contiguous-prefix cursor rule can re-read documents after a failure, so some runs show many `skipped` entries; quarantine bounds the effect.
- The database lock needs the heartbeat/stale rule; a worker crash delays the next run by up to the lock TTL (15 min).
- The mock may hide ERP quirks (partial pages, odd revisions); mitigated by the shared contract test and by the schedule banner in production.

### Follow-up Actions
- [ ] database-engineer (S6): `erp_connections`, `erp_sync_cursors`, `erp_sync_runs`, `erp_sync_run_items`, `erp_sync_failures`, `request_warnings`; request columns `erp_system`, `erp_doc_type`, `erp_doc_no`, `erp_revision`, `erp_payload_hash`, `last_human_edit_at`, `completed_by`, `submitted_by`; partial unique index on the key
- [ ] security-engineer (S7): review D7 and D9 (allow-list, secret handling, SSRF) and add ERP credentials to the secrets inventory
- [ ] backend-engineer: interface, mock fixtures, sync engine, contract test, scheduler entry, nightly prune
- [ ] devops-engineer: cron for `schedule:run`, queue worker for the `erp` queue, `ERP_ALLOWED_HOSTS`
- [ ] Obtain the ERP API spec (OQ-7 / Q5), then implement `HttpErpAdapter` (separate task)
- [ ] backend-engineer (S5 review F5, F6, F7): `ErpSyncLock` class with injectable clock and stale-takeover unit test, real-lock test on PostgreSQL in CI, partial unique index via `DB::statement`, duplicate-insert handling, `erp` queue and `routes/console.php` schedule entry with `Queue::fake` tests
- [ ] Product owner: answer Q-8 (cursor advance and quarantine) and Q-5 (ERP update of a returned request)

## Compliance / Verification
- Contract test `ErpSourceAdapterContractTest` runs for every adapter.
- Feature tests map one to one onto the CR-0001 CR-01 scenarios: run twice gives 1 created and 1 skipped; revision outline (in_review rev 2 updated, planned rev 2 warning, in_review rev 1 skipped); bad document does not stop the run; incomplete document becomes `draft` and is hidden from the queue; ERP down logs failure and manual intake still works.
- Concurrency test: scheduled run and "Sync now" at the same time give exactly one active run and one `409 SYNC_IN_PROGRESS`.
- Race test: two workers upsert the same key; the unique index leaves one request.
- Timeout test: mock sleeps above 30 s; the run ends `failed` after 3 retries; total time bounded.
- Security tests: the secret never appears in logs, API responses or audit rows; a non-allow-listed host is refused; a 6 MB payload is refused.
- Architecture test: no class outside `Integrations` imports an ERP-specific class (only the `ErpSourceAdapter` interface and DTO).
- Review-fix tests: `changedAt` 11 minutes ahead is `failed` and leaves the cursor; out-of-order page fails the run; run cap of 2,000 documents ends `partial`; abandoned run cannot write the cursor after takeover; `so-1001 ` and `SO-1001` give one request; decompressed 6 MB body refused; depth 17 refused; host resolving to 127.0.0.1, 169.254.169.254 or `::1` refused; empty allow-list denies; changing the host clears the secret; production with `ERP_DRIVER=mock` refuses to run; `error_message` contains only catalogue text; quarantine retry works for `manager` and `super_admin` only.

## Review Fixes (S5 review, security-engineer and backend-engineer, 2026-12-10)
H1 cursor guards (D3), M7 SSRF hardening (D9), M8 production guard, stream and decompressed size limits, JSON depth and quantity limits, `error_message` closed text (D7, D8, D9), M9 fencing by run id and quarantine retry (D3, D8), L2 quarantine list readable by all four web roles (D8), L3 doc number normalisation (D5), F5 lock class, F6 partial index, F7 queue and schedule wiring (D2, D3, D5).
