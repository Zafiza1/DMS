# T-040 QA review: migrations 011 and 012

Reviewer: qa-engineer (independent of the builder). Branch `feat/T-040-vehicle-details`, commits 58f4917 and 088bad3. Review only; no source changed.

## Verdict: APPROVE WITH CHANGES

All acceptance criteria and named tests of T-040 are covered and the tests prove behaviour. One change is required before merge (F1, SQLite foreign keys). The rest are recommendations or items to record.

## Evidence

- SQLite: `artisan test --filter='VehicleBlock|CrewRole|FleetDetail|LocationsSchema|FleetMasterData'` gave 67 tests, 51 passed, 16 PG-only skipped, 230 assertions, 0 failures.
- PostgreSQL 17: `PG_TEST_DATABASE=dms_t040qa_pgtest PG_FULL_SUITE=0 bash ci/pg.sh` gave pgsql group 31/31 passed, 140 assertions, 0 skipped.
- Manual: real `migrate` on a scratch SQLite file, then 011 `down()` and `up()`: the `status`, `ownership` and crew `role` CHECKs survive both directions (dropColumn does not rebuild-and-drop CHECKs).
- Manual (raw PDO, SQLite): `ALTER TABLE vehicles ADD COLUMN home_depot_id varchar NULL REFERENCES locations(id) ON DELETE RESTRICT` keeps the table's CHECKs, enforces RESTRICT on delete and refuses an unknown id, and `ALTER TABLE ... DROP COLUMN` on that column succeeds.

## Acceptance criteria coverage

| Criterion | Test | Proves behaviour? |
|---|---|---|
| One open `origin='migration'` block per maintenance/downtime vehicle, none for others, status untouched | `VehicleBlockMigrationTest::test_opens_block_once` | Yes: exact counts per status, type, nulls, status unchanged. Also `test_up_runs_the_data_step_on_existing_vehicles` exercises the real up() path. |
| Re-run adds none | `::test_rerun_is_noop` | Yes: row equality before/after, plus a cleared block is not reopened. |
| Partial index works on both engines | `::test_partial_index_enforced` plus PG planner test | Adequate (see F5). Definition checked on both; planner used on SQLite and in the pgsql group. |
| `crew_role_report` logs `role='crew'` rows, no data change | `CrewRoleReportTest` (5 tests) | Yes: snapshot of crew rows, log and audit_logs; ids only; chunking 100/5; empty case. |
| Rollback drops tables and columns | `::test_down_restores_schema`, `::test_down_refuses_when_a_later_table_references_a_new_table` | Yes: column lists, indexes and up/down/up. |
| Value-set CHECKs, FK delete rules, uniqueness | `FleetDetailSchemaTest` | Yes: real deletes for RESTRICT, CASCADE, SET NULL; open-unique refusal and re-allow after resolve. |
| Row CHECKs (year, odometer, contract, ends_at, clear note, to_date) | `FleetDetailSchemaPgTest`, SQLSTATE 23514 asserted | Yes on PG only (see F4). |

Mutation reasoning: removing the partial index, `uq_trw_open`, any FK rule, the encrypted cast, `$hidden`, or the backfill idempotency filter makes at least one test fail. The one weak spot is the SQLite helper `assertRefused`, which only asserts "a QueryException that is not a unique violation" (FleetDetailSchemaTest.php:30-39). It would accept a NOT NULL failure instead of the intended CHECK. The fixtures supply every other required column, so this is Low (F6).

## Findings

### F1 (Medium, REQUIRED before merge): SQLite has no foreign key on `vehicles.home_depot_id` and `updated_by`

Evidence: migration 011 lines 105 and 111 use a plain `uuid()` on SQLite; header comment lines 33-35. The tests that prove RESTRICT on these columns exist only in the pgsql group (`FleetDetailSchemaPgTest::test_home_depot_and_updated_by_are_restricted_foreign_keys`). The user's local dev DB is SQLite, so dev and the default test run silently allow a dangling depot or a deleted user, while PG and production refuse. That is an engine divergence in the exact area the project's two-engine rule exists to catch.

An alternative exists and is cheap. SQLite supports a native column add with an inline reference, and it does not rebuild the table, so CHECKs are kept (verified above):

```php
if ($this->pg()) { ...existing foreignUuid()->constrained()->restrictOnDelete()... }
else {
    DB::statement('ALTER TABLE vehicles ADD COLUMN home_depot_id varchar NULL REFERENCES locations(id) ON DELETE RESTRICT');
    DB::statement('ALTER TABLE vehicles ADD COLUMN updated_by varchar NULL REFERENCES users(id) ON DELETE RESTRICT');
}
```

Put these outside the `Schema::table` closure, or keep the other columns in the closure and add these two with raw statements. The `down()` path needs no `dropForeign` on SQLite; `dropColumn` of these columns worked in the raw test, but confirm with the real migration. A raw table rebuild is not needed and is the riskier option.

Fix: add the two raw statements above, then move `test_home_depot_and_updated_by_are_restricted_foreign_keys` (or a copy) into `FleetDetailSchemaTest` so SQLite proves RESTRICT, and re-run the existing `test_adding_the_detail_columns_keeps_the_vehicle_value_set_checks` regression and the `down_restores_schema` up/down/up test. Update the 011 row in DATABASE-SCHEMA.md section 13 and the migration header. If the builder judges this impractical, the fallback is acceptable only as an explicit recorded decision with an app-level `exists:` rule in T-064; I recommend the fix instead.

### F2 (Medium, recommended, human decision): `down()` has no data-loss guard

Evidence: lines 262-312. It refuses only when another table references a new table. After real use, rolling back drops `vehicle_blocks`, `crew_leaves`, `vehicle_attachments` and the new vehicle/crew columns with their data. Dropping an open downtime block makes a vehicle that failed its checklist eligible again, which is a safety-relevant side effect.

Convention check: DATABASE-SCHEMA section 13 row 010 refuses only for referenced rows or an unstamped `data_migration_log`; 010 also drops `locations` data when unreferenced. Row 011 as written ("drop new tables/columns; migration blocks identified by origin='migration'") matches the builder, so this is not a spec violation and 011 is consistent with 010. It is, however, the first rollback that destroys user-entered operational history, unlike 010's tables which are derived data.

Fix (recommended): in `down()`, also refuse when `vehicle_blocks` has any row with `origin <> 'migration'`, or `crew_leaves` / `vehicle_attachments` / `trip_readiness_warnings` has any row, with a message naming the table. Add a test (insert a manual block, expect RuntimeException, tables intact). Update the 011 row in section 13. If the team prefers the documented behaviour, add a line to the deployment runbook that 011 rollback after go-live loses blocks and leaves, and take a backup first. Decision for the human reviewer; not blocking.

### F3 (Low, accepted): `trip_readiness_warnings.document` NOT NULL

Legitimate. Without NOT NULL the partial unique index would not dedupe because NULLs are distinct in both engines; the doc was updated (section 5.6) and tested (`document is NOT NULL`, duplicate refusal). Accept. Record for T-046: the daily job must always write a document value (stnk, kir, insurance, contract, sim).

### F4 (Low, accepted with change request): multi-column CHECKs PG-only

Evidence: header lines 28-32, `addCheck()` lines 73-78. The justification (SQLite cannot add a CHECK to an existing table through the builder) is true for `vehicles` (year, odometer, contract order). It does not hold for the three tables created in this migration (`vehicle_blocks.ends_at > starts_at`, `vehicle_blocks` clear-note rule, `crew_leaves.to_date >= from_date`): a CHECK can be written at create time. Laravel has no check() builder, so it needs `DB::statement('CREATE TABLE ...')` or a rebuild, which is more complexity than the builder chose; 010 set the same precedent. Accept, with obligations: T-064 and T-065 must validate these rules in the API and test them on SQLite (ends_at after starts_at, clear note of at least 10 characters, leave dates, year, odometer, contract dates). This is recorded under later tasks below.

### F5 (Low): `test_partial_index_enforced` on SQLite checks definition and plan, not behaviour

The name says "enforced" but the index is non-unique, so there is nothing to enforce; the test asserts the predicate text and that the planner picks the index for the active-set query. That is the correct reading of the spec (non-unique partial index). Optional: rename to `test_partial_index_exists_and_is_used`. The PG planner assertion is in the pgsql group (`test_partial_index_has_the_predicate_and_the_planner_uses_it`) and passed. Not blocking. Keep the spec's name or add a note, because the backlog names `::partial_index_enforced`.

### F6 (Low): `assertRefused` is permissive

FleetDetailSchemaTest.php:30-39 accepts any non-unique QueryException. Tighten by asserting the message contains `CHECK` or `FOREIGN KEY` or `NOT NULL` per case (an optional extra parameter). Not blocking.

### F7 (Info): LocationsSchemaTest change is legitimate

Evidence: LocationsSchemaTest.php lines 25-28, 181, 187, 228-231. 011 adds `vehicles.home_depot_id` referencing `locations` (on PG a real FK), so 010 `down()` can only drop `locations` after 011 is rolled back, which is the reverse-order rule the schema doc states. The edit adds the 011 down()/up() calls around the existing steps and removes no assertion. T-039 guarantees are unchanged: the "refuses while rows reference locations", "refuses while log rows are not rolled back" and "up/down/up" assertions still run. Note the tests run on SQLite where the FK does not exist (F1); after F1 is fixed SQLite will need the same ordering, which the edit already provides.

### F8 (Info): other deviations

- 3, `trip_checklist_id` plain uuid: correct, `trip_checklists` does not exist until 017. The schema doc says FK SET NULL; 017 must add `ON DELETE SET NULL` and its `down()` must drop the FK before dropping the table.
- 5, `checklist_critical_default` not seeded: acceptable (no documented default); tested as null. Raise as an open question to the product owner; T-043/T-064 must handle the missing key.
- 6, public `backfillBlocks()` / `seedDefaults()` / `report()`: acceptable and idempotent. Seeding and backfill also run inside `up()` (tested), so the public methods are not a separate code path.

## Checks passed

- Idempotency: backfill skips a vehicle that has any migration block (open or cleared) or any open block; tested for rerun, cleared block, and manual open block. `vehicles.status` is never changed.
- Delete rules by real deletes: vehicle_blocks.vehicle_id/created_by/cleared_by RESTRICT, vehicle_attachments.vehicle_id CASCADE and uploaded_by SET NULL, crew_leaves.crew_member_id CASCADE and created_by RESTRICT, trip_readiness_warnings.trip_id CASCADE, app_settings.updated_by RESTRICT. SQLite FK pragma asserted on.
- PII: `crew_members.id_number` is `text` with the `encrypted` cast and `$hidden`. The test proves the raw column is not the plaintext, is longer than 100 characters, and the value is absent from `toArray()` and `toJson()`. The 012 report logs only ids and counts; the test proves name, phone and license_no are absent from the log.
- Table shapes match DATABASE-SCHEMA 5.1-5.6 and 6, including the one documented change (`document` NOT NULL). `vehicle_blocks.cleared_by` is RESTRICT (doc is silent; consistent with `created_by`).
- Seeds: shifts 1-3 and three app_settings keys, insert-if-missing, never overwritten (tested).
- Rollback on SQLite restores the original CHECKs (manual run above).

## Record for later tasks

- T-046 (daily recheck): always set `document`; resolve rows instead of deleting; `resource_id` has no FK (two parents), so orphan rows after a vehicle or crew delete must be handled (retention job).
- T-047 (migration 022): `crew_members.license_no` is still plaintext `varchar` and a plain string attribute with no cast until 022; encrypt it, make it `text`, add the cast, keep it hidden; the chunked, idempotent, ids-only-in-log rules apply. Also ensure `photo_path` stays on the private disk.
- T-064 (vehicle backend): validate year, odometer, contract dates, `ends_at > starts_at` and the clear-note rule in the API on both engines (F4); audit expiry edits with before/after (SOD-16); delete attachment files when the vehicle or attachment is deleted (DB cascade only removes rows); SEC-04 redaction; require depot type warehouse as an app rule; read the `vehicle_blocks` active set, not `vehicles.status`, for eligibility. Add `exists:` rules for depot and user if F1 is not fixed.
- T-065 (crew backend): `id_number` and `license_no` must be masked in lists and audit before/after payloads (audit diff must not store plaintext PII); leave `reason` may reveal health data, treat as PII; validate `to_date >= from_date` in the API.
- Migration 017 (T-043): add the `vehicle_blocks.trip_checklist_id` FK with SET NULL; `down()` drops it first.
- Open question: value of `checklist_critical_default`.
