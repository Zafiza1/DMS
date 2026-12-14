# Database roles and grants (T-046)

Source of truth for the PostgreSQL roles of DMS. Design: `docs/database/DATABASE-SCHEMA.md` section 18.1 and 18.1a.

| File | Run as | When | What |
|---|---|---|---|
| `roles.sql` | superuser, in the target database | once, before the first `php artisan migrate` | creates `dms_owner`, `dms_app`, `dms_readonly` (no passwords: `ALTER ROLE ... PASSWORD` from the secret store), makes `dms_owner` own the database and schema, no CREATE for anyone else; revokes CONNECT/TEMP on the database from PUBLIC, CONNECT for the three roles, TEMP for `dms_owner` only (a role with TEMP could shadow `pg_class` in `pg_temp`) |
| `grants.sql` | `dms_owner` | after **every** `php artisan migrate` | resets and re-applies the per-table privileges of `dms_app` and the column privileges of `dms_readonly` (an ALLOWLIST, see below); aborts when a table has no entry |

Operations
- Deploy: `roles.sql` (once) -> `php artisan down` -> `php artisan migrate --force` (as `dms_owner`) -> `grants.sql` -> `php artisan up`. The application runs as `dms_app`.
- Rollback commands (`dms:migration-013-rollback`, `dms:migration-015-rollback`, `dms:crew-pii --decrypt`), role cutover rollback and retention jobs run with the **owner** credentials. With the app credentials they fail with `42501`.
- Retention delete of an append-only table (approved job only): in one transaction on the owner connection `SET LOCAL dms.retention_horizon = '<UTC timestamp>'`, delete children before parents, write the counts to `audit_logs`. Rows newer than the horizon, UPDATE and TRUNCATE stay refused.
- A new table needs one entry in the matrix of `grants.sql` (the CI test fails otherwise), and a new migration that rebuilds a protected table on SQLite must drop and recreate its `dms_<table>_*` triggers.
- CI: `ci/pg.sh` applies both files exactly like this and runs the whole suite as `dms_owner`; grant tests use the `pgsql_app` connection (`dms_app`).
- Pre-migrate check (before `migrate` of 021, as `dms_owner`): 021 adds FKs `trip_checklists.field_event_id` and `trip_check_ins.field_event_id` -> `field_events` and fails (cleanly, the transaction rolls back) when a row points to a missing event. Run first and expect 0 rows: `SELECT 'trip_checklists', id FROM trip_checklists t WHERE field_event_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM field_events e WHERE e.id = t.field_event_id) UNION ALL SELECT 'trip_check_ins', id FROM trip_check_ins t WHERE field_event_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM field_events e WHERE e.id = t.field_event_id);` Fix or null the orphans before migrating.
- `dms_readonly` is an allowlist (product owner decision 2026-12-14, T-046 review F3): only the columns listed in `grants.sql` are readable; new tables and columns are closed until they are added to the list in the same PR (the test `DbGrantsTest` compares the live privileges with `backend/tests/Fixtures/dms_readonly_columns.txt`). Personal data (names, email, phone, contacts, addresses, file names) and free text are not readable.
- `ci/pg.sh` resets the cluster-wide roles `dms_owner`/`dms_app` to throwaway passwords. It refuses when these roles already own a database whose name does not end in `test` (a real DMS cluster); set `PG_RESET_ROLES=1` only on a disposable development cluster. On a fresh CI service the roles do not exist, so nothing is blocked.
- `REVOKE CONNECT ... FROM PUBLIC` (021 hardening, `roles.sql`): any other login role (backup, monitoring, a DBA's personal role) needs an explicit `GRANT CONNECT ON DATABASE <db> TO <role>`, otherwise it can no longer connect. Superusers are unaffected.
- Migration 021 was edited in place before any shared database ran it. A development or test database that ran an earlier version of 021 must be rebuilt with `php artisan migrate:fresh` (then `grants.sql`); `migrate` alone will not re-run it.
- `ci/pg.sh` accepts only `PG_TEST_DATABASE` names ending in `_test` or `_pgtest` (default `dms_pgtest`). Known limitation: the second guard (roles already owning a database) still treats any name ending in `test` as a test database, so a DB such as `dmstest` owned by these roles is not flagged as real.

## Merge checklist for T-053 (migration 026 and later; T-046 QA F7)

T-046 (021) and T-053 are developed on separate branches. The conflict between them is semantic, not textual: `git merge` reports conflicts only in `graphify-out/*` (regenerate those after the merge), because `deploy/db/grants.sql` does not exist on the T-053 branch. Nothing flags the real problems at merge time; walk this list, then run the SQLite suite and `ci/pg.sh`.

1. `grants.sql` matrix: `grants.sql` aborts on a table that has no entry and `DbGrantsTest::test_every_table_has_a_grant_entry_and_the_matrix_is_applied` fails. Add one line per new table, using only the letters `S?I?U?D?`:
   - `pending_credentials=SID` (SELECT, INSERT, DELETE and **no UPDATE**: it holds password hashes and is consumed by DELETE; the parser accepts `SID`).
   - `setup_mode_closures=SI` (insert-only).
   - `dms_readonly` needs nothing: it is closed by default (column allowlist; a new table or column is unreadable until it is added on purpose).
2. Triggers: the helpers of 021 (`APPEND_ONLY`, `GUARDED`, `sqliteTrigger()`) are private to that migration. The post-026 migration (it sorts after 023 to 026, so 027) must carry its own SQLite triggers and reuse the PostgreSQL functions `dms_deny_update`, `dms_deny_truncate`, `dms_guard_delete`, `dms_guard_columns`. `setup_mode_closures` is append-only (UPDATE and DELETE refused, TRUNCATE guarded on PostgreSQL, retention column named explicitly). Whichever of its tables is rebuilt on SQLite must drop and recreate its `dms_<table>_*` triggers.
3. Tests and counts: extend `ProtectedRows::appendOnlyTables()` / `guardedTables()`, `Pg\AppendOnlyTriggerPgTest` (provider), `Pg\RetentionPathPgTest::RULES` and the `AttributionFkTest` expectations (the exact trigger counts 43 SQLite / 64 PostgreSQL and the update-guard table list). A new protected table changes those numbers on purpose; the catalog tests fail until the lists match.
4. Foreign keys: `pending_credentials.role_change_request_id` is RESTRICT to `role_change_requests`, which has a DELETE trigger. The consumption DELETE of the credential must run before any retention delete of the request. `setup_mode_closures` has two FKs to `users` (RESTRICT): users are deactivated, never deleted.
5. After the merge: `migrate:fresh` on both engines, `grants.sql` as `dms_owner`, `vendor/bin/pint --test`, full PHPUnit on SQLite, `ci/pg.sh` on its own scratch database.
