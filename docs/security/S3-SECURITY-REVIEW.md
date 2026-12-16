# Sprint 3 security review (T-061)

| Item | Value |
|---|---|
| Reviewer | security-engineer (Sprint 3 closing review) |
| Date | 2026-12-15 |
| Base | `origin/main` at `228a625` (all Sprint 3 and the Sprint 4 overflow PRs T-063, T-064, T-070 merged) |
| Standards | SECURITY-PLAN v0.5 §3.3, §3.4, §4, §5, §8.2, §11; OWASP ASVS V2, V3, V4, V7.3 |
| Method | Read the T-046..T-055, T-060, T-063, T-070 reviews and checked each open follow-up in the code. Then looked for gaps between tasks. Probed the grants on a throwaway PostgreSQL 17 database (`dms_t061_pgtest`, dropped afterwards). No code was changed. |

## 1. Verdict: PASS WITH CONDITIONS

No High finding and no authorisation bypass was found. The per-task reviews were thorough, and every High and Medium they raised is closed in the code. The remaining risk sits between tasks, where no single review looked. The main one is a real defect: the grant matrix gives `dms_app` no DELETE on `vehicle_attachments`, but a T-064 route deletes from it. The test suite runs as the table owner, so nothing caught it.

Sprint 3 may close once release conditions RC-1 to RC-3 (section 6) are met. RC-4 to RC-6 must be met before go-live.

## 2. Evidence

| Check | Result |
|---|---|
| `PG_TEST_DATABASE=dms_t061_pgtest PG_FULL_SUITE=0 bash ci/pg.sh` | exit 0. pgsql group on PG 17: 363 tests, 363 passed, 2606 assertions. Negative control (`CI_REQUIRE_PG=1` on SQLite fails) ok. grants.sql applied as `dms_owner` without error. |
| `php -d memory_limit=2G vendor/bin/phpunit --filter='Rbac\|Matrix\|Permission'` (SQLite) | passed: 294 tests, 285 passed, 9 skipped (PG-only), 5093 assertions |
| Probes as `dms_app` on the harness database | `UPDATE` and `TRUNCATE` on `audit_logs`, `DELETE` on `vehicle_blocks`, `locations`, `erp_sync_run_items`, `crew_leaves`, `trip_readiness_warnings`: all `permission denied`. `DELETE` on `vehicle_attachments`: **permission denied** (finding F1). |
| Probes as `dms_readonly` | `users.email` and `pending_credentials`: permission denied. Column privileges on `vehicle_attachments`, `locations`, `erp_*` contain no path, secret, contact or payload columns. |
| Table coverage | All 69 tables created by the migrations appear in the `grants.sql` matrix. The script fails closed on an unlisted table. |
| Database schema section 15.2 | The backlog cites "S7 checklist DB §15.2", but `DATABASE-SCHEMA.md` §15 is data retention. The security matrix is §18.1/18.1a. Section 4 confirms §18.1a. The reference should be corrected (finding F9). |

Not done: full PG suite (`PG_FULL_SUITE=1`), full SQLite suite, black-box HTTP probes against a running server, review of the frontend. Cutover rehearsal on production-like data is T-062 and is not repeated.

## 3. Findings

Severity follows impact on confidentiality, integrity or availability, and how easily it triggers.

| ID | Severity | Where | Finding | Fix | Owner task |
|---|---|---|---|---|---|
| F1 | Medium | `deploy/db/grants.sql` (`'vehicle_attachments=SIU'`), `backend/app/Domain/Fleet/Vehicles/Http/Controllers/VehicleDocumentController.php:79`, route `DELETE /vehicles/{vehicle}/documents/{attachmentId}` (`routes/api.php`) | T-064 added document removal, which runs `DELETE FROM vehicle_attachments`. The matrix grants `dms_app` SELECT, INSERT and UPDATE only. Verified on the harness: `permission denied for table vehicle_attachments`. In production every removal fails with a 500, and the audit row rolls back with it. The same applies to the `Vehicle` cascade (`Vehicle.php:84-87`) if a vehicle delete is ever added. It fails closed (no data exposure), but a released feature does not work. | Add `D` for `vehicle_attachments` (`SIUD`). Update the §18.1a matrix. Add a PG test that removes a document as `dms_app`. | T-064 follow-up (grants owner T-046) |
| F2 | Medium | `backend/tests/Feature/Pg/*`, `ci/pg.sh` | Root cause of F1. The PG suite runs the application as the table owner. Only `ErpAppRolePgTest` runs as `dms_app`. `DbGrantsTest` compares the table list with the matrix, and `T060GrantsPgTest` probes chosen statements. Nothing checks that the DML the code issues is allowed. Any new route that deletes or updates can pass CI and fail in production. | Add a CI step that runs a happy-path pass of every mutating route (the `RbacMatrix` rows) with the connection set to `dms_app`, or a table-by-table test that replays each model's insert, update and delete as `dms_app`. | T-060 follow-up / T-050 |
| F3 | Medium | `backend/.env.example:4,21` (`APP_DEBUG=true`, `LOG_LEVEL=debug`), `deploy/README.md`, `docs/runbooks/cutover-cr-0001.md` (neither mentions `APP_DEBUG`), `backend/app/Support/Errors/ErrorRenderer.php:60-61` | With `APP_DEBUG=true`, a 500 response carries exception class, message and file. For a `QueryException` the message holds the SQL with its bound values (names, phone numbers, e-mail, password hashes on user writes). The default exception reporter also writes the same message to `storage/logs` at `debug` level. Nothing in the deployment documents sets production values, and the sample file defaults to the unsafe ones. | Add a production environment block to `deploy/README.md` and the cutover runbook: `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning` or higher, log file permissions and retention. Refuse boot (or fail the post-check) when `APP_ENV=production` and `app.debug` is true. Consider a custom reporter that drops bindings. | T-062 (runbook), devops |
| F4 | Low | `backend/app/Domain/Identity/Http/Controllers/AuthController.php` (T-052 F5 follow-up) | No audited unlock for a locked account. The 15-minute lock can only be waited out or cleared with `cache:clear`, which clears every cache entry. For a Super Admin this is a short denial of service by anyone who knows the e-mail (the lock key includes the IP, so the attacker must share the user's IP or use the per-account counter). | Super Admin unlock command with an audit row, or document the exact `cache:forget` key in the runbook. | next identity task |
| F5 | Low | `AuthController.php:49` (T-052 F3 follow-up) | The per-account counter (100 per hour across IPs) writes `auth.suspected_attack` once per window but sends no oversight notification, so nobody sees it unless they read the audit log. | Notify oversight (Super Admin) on first occurrence per window; the T-084 event can carry it. | T-084 |
| F6 | Low | `backend/database/seeders/DmsSeeder.php:32,48` (T-052 F9) | Demo users with password `password` are blocked only when `app()->environment('production')`. A staging or UAT environment with another `APP_ENV` gets known credentials. The password policy refuses `password` for real users, but the seeder bypasses it. The cutover refuses `@dms.local` accounts only in production (T-054 F5). | Guard on an explicit `DMS_SEED_DEMO=true` flag, and make the cutover post-check refuse demo accounts in any environment that is not `local` or `testing`. | T-062 / identity |
| F7 | Low | `routes/api.php` vehicle routes (`POST /vehicles`, `PATCH /vehicles/{vehicle}`, `POST .../status`, `POST .../downtime/clear`, `POST .../documents`, `DELETE .../documents/...`, `/crew` writes) | The T-063 and T-055 routes carry named throttles. The T-064 vehicle write routes and the document upload (10 MB each) have none. Authorisation is correct (policy `update`), so the abuse is limited to a signed-in user filling the private disk or the audit trail. | Add `throttle:60,1` on writes and `throttle:30,1` on the upload route. | T-064 follow-up |
| F8 | Low | `backend/app/Domain/Identity/Auth/RequireTokenAbility.php:15-22` | The ability check only acts on a `PersonalAccessToken`. A request authenticated by any other guard (a Sanctum `TransientToken` from a stateful cookie) skips it and passes. Today no stateful middleware is registered in `bootstrap/app.php`, so the path is unreachable, but the control fails open if someone enables `statefulApi()`. | Deny when the current token is not a `PersonalAccessToken`, or add a test that fails if `EnsureFrontendRequestsAreStateful` is ever registered. | identity follow-up |
| F9 | Info | `docs/plans/SPRINT-BACKLOG-S3.md` (T-061 row and Trace), `docs/database/DATABASE-SCHEMA.md` | The "S7 checklist DB §15.2" cited by the spec does not exist; the matching content is §18.1 and §18.1a. The "T-038..T-054" scope names a review for T-044, T-045, T-047 and others that this review sampled, not re-ran. | Fix the reference. | PM |
| F10 | Info | `AuthController::logout` | Logout writes no audit row (login, failure, lock and password change do). Not required by SECURITY-PLAN SR-33 as written, but useful when reconstructing a session. | Optional `auth.logout` audit row. | later |
| F11 | Info (accepted residual) | `AuthController::changePassword`, `RoleChangeService::applyChange` (SEC-T053-14, T-052 F8) | The person who types the new password for a Super Admin or Manager knows it until the forced change. The decision (accepted, detective control: `forcedChange` audit flag plus oversight notification) is recorded in the backlog (line 223, T-053 review). The single-use reset link that would remove it is not built. | Keep the decision in the release record; build the reset link when scheduled. | backlog |

## 4. Verification of earlier follow-ups

| Review | Open items at the time | State now |
|---|---|---|
| T-052 login | F1 trusted proxies, F2 atomic throttle, F6 length, F7 denylist, F3 per-account counter | Closed in code (`TrustedProxies`, reserve-on-check lock, `max:128`, per-account counter). F3 notification, F5 unlock, F8 reset link: F5, F4, F11 here. |
| T-053 role admin | SEC-T053-01..09, 13, 14, 16 | Closed or accepted (re-verification sections). New tables 023..027 (`setup_mode_closures`, `pending_credentials`, role-admin protection) are in the grants matrix with append-only or consume-only privileges. Confirmed by the matrix and the probe on `pending_credentials`. |
| T-054 cutover | F1..F8, R1 | Closed. `dms:role-cutover-signoff` exists and binds the signed list by hash in two places. Cutover and rollback run as owner (grants matrix: `roles`, `role_permission`, `permissions` are SELECT for `dms_app`). The runbook (T-062) is merged. |
| T-055 locations | F1..F4 | Closed: migration audit in the same transaction, `access_notes` not logged (only a changed flag), `erp_partner_code` prohibited on the request route. |
| T-060 PG suite | F1 vacuous drop-trigger name | Closed (`T060GrantsPgTest.php:134` uses `dms_audit_logs_update`). F2 (column-guard tests on the nine guarded tables) was not re-checked line by line; the pgsql group is green, 363 of 363. |
| T-063 plan audit | F-1 version bump on active-plan cancel, F-2, F-3 re-check permission in assign, F-4 `expected_updated_at` | Closed in `TripService.php` (version bump at :132-134, `$actor->fresh()` check at :53-56, expiry token required). |
| T-070 ERP | F1..F3, F6..F8 fixed; F4, F5, F9 tracked | F4 and F5 go to T-072, F9 to T-071; not yet built, not blocking Sprint 3. |

## 5. Cross-task checks requested by the spec

| Question | Result |
|---|---|
| Grants against tables added by T-063, T-064, T-070 | All tables listed; ERP runs and failures have no DELETE, items are append-only (triggers `dms_erp_sync_run_items_update/delete`), `trip_assignment_history` is `SIU` with a delete trigger. Mismatch for a table that exists: F1 (DELETE missing). Column-level `dms_readonly` grants expose no secret, contact, path or payload column. |
| Token abilities on new routes | Every office route sits inside `abilities:web` (`RequireTokenAbility`, refuses `*`), behind `auth:sanctum` and `EnforcePasswordChange`. T-063 trip routes, T-064 vehicle and document routes, T-055 location routes and the admin routes are all inside the group. The T-050 matrix passes (294 tests). F8 is a hardening note. |
| Token lifetime and idle | `TokenValidity` requires `expires_at`, an active owner, and an idle limit that is read from the owner's current roles on each request (30 minutes for `super_admin` and `manager`, 60 for others, 600 total lifetime). Tokens are deleted on deactivation, credential change, role change and cutover. No gap found. |
| Audit of new mutations | Vehicle create, update, status, downtime create and clear, expiry edit, document attach and remove; trip assign and cancel; location create, update, migration; cargo rule update; ERP request create and update all call `AuditLogger::record` in the same transaction. Gap: logout only (F10). Crew audit payloads exclude KTP and SIM (`pii_changed` flag only). |
| PII in logs | The only `Log::` calls log exception class, system name and document key (ERP, cutover). No password, token, hash or contact data. The exposure is the default exception report (F3). |
| CHECK and append-only on new tables | `vehicle_blocks` has type, origin, `ends_at > starts_at` and clear-needs-note CHECKs; `vehicles` has year, odometer and contract-order CHECKs; ERP tables have trigger, status, count CHECKs and append-only triggers. Matches the T-040 QA list. |
| Four-eyes and cutover | No bypass found in code. Self sign-off refused, the signed list is hash-bound, the cutover is atomic and serialised, and rollback is limited to what the cutover did (T-054 re-verification, confirmed against the code). Setup mode closure is a one-row table, not an audit row. |

## 6. Release conditions

| # | Condition | When | Task |
|---|---|---|---|
| RC-1 | F1: grant `D` on `vehicle_attachments`, update the matrix and add a PG test that removes a document as `dms_app`. | Before Sprint 3 closes | T-064 follow-up |
| RC-2 | F2: a CI step that exercises the mutating routes as `dms_app` (or per-table DML replay). Without it RC-1 can recur. At minimum record it as an accepted risk with an owner. | Before Sprint 3 closes | T-060 / T-050 |
| RC-3 | F3: production environment settings written into `deploy/README.md` and the cutover runbook, plus a boot or post-check refusal for `APP_DEBUG=true` in production. | Before Sprint 3 closes | T-062 |
| RC-4 | F6: `DMS_SEED_DEMO` flag and the demo-account post-check in every non-development environment. | Before go-live | identity / T-062 |
| RC-5 | F4 and F5: unlock path (or runbook entry) and oversight notification for the per-account counter. | Before go-live | identity, T-084 |
| RC-6 | F11: the owner decision on the typed-password residual is part of the release record. | Before go-live | PM |

F7, F8, F9, F10 may be tracked as follow-ups with the owner shown.

## 7. Independence

The independent-auditor reviews this review (sampling), as the backlog requires. Suggested sample: re-run the F1 probe, F3 (read `.env.example`, `ErrorRenderer`, `deploy/README.md`) and the section 5 token and audit rows.
