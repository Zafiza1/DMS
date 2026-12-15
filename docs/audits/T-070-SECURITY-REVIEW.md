# T-070 Security Review (ERP pull adapter core and mock)

Reviewer: security-engineer (independent; did not build). Date: 2026-12-15.
Scope: `git diff 325691d..HEAD -- backend docs` on `feat/T-070-erp-adapter` (7 commits), stacked on T-056.
Spec: SPRINT-BACKLOG-S3 T-070 and Trace (CR-01, FR-006/006a..e, SR-33, SD-03, UF-16), ADR-0005 D1/D5-D8, T-043 review F3/F4/F7.
Out of scope (T-071/T-072): SSRF and HTTP guards, mock-in-production guard, endpoints, scheduler, cache lock.

## Verdict: APPROVE WITH CHANGES

No critical or high findings. Two Medium findings (F1, F2) are functional defects that make valid ERP documents silently un-importable. Fix them before merge. The rest are Low/Info and may be tracked into T-071/T-072.

Evidence: `php artisan test --filter='Erp|ErrorCatalogue'` (SQLite): 97 passed, 73 skipped (PG-only), 1309 assertions. No PostgreSQL run (per instruction). The `dms_app` grants were checked statically against `deploy/db/grants.sql`.

## What was verified and holds

- Mass assignment (SR-33, D7): `ErpPayloadMapper` validates against a closed rule set and reads only `validated()` keys. `ErpRequestMapper` builds an explicit attribute list, so no raw ERP key reaches a model. Unknown keys are dropped. `ErpConnection.secret`, `secret_changed_at` and `updated_by` are not fillable.
- PC-08: the create path hard-sets `priority` and `requested_priority` to `normal`, `is_emergency` to false, and no urgent fields. The update path never touches priority or urgent fields (`ErpDocumentProcessor.php:80-90, 145`).
- Idempotency: the key is `(system, type, normalised no)` with `source='erp'`, backed by partial unique index `uq_dr_erp_key`. A lost race is caught as `UniqueConstraintViolationException` inside a savepoint and re-read. Runs are serialised per system by a row lock plus `uq_erp_run_active`.
- Revision rules: stale or equal revision is skipped. The decision table covers a pending revision parked in a warning, a human edit, a status past the editable states, and a terminal state. ERP never overwrites human edits (`last_human_edit_at`; set only by `IntakeService::bump` with a human editor).
- Isolation: each document runs in its own transaction, failures are counted in a separate transaction, and a bad document does not abort the run. Order violations are checked before any write. Run caps are enforced.
- Fencing (F7): the first statement of every per-document transaction is `fence()`, a conditional `UPDATE ... owner_run_id = ?`, which also takes the cursor row lock. `advance()` is a single conditional UPDATE and never goes backwards. Takeover closes the stale row as `RUN_ABANDONED` inside the same transaction that re-owns the cursor. `finish()` is conditional on `running`. The race is sound.
- Secret (F3): the `saving` hook nulls the secret when host or port changes without a new secret. The re-save of an identical secret is safe. The hook is documented as bypassable by raw query-builder writes (see F9).
- No payload or PII in logs: no `Log::`/`report()` anywhere in `Erp/**`. Run items carry only codes and field names (wildcarded indexes). Run error text comes from a closed list (`ErpRunRegistry::MESSAGES`). `ErpAdapterException` carries only a code. The snapshot is stored on the request and in the warning `data` column, and `dms_readonly` has no column grant on either (grants.sql:115,136).
- Grants (builder question): all sync writes are within `dms_app` grants.
  - `distribution_requests` SIU, `request_items` and `request_locations` SIUD, `request_warnings` SIU.
  - `erp_sync_runs`, `erp_sync_cursors` and `erp_sync_failures` SIU.
  - `erp_sync_run_items` SI (the sync only inserts).
  - `audit_logs` SI, `code_sequences` SIU, and UUID keys so no sequence issue.
  - No `DELETE` is issued on `erp_sync_failures` or `erp_sync_runs`. No triggers or RLS on the touched tables were found in the migrations. The `retried_at` stamping is a correct and acceptable response to the missing DELETE grant.
  - Residual: not executed as `dms_app` (tests run as owner). Recommend one PG test under `dms_app` (see F2 fix).

## Findings

### F1 (Medium) A valid document stays quarantined forever after a PAYLOAD_INVALID quarantine
`backend/app/Domain/Integrations/Erp/Sync/ErpFailureTracker.php:31` (and `:60`).
`isQuarantined()` returns true when `$failure->last_revision === null`. A payload that fails validation is recorded with `revision = null`, so `last_revision` stays null. After 5 failed runs (about 25 minutes, because the held cursor re-reads it every run) the document is quarantined. When the ERP then sends a valid document with a higher revision, `isQuarantined()` still returns true and the document is skipped as `QUARANTINED` until the manual retry of T-072. This contradicts the stated rule that a new revision resets the counter. It also quarantines on the ERP's transient bugs, which is an availability and data-loss risk.
Required fix: a null `last_revision` must not block a document that carries a revision. Return true only when both revisions are known and `$revision <= last_revision`, or when the incoming revision is null. Better: also record `rawHash`/changed_at of the rejected payload and release when it differs. Add a test: three-state sequence invalid x5, then valid revision 1, expect it is imported. The PG path is the same logic; add it to the SQLite test.

### F2 (Medium) Column length mismatch is invisible on SQLite and fails on PostgreSQL
`ErpPayloadMapper.php:24` (`doc_no max:100`) versus `distribution_requests.business_ref_no varchar(60)` (migration `2026_12_03_050100`), and `ErpRequestMapper.php:203` (`channel_ref = system.' '.docType.' '.docNo`, up to 40+20+100+2 = 162) versus `channel_ref varchar(120)` (migration 014:107).
A valid document with a doc number of 61..100 characters passes validation, then fails on insert under PostgreSQL (value too long). It becomes a recurring `ERP_SYNC_FAILED`, is quarantined, and is never imported. SQLite does not enforce varchar length, so the 97 passing tests cannot see this. This is the exact gap the builder flagged (SQLite-only coverage).
Required fix: limit `doc_no` to `max:60` in `RULES` (or map `business_ref_no` to `mb_substr(..., 0, 60)` and keep the full number in `erp_doc_no`), and `mb_substr` `channel_ref` to 120. Add a PG test with a 100-character doc number, run as `dms_app`, that creates and updates a request, so the length and grant coverage is real.

### F3 (Low) An unidentifiable invalid payload is logged but does not hold the cursor
`ErpSyncService.php:130` (`identifiable=false`) and `:105`.
Builder question: data-loss risk? Real but narrow. The cursor moves past a payload that has no valid `doc_type` or `doc_no`. It re-appears only if the ERP changes `changed_at` when fixing it. An ERP that corrects the payload in place without touching `changed_at` loses the document with no trace beyond one `failed` run item (visible as `partial`/`failed` run status). The design is defensible (nothing to key a retry on, and holding would stall the sync forever), but it needs a compensating control.
Required fix (may go to T-072): keep the behaviour, and surface "N unidentifiable payloads" in the run summary and the status banner, so an operator knows to reconcile. Document the rule in ADR-0005 D3.

### F4 (Low) Cancel handling ignores revision and re-raises after resolution
`ErpDocumentProcessor.php:110-117`.
A cancelled payload is applied before the revision check, so a replayed older cancelled revision (lower than the stored one) raises `ERP_DOCUMENT_CANCELLED`. Once an Admin resolves the warning, the next read of the same document within the 5-minute overlap raises it again. Only a warning row is written (no state change), so the impact is nuisance, not integrity.
Fix: compare `$doc->revision` with `storedRevision()` for the cancel case too (skip when lower), and record the revision that was already warned about.

### F5 (Low, accepted deviation) `ERP_REVISION_AVAILABLE` has no Admin notification
Builder question: acceptable for T-070 because the warning row is deduplicated by `uq_rw_open` and carries the snapshot. It must not be forgotten: a human edit followed by an ERP revision is otherwise only visible if the request detail screen renders warnings. Track in T-072/T-073 as a required notification or banner item. The new revision is parked correctly (`storedRevision()` uses open/acknowledged warnings), so there is no loss.

### F6 (Low) Adapter file path built from the system name; default driver is the mock
`ErpAdapterResolver.php:127` builds `mock_path/<system>.json` from `$system` with no format check. `config/erp.php:5` defaults `ERP_DRIVER` to `mock`, so a production deployment without the variable runs the fixture adapter and would create requests from `storage/app/erp-mock` files.
Fix (T-071 may carry it, but T-070 should make it unsafe to forget): validate `system` against `^[A-Za-z0-9_-]{1,40}$` in the resolver, and make the T-071 mock-in-production guard fail closed (refuse the mock whenever `APP_ENV=production`, not only when configured).

### F7 (Low) Invisible Unicode in doc numbers
`ErpPayloadMapper.php:144` strips ASCII controls only. Bidi overrides and zero-width characters (U+200B, U+202E, and similar format characters) survive in `doc_no`, `description` and names. Two keys that look identical can be two requests, and display spoofing is possible in the UI and exports.
Fix: also strip `\p{Cf}` (keep nothing from that category) and normalise to NFC before validation. Spreadsheet export of `description`/`remarks`/names (formula injection with a leading `=`, `+`, `-`, `@`) must be handled by the export task; flag for the exports owner.

### F8 (Info) Swallowed exceptions leave no diagnostic
`ErpSyncService.php:52, 155` catch `Throwable` and record only `ERP_SYNC_FAILED`. This is correct for SR-33 (no message in logs), but operators get no way to tell a PG constraint error from a code bug, which is how F2 would hide. Log the exception class name and the document key (never the message or payload) at `warning` level.

### F9 (Info, for T-071) Secret hook and URL parsing
`ErpConnection.php:62-71`: the authority comparison ignores the scheme when the explicit port is equal (`http://h:443` to `https://h:443` keeps the secret) and relies on `parse_url`, which can differ from the HTTP client's parser for backslash or `@` forms. T-071 must validate `base_url` with the same parser that the client uses, require `https`, and refuse userinfo. Query-builder writes bypass the hook (documented); T-071 settings service must only write through the model.

## Required before merge
F1 and F2 (with the PG test under `dms_app`). F3 to F9 may be tracked as follow-ups in T-071/T-072 with the owner named in the backlog.

## Open risks
- PG tests (73) were not run in this review; the grants conclusion is static.
- Nothing in T-070 makes T-071/T-072 unsafe to add, provided F6 is addressed in T-071.

## Response (backend-engineer, 2026-12-15)
- F1 fixed (`isQuarantined` blocks only when both revisions are known; test `test_a_valid_higher_revision_is_imported_after_a_payload_invalid_quarantine`).
- F2 fixed (`doc_no` max 60, `channel_ref` cut to 120; mapper test and PG test `ErpAppRolePgTest` running as `dms_app` with a 60-character number, create, update and failure/clear).
- F3 fixed (run `error_code` = `PAYLOAD_INVALID` when a payload could not be identified; status unchanged). F6 fixed (resolver whitelists the system name). F7 fixed (bidi and zero-width characters stripped). F8 fixed (exception class and document key logged at warning level, never message or payload).
- Tracked follow-ups: F4 (cancel handling vs revision and re-raise after resolution) and F5 (Admin notification for `ERP_REVISION_AVAILABLE`) go to T-072; F9 (secret hook is bypassed by raw query-builder writes, URL parsing) goes to T-071, together with F6's HTTP-driver path rules.

