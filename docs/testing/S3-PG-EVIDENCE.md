# S3 PostgreSQL-only verification evidence (T-060)

Author: qa-engineer, independent of the builders of T-038, T-046 and T-054. Date: 2026-12-15. Branch `test/T-060-pg-verification`.
Status: built, independent review pending. Scope: SPRINT-BACKLOG-S3 section 4.1 T-060 (SP ST-07, ST-64, ST-70..73; DB 13.5; APR-0009 Impact "PostgreSQL CI tests").

## 1. How the suite is organised

All files are new, in `backend/tests/Feature/Pg/`, prefix `T060`. They share only row fixtures (`ProtectedRows`, `CutoverScenario`: data, no assertions) with the builders. Every expectation (table lists, privilege lists, step matrix) is written by hand in the T060 file and compared with the live catalog or with a real statement, not read from `grants.sql` or from the builders' helper lists. Group `pgsql`: they run in `ci/pg.sh` as `dms_owner` (default connection) with `pgsql_app` (`dms_app`) for the denied-privilege checks.

| File | Tests | Proves (engine: PostgreSQL 17 unless stated) |
|---|---|---|
| `T060TriggersPgTest` | 53 | `dms_deny_truncate` on exactly the 22 protected tables (statement-level, BEFORE, enabled); `dms_deny_update` on the 13 append-only tables plus `pending_credentials`; per table: owner UPDATE refused (SQLSTATE DM001, also a no-op update), owner DELETE refused without horizon, TRUNCATE CASCADE and ONLY refused, rows survive; malformed horizon is not a bypass; `dms_app` cannot set `session_replication_role` |
| `T060GrantsPgTest` | 35 | `dms_app` has SELECT+INSERT only on the 13 append-only tables (no UPDATE/DELETE/TRUNCATE/REFERENCES/TRIGGER, no column UPDATE); real statements as `dms_app` get 42501 (UPDATE/DELETE of zero rows, TRUNCATE, DDL, `migrations`, `data_migration_log`, roles/permissions writes); no table grants `dms_app` TRUNCATE/REFERENCES/TRIGGER; PUBLIC holds nothing; `dms_readonly` has no table-level privilege, no write, and no read of `crew_members.license_no/id_number/name/phone`, `users.password/email/name`, token and credential columns, `audit_logs.before/after/ip_address` |
| `T060RetentionPgTest` | 7 | owner delete with `dms.retention_horizon` removes only rows older than the horizon; a bulk delete that touches one young row fails as a whole; the horizon is transaction-local; `dms_app` cannot delete even with a horizon it sets itself; `dms:migration-013-rollback` succeeds as owner (stops restored, location removed, audit row with `db_user = dms_owner`), fails with 42501 as `dms_app`, refuses outside maintenance mode |
| `T060TokenUuidPgTest` | 6 | `personal_access_tokens.tokenable_id/device_id`, `sessions.user_id` are `uuid`; create, read (`findToken`, morph to `User`) and authenticate over HTTP with a UUID owner; expired and forged tokens get 401; integer or malformed owner is rejected by PostgreSQL (22P02); `dms_app` can create/read/update/delete a token row; `dms:revoke-all-tokens` deletes tokens and sessions, audits counts only |
| `T060CutoverPgTest` | 14 | failure injected at each of the 7 cutover steps leaves a hand-built fingerprint of the database unchanged (roles, users, tokens, sessions, snapshots, audit, batch) and a clean run still works afterwards; maintenance-mode refusal (cutover and rollback) touches nothing; rollback restores pre-cutover roles, reports and deactivates a user created after the cutover, leaves no token, keeps the append-only snapshots; the `roles` trigger refuses un-retiring while applied; failure at each of 6 rollback steps changes nothing; `dms_app` is refused up front |
| `T060MigrationRoundTripPgTest` | 2 | `migrate:reset` then `migrate` returns the identical catalog fingerprint (columns, indexes, constraints, triggers, functions); `migrate:rollback --step=5` then `migrate` is idempotent. Runs inside the test transaction (PostgreSQL DDL is transactional), so the shared test database and its grants are untouched |
| `T060MigrationRoundTripSqliteTest` | 1 (SQLite only; skipped on PG) | the same round trip on SQLite with its `sqlite_master` triggers |

## 2. What ran on which engine

| Engine | Command | Result |
|---|---|---|
| PostgreSQL 17, DB `dms_t060_pgtest`, roles `dms_owner`/`dms_app` from `deploy/db/roles.sql` and `grants.sql` | `phpunit tests/Feature/Pg/T060*` with `DB_CONNECTION=pgsql CI_REQUIRE_PG=1` (setup as `ci/pg.sh`: roles.sql, `migrate:fresh` as owner, grants.sql) | 136 tests, 0 failed (after audit fixes) |
| same | `phpunit --filter 'T060\|PgHarnessTest\|DbGrantsTest\|RetentionPathPgTest' tests/Feature/Pg` (the builders' neighbours as regression guard) | 156 tests, 154 passed, 1 skipped (the SQLite-only test on PG), 0 failed |
| SQLite in memory | `phpunit tests/Feature/Pg/T060MigrationRoundTripSqliteTest.php` | 1 passed |

The T060 triggers/grants/retention/token/cutover tests are in group `pgsql`: on SQLite with `CI_REQUIRE_PG=1` they fail (not skip) through the T-037 guard; without it they skip. Full-suite and `ci/pg.sh` runs were not repeated for this task (speed mode); they run in CI.

## 3. What SQLite cannot prove

| Property | Why SQLite is blind | Where proven |
|---|---|---|
| `TRUNCATE` is refused | SQLite has no TRUNCATE statement (and no truncate trigger) | `T060TriggersPgTest` |
| Trigger SQLSTATE `DM001` and plpgsql behaviour (horizon via `current_setting`, `set_config(..., true)` transaction locality, bulk delete all-or-nothing) | SQLite triggers use `RAISE(ABORT, text)`; no settings, no plpgsql | `T060TriggersPgTest`, `T060RetentionPgTest` |
| Roles and grants (`dms_app` denied UPDATE/DELETE/TRUNCATE/DDL, `dms_readonly` column allowlist, 42501) | SQLite has no roles, no privileges, no ownership | `T060GrantsPgTest` |
| Owner-only commands (`dms:migration-013-rollback` as `dms_app` vs `dms_owner`, cutover "table owner" refusal) | there is one SQLite user | `T060RetentionPgTest`, `T060CutoverPgTest` |
| Token owner column type (Sanctum `morphs` is bigint; a UUID owner fails with 22P02) | SQLite accepts any text in an integer-affinity column | `T060TokenUuidPgTest` |
| `uuid` column types, `jsonb`, FK enforcement strictness, real row locks and advisory locks | type affinity, loose typing, no `FOR UPDATE` | catalog assertions in the T060 files |
| Transactional DDL for a migration round trip on the empty test schema, trigger functions dropped and recreated (`down()` with data present is NOT covered) | different DDL and no `pg_trigger`/`pg_proc` | `T060MigrationRoundTripPgTest` |
| Concurrency (two sessions, lock waits, serialisation of the cutover) | in-memory SQLite is single connection | NOT covered by T-060 either: each test runs on one connection inside one transaction. Left to the T-062 dry run on a copy of production-like data |
| Real commit/rollback of the cutover transaction | the tests nest the run in the test transaction (savepoint); a failed step releases to the savepoint, not to a top-level ROLLBACK | NOT covered: T-062 rehearsal |

Audit follow-up (T-060-AUDIT-REVIEW): `T060GrantsPgTest` names the `dms_readonly` check a denylist of 14 known sensitive columns plus "no table-level or write privilege"; it does not assert the exact readable set (the builders' `DbGrantsTest` compares it with `tests/Fixtures/dms_readonly_columns.txt`). The 9 guarded tables now have an owner UPDATE test on an immutable column and a DELETE-without-horizon test (DM001; `field_devices` has no DELETE trigger by design), and `pending_credentials` UPDATE/consuming DELETE.

Independence limits (audit F6, F7): row fixtures come from the builders' `ProtectedRows`/`CutoverScenario` and factories (data only); `T060GrantsPgTest::setUp` re-applies the repo's `grants.sql`, so it proves that file's effect, not a CI-provisioned state. `TRUNCATE ONLY` accepts 0A000 (FK) as well as DM001, so only the CASCADE half and the catalog test detect a removed trigger. Failure injection is a `RuntimeException` hook, not a real PostgreSQL error mid-step (no aborted-transaction 25P02 path). The retention locality test commits the test transaction, so a mid-test failure can leave a 400-day `audit_logs` row behind.

## 4. Findings and observations (none fixed here; owner decides)

No PostgreSQL behaviour was found broken. No difference to the builders' tests required a finding.

1. T-038 F6: the grant matrix gives `dms_app` DELETE on `personal_access_tokens`, `sessions` and `password_reset_tokens`, and INSERT on `audit_logs`. This is deliberate in `grants.sql` (logout, expiry sweep, trail). `T060GrantsPgTest::test_dms_app_can_delete_its_own_session_and_token_rows_by_design` pins it: removing or widening the grant becomes a reviewed change. Owner of the decision: security-engineer / database-engineer. No TRUNCATE on either table (tested).
2. T-041 F7: `dms:migration-013-rollback` fails with 42501 as `dms_app` and succeeds as `dms_owner` (tested). The command has no explicit "table owner" precheck like the cutover commands; it fails at the first query. Owner: backend-engineer (clarity only).
3. T-047 F7: `dms_readonly` cannot read `crew_members.license_no` or `id_number` (catalog `has_column_privilege`). The role has no password in the test cluster, so a live connection as `dms_readonly` (real 42501) was not made; the proof is the catalog. Owner of a live check: devops-engineer in T-062.
4. `GRANT ALL ON audit_logs TO dms_app` run by `dms_app` does not error on PostgreSQL (a warning "no privileges were granted"); it changes nothing. Not a defect, noted so nobody writes that assertion.
5. `ci/pg.sh` was not executed end-to-end by this task; the DB was prepared with its exact steps (roles.sql, migrate:fresh as owner, grants.sql). Test passwords already matched the throwaway values.

## 5. Reproduce

```bash
PG_TEST_DATABASE=dms_t060_pgtest PG_FULL_SUITE=0 bash ci/pg.sh      # full pgsql group incl. T060 on PG17
cd backend && php vendor/bin/phpunit tests/Feature/Pg/T060MigrationRoundTripSqliteTest.php   # SQLite half
```
