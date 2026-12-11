# T-039 QA review (independent)

Branch `feat/T-039-locations-migration` (8515ba4, c6ffb33). Reviewer: qa-engineer. No source changed.

## Verdict: APPROVE WITH CHANGES

The schema matches DATABASE-SCHEMA section 4 and 13 in columns, types, nullability, defaults, indexes and FK delete rules. All named backlog tests exist and pass. The changes needed are test-strength and documentation items; none block the migration itself.

## Evidence
- `php artisan test --filter=Location` (SQLite): 18 tests, 12 passed, 6 skipped (PG-only), 34 assertions.
- `PG_TEST_DATABASE=dms_t039qa_pgtest PG_FULL_SUITE=0 bash ci/pg.sh`: pgsql group 18/18, 62 assertions, 0 skipped.

## Acceptance coverage
| Criterion | Test | Verdict |
|---|---|---|
| unique `code` | `test_code_is_unique` | proves it (UniqueConstraintViolationException) |
| unique `erp_partner_code` when set, many NULLs | `test_erp_partner_code_is_unique_when_set...` | proves it on SQLite; on PG only index name existence is checked (F3) |
| `migration_key` unique | `test_migration_key_is_unique...` | proves it |
| log unique `(migration, entity_type, entity_id, field)` | `test_data_migration_log_key_is_unique_per_entity_and_field` | proves migration, entity_id, field; `entity_type` never varied (F4) |
| up/down/up | `test_up_down_up_round_trip` | ok |
| `down_refuses_when_referenced` | SQLite and PG versions | ok, would fail if guard removed |
| type/source CHECK | SQLite + PG tests | ok |
| lat/lng range | PG only | ok on PG; not enforced on SQLite (D1) |

## Findings

1. MEDIUM, test proves nothing: `LocationsSchemaTest.php:91` `test_created_by_is_restricted_and_created_via_request_nulls_out`. The body only creates a location with a user and reads the relation; it never deletes the user or the request. Passes with any FK rule, or none. Fix: on SQLite delete the user (expect QueryException, row intact) and delete a distribution request referenced by `created_via_request_id` (expect NULL); confirm `PRAGMA foreign_keys` is on in the test connection. Otherwise rename the test to what it checks and rely on the PG information_schema test (`LocationsSchemaPgTest.php:106`, which is correct).

2. MEDIUM, documentation drift from deviation 2: the log guard (`...010...php:92`) makes `down()` refuse while any `data_migration_log` row has `rolled_back_at IS NULL`. DATABASE-SCHEMA section 13 row 010 says only "fails if referenced". Risk: T-041/T-042 rollback procedures that "list and leave alone" moved-on rows may never stamp `rolled_back_at`, which would strand 010 rollback forever. Fix: add the guard to schema doc row 010 and section 13.4, and add to T-041/T-042 acceptance that every log row they process or deliberately skip is stamped (or the skip is recorded another way). Guard itself: accept.

3. LOW, PG uniqueness only checked by name: `LocationsSchemaPgTest.php:82` asserts index names exist but not `indisunique`; `erp_partner_code` and `migration_key` duplicates are not attempted on PG. Fix: query `pg_index.indisunique` for the three unique indexes (or attempt a duplicate insert for each, using the existing `failCode` helper, expecting 23505).

4. LOW: `entity_type` is never varied in the log unique test, so a mutation of the index to drop it would pass. Fix: add one insert with same migration/entity_id/field and a different `entity_type`, expecting success.

5. LOW: defaults not proven. Factory sets `source` and `is_active` explicitly (`LocationFactory.php`), and both tests insert them explicitly, so `source default 'master'` and `is_active default true` are untested. Fix: one raw insert omitting both and assert the stored values (both engines).

6. LOW: nullability and the composite index `(is_active, type)` on SQLite are untested (`address NOT NULL`, `name`, `code`); PG checks only `address`. Fix: insert with missing `address` expecting QueryException; assert the `(is_active, type)` and `region` indexes via `Schema::getIndexes`.

7. LOW, down() on empty referencing tables (deviation 3): when a later table (e.g. 011 `vehicles.home_depot_id`) has the FK but no rows, the guard passes, `data_migration_log` is dropped, then `DROP TABLE locations` fails with a raw error on PG. Migrator wraps in a transaction on PG, so state is restored; on SQLite FKs are not blocking drops, so a referencing table is left dangling. Accept (matches doc: 010 is rolled back last); optional fix: check `Schema::getForeignKeys` for any referencing table and refuse with the clear message regardless of rows.

## Declared deviations
- D1 SQLite enum() varchar(255) and no lat/lng CHECK: ACCEPT. Builder cannot add CHECK post-create; PG has them (verified); API must validate range. Add to the T-055 acceptance that the API validates -90..90 / -180..180 and type/source.
- D2 log guard: ACCEPT with change (F2).
- D3 guard only on referencing rows: ACCEPT (F7 optional).
- D4 filename after 018a: ACCEPT. Backlog line 47 says timestamps are assigned at merge in 010..022 order; 018a touches only tokens/sessions, no dependency on locations; no other branch has a migration between them. Constraint for later work: 011-015 and 021 must be named after `2026_12_05_100000`, and 011 (`vehicles.home_depot_id`) and 014 (`request_locations.location_id`) depend on this file preceding them.
- D5 enums: ACCEPT. Values match the schema CHECK sets exactly. Note that reading a row with an out-of-set value (SQLite varchar) throws ValueError; fine since writes are constrained.
- D6 `migration_key` not fillable: ACCEPT; T-041 uses insertOrIgnore / query builder.

## Schema versus doc (checked, no defects)
All columns, lengths (code 30, name 200, type/source 15, city/region 80, contact 120/30, erp 60, key char 64), numeric(10,7) matching `request_locations.lat/lng`, nullability, FKs (created_by/updated_by RESTRICT, created_via_request_id SET NULL), indexes (region, `(is_active,type)`, three uniques) and `data_migration_log` (json old/new, uuid entity_id, unique key) agree. Factories (`LocationFactory`, `DataMigrationLogFactory`) produce valid rows on both engines (used throughout the passing tests); location codes are `fake()->unique()` so no collisions.
