# T-043 QA review: migrations 016 (ERP tables) and 017 (readiness tables, checklist seed, `checklist_critical_default`)

Reviewer: qa-engineer (independent of the builder). Branch `feat/T-043-erp-readiness-tables`, commits 4b3718f, e65f1fa, f1dd0e5 (graphify commit ignored). Review only; no source changed. Every mutation was reverted with `git checkout`, and the only uncommitted files are `docs/audits/T-043-QA-REVIEW.md` (this file) and `docs/audits/T-043-BACKEND-REVIEW.md` (the other reviewer's). A temporary probe test was deleted after use.

## Verdict: APPROVE WITH CHANGES

I found no defect in the migrations. Both are correct against DATABASE-SCHEMA 3.2, 7, 9, 11, 13 and the T-043 row of SPRINT-BACKLOG-S3 section 4. The named acceptance tests exist and prove behaviour (`one_active_run`, `cursor_owner_set_null`, `seed_items_present`, `critical_flags_set`, `down_removes_seed`, the `vehicle_blocks.trip_checklist_id` SET NULL test, and `checklist_critical_default = false`). The SQLite table rebuild is correct in practice. The changes required are test gaps, found by mutation. Several real regressions pass the suite on both engines: F1 (the rebuild losing rows), F2 (counters), F3 (the down() seed-removal rule), F4 (failures table). No production code needs to change.

## Evidence

- SQLite: `phpunit --filter 'ErpSchemaTest|ReadinessSchemaTest|FleetDetailSchemaTest'`: 57 passed, 0 failed (baseline for every mutant).
- PostgreSQL 17: `PG_TEST_DATABASE=dms_t043qa_pgtest PG_FULL_SUITE=0 bash ci/pg.sh`: negative control failed as required, `pgsql` group 85 passed, 0 failed, 0 skipped, 676 assertions. The builder's full PG run of 766 was not repeated.
- Real migration runner on a fresh SQLite file (`migrate:fresh --step`, then `migrate:rollback --step=4`, then `migrate`) and on PG (same sequence): all DONE, no error.
  - SQLite: `request_warnings` and `vehicle_blocks` DDL, indexes (including partial `uq_rw_open`, `idx_vb_active_vehicle`) and `pragma foreign_key_list` after rolling back 016 and 017 are **byte-identical** to a database migrated only to 015. After up the only differences are the two added FK clauses. Nothing else in the DDL changed.
  - PG: `pg_dump -s` after migrate, after rollback and after migrate again: the dumps after the first migrate and after the re-migrate are identical (apart from the random `\restrict` token). After rollback no ERP or readiness table and neither FK remains.
- Temporary probe test (deleted): put 3 `request_warnings` rows and 3 `vehicle_blocks` rows in place with 016 and 017 rolled back, ran up, down, up, down, up with `foreign_keys` on. Rows byte-equal after each step, `pragma foreign_key_check` empty, `uq_rw_open` still enforced, parent `distribution_requests` untouched, DDL after down equal to DDL before up. No other table references the two rebuilt tables, so there is no cascade to worry about (grepped all migrations). The rebuild is sound; the problem is that no committed test would notice if it were not (F1).
- Mutation probes: about 70 mutants (about 55 on SQLite, about 15 re-run on PG). Most were killed. The survivors are listed in the findings below; those that survive only on SQLite and are killed by the PG test are in F5.

## Acceptance coverage

| Criterion | Test | Proves behaviour? |
|---|---|---|
| One queued/running run per system | `ErpSchemaTest::test_one_active_run` (+ PG `uq_erp_run_active ...`) | Yes. Killed: predicate dropped, predicate narrowed to one status (queued next to running accepted), non-unique index. |
| Cursor owner SET NULL | `test_cursor_owner_set_null` | Yes. Asserts the cursor row count first, so CASCADE is caught (killed). |
| Seed has nine items, stable order | `test_seed_items_present` | Yes. Killed: duplicate `sort_order`. |
| Critical flags | `test_critical_flags_set` | Yes. Killed: one flag flipped. |
| Down removes the seed, and the setting only when 017's own | `test_down_removes_seed`, `test_down_keeps_a_setting_a_user_has_changed` | Partly: see F3. |
| `vehicle_blocks.trip_checklist_id` SET NULL | `test_vehicle_block_checklist_fk_is_set_null` + PG | Yes. Killed: CASCADE, RESTRICT, no FK on SQLite; CASCADE on PG. |
| `checklist_critical_default = false` | `test_checklist_critical_default_is_false`, `FleetDetailSchemaTest` edit, PG `test_seed_on_postgres` | Yes. Killed: seed `true` (3 tests on SQLite, 2 on PG). |
| CHECKs (auth_type, interval boundary 4/5, trigger, status, outcome, kind, status, four-eyes, result) | `ErpSchemaTest`, `ReadinessSchemaTest`, PG 23514 tests | Yes for these. Killed: auth_type, `>= 5` to `> 5`, trigger/outcome/result widened, four-eyes dropped or loosened. Counters: see F2. |
| Partial unique `uq_cic_pending` | `test_change_proposal_rules`, PG | Yes. Killed: predicate dropped, predicate changed. |
| Down refuses with rows | `test_down_refuses_*` (both engines) | Yes. Killed: three of the four operational tables removed from the guard; the fourth, `trip_checklist_results`, is an equivalent mutant (rows imply a checklist row through the CASCADE FK), and the ERP list is equivalent because every ERP table implies an `erp_connections` row through RESTRICT FKs. |
| SQLite rebuild keeps CHECKs, FKs, indexes | `test_sqlite_rebuild_of_*` | Structure yes (killed: indexes skipped, `uq_rw_open` skipped). **Data no**: F1. |
| migrate, rollback, migrate | `test_down_and_up_again_*`, `test_down_drops_the_block_foreign_key_and_up_restores_it`, PG `test_down_and_up_again_on_an_empty_schema` | Yes for the FK and the tables. |

## Findings

### F1 (Medium): the SQLite rebuild is not tested with data, so row loss would go unnoticed
`2026_12_05_160000_016_create_erp_tables.php:270` and `2026_12_05_170000_017_create_readiness_tables.php:310` (`INSERT INTO "{table}__rebuild" SELECT * FROM "{table}"`).
Evidence: mutant that deletes the `INSERT ... SELECT` statement (the rebuilt table would be empty) in 016: **all 57 tests pass**. Same in 017: **all pass**. Every existing test runs the rebuild on an empty table (`RefreshDatabase` migrates an empty database; `test_down_and_up_again_restore_the_request_warning_foreign_key` even runs `DB::table('request_warnings')->delete()` before `up()`, and `test_down_drops_the_block_foreign_key_and_up_restores_it` deletes its block before `up()`). The production database is PG, so this is a dev and CI engine risk, but the rebuild is the only hand-written, regex-driven code in the task. My temporary probe shows it is correct today.
Required fix: one SQLite-only test per migration (or one shared) that rolls back, inserts several rows into `request_warnings` (open and resolved, with `data`) and `vehicle_blocks` (with `trip_checklist_id` null), runs `up()` and asserts the rows are byte-equal; run `down()` and assert the same again, and that `pragma foreign_key_check` is empty. Also assert the table DDL after down equals the DDL before up (capture `sqlite_master` before up; this already holds). Probe code is trivial and available on request.

### F2 (Medium): only one of the six counter CHECKs is tested on each engine, and never the same one
`2026_12_05_160000_016_create_erp_tables.php:142`.
Evidence: mutant `CHECK (docs_failed >= 0 AND docs_warned >= 0)` (drops docs_read, docs_created, docs_updated, docs_skipped): **passes on SQLite and on PG**. SQLite tests only `docs_failed = -1`, PG tests only `docs_warned = -1`. Mutant keeping only docs_failed is killed by PG; keeping only docs_warned is killed by SQLite, so the single-column mutants are caught but the four-column loss is not.
Required fix: loop over all six names in `test_run_checks_and_foreign_keys` (SQLite) and in the PG 23514 test, asserting -1 is rejected and 0 is accepted. Add `docs_read = 0` as the accepted boundary.

### F3 (Medium): the `down()` rule "delete the setting only while it is still the 017 seed" is under-tested
`2026_12_05_170000_017_create_readiness_tables.php:105`.
The rule has three conditions (`key`, `updated_by IS NULL`, `value = false`). Evidence:
- drop `->whereNull('updated_by')`: **passes on both engines**. The tests only change value and updated_by together (`['value' => true, 'updated_by' => ...]`), so the value check hides the missing attribution check. A value left at `false` that a user has saved (updated_by set) would be deleted.
- drop `->where('key', ...)`: **passes on both engines**. Every other 011 setting has a non-false value, so nothing else matches, but any future false-valued unattributed setting would be deleted by a rollback of 017.
- drop the `value = false` condition: killed on PG only (`test_down_removes_the_seed_and_only_what_017_seeded`), **survives on SQLite**. Cause: `test_down_keeps_an_existing_setting_on_up...` (the odd name aside) and `test_down_keeps_a_setting_a_user_has_changed` both set updated_by.
Required fix, in `ReadinessSchemaTest` (both engines in the PG test): (a) value false, updated_by set, then down: setting kept; (b) value true, updated_by null, then down: setting kept; (c) insert an unrelated key with value false and updated_by null, run down: that row survives.

### F4 (Low): `erp_sync_failures` tests have two blind spots
`ErpSchemaTest.php:203-217`, `2026_12_05_160000_016_create_erp_tables.php:206, 211`.
- `assertNull(DB::table('erp_sync_failures')...->value('last_run_id'))` also passes when the row has been cascade-deleted (`value()` returns null for no row). Mutant `last_run_id ... ON DELETE CASCADE`: **passes on SQLite** (killed on PG by the delete-action test). The sibling cursor test avoids this by asserting the row count first.
- `UNIQUE (system, doc_type, doc_no)` changed to `UNIQUE (system, doc_no)`: **passes on both engines**. The test only varies `system` and `doc_no`; the default `doc_type` is the same on every row.
Required fix: assert `count() === 1` before the null check, and add a row with the same system and `doc_no` but another `doc_type` that must be accepted.

### F5 (Low): foreign key delete actions are proven on PG only for many columns
Mutants that survive the SQLite tests and are killed by `ErpSchemaPgTest` / `ReadinessSchemaPgTest::test_foreign_key_delete_actions`: `erp_sync_run_items.distribution_request_id` SET NULL to CASCADE (also cursor/failures `system`, `retried_by`, `erp_connections.updated_by`, `last_run_id`), and RESTRICT to CASCADE on `trip_check_ins.trip_id`/`crew_member_id`, `trip_loading_checks.plan_id`, `checklist_item_changes.requested_by`/`decided_by`, `checklist_items.updated_by`. Acceptable as long as the PG job is a required gate (the builder's evidence shows it is run); the `pgsql` group has no skip path with `CI_REQUIRE_PG=1`. No change required; note for the record. Cheap improvement: delete the parent in the SQLite tests for the few that carry business meaning (run items SET NULL on request delete).

### F6 (Low): the "no DB default on `checklist_items.critical`" rule and two schema details are not asserted
- DATABASE-SCHEMA 9.1 states there is no DB default on `critical` (the service reads `checklist_critical_default`, PO decision 2026-12-12). Mutant adding `DEFAULT true` to `checklist_items.critical`: **passes on both engines** (the PG column test checks only `NOT NULL`). A default of true would silently bypass the decision.
- Index `trip_checklists (vehicle_id, received_at)` (9.2): mutant dropping it **passes on both engines** (no assertion on either).
- `checklist_items.is_active` default true: killed on PG, **survives on SQLite** (the seed inserts it explicitly).
Required fix: in the PG column test assert `column_default` is null for `critical`; assert the index definition (PG) and index name (SQLite); assert the default `is_active` with an insert without it on SQLite.

### F7 (Info): `down()` refusal tests do not name the table
Both `test_down_refuses_while_*` loops assert only `'016 down refused'` / `'017 down refused'`. Because of the FK implications noted above no surviving mutant results, but asserting `$table` in the message would document which guard fired and kill future list edits. Optional.

### F8 (Info): "template customised" depends on `updated_by`
`017` `down()` treats a seed item as untouched unless `updated_by` is set. A direct edit that does not set `updated_by` (label, `critical`, `is_active`) is dropped with the table, with no refusal. The T-0xx template service must always set `updated_by`; worth one line in the service task. No change to this task.

## Boundaries and determinism

- Boundaries checked and covered: `interval_minutes` 4 rejected / 5 accepted; `consecutive_failures` 0 rejected / 1 accepted (killed both `>= 0` and `>= 2` mutants); counters `-1` (see F2); four-eyes self-confirm rejected, different person accepted, NULL accepted; `uq_erp_run_active` with each status.
- Determinism: fixtures use random UUIDs and `now()`; no test depends on ordering, wall-clock windows or shared state beyond `RefreshDatabase` / `DatabaseTransactions`. The seed assigns random UUIDs per run but fixed `item_key`, `label`, `critical`, `sort_order`. Two consecutive SQLite runs of the filtered set gave identical results (57/57).
- Idempotency: `seed()` uses insert-if-missing and is covered (`test_seed_runs_again_without_overwriting_an_edit`, `test_down_keeps_an_existing_setting_on_up...`). My attempt to mutate it to an upsert did not apply (not a gap in the code under test).
- Observations with no action: no CHECK ties `checklist_item_changes.status` to `decided_by` (the spec does not ask for one); PG `up()` would fail if `request_warnings` already held a non-null `raised_by_run_id` (014 left it plain and nothing writes it; the builder's test for the empty case is enough).

## Required before merge

1. F1, F2, F3 (tests only).
2. F4, F6 (tests only, a few lines each).

F5, F7, F8 optional. No production code change required. Re-run SQLite and `ci/pg.sh` after the test changes.
