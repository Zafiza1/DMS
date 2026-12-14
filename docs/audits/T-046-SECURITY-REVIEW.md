# T-046 Security Review: database hardening (migration 021, roles, grants)

- Reviewer: security-engineer (independent; did not build T-046)
- Branch: `feat/T-046-db-hardening`, commits dbbaf34, 4daffc5, 114c9e1 (`git diff origin/main...HEAD`)
- Trace: SR-73, SEC-02; SECURITY-PLAN 8.2, 18.1, ST-07; DATABASE-SCHEMA 13 (021), 13.5, 18.1; T-038 review F6
- Date: 2026-12-14

## Verdict: PASS WITH CONDITIONS

The first line of defence (grants) is sound and the trigger/FK design matches the spec. The second line (triggers)
has a bypass that I reproduced (F1) and a latent one (F2). Neither is reachable with the grants as shipped, but the
spec defines the trigger as the defence for the case "a grant is wrong", so F1 and F2 must be fixed before merge. F3
(dms_readonly is a denylist) must be fixed or accepted by the product owner before merge. Everything else is low.

## Findings

| Id | Severity | Where | Issue | Fix |
|---|---|---|---|---|
| F1 | High (defence in depth) | `backend/database/migrations/2026_12_05_210000_021_harden_attribution_and_append_only.php:220` (also `deploy/db/roles.sql`) | `dms_guard_delete()` runs `SELECT ... FROM pg_class` with `SET search_path = pg_catalog`. Unlisted `pg_temp` is searched FIRST for relations, and every role has TEMP on the database. A role holding DELETE can create `pg_temp.pg_class`, insert a row `(oid of the table, relowner = itself)`, set `dms.retention_horizon`, and the owner check passes. Reproduced: with a widened grant (`GRANT DELETE ON audit_logs TO dms_app`, rolled back) `SET LOCAL ROLE dms_app` + shadow table + horizon gives `DELETE 1`; without the shadow table the trigger refuses (DM001). Not exploitable today only because dms_app has no DELETE on any table with `dms_guard_delete`. | Write `pg_catalog.pg_class` (qualify every catalog relation in all seven functions) and use `SET search_path = pg_catalog, pg_temp`. In `roles.sql`: `REVOKE TEMP ON DATABASE <db> FROM PUBLIC; GRANT TEMP ON DATABASE <db> TO dms_owner;` (app code uses no temp tables). Add a PG test that widens the grant inside a rolled-back owner/superuser transaction and proves the DELETE is still refused with the shadow table present. |
| F2 | Medium (latent) | same file, `dms_guard_delete()` lines 219-224 | The owner test is `current_user = relowner`. Inside an RI cascade `current_user` is the owner of the child table (probed: `current_user=dms_owner session_user=postgres` while the caller was dms_app). So a GUC set by dms_app plus a DELETE on any parent that cascades into a protected child satisfies the owner check, and the row-age check is then the only barrier (horizon can be set to now). Cascade edges into protected tables today: `request_approvals <- distribution_requests` and `trip_checklist_results <- trip_checklists`; dms_app has no DELETE on either parent, so no live path. Any future grant of DELETE on `distribution_requests` (or a new CASCADE FK) opens it. | Require `session_user = owner_name AND current_user = owner_name` (session_user is the login role and stays dms_app in cascades; the retention job logs in as the owner). Add the cascade case to the grant-widening test of F1. |
| F3 | Medium | `deploy/db/grants.sql:93-127` | dms_readonly is a DENYLIST: every table not in `excluded_tables` and every column not in `excluded_columns` is granted, and the loop re-expands on each run. A new column or table with secrets is readable by default (fail open), unlike dms_app which fails closed. Also, the spec minimum (DB 18.2) is met but these Confidential items (DB 14) are readable: `users.name/email/phone`, `crew_members.name/phone`, `distribution_requests.requester_name/requester_contact/erp_snapshot`, `request_locations`/`locations` contact and address columns, `request_attachments.file_path/original_name`, `vehicle_attachments.file_path`, and free text (`*.note`, `*.reason`, `role_change_requests.reason`, `request_approvals.note`). | Switch to an allowlist (explicit readable columns per table, abort on unknown table/column like the dms_app matrix), or add a test that lists every readable column and fails on any column not in a reviewed list. Product owner to decide whether reporting needs the PII columns above (SECURITY-PLAN data classification says Confidential); default them off. |
| F4 | Low | `backend/tests/Feature/Pg/DbGrantsTest.php:123-127` | `test_the_retention_setting_is_useless_to_the_app_role` is vacuous: dms_app has no DELETE grant on audit_logs, so the statement dies on 42501 before the trigger runs. It would not catch F1 or F2. | Replace with the widened-grant tests described in F1/F2 (run as superuser in a transaction that rolls back). |
| F5 | Low | `roles.sql`, `ci/pg.sh:54-62` | `roles.sql` does not revoke CONNECT/TEMP from PUBLIC. `pg.sh` resets passwords of the cluster-wide roles dms_owner/dms_app to known values; its only guard is that the database name ends in `test`, so running it with a superuser against a cluster that holds real DMS roles would set known passwords on them. | Add `REVOKE ALL ON DATABASE ... FROM PUBLIC` plus explicit grants in roles.sql; make pg.sh refuse when the roles already exist with a password unless `PG_ALLOW_ROLE_RESET=1`. |
| F6 | Info | `backend/config/database.php:104-130` | Production config defines `pgsql_owner` and `pgsql_app` connections. Only tests use them (grep), credentials come from env with empty defaults, so no secret and no reachable production path. | Keep; optionally comment that application code must never use `pgsql_owner`. |
| F7 | Info | `docs/database/DATABASE-SCHEMA.md` 18.1 bullet 4 | Still says the retention job "disables only that table's trigger"; the implemented path is the GUC + owner path (18.1a). Two descriptions of the same control. | Delete or reword bullet 4 to point to 18.1a. |
| F8 | Info | `SqliteTableRebuilder` / 021 up() on SQLite | The SQLite FK rebuilds are per table and not atomic across tables; a failure mid-way leaves earlier FKs changed. SQLite is dev/test only. On PostgreSQL up() is transactional. up() fails (cleanly) on PostgreSQL if existing `trip_checklists`/`trip_check_ins` rows point to missing `field_events`; run an orphan check before the production migrate. | Document the orphan pre-check in the runbook. |

## Checks that passed (with evidence)

| Check | Result |
|---|---|
| dms_app roles: not superuser, no CREATEROLE/CREATEDB/BYPASSRLS/REPLICATION, not member of dms_owner (`pg_has_role`), no CREATE on `public` or the database | pass (probed) |
| Ownership: all 72 public tables/sequences and the 7 trigger functions are owned by dms_owner; none is SECURITY DEFINER | pass (probed) |
| Trigger functions pin `search_path = pg_catalog`; references to `roles`, `user_role_snapshots`, `role_migration_batches`, `distribution_plans` are schema-qualified | pass, except the unqualified `pg_class` (F1) |
| `ALTER TABLE ... DISABLE TRIGGER`, `DROP TRIGGER`, `CREATE OR REPLACE FUNCTION`, `SET ROLE dms_owner`, `SET session_replication_role` as dms_app | refused (tests; `session_replication_role` is superuser-only, triggers are ENABLE origin, none `ENABLE ALWAYS`) |
| TRUNCATE: statement trigger on all 25 protected tables; no TRUNCATE/REFERENCES/TRIGGER privilege for dms_app, dms_readonly or PUBLIC | pass (information_schema count = 0) |
| CASCADE/SET NULL FKs into protected tables from a parent dms_app can delete | none today (full pg_constraint list reviewed); only `field_devices.user_id -> users` CASCADE remains toward users (users has no DELETE grant). See F2 for the latent case |
| Column guard: compares every key of `to_jsonb(NEW)`; a column added later is immutable by default; NULL retention column fails closed | pass (code review) |
| Retention path needs owner + horizon not in the future + row older; UPDATE has no bypass | pass for owner sessions; see F1/F2 for non-owner |
| dms_readonly: no table-wide SELECT, no write privilege, no TEMP issue, excluded `users.password`, `remember_token`, all token/session tables, snapshots, `erp_connections.secret`, `crew_members.license_no/id_number/photo_path`, `audit_logs.before/after/ip/user_agent`, `field_events.payload`, `field_uploads.storage_path`, `role_change_requests.payload` | pass (probed; column lists printed for users, crew_members, erp_connections, field_uploads) |
| grants.sql idempotent | pass: re-run leaves identical privilege fingerprints (table and column level) |
| grants.sql fail closed | pass: with an extra table the run aborts ("no grant entry for table(s): zz_new"), the transaction rolls back, previous grants stay, the new table has no dms_app/dms_readonly access (probe table dropped) |
| grants.sql run by dms_app | only WARNINGs, grants unchanged |
| T-038 F6: dms_app DELETE on `personal_access_tokens`, `sessions`; INSERT on `audit_logs` | present (DbGrantsTest) |
| Secrets in `deploy/`, `.github/workflows/ci.yml`, `ci/` | none real. Throwaway values only (`dms_owner_test`, `dms_app_test`, service `dms/dms` in CI) |
| Test escape hatches (`SuspendsHardening`, `LegacyGrants`, `ProtectedRows`) | referenced only from `backend/tests`; no use in `app/`, `config/`, `routes/` |
| 021 down(): drops all `dms_*` triggers and 7 functions, restores FK actions, changes no rows | pass |

## 021 up/down/up (not run by the builder; run by me)

A script compared FK delete actions, trigger names and function names before and after, across `down(); up(); down(); up();`.

| Engine | Result |
|---|---|
| SQLite (file DB, `migrate:fresh`) | 43 triggers after up, 0 after down, 43 after up; state after up = original state; down1 = down2; up2 = up1; 9 FK actions changed by down (the 2 FKs that did not exist are dropped) |
| PostgreSQL 17 (`dms_t046_pgtest`, as dms_owner) | 64 triggers and 7 functions after up, 0 and 0 after down, 64 and 7 after up; identical signatures in all four comparisons |

## Test runs

| Run | Result |
|---|---|
| `php -d memory_limit=2G vendor/bin/phpunit` (SQLite) | 956 tests, 812 passed, 144 skipped (PG-only), 2 incomplete, 0 failures, 7902 assertions |
| `PG_TEST_DATABASE=dms_t046_pgtest bash ci/pg.sh`, group `pgsql` | 144 tests, 144 passed, 1730 assertions; negative control (SQLite must fail the group) ok |
| same, full suite on PostgreSQL as dms_owner | 956 tests, 948 passed, 8 skipped, 2 incomplete, 0 failed, 9584 assertions |

Probes were run in rolled-back transactions or on a throwaway table that was dropped; no file in the worktree was changed
except this report. The scratch database was left in the up state of 021.

## Note for feat/T-053-role-admin (second branch to merge)

`grants.sql` aborts on any table without a matrix entry, and `DbGrantsTest::test_every_table_has_a_grant_entry_and_the_matrix_is_applied`
will fail, so whichever of T-046 and T-053 merges second must, in the merge commit:

1. Add every new table to the dms_app matrix. Setup-mode flag table (insert-only): `'<table>=SI'`, and add it to `APPEND_ONLY` in a new migration (UPDATE/DELETE/TRUNCATE triggers) so the trigger enforces it too. `pending_credentials` (password hashes): `'pending_credentials=SIUD'` only if rows are deleted on consumption, else `SIU` plus a column guard; add a trigger rule in a new migration (new migration, not an edit of 021; migration timestamp must sort after 021).
2. Add `pending_credentials` (and the flag table if it holds anything beyond a boolean) to `excluded_tables` of the dms_readonly block. Without this, because of F3, the whole table including password hashes is granted to dms_readonly by default. `users.must_change_password` is covered by `users=SIU`; it becomes readable by dms_readonly automatically (harmless boolean, but see F3).
3. Any new FK to `users` (creator, `created_by`, `user_id` on pending credentials) must be RESTRICT or `AttributionFkTest` fails.
4. Both branches will edit the matrix array in `grants.sql`; expect a textual conflict, and re-run `ci/pg.sh` after the merge.
5. New tables must be owned by dms_owner (migrate as dms_owner) and must not need dms_app TRUNCATE, TRIGGER or REFERENCES.

## Re-verification 2026-12-14

- Reviewer: security-engineer (independent; did not build the fixes)
- Fix commits: c21198e (F1, F2, F4-F8, F3 allowlist), 3892221 (graphify only)
- Runs: backend `php -d memory_limit=2G vendor/bin/phpunit` 960 tests, 812 passed, 148 skipped (the pgsql group skips on SQLite), 2 incomplete, 0 failed; `pint --test` passed; `PG_TEST_DATABASE=dms_t046_pgtest bash ci/pg.sh` exit 0: negative control ok, pgsql group 148/148, full suite on PostgreSQL 960 tests, 952 passed, 8 skipped by design, 0 failed.

### Verdict: PASS WITH CONDITIONS (merge only after N1 and N2)

The production fixes are correct and I reproduced every closure with a real probe. The condition is that the two tests the
builder added for F1 and F2 are vacuous: they pass against the old vulnerable code (see N1). The mutations the builder
skipped are exactly where this shows.

### Per finding

| Finding | Status | Evidence |
|---|---|---|
| F1 pg_temp shadow | CLOSED in code, test vacuous (N1) | All seven trigger functions now `SET search_path = pg_catalog, pg_temp`; `dms_guard_delete` also qualifies `pg_class`, `pg_get_userbyid`, `now`, `to_jsonb`. roles.sql revokes ALL on the database from PUBLIC and TEMP from dms_app and dms_readonly (test confirms). Probe as dms_app (DELETE and TEMP widened, `pg_temp.pg_class` claiming dms_app owns audit_logs, horizon = now - 100 days, row 200 days old): mutant (old `search_path = pg_catalog`, unqualified `pg_class`) -> `DELETE SUCCEEDED`; shipped code -> `DM001` refusal. |
| F2 RI cascade | CLOSED in code, test vacuous (N1) | `session_user = owner_name` added. Mutant (`current_user` only): the builder's cascade test still PASSES 12/12; with the horizon changed to now - 100 days the same test FAILS on the mutant and PASSES on the shipped code. So the defect is real and the fix works, but the committed test does not prove it. |
| F3 allowlist | CLOSED (judgement calls below) | Exact readable set = 530 columns = the pinned fixture, compared by `test_readonly_readable_columns_are_exactly_the_pinned_allowlist`. A new column (`users.zz_probe`) is closed after re-running grants.sql. A new table is closed (no table-level grant exists: 0 rows in `table_privileges` for dms_readonly). grants.sql aborts and rolls back on an unknown column (`users.zz_nocol`), an unknown allowlist table (`nosuchtable.id`) and an unknown dms_app matrix table (`rolesX`); two consecutive runs are idempotent (same 530). |
| F4 widened-grant tests | CLOSED as a mechanism, vacuous as written (N1) | The widen-and-revert harness is real (commits the widened grant so the dms_app connection sees it, reverts in `finally` via grants.sql plus REVOKE TEMP). The retention horizons it uses make the row ineligible, so the refusal comes from the age check, not the defence under test. |
| F5 pg.sh guard | CLOSED | Refuses when dms_owner, dms_app or dms_readonly own a database not ending in `test`, unless `PG_RESET_ROLES=1`. The check runs before any ALTER ROLE. Fresh CI cluster (ci.yml: postgres:17, superuser `dms`, `PG_SUPER_USER=dms`): the roles do not exist, `string_agg` over zero rows is NULL, `$foreign` is empty, the guard passes; the script then creates dms_pgtest, roles.sql creates the roles, as in my local run (same code path, roles present). I did not drop shared cluster roles to simulate roles-absent. roles.sql `REVOKE ALL ... FROM PUBLIC` does not affect pg.sh (superuser) or migrate and the suite as dms_owner (owner has CONNECT and TEMP); confirmed by the green full run. |
| F6 config comment | CLOSED | `pgsql_owner` comment in config/database.php. |
| F7 DATABASE-SCHEMA 18.1 | CLOSED | Wording now describes the allowlist and the fixture. |
| F8 orphan pre-check | CLOSED | Runbook (deploy/db/README.md) has the orphan `field_event_id` query for both tables, to run before 021. |

### Mutation results

| Mutation | Builder's committed tests | Same test with a valid horizon (now - 100 days) |
|---|---|---|
| F1: `dms_guard_delete` back to `search_path = pg_catalog` and unqualified `pg_class` | 12/12 PASS (should fail) | FAIL (correct) |
| F2: owner check `current_user` only (no `session_user`) | 12/12 PASS (should fail) | FAIL on mutant, PASS on shipped code |

All mutations reverted; the worktree was clean (`git status`) and the test database re-migrated to the shipped code before the final run.

### Judgement calls on the allowlist

- Excluding `vehicles.insurance_policy_no`, `vehicles.contract_no`, `app_settings.value`, `erp_connections.base_url`: agreed. Policy and contract numbers are commercial identifiers, `app_settings.value` is untyped and can hold anything, `base_url` can embed hosts or tokens. Fail-closed is the right default.
- Keeping `locations.name` (master data, curated): accepted.
- Keeping `request_locations.location_name` and, derived from it, `trip_stops.label` and `trip_checklist_results.label`: ACCEPTED WITH RESIDUAL RISK (N3). `location_name` is a user-typed string (max 200), so it can contain a person or an address even though the separate `address` column is excluded.
- Fixture skim (530 lines): no name, email, phone, contact, address, file path or free-text note column. Other items read and accepted as operational: `vehicles.plate_no/stnk_no/kir_no/chassis_no/engine_no/vendor_name` (vehicle and vendor identifiers, no person column), `field_devices.device_id`, `departments.name`, `roles.name`, `erp_sync_failures.doc_no`, `distribution_requests.business_ref_no` and `erp_doc_no`.

### New findings

- N1 (Medium, test quality, must fix before merge): `test_trigger_refuses_dms_app_with_a_widened_grant_and_a_pg_temp_pg_class_shadow` and `test_trigger_refuses_an_fk_cascade_started_by_dms_app_with_a_widened_grant` use horizons `2000-01-01`, `2100-01-01` and a 200-day-old row. A horizon of 2000 makes the row not old enough and 2100 is in the future, so the trigger refuses on the age or horizon predicate and never reaches the owner check. Fix: set the horizon to `now() - 100 days` (row 200 days old) in both tests; I verified this fails on both mutants and passes on the shipped code. Keep one case with a bad horizon if wanted, but the shadow and cascade cases need the valid horizon.
- N2 (Low, docs, must fix in the merge commit): the "Note for feat/T-053-role-admin" above is stale after the F3 change. Item 2 tells the merger to add tables to `excluded_tables`, which no longer exists. See the corrected merge checklist below. The builder did not update it and nothing in deploy/db/README.md or DATABASE-SCHEMA.md replaces it.
- N3 (Info/Low, accepted): free text in `request_locations.location_name` (and `trip_stops.label`) may carry personal data. Mitigation if needed later: drop both from the allowlist and the fixture, or add a form-level rule that this field is a site name only.
- N4 (Info): 021 was edited in place. Any database that already ran the old 021 keeps the old functions (CREATE OR REPLACE runs only on a fresh migrate). Dev databases need `migrate:fresh`; if any shared database ran 021, ship the function DDL as a new migration instead. Also, `REVOKE ALL ON DATABASE ... FROM PUBLIC` removes CONNECT from any other login role (backup, monitoring) on that database: grant it explicitly. And the pg.sh guard matches names ending in `test`, so a real database named like `xxx_latest` would bypass it.

### Merge checklist for T-053 (corrected; replaces items 1, 2 and 4 of the earlier note)

T-053 adds `setup_mode_closures`, `pending_credentials`, `users.must_change_password`, migrations 023-026.
1. grants.sql dms_app matrix: add every new table (fails closed otherwise): `setup_mode_closures=SI` (insert-only), `pending_credentials=SIUD` if rows are deleted on consumption, else `SIU` with a column guard.
2. Triggers in a NEW migration that sorts after 021 (not an edit of 021): add `setup_mode_closures` to the append-only set and a rule for `pending_credentials`.
3. dms_readonly: nothing to add. New tables and columns are closed by default. Do NOT add `pending_credentials` or `must_change_password` to the allowlist. `DbGrantsTest` and the fixture must still pass unchanged; any allowlist or fixture edit is a deliberate review item.
4. New FKs to `users` must be RESTRICT (`AttributionFkTest`).
5. Both branches edit the matrix array and the migration list: expect a textual conflict in grants.sql, then re-run `ci/pg.sh` and the full suite after the merge. New tables must be owned by dms_owner (migrate as dms_owner).

## N1 verification 2026-12-14

Commits checked: 6f99b5e (N1 tests), b43e285 (N3/N4 docs, pg.sh guard), 8c86380 (graphify).

### Verdict: PASS. N1 closed; the condition on the earlier verdict is lifted.

- The F1 and F2 tests now use a horizon of now - 100 days against a 200-day-old row, and assert the precondition (row older than the horizon) first, so only the owner and `session_user` checks can refuse.
- F1 mutant (`dms_guard_delete` back to `search_path = pg_catalog`, unqualified `pg_class`): `DbGrantsTest` 11/12, the failing test is `test_trigger_refuses_dms_app_with_a_widened_grant_and_a_pg_temp_pg_class_shadow`.
- F2 mutant (`current_user` only): `DbGrantsTest` 11/12, the failing test is `test_trigger_refuses_an_fk_cascade_started_by_dms_app_with_a_widened_grant`.
- Whole pgsql group with the F2 mutant: 142/148. Besides the cascade test, five `RequestIntakePgTest` tests fail. This is mutant fallout only: on the mutant the cascade delete succeeds and the committed test's cleanup path then runs against a state the shipped code never reaches. On the shipped code the cleanup is correct: after the mutant run I restored the migration, re-migrated, and the whole pgsql group passed 148/148 with no leftover rows.
- b43e285: pg.sh `PG_TEST_DATABASE` guard now accepts only `*_test` and `*_pgtest` (default `dms_pgtest` and the CI path still pass); README notes on CONNECT revoke, in-place 021 edit and the remaining `%test` limitation of the role-ownership guard are accurate; the DATABASE-SCHEMA N3 residual-risk note is accurate. No new issue.
- Runs on the committed head: `pint --test` (whole backend) passed; SQLite suite 960 tests, 812 passed, 148 skipped, 2 incomplete, 0 failed; `ci/pg.sh` exit 0 (pgsql group 148/148, full suite on PostgreSQL 960 tests, 952 passed, 8 skipped by design, 0 failed). Mutations reverted; the worktree is clean.
