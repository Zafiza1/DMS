# Database roles and grants (T-046)

Source of truth for the PostgreSQL roles of DMS. Design: `docs/database/DATABASE-SCHEMA.md` section 18.1 and 18.1a.

| File | Run as | When | What |
|---|---|---|---|
| `roles.sql` | superuser, in the target database | once, before the first `php artisan migrate` | creates `dms_owner`, `dms_app`, `dms_readonly` (no passwords: `ALTER ROLE ... PASSWORD` from the secret store), makes `dms_owner` own the database and schema, no CREATE for anyone else |
| `grants.sql` | `dms_owner` | after **every** `php artisan migrate` | resets and re-applies the per-table privileges of `dms_app` and the column privileges of `dms_readonly`; aborts when a table has no entry |

Operations
- Deploy: `roles.sql` (once) -> `php artisan down` -> `php artisan migrate --force` (as `dms_owner`) -> `grants.sql` -> `php artisan up`. The application runs as `dms_app`.
- Rollback commands (`dms:migration-013-rollback`, `dms:migration-015-rollback`, `dms:crew-pii --decrypt`), role cutover rollback and retention jobs run with the **owner** credentials. With the app credentials they fail with `42501`.
- Retention delete of an append-only table (approved job only): in one transaction on the owner connection `SET LOCAL dms.retention_horizon = '<UTC timestamp>'`, delete children before parents, write the counts to `audit_logs`. Rows newer than the horizon, UPDATE and TRUNCATE stay refused.
- A new table needs one entry in the matrix of `grants.sql` (the CI test fails otherwise), and a new migration that rebuilds a protected table on SQLite must drop and recreate its `dms_<table>_*` triggers.
- CI: `ci/pg.sh` applies both files exactly like this and runs the whole suite as `dms_owner`; grant tests use the `pgsql_app` connection (`dms_app`).
