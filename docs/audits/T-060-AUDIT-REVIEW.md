# T-060 independent review: PostgreSQL-only verification suite

Reviewer: independent-auditor (did not build it). Date: 2026-12-15. Branch `test/T-060-pg-verification`.
Method: static read of the 6 PG test files, the SQLite round-trip test, `docs/testing/S3-PG-EVIDENCE.md`, the spec (SPRINT-BACKLOG-S3 T-060 block) and the 021/027 migrations. PostgreSQL was not run by the reviewer; the 117-pass claim is taken from the builder and must be confirmed by the coordinator's run.

## Verdict: APPROVE WITH CHANGES

The suite is real: every protection I checked has a test that fails if it is removed, there are no vacuous asserts on the main paths, and skips are blocked by the T-037 guard. Two small defects and a few coverage and honesty gaps need fixing or recording before the "built, review pending" status is closed. None is High.

## What holds (verified)

- Triggers: catalog check of exactly 22 TRUNCATE tables (`T060TriggersPgTest.php:86-93`), statement-level/BEFORE/enabled check (`:103-112`). Per-table `TRUNCATE CASCADE` is asserted to be `DM001` only (`:121`). Removing a trigger fails both the catalog and the behaviour test.
- Owner UPDATE/DELETE are run as `dms_owner`, so a trigger, not a missing privilege, must refuse them (`:129-146`). Each run is wrapped in a savepoint and also asserts the row survives.
- Retention: `T060RetentionPgTest.php:54-70` (young rows refused, old row removed), `:72-92` (all-or-nothing bulk delete), `:94-114` commits the test transaction first, so `set_config(...,true)` locality is actually proven. `dms_app` is denied (`:116-129`).
- 013 rollback: owner succeeds with `db_user=dms_owner` (`:176-188`), `dms_app` gets 42501 and no audit row (`:190-207`), maintenance-mode refusal (`:209-219`). This closes T-041 F7.
- Cutover failure injection (`T060CutoverPgTest.php:66-82`, `:179-196`): the before/after fingerprint is compared inside the same outer transaction, so the test does not pass merely because of the wrapper. If the service's own transaction were removed, the earlier steps' writes would persist and the fingerprint would differ. Both cutover (7 steps) and rollback (6 steps) are covered.
- Token on UUID: catalog types, HTTP authenticate, 22P02 on a bad owner, `dms_app` CRUD (`T060TokenUuidPgTest.php`).
- Round trip: catalog fingerprint of columns, indexes, constraints, triggers and functions, with `migrate:reset` asserting that no tables, triggers or functions remain (`T060MigrationRoundTripPgTest.php:49-60`).
- Evidence doc: section 3 lists TRUNCATE, SQLSTATE and plpgsql, grants, token type, concurrency and real top-level commit/rollback as not provable on SQLite, and declares the last two as NOT covered. The open items (F6, F7, F7) are answered honestly in section 4.

## Findings

| # | Severity | Finding | Evidence | Required fix |
|---|---|---|---|---|
| F1 | Medium | Vacuous case in the DDL-denied test. `drop trigger dms_audit_logs_no_update on audit_logs` names a trigger that does not exist (real name: `dms_audit_logs_update`, migration 021:165). PG returns 42704, which the test accepts (`assertContains(..., ['42501','42P01','42704'])`). It would pass even if `dms_app` were allowed to drop the real trigger. The 42P01/42704 allowance weakens every entry in the list. | `T060GrantsPgTest.php:134,136-137`; `2026_12_05_210000_021...php:165` | Use the real trigger name. Require exactly `42501` for every statement (all of them are existing objects). |
| F2 | Medium | Guarded tables are tested only for TRUNCATE. The 9 GUARDED tables (field_uploads, roles, role_change_requests, ...) have no T060 test for the column-guard UPDATE (`dms_guard_columns`/`dms_guard_roles`) or DELETE-outside-retention. The spec says "triggers on every listed table". `pending_credentials` has only a catalog check. `dms_guard_user_role` and `dms_guard_trip_delete` are not touched. Independence from the builders' tests is therefore incomplete for these. | `T060TriggersPgTest.php:40-43,114-126` (only truncate uses GUARDED); 021:165-196 | Add a per-table test for a forbidden-column UPDATE and a DELETE without horizon on the GUARDED tables (DM001). Or list them in the evidence doc as covered only by the builder's tests. |
| F3 | Low | `dms_readonly` "allowlist" is a denylist of 14 pairs plus a "no table-level privilege" check. The suite never asserts the exact set of readable columns. A new PII column granted by mistake passes. The evidence doc and test name call it an allowlist. | `T060GrantsPgTest.php:166-183,185-208` | Assert the full readable column set (hand-written expected map, or a per-table diff of `information_schema.column_privileges`). Or reword the doc to "denylist of known sensitive columns". |
| F4 | Low | Evidence doc overclaims: section 3 lists "migration round trip on a populated schema" but the round trip runs on the empty test schema with no data. The spec's T-060 wording asks only for up/down/up. | `S3-PG-EVIDENCE.md` section 3 row 8; `T060MigrationRoundTripPgTest.php:43-61` | Reword to "empty schema" and list "down() with data present" as not covered. |
| F5 | Low | `test_dms_app_has_no_write_access_to_a_sequence_or_default_privilege_leak_for_public` does not check sequences at all, only PUBLIC table grants and DB CONNECT. The name is misleading. | `T060GrantsPgTest.php:157-163` | Rename it, or add a sequence privilege check. |
| F6 | Low | Independence is partial. Fixtures come from the builders' `ProtectedRows` and `CutoverScenario`, and the factories (declared as "data only" in the file headers). A mistake in those would be shared. `T060GrantsPgTest::setUp` also re-applies the repo's `grants.sql` (committed to the shared DB), so the grants proof is of the file's effect, not of a CI-provisioned state. | `T060GrantsPgTest.php:29-36`; file headers | Record both in the evidence doc section 1. Not a defect. |
| F7 | Info | `TRUNCATE ONLY` accepts `0A000` as well as `DM001` (FK refusal), so that half passes even without the trigger (`:123`). The CASCADE half and the catalog test still catch removal. The "failure injection" is a `RuntimeException` hook, not a real PG error mid-step (no 25P02 aborted-transaction path). The round-trip test commits the test transaction in the retention locality test (`:97`), so a mid-test failure can leave a 400-day audit row behind. | `:123`; `T060RetentionPgTest.php:94-114` | Optional: note in the evidence doc. |

## Conditions to close
1. Fix F1 and F2 (or record F2 as builder-covered). The Medium findings need a re-run of the T060 PG tests.
2. Apply F3 and F4 as wording or assertion changes.
3. The coordinator confirms `ci/pg.sh` and the full pgsql group are green on PG17 (the evidence doc says they were not run end to end).

## Evidence
Files read: the six `T060*PgTest.php` files, `T060MigrationRoundTripSqliteTest.php`, `S3-PG-EVIDENCE.md`, `PgRequirement.php` (grep), migrations 021/027 (grep), `RoleCutover*.php` (stepHook grep). Commands run: none that execute tests (static review). No product or test code was changed.
