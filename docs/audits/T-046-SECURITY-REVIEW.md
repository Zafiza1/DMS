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
