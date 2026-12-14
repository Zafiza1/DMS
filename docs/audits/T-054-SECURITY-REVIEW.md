# T-054 Security and QA Review: role cutover command (migration 020)

- Reviewer: security-engineer (independent; did not build T-054)
- Branch: `feat/T-054-role-cutover`, based on origin/main b0e0e1c; commits ac9da5d, c625b2b, 98fccb6, 658c14e (graphify commit 385a4b6 ignored)
- Trace: CR-0001 3b; SECURITY-PLAN SR-66, SR-67, T-70..T-72, ST-70..73; DATABASE-SCHEMA 13, 13.3; `deploy/db/README.md`; T-045 F3/F10, T-049 F6/F8 (`docs/audits/`); backlog row T-054
- Date: 2026-12-14

## Verdict: PASS WITH CONDITIONS

The design is sound and I could not break the main controls. Atomicity holds on PostgreSQL (failure injected at each of
steps 1..7 and mid-rollback leaves every table unchanged, including snapshots and audit rows). The sign-off checks
cannot be bypassed: `--force` only skips the confirmation prompt. No token survives (cutover deletes them, the
post-check refuses a commit if one exists). The rollback removes every grant a post-cutover user holds. Two runs, or a
run during a rollback, are serialised by a transaction-level advisory lock plus a row lock on the batch.

Conditions before merge: F1 (a test that proves the seeder step; I removed it and nothing failed) and F2 (the signed
Super Admin list is not bound to the sign-off). F3..F8 are Low and may be fixed in this PR or tracked. Not a blocker for
T-054 but a blocker for T-062: nothing creates the batch and records the two sign-offs (see "Open questions").

## Findings

| Id | Severity | Where | Issue and failure scenario | Required fix |
|---|---|---|---|---|
| F1 | Medium (test gap, real control) | `RoleCutover.php:93` (step 5 `RbacSeeder`), `RoleCutover::postChecks()` | Mutant M5 (seeder call removed) survives all 23 SQLite tests. If the seeder step is ever dropped or fails silently, the cutover commits with `super_admin`, `supervisor`, `dist_admin`, `helper` holding no permissions: after go-live nobody can administer anything, and the only way back is the rollback. T-049 F6 says the seeder must run inside the cutover, and no test asserts it. | Add a test that, after the cutover, `super_admin`, `manager`, `supervisor` and `driver` hold their `PermissionCatalogue::matrix()` rows (and `dist_admin` holds no `admin:*`). Add a post-check "each new role holds at least one permission" (cheap, fails the transaction). |
| F2 | Medium | `RoleCutover::preconditions()`, `RoleCutoverCommand` (`--super-admins`) | The sign-off is of "the user list" (CR 3b step 1, ST-70), but the batch row holds only the two signer ids. The list that decides who becomes `super_admin` is typed by the operator at run time and is not stored with, or checked against, what the Manager and Super Admin signed. An operator can add any other active `admin`/`super_admin` user (checked) but cannot be caught by the system. The audit row stores `super_admin_user_ids`, so it is detectable afterwards, not prevented. Escalation is bounded: the user must hold `admin` or `super_admin` today. | Accept as a documented control with a runbook step (T-062): the signed list is printed with its SHA-256 (sorted lowercase emails) at sign-off; the cutover command takes `--list-sha256=` (or the audit row stores the hash) and refuses on mismatch. If no schema change is wanted now, at least store the hash in `migration.role_cutover` audit and require it in the runbook. Product owner to accept or reject. |
| F3 | Low (test gap) | `RoleCutoverRollback.php:60,88,107-115` | Mutants M10 (skip step a, grant removal) and M11 (skip the deletion of roles of post-cutover users in step f) each survive alone; they are redundant with each other for `dist_admin`, and the only post-cutover grant in the tests is `dist_admin`. M12 (skip token deletion in step d) survives: no test holds a token at rollback time. A post-cutover user who got `manager` or `driver` is not covered by step (a) and is only covered by (f), untested. The two mutants together are killed, so the control exists. | Add: a post-cutover user with `manager`; a token created for a snapshot user between cutover and rollback must not survive; a pre-existing `dist_admin`/`supervisor`/`helper` holder before the cutover keeps and, after rollback, regains exactly that row. |
| F4 | Low | `RoleCutover::audit()` / `preconditions()` `executor` | `actor_user_id` of all cutover audit rows is `batch.taken_by ?? signed_off_by_super_admin`, i.e. a person who may not be the one who ran the command, while the rollback writes `actor_user_id = null`. The real operator is only in the JSON (`operator` from `SUDO_USER`/`USER`, plus `host`, `db_user`). That is a false attribution in an append-only log. Using `taken_by` as `granted_by` is acceptable (a named, non-self person is needed for the SOD trigger) but the audit actor should say who executed. | Use `actor_user_id = null` for both with `operator`, `host`, `db_user` in `after` (as the rollback does), and keep `taken_by` in `after`. Document that `granted_by` is the batch owner, not the shell user. |
| F5 | Low | `RoleCutover::preconditions()` | T-71 asks that demo accounts never reach production. The cutover does not refuse a signed or active user with a `@dms.local` email (or any `RbacSeeder` demo account) when `app()->environment('production')`. A demo admin on the signed list becomes `super_admin` with a known password. The seeder guard and a credential sweep are separate controls, but the cutover is the last gate. | In production refuse when any active user (or at least any signed user) matches `*@dms.local`, or print them as a hard warning in the report. Also a runbook credential sweep (T-062). |
| F6 | Low | `RoleCutoverRollback.php` step b | The rollback restores `is_active` and roles from the snapshot. A user who was legitimately deactivated after the cutover (leaver) is not distinguished from one the cutover deactivated, and a leaver in the snapshot is reactivated with the old roles, possibly `admin`. Restored `user_role` rows lose `granted_by`, `granted_at`, `role_change_request_id`. | The report must list users whose `is_active` changes in step (b) so the operator can re-deactivate them; runbook says to review that list before `php artisan up`. Optional: snapshot `granted_by`/`granted_at`. Deviation 5 (channel reset to `web` on retired roles) is correct for restoring the old model. |
| F7 | Low | `RoleCutoverCommand::handle()`, owner-run | `roles`, `role_permission` and `permissions` are `SELECT` only for `dms_app` in `deploy/db/grants.sql`. Run as `dms_app` the cutover fails with 42501 at step 3 or 5 and rolls back cleanly (no partial state), but with a late, noisy message. No test proves this. The generic catch prints `get_class($e).': '.$e->getMessage()` and calls `report($e)`: a `QueryException` message contains the SQL with bound values (user and role ids, no emails). | On PostgreSQL check `current_user` / `pg_has_role` or `has_table_privilege('role_permission','DELETE')` first and refuse with "run as the owner" before the transaction. Print only the exception class and a short message; keep the full text in the log. Add a PG test that runs it on the `pgsql_app` connection and shows nothing changed. |
| F8 | Info / Low | `RoleCutover::run()` maintenance check; `postChecks()` | The maintenance check is made once at start. `php artisan up` or a `--secret` bypass during the run is not detected; a token created concurrently is caught by the post-check (read committed, committed rows only), a session is not. `password_reset_tokens` are not deleted, so a reset link issued before the cutover survives it (the user's role is not widened by it). | Optional: post-check `sessions` is empty, delete `password_reset_tokens` in step 2, and recheck maintenance mode just before step 7. Runbook: do not use `--secret`. |

## What I verified as sound (with evidence)

| Check | Result |
|---|---|
| Atomicity on PG | `RoleCutoverPgTest::{failure_at_step_5_rolls_everything_back, failure_at_every_step_changes_nothing, failure_mid_rollback_changes_nothing_pg}` run on real PostgreSQL 17; the `state()` helper compares user_role, is_active, role_permission, roles, tokens, sessions, batch row, all three snapshot tables and the audit count. A clean run succeeds after each failed one. |
| Concurrency | `pg_advisory_xact_lock(hashtext('dms:role-cutover'))` in both cutover and rollback, then `SELECT ... FOR UPDATE` on the batch; the batch is read after the lock, so a second run sees `applied` and is refused, a run after a rollback sees `rolled_back`. Step 7 is `UPDATE ... WHERE status='taken'` and throws if 0 rows. SQLite has one writer. No concurrent PG test exists (not required by the row; T-060 should add one). |
| `--force` | Only skips `confirm()`. It is recorded as `forced` in the audit. It does not touch a precondition, the maintenance check, a sign-off check or a post-check. |
| Sign-offs | batch exists and is `taken`; both sign-offs and `signed_off_at` set; two different people; Manager signer is an active Manager; Super Admin signer is active and on the signed list; every signed user exists, is active and holds `admin` or `super_admin` today; at least two active Managers and two Super Admins. Mutants M6 and M7 are killed. |
| Tokens | Step 2 deletes all `personal_access_tokens` and sessions; post-check refuses the commit if one exists (ST-71). Mutants M1 and M2 killed. A token for a user who is later inactive is also refused by `TokenValidity`. |
| Mapping | `RoleMapping` matches CR 3b: `admin` becomes `super_admin` only on the signed list, planner and fleet to one `supervisor`, manager and driver unchanged, requester, approver, warehouse, auditor removed, `dist_admin` never assigned, roleless users deactivated. `admin` retains no permission (post-check, seeder `sync([])`). Mutant M8 (admin to super_admin without the list) killed. |
| Self-grant and SOD triggers | `granted_by` is the first of `taken_by`, Super Admin signer, Manager signer that is not the grantee, so `dms_guard_user_role` never sees `granted_by = user_id`; the retired-role guard allows the snapshot restore and the rollback sets the batch `rolled_back` before clearing `retired_at` (the `dms_guard_roles` exception). The roles trigger lets `retired_at` clear while ANY batch is `rolled_back`; that is the T-046 design, owner-only, noted not a T-054 defect. |
| Rollback privilege | Step (b) deletes every `user_role` row of every snapshot user and re-inserts only the snapshot; step (a) removes all `super_admin`/`dist_admin`/`supervisor`/`helper` rows; step (f) removes all roles and tokens of users created after the cutover and deactivates them (listed, never deleted). `role_permission` is rewritten from the snapshot, so the new roles hold nothing after a rollback. Pending role changes are cancelled. Stricter than CR 3b step 3. |
| Seeder and snapshot order | The snapshot (step 1) is written before `RbacSeeder` (step 5); the seeder keeps permissions still referenced by a snapshot (FK RESTRICT). Deviation 3 is correct and fixes T-049 F6. Deviation 2 (snapshot all roles' permissions, not only the retired) is required because the seeder also rewrites `manager` and `driver`. |
| PII | Audit rows hold user ids, role codes, counts, batch label. No email, no name. `operator` is an OS account name, `reason` is operator text (max 500, no control characters). The console report prints names and emails by design for the sign-off; it must not be tee'd into a shared log (runbook). The refusal messages echo an email the operator typed. |
| Allow-list change | `RbacCatalogueTest::test_no_policy_references_retired_role` now also allows exactly three named files (`RoleCutover.php`, `RoleCutoverRollback.php`, `RoleMapping.php`) next to the two that were there. Narrow: the check is still a directory scan of `app/` and `database/seeders/`, and any other file that names a retired role still fails it. |
| Deviation 1 (020 is a command) | Matches the backlog line 47 ("Migration 020 is a command, not a `migrate` file") and `deploy/db/README.md` (owner-run). |
| Deviation 4 (`--super-admins`) | Acceptable only with F2 resolved or accepted. |

## Evidence

| Command | Result |
|---|---|
| `PG_TEST_DATABASE=dms_t054_pgtest bash ci/pg.sh` | exit 0, 519 s. Negative control failed as required. `pgsql` group on PG 17: 197 tests, 197 passed, 1948 assertions, 0 skipped. Full suite on PG: 1067 tests, 1059 passed, 8 skipped by design (SQLite-only), 2 incomplete, 0 failed, 11347 assertions, 421 s. |
| `cd backend && php -d memory_limit=2G vendor/bin/phpunit` (SQLite) | exit 0, 223 s. 1067 tests, 870 passed, 197 skipped (the `pgsql` group), 2 incomplete, 0 failed, 9447 assertions. |
| `vendor/bin/pint --test` | passed. |
| Tree | `git status` clean before and after every mutant; each mutant restored byte for byte. |

## QA: mutation results

Mutants applied to the production file, run against `RoleCutoverTest` (15 tests) and `RoleCutoverRollbackTest` (8 tests) on SQLite, each reverted. All 8 rollback tests passed on the unmutated tree.

| Mutant | Result | Killed by |
|---|---|---|
| M1 skip token delete (step 2) | killed | `tokens_revoked`; rollback tests |
| M2 drop `postChecks()` | killed | failure-injection state comparison |
| M3 remove maintenance check (cutover) | killed | `refuses_outside_maintenance_mode` |
| M4 skip snapshot (step 1) | killed | snapshot assertions |
| M5 skip `RbacSeeder` (step 5) | SURVIVED | nothing (F1) |
| M6 drop Super Admin signer on-list check | killed | `refuses_when_super_admin_signoff_is_not_on_the_signed_list` |
| M7 allow one person for both sign-offs | killed | `refuses_when_both_signoffs_are_the_same_person` |
| M8 admin to super_admin regardless of the list | killed | `maps_users_per_table` |
| M9 skip step 6 deactivation | killed | `deactivates_roleless_users` |
| M10 rollback: skip (a) grant removal | survived alone (redundant with (f)); M10 + M11 together killed (`dist_admin_granted_after_cutover_has_no_rights`) | F3 |
| M11 rollback: skip role removal in (f) | survived alone (redundant with (a)) | F3 |
| M12 rollback: skip token delete (d) | SURVIVED | nothing (F3) |
| M13 rollback: remove maintenance check | killed | `refuses_unless_the_batch_is_applied_or_outside_maintenance` |
| M14 rollback: skip permission restore | killed | `restores_snapshot` |
| M15 cutover: skip the strip of retired-role permissions | survived: equivalent mutant, the seeder `sync([])` for every non-active role and the `admin` post-check cover it | none needed |
| M16 rollback: skip cancelling pending role changes | killed | `pending_role_changes_are_cancelled` |

16 mutants: 11 killed outright, 1 pair killed together, 4 survived alone (M5, M12 real; M10, M11 redundant by design; M15 equivalent).
Not covered by any test: a user with pre-existing `dist_admin`, `supervisor` or `helper`; a concurrent run; a run on the `dms_app` connection.

## Open questions

I received the builder's deviations 1..5 and open question 5 (pre-existing `dist_admin`/`supervisor`/`helper`) and the missing batch command. My view on each:

1. **No command creates the batch and records the two sign-offs.** Does not block T-054: the backlog row covers the cutover and the rollback only, and its preconditions are tested against batches built by the test scenario. It blocks T-062 (dry run) and go-live. Required: a follow-up task before T-062 starts, an owner-run command or runbook procedure that inserts the `role_migration_batches` row (`taken`), records `signed_off_by_manager` and `signed_off_by_super_admin` as two distinct active users in one UPDATE with `signed_off_at` (the CHECK), prints the signed list and its hash (F2). Record it in the T-062 row and the runbook. A bare SQL snippet is not enough because `role_migration_batches` is `SIU` for `dms_app` and the sign-offs would then be writable by the application.
2. **Pre-existing `dist_admin`, `supervisor`, `helper` holders (open question 5).** Safe by reading and by the PG trigger logic: the cutover keeps them (`Role::ACTIVE` pass-through), the snapshot holds them, the rollback deletes and restores them. No row is lost. This is untested; add the test in F3. On a production database there are none (the roles are new), so this is a dev-data case only.
3. Deviations 1 to 5: accepted (see the table above); 4 conditional on F2, 5 correct.

## Backlog

Verdict is not APPROVE with zero open findings, so the T-054 row in `docs/plans/SPRINT-BACKLOG-S3.md` is **not** marked done.
