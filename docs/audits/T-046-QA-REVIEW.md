# T-046 QA review: migration 021, roles.sql, grants.sql, CI as dms_owner

Reviewer: qa-engineer (independent of the builder). Branch `feat/T-046-db-hardening`, HEAD f1a480e (`git diff origin/main...HEAD`). Review only: no source changed. Every mutant was reverted by restoring the original bytes; `git status` was clean after each batch and before this commit, and the only file added is this one. The security review (`docs/audits/T-046-SECURITY-REVIEW.md`, PASS incl. N1) was not repeated.

## Verdict: APPROVE WITH CHANGES

I found no product defect. Migration 021, both SQL scripts and the CI change do what SPRINT-BACKLOG-S3 T-046 asks, on both engines, and the acceptance tests it names exist and prove behaviour. Of 32 mutants, 28 were killed. The four survivors and one probe show that the **PostgreSQL TRUNCATE tests are vacuous for 5 of 21 tables** and that the **owner retention path is proven on `audit_logs` only**. Those two gaps (F1, F2) should be closed before merge because T-085 (retention jobs) builds on the retention path. Everything else is Low or Info.

## Evidence

| Check | Result |
|---|---|
| SQLite full suite `php -d memory_limit=2G vendor/bin/phpunit` (backend) | 960 tests, 812 passed, 148 skipped (PG-only), 2 incomplete (known placeholders), 7902 assertions, 0 failed |
| `PG_TEST_DATABASE=dms_t046_pgtest bash ci/pg.sh`, run 1 | negative control failed as required; `pgsql` group 148/148 (1746 assertions); full suite on PostgreSQL 17 960 tests, 952 passed, 8 skipped (SQLite-only), 2 incomplete, 9600 assertions, 0 failed |
| `ci/pg.sh`, run 2 (determinism) | identical: 148/148, 1746 assertions; 960 / 952 / 8 / 2, 9600 assertions |
| `vendor/bin/pint --test` (whole backend) | passed |
| Line endings | no CR in any file of the diff (checked in the committed blobs); `git diff --check origin/main...HEAD` clean |
| Migration 021 on SQLite with the real migrator (temp file DB) | `migrate`, `migrate:rollback --step=2` (021 and 022), `migrate`, `migrate:reset`, `migrate`, `db:seed`: all DONE |
| Migration 021 on PostgreSQL 17 with the real migrator as `dms_owner` (scratch DB, dropped afterwards) | same sequence: all DONE; 64 `dms_%` triggers after the last migrate (43 row triggers as on SQLite + 21 TRUNCATE) |
| CI first step emulated (`migrate`, `migrate:reset`, `migrate`, `db:seed` with no `roles.sql`/`grants.sql` applied, as the `backend-pgsql` job does before `pg.sh`) | passes (run as `dms_owner`, not as a superuser: the service user `dms` was not available locally; the triggers behave the same for an owner) |
| Commits | 11 commits, all conventional (`feat(db)`, `fix(db)`, `test(db)`, `docs(...)`, `chore(graphify)`), each ends with the Co-Authored-By line |

Acceptance criteria (backlog T-046 row and notes):

| Criterion | Status |
|---|---|
| Append-only tables: UPDATE/DELETE refused on both engines, TRUNCATE on PostgreSQL (`AppendOnlyTriggerTest::{update_denied, delete_denied}`, `Pg\AppendOnlyTriggerPgTest::truncate_denied_pg`, report says SQLite has no TRUNCATE) | met, except that the TRUNCATE test is vacuous for some tables (F1) |
| `ImmutableColumnsTest` for role_change_requests, field_event_reviews, field_assist_sessions, field_uploads, role_migration_batches (+ field_devices, trip_assignment_history, checklist_item_changes, roles, user_role, trips) | met, all killed by mutation |
| `DbGrantsTest::{app_role_cannot_modify_append_only, app_role_cannot_alter, app_role_not_owner, owner_retention_delete_past_horizon_only}` | all four exist and pass; retention test covers `audit_logs` only (F2) |
| `AttributionFkTest`, `erp_sync_cursors.owner_run_id` SET NULL, `::down_restores` | met (`test_the_021_decisions`, `test_down_restores` check all 11 FK changes) |
| `roles.sql`/`grants.sql` applied in CI and documented | met with a wording deviation: `roles.sql` before the migrations, `grants.sql` after them (needs the tables). DATABASE-SCHEMA 18.1a says so; the backlog bullet does not (F6) |
| T-038 F6 (`dms_app` DELETE on `personal_access_tokens`/`sessions`, INSERT on `audit_logs`) | met, asserted in `test_least_privilege_decisions` |
| PO decision 2026-12-14: `dms_readonly` allowlist without PII, pinned by fixture | met, killed by mutation (G1) |

## Mutation results

Run with a small harness that replaces one string, runs the suite subset, and restores the file bytes. SQLite subset: `AppendOnlyTriggerTest|ImmutableColumnsTest|AttributionFkTest|*SchemaTest|RbacCatalogue` (229 tests). PostgreSQL: `ci/pg.sh` with `PG_FULL_SUITE=0` (negative control + `pgsql` group) plus the same non-PG test classes against PostgreSQL.

| # | Mutant | Engine | Result |
|---|---|---|---|
| M1 | `trip_check_ins` removed from APPEND_ONLY | SQLite | killed (update_denied, delete_denied) |
| M13 | `user_status_snapshots` removed from APPEND_ONLY | SQLite | killed (2) |
| M14 | `field_uploads` removed from GUARDED | SQLite | killed |
| M2 | `field_event_reviews.review_outcome` made free | SQLite | killed |
| M3 | `role_migration_batches.taken_at` made free | SQLite | killed |
| M4 | `audit_logs.actor_user_id` FK back to CASCADE | SQLite | killed (4) |
| M5 | `trip_assignment_history.trip_id` back to CASCADE | SQLite | killed |
| M16 | `erp_sync_run_items.run_id` back to CASCADE | SQLite | killed |
| M17 | FK `trip_checklists.field_event_id` not created | SQLite | killed (3) |
| M6 | SQLite "once" rule always mutable | SQLite | killed (6) |
| M7 | SQLite DELETE trigger of guarded tables never fires | SQLite | killed (9) |
| M8 | SQLite "falling" rule (needs_review) allows any change | SQLite | killed |
| M9 | SQLite "forward" rule (status) allows any change | SQLite | killed (2) |
| M10 | `roles` DELETE trigger never fires | SQLite | killed (2) |
| M11 | self-grant check removed from `user_role` insert trigger | SQLite | killed |
| M12 | `trips` delete guard never fires | SQLite | killed |
| M15 | `roles.retired_at` rule removed | SQLite | killed |
| P2 | TRUNCATE triggers of the 12 append-only tables removed | PostgreSQL | killed (12 in `test_truncate_denied_pg`) |
| P3 | plpgsql column guard: "once" columns always mutable | PostgreSQL | killed |
| P4 | retention: future horizon accepted | PostgreSQL | killed (`owner_retention_delete_past_horizon_only`) |
| P5 | retention: row age ignored | PostgreSQL | killed (same test) |
| P6 | `audit_logs.actor_user_id` FK back to CASCADE | PostgreSQL | killed (`AttributionFkTest`) |
| P7 | `trips` delete trigger removed | PostgreSQL | killed |
| P11 | `session_user = owner` check removed from `dms_guard_delete` | PostgreSQL | killed (6) |
| G1 | `users.email` added to the `dms_readonly` allowlist | PostgreSQL | killed (`test_readonly_readable_columns_are_exactly_the_pinned_allowlist`) |
| G2 | `dms_app` UPDATE on `audit_logs` | PostgreSQL | killed (`test_app_role_cannot_modify_append_only`) |
| G3 | `dms_app` SELECT on `data_migration_log` | PostgreSQL | killed (`test_least_privilege_decisions`) |
| G4 | `dms_app` DELETE on `users` | PostgreSQL | killed (`test_least_privilege_decisions`) |
| **P1** | **TRUNCATE trigger of `roles` removed** | PostgreSQL | **SURVIVED** (148/148 passed) |
| **P8** | **`roles` retention column changed from `!` (never) to `created_at`** | PostgreSQL | **SURVIVED** |
| **P9** | **`trip_checklist_results` retention changed from `''` (children) to `!`** | PostgreSQL | **SURVIVED** |
| **P10** | **`field_uploads` retention column replaced by a non-existent column** | PostgreSQL | **SURVIVED** |

Probe for F1 (not a mutant of the code): on a migrated database, drop the TRUNCATE trigger of one table inside a transaction, run the test's exact statement `TRUNCATE <table> CASCADE`, roll back. For 16 of 21 tables the statement then succeeds (the test would detect the removal). For `field_events`, `trip_checklists`, `field_assist_sessions`, `role_migration_batches` and `roles` it is still refused with `DM001`, because the CASCADE reaches another protected table that has its own TRUNCATE trigger. Their own trigger is therefore never proven.

## Findings

| Id | Sev | File:line | Issue | Fix |
|---|---|---|---|---|
| F1 | Medium | `backend/tests/Feature/Pg/AppendOnlyTriggerPgTest.php:30-33` | `test_truncate_denied_pg` runs `TRUNCATE {table} CASCADE`. For the five tables that other protected tables reference (`field_events`, `trip_checklists`, `field_assist_sessions`, `role_migration_batches`, `roles`) the CASCADE hits a different table's TRUNCATE trigger, so the test passes without the table's own trigger (mutant P1 survived; the probe above shows all five). The acceptance text says "TRUNCATE fails by trigger per table". | Add a catalog assertion per table: a statement-level BEFORE TRUNCATE trigger of `dms_deny_truncate` exists (`pg_trigger`, `tgtype & 32 = 32`, `tgfoid` = `dms_deny_truncate`). Keep the behavioural test for the 16 unreferenced tables. |
| F2 | Medium | `backend/tests/Feature/Pg/DbGrantsTest.php:308-336` | The owner retention path is exercised on `audit_logs` only. Untested: a `''` child table (`trip_checklist_results`, deleted with its parent), the `!` tables (3 snapshot tables, `roles`, `checklist_item_changes`) staying undeletable even for the owner with a valid horizon, and the retention column of each guarded table (`received_at`, `created_at`, `assigned_at`, `taken_at`, ...). Mutants P8, P9, P10 survived: a wrong column name makes retention silently impossible, a wrong `!` makes `roles` deletable by the owner. T-085 (retention jobs) depends on exactly this. | Add a data-provider test over every table with a DELETE trigger: as `dms_owner` with `dms.retention_horizon = now() - 100 days`, a row 200 days old is deleted and a fresh row stays; for `!` tables the old row stays; for `''` tables the child goes when its parent is deleted. Optionally make `up()` assert that each retention column exists in the table. |
| F3 | Low | `backend/tests/Support/ProtectedRows.php:22-27`, `Pg/AppendOnlyTriggerPgTest.php:21-24`, `AttributionFkTest.php:103,111` | The list of protected tables is hard-coded in the tests; nothing ties it to the migration. A table added to `APPEND_ONLY`/`GUARDED` (T-053 must add two) with no test goes unnoticed, and `assertGreaterThan(30, ...)` on the trigger count lets up to 13 triggers vanish unnoticed (43 SQLite, 64 PostgreSQL). | Assert exact counts (43 / 64), or derive the expected table set from the catalog (`dms_%_update`) and compare it with the test lists. |
| F4 | Low | `docs/database/DATABASE-SCHEMA.md` 18.1a (intro line) | "TRUNCATE is refused on every table below" but the table also lists `user_role` and `trips`, which have no TRUNCATE trigger (migration lines 182-186; only `dms_app` lacks the privilege). | Reword ("every table except `user_role` and `trips`, which rely on the missing TRUNCATE grant") or add triggers. |
| F5 | Low | `docs/database/DATABASE-SCHEMA.md` 18.1a, "Grants" paragraph | "SELECT+INSERT only on the 12 append-only tables and the 3 snapshot tables": the 12 already include the 3 snapshot tables (`grants.sql` lines 30-32 list 12 entries). | "the 12 append-only tables (incl. the 3 snapshot tables)". |
| F6 | Low | `docs/plans/SPRINT-BACKLOG-S3.md:184` | The acceptance bullet still says `roles.sql` and `grants.sql` are "applied in CI before the migrations run"; `grants.sql` runs after (it needs the tables, and DB 18.1a says so). Row status is correct for now ("built, independent review pending"). | Change the bullet to "roles.sql before, grants.sql after the migrations". On merge set the row to done and add the Sprint log row (the log has no T-046 entry yet), as the PM did for T-043. |
| F7 | Low | `docs/audits/T-046-SECURITY-REVIEW.md:128-135` (merge checklist for T-053) | Complete in intent and mostly actionable, but: (a) item 1 offers `pending_credentials=SIUD`; T-053 migration 026 states the table needs SELECT, INSERT, DELETE and no UPDATE (password hashes), so the entry should be `SID` (the parser accepts `S?I?U?D?`); (b) item 5 says to expect a textual conflict in `grants.sql`: `git merge-tree` shows conflicts only in `graphify-out/*`, because `grants.sql` does not exist on the T-053 branch, so the failure is semantic (`grants.sql` aborts on tables without an entry, `DbGrantsTest` fails) and nothing flags it at merge time; (c) item 2 does not say that 021's `APPEND_ONLY`/`sqliteTrigger()` are private to that migration, so the new migration (sorting after 023..026, i.e. 027) must carry its own SQLite triggers and reuse the PG functions, nor that `ProtectedRows::appendOnlyTables()`, `AppendOnlyTriggerPgTest::guardedProvider()` and the `AttributionFkTest` expectations need the new tables; (d) `setup_mode_closures` has two FKs to `users` (RESTRICT, correct) and `pending_credentials.role_change_request_id` is RESTRICT to `role_change_requests`, which has a DELETE trigger: the consumption DELETE must precede any retention delete of the request. | Amend the checklist with (a) to (d). I did not run a trial merge with a test run; only the textual merge was checked. |
| F8 | Low | `ErpSchemaTest:190,333`, `FleetDetailSchemaTest:191`, `FieldTablesSchemaTest:300`, `ReadinessSchemaTest:189`, `Pg\ErpSchemaPgTest:192`, `Pg\FieldTablesPgTest:248`, `Pg\ReadinessSchemaPgTest:156` | These tests call `suspendHardening()` (021 `down()`) and then assert the OLD FK actions (cascade / set null) of 016..018b. They are valid as regression tests of those migrations' own `up()`, but their names describe behaviour that no longer exists in the deployed schema (the final state is covered by `AttributionFkTest`). A reader could take them for the current contract. | Add to each docblock/comment that the assertion is about the migration in isolation and that the final FK actions are in `AttributionFkTest`. No coverage is lost. |
| F9 | Info | `backend/tests/Support/LegacyGrants.php` | `unretire()` creates a `rolled_back` batch to satisfy 021's exception for clearing `roles.retired_at`. Shows that the rule is "any rolled_back batch exists", not "the batch of this cutover"; the security review accepted the exception. | None for T-046; keep in mind for T-053. |
| F10 | Info | `.github/workflows/ci.yml` | The change is correct: `DB_USERNAME`/`DB_PASSWORD` removed from the `pg.sh` step (pg.sh exports `dms_owner`), job-level `dms` still serves the migrate/reset/seed step before it. On a fresh runner no role exists, so the `foreign` guard returns nothing, the owner is created before `CREATE DATABASE`, `roles.sql` creates the other two and passwords are set afterwards; `psql` ships with ubuntu-latest. Not run on GitHub. The job keeps `timeout-minutes: 15`; the full PostgreSQL suite took about 6 minutes here (plus about 1 minute of setup), so the headroom depends on the runner speed. | Watch the first CI run; raise to 20 if it gets close. |
| F11 | Info | `graphify-out/**` | The branch carries regenerated graph files (large diff); they will conflict with T-053's graphify files at merge (the only textual conflicts). | Resolve by regenerating after the merge. |

Adapted existing tests (15 files: the schema tests of 016 to 019, their `Pg` counterparts, auth, RBAC and fleet tests): the adaptations do not weaken them. `suspendHardening()` appears only in tests that exercise an earlier migration as written (`down()` guards that empty tables with raw DELETEs, FK actions of the migration, up/down/up round trips); no behaviour test of the hardened schema uses it. The assertion edits are all in the direction of the new contract: crew/user deletion now refused (`test_a_user_linked_to_crew_cannot_be_deleted`), a user with a grant can no longer be deleted, deletion of a change request is refused by the trigger message instead of an FK message (same outcome, different guard), and `LegacyGrants` only records the snapshot row the real cutover would have written before attaching a retired role.

## Open risks
- F1 and F2 mean TRUNCATE protection of five tables and retention correctness are asserted by reasoning, not by test, until fixed.
- The SQLite triggers are proven only for UPDATE and DELETE; TRUNCATE and the owner retention path exist on PostgreSQL only (stated in the tests and the docs).
- GitHub Actions was not run; the fresh-runner analysis in F10 is by reading `ci/pg.sh`, `roles.sql` and `ci.yml` and by running the same steps locally.
- `dms_t046_pgtest` is left on the local cluster (the caller's DB name); the scratch database used for the CI-step emulation was dropped. No roles were touched.

## Handoff: qa-engineer -> database-engineer / project-manager
- Goal: independent QA of T-046 (migration 021, roles.sql, grants.sql, CI as dms_owner).
- Artifacts: `docs/audits/T-046-QA-REVIEW.md`.
- Done: both suites run (SQLite 960, PostgreSQL group 148 + full 960, twice), 32 mutants, pint, LF, up/down/up on both engines, docs and merge checklist checked.
- Open questions: none for the product owner.
- Next step expected: database-engineer closes F1 and F2 (tests only) and fixes the doc wording (F4-F7); then the PM marks T-046 done and logs it. T-053 merge follows the amended checklist (F7).
- Constraints / deadlines: F1/F2 before merge because T-085 builds on the retention path.

## Re-verification 2026-12-14

Commits checked: cdbfb83 (tests F1, F2, F3, F8), 278aa5a (docs F4-F7), 9a7d4a8 (graphify). Review only; mutants reverted (worktree clean).

### Verdict: APPROVE

F1, F2, F3, F4, F5, F6, F7 and F8 are closed. No new finding.

### Evidence
| Check | Result |
|---|---|
| `vendor/bin/pint --test` (whole backend) | passed |
| SQLite full suite | 1004 tests, 813 passed, 191 skipped (PG-only), 2 incomplete, 0 failed, 7904 assertions |
| `PG_TEST_DATABASE=dms_t046_pgtest bash ci/pg.sh` | negative control failed as required; `pgsql` group 191/191 (1901 assertions), 0 skipped; full suite on PostgreSQL 17: 1004 tests, 996 passed, 8 skipped (SQLite-only), 2 incomplete, 0 failed, 9757 assertions |

### Mutants re-run
| Mutant | Killed by |
|---|---|
| P1 `roles` TRUNCATE trigger removed | `AppendOnlyTriggerPgTest::test_every_protected_table_has_its_own_truncate_trigger` (roles) and `test_the_truncate_trigger_tables_are_exactly_the_protected_lists`. Catalog-based by design: a behavioural `TRUNCATE ... CASCADE` cannot isolate the table's own trigger because the cascade hits another protected table (F1 probe), so the catalog check is the right proof. The refusal behaviour of the shared function stays covered by the behavioural test for the unreferenced tables. |
| P8 `roles` retention `!` changed to `created_at` | behavioural: `RetentionPathPgTest::test_owner_retention_delete_follows_the_rule_of_the_table` (roles: the owner deleted a row that must be undeletable), plus the catalog test |
| P9 `trip_checklist_results` `''` changed to `!` | behavioural: `RetentionPathPgTest::test_a_child_row_goes_with_its_parent`, plus the catalog test |
| P10 `field_uploads` retention column replaced by a non-existent one | behavioural: `test_owner_retention_delete_follows_the_rule_of_the_table` (field_uploads), plus the catalog test |

### Review of the new tests
- `RetentionPathPgTest::RULES` is hand-written and matches the migration exactly: the 12 `APPEND_ONLY` entries and the 7 retention-bearing `GUARDED` tables with their columns, `checklist_item_changes` `!`, and `roles` `!` (20 tables; `field_devices` has no DELETE trigger and is correctly absent). A catalog test compares it with the live trigger arguments, so a drift in either direction fails.
- Preconditions: the fixture row's retention column is asserted older than 150 days before the horizon cases, so a fixture accident cannot produce a false pass; each rule is exercised with no horizon, a too-old horizon (row newer: refused), and a valid horizon (row goes); `!` tables are also tried with a 3650-day horizon.
- Cleanup: `DatabaseTransactions`; `set_config(..., true)` is transaction-local, so nothing leaks to other tests and no horizon survives the rollback. The suite ran green twice in a row in the full PostgreSQL run.
- F3: trigger counts are now exact (43 / 64) and the TRUNCATE table set is compared with the lists.

### Docs
- README "Merge checklist for T-053" matches my F7 points: (a) `pending_credentials=SID`, no UPDATE, consistent with T-053 migration 026 (SELECT, INSERT, DELETE; password hashes); `setup_mode_closures=SI` consistent with 023 (single-row, insert-only, two RESTRICT FKs to `users`); (b) the conflict is stated as semantic, with only `graphify-out/*` conflicting textually (confirmed earlier with `git merge-tree`); (c) migration 027 must carry its own SQLite triggers, test lists and exact counts to extend; (d) consumption DELETE before any retention delete of the request. It also covers `users.must_change_password` correctly by saying nothing is needed (closed by default for `dms_readonly`, covered by `users=SIU`).
- F4, F5, F6 wording fixed as requested.

### Remaining notes (not blocking)
- GitHub Actions still not run (F10); watch the first run for the 15-minute job timeout (the full PostgreSQL suite now takes about 6.2 minutes locally).
- After the merge with T-053, regenerate `graphify-out/*`.
