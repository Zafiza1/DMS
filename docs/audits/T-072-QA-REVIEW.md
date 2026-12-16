# T-072 QA review (security eye): ERP endpoints and scheduler

Reviewer: qa-engineer (independent of the builder). Branch `feat/T-072-erp-endpoints`, commit 387ad06 only (stacked on T-071 53bfaaa). Review only; no product or test code changed.
Spec: SPRINT-BACKLOG-S3 row and block T-072, ADR-0005 D2/D3/D9, API-SPEC 5.8, SECURITY-PLAN AL-09..AL-11, T-070 review F4/F5.

## Verdict: APPROVE WITH CHANGES

No High findings. Authorization, 409/422/403, the 6/min throttle, retry idempotency and audit, PC-07/PC-08 and the dms_app grants are sound. Two Medium findings (F1 concurrency evidence, F2 worker and cron provisioning) should be closed before the sprint is released; the rest may be tracked.

## Checks run

- `php -d memory_limit=2G vendor/bin/phpunit --filter='Erp|Rbac|Matrix|ErrorCatalogue'` (SQLite): 605 tests, 499 passed, 106 skipped (PG-only, not run here), 9 incomplete, 0 failures, 7304 assertions.
- PG suites (`ErpLockPgTest`) not run: reviewers do not create databases; the coordinator runs them.

## dms_app grants (deploy/db/grants.sql on origin/main)

No new table. Statements issued by the endpoints, job and command: erp_sync_cursors INSERT (insertOrIgnore), SELECT FOR UPDATE, UPDATE (SIU: ok); erp_sync_runs INSERT/UPDATE/lock (SIU: ok); erp_sync_failures lock and UPDATE, never DELETE (SIU: ok); erp_sync_run_items SELECT (SI: ok); audit_logs INSERT (SI: ok); notifications INSERT (SIUD: ok); cache and cache_locks for `Cache::lock` and the throttle (SIUD: ok); jobs and failed_jobs for the dispatch (SIUD: ok). No missing privilege found. The code comment "dms_app has no DELETE" is correct and the retry stamps instead of deleting.

## Acceptance coverage

| Criterion | Test | Fails without the code |
|---|---|---|
| Sync now roles 202/403, 422, 409 | `ErpEndpointsTest::test_sync_now_roles`, `test_not_configured_422`, `test_sync_in_progress_409` | yes |
| 6/min per user | `test_rate_limit` (7th is 429) | yes |
| Stale queued run does not wedge | `test_a_queued_run_nobody_picked_up_does_not_block_forever` | yes |
| Runs list/detail, status banner, AL-09 | `test_runs_list_and_detail`, `test_status_banner_*` | yes |
| Quarantine list, retry roles, 404 on repeat, audit, cursor rewind, 409 while active | `test_quarantine_*`, `test_retry_*` | yes |
| RBAC matrix rows (permission and web token) for all 6 routes | `RbacMatrix.php` rows | yes |
| Scheduler due/interval/inactive/mock in production/held lock | `ErpSchedulerTest` | yes |
| PC-07 thresholds, new partner, unknown location, auto resolve | `ErpAnomalyTest` | yes |
| PC-08 | `ErpPriorityTest::test_erp_cannot_set_urgent` (pre-existing, unchanged; passes) | not by this commit |
| T-070 F4 (cancel vs revision, no re-raise after resolve) and F5 (in-app notice, once per revision) | `ErpFollowUpTest` | yes |
| Scheduled and manual never overlap, real lock on PG | `ErpLockPgTest::test_scheduled_and_manual_do_not_overlap` | see F1 |

T-070 F4 and F5 are both done and tested. T-070 F3-style "N unidentifiable payloads" (T-070 review, unidentifiable payload item) is done via `unidentifiedPayloads` in the status and a banner message, with a test.

## Findings

### F1 Medium: the "real lock test on PostgreSQL" is sequential and does not exercise the concurrency guarantees
`backend/tests/Feature/Pg/ErpLockPgTest.php:29-50`. The test runs in one connection inside `DatabaseTransactions`, and phpunit uses `CACHE_STORE=array` (`phpunit.xml:25`), so `Cache::lock` is an in-process lock. No second connection or process races `enqueue()`/`begin()`/`rewind()`. The final "database backstop alone" assertion is actually satisfied by the `isStale()` branch (`ErpRunRegistry.php:100-101`), not by `uq_erp_run_active`; the unique-violation catch (`:111`) is never hit. Removing `lockForUpdate()` at `:97` or the unique index would leave every test green. The backlog explicitly asks for concurrency tests on PostgreSQL.
Required fix: add a PG test with two real connections (second connection or `pcntl`/process via `proc_open` of `artisan tinker`/a small command) that (a) holds the cursor row lock in one transaction and shows a concurrent `enqueue` waits then answers in-progress, and (b) bypasses the cache lock and shows that two simultaneous `enqueue`/`start` produce exactly one active row (second gets `ErpSyncInProgress` through the unique index). Also test `rewind()` against an active run from a second connection. Run as dms_app.

### F2 Medium: no production provisioning for the queue worker and the scheduler
`git grep` of `deploy/` finds no `queue:work` or `schedule:run`; ADR-0005:136 still lists "cron for schedule:run, queue worker" as an open devops item. `SyncController::store` returns 202 and dispatches `ErpSyncJob` (`SyncController.php`, default queue, `QUEUE_CONNECTION=database`), and the scheduled run needs `dms:erp-sync` every minute. Without a worker the user gets a 202 and, 15 minutes later, a `RUN_ABANDONED` failed run; without cron nothing syncs. The ADR names a dedicated `erp` queue, the job uses `default`.
Required fix: add worker (systemd/supervisor unit) and cron entry to `deploy/` or the runbook (owner devops-engineer), run both as `dms_app`, and decide whether the job goes on an `erp` queue; add the item to the release checklist.

### F3 Low: quarantine retry is refused with 409 when the cursor owner is a dead run
`ErpRunRegistry.php:133`: `rewind()` returns false when `erp_sync_cursors.owner_run_id` is set or any active run exists, with no stale-run takeover. `enqueue()` abandons a stale run (`:100-103`) but leaves `owner_run_id` pointing at it (only `begin()` overwrites it, `:79-80`). After a crashed worker with the ERP then deactivated or no scheduler tick, retry answers 409 `SYNC_IN_PROGRESS` indefinitely.
Required fix: in `rewind()` treat a stale active run like `begin()` does (abandon it and clear the owner), and clear `owner_run_id` in `abandon()` when it matches. Add a test.

### F4 Low: an abandoned queued run plus a late job produces a second manual run
`ErpRunRegistry::begin():55-65`: when the queued run was abandoned as stale (30 min no worker), the job that finally runs `runQueued()` finds no matching active row, so `begin()` creates a new manual run with a different id than the 202 `runId` returned to the user. Harmless to data (fence intact) but the run id the UI polls ends as failed while a different run succeeds.
Required fix: in `ErpSyncRunner::runQueued` return null (no run) when the queued id is no longer `queued`, or document the behaviour. Test with a stale queued run.

### F5 Low: job retry budget conflates lock waits and failures
`ErpSyncJob`: `$tries = 5`, `release(10)` when the lock is held. Five releases (about 50 s) end in `failed()`, which closes the queued run as `ERP_SYNC_FAILED`, although a lock held by a short scheduled start is a normal condition. In practice the 409 path makes this rare, so Low.
Fix: use `retryUntil()` (stale window) instead of `tries` for the wait path.

### F6 Low: banner text bypasses lang/id and the catalogue message
`ErpStatusReport.php` builds the Indonesian banner strings inline while `lang/id/errors.php:49` defines `ERP_SYNC_FAILED` as `'Sinkronisasi ERP gagal: :reason'` (placeholder never filled). Same for `ErpRunRegistry::MESSAGES`. Not wrong, but the catalogue copy and the banner can drift.
Fix: use `__()`/one source, or drop the unused placeholder.

### F7 Info: anomaly detector costs and tuning
`ErpAnomalyDetector::detect` issues two queries per document (partner lookup, `seenBefore` with `whereHas`); bounded by the run cap, acceptable. Thresholds are env-only (`ERP_ANOMALY_MAX_WEIGHT_KG`, `ERP_ANOMALY_MAX_LINE_QTY`), not Manager-adjustable; fine for PC-07 as written. `NEW_PARTNER` stays raised on re-evaluation for the very first document of a partner (it excludes itself); acceptable "new" semantics, worth one line in API-SPEC.

### F8 Info: status exposes `erpDriver` and `mock` to all four web roles
API-SPEC 5.8 documents it and it is needed for the "data contoh" label (T-081). No secret, host or URL is returned. Accepted.

### F9 Info: Sync now itself is not audited
Only the quarantine retry writes `audit_logs`; Sync now is recorded by `erp_sync_runs.triggered_by`/`trigger` and the run log. Adequate for AL-09..AL-11; add an audit row only if the audit policy requires privileged triggers there.

## Security notes (no finding)

- Every route is behind `abilities:web` and a policy on `erp:sync`, `erp:log-view`, `erp:quarantine-retry`; supervisor and super_admin get 403 on Sync now; retry is limited to manager and super_admin; ids are checked with `whereUuid` and `Str::isUuid` (no 22P02 on uuid cast).
- Throttles: `throttle:6,1,erp-sync` keyed per authenticated user; retry 30/min.
- Responses, logs and audit carry codes, ids, document numbers and counts only; no payload bodies, secrets, URLs or ERP error text (fixed Indonesian messages). Notification payload is ids and codes.
- Pagination bounded (`limit` max 100, run detail items capped at 500 with `itemsTruncated`); eager loads used (`triggeredBy`, `request`), no N+1 in list endpoints.
- PG pitfalls: no `whereIn` on uuid with strings, no DISTINCT+orderBy, expected unique violation caught around a transaction (savepoint when nested).
