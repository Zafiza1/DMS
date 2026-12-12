# T-041 QA review: migration 013 (free-text stops to locations)

Reviewer: qa-engineer (independent of the builder). Branch `feat/T-041-stops-to-locations`, commits 51b8c21 and 7899625. Review only; no source changed (mutations were reverted, `git status` clean apart from this file).

## Verdict: APPROVE WITH CHANGES

The migration is correct on the happy path, idempotent, atomic, and the rollback satisfies the T-039 F2 rule (every log row stamped). All six named tests exist and prove behaviour, on both engines. Three changes are required before merge: the rollback fails on large logs (F1), the 014 hand-off must be recorded (F2), and four mutants survive the test suite (F3). The rest are recommendations.

## Evidence

- SQLite: `artisan test --filter=Location` gave 30 tests, 23 passed, 7 PG-only skipped, 119 assertions, 0 failures. Full suite: 565 tests, 527 passed, 38 skipped, 3543 assertions, 0 failures.
- PostgreSQL 17: `PG_TEST_DATABASE=dms_t041qa_pgtest PG_FULL_SUITE=0 bash ci/pg.sh` gave pgsql group 38/38, 0 skipped. That group does NOT contain `LocationMigrationTest` (F4). I ran it by hand with `DB_CONNECTION=pgsql ... artisan test --filter='LocationMigrationTest|LocationsSchemaTest'`: 22/22 passed, 114 assertions, 0 skipped. Test database `dms_t041qa_pgtest` was left in place (throwaway).
- Throwaway probe test (deleted): 5000 stops over 1700 keys linked in 2.2 s, peak 66 MB, second run a no-op, rollback of the same data fine. 12 edge stops (blank, whitespace, unicode, NBSP) behaved as listed in F5. A rollback over 40000 log rows failed (F1).
- Mutation run (15 mutants, perl edit, test run, `git checkout` after each). Killed: lowercasing removed, created_at ordering removed, revive of rolled-back log rows removed, code sequence not advanced, `down()` stop guard removed, "edited" check removed, moved-stop check removed, partial stamping, reference scan removed, audit row removed. **Survived: M6 address `trim` removed, M7 `down()` live-log guard removed, M9 `whereNull('location_id')` removed from the link UPDATE, R2 `updated_by` edit test removed.** (M2, collapse of whitespace, was not applied by my regex; the dedupe test with tabs and double spaces covers it by reasoning.)

## Acceptance criteria coverage

| Criterion | Test | Proves behaviour? |
|---|---|---|
| 3 requests, same name/address in different case/whitespace give one location (`source=migration`, `LOC-M-000001`, `other`), all stops point to it | `test_dedupes_by_key` | Yes: separate requests, key hash, code list, type, source, active, distinct address stays separate, null address. |
| Re-run changes nothing | `test_rerun_is_noop` (+ `test_rerun_links_only_new_stops_and_reuses_the_location`) | Yes: row equality of locations, stops, log; code sequence not burned. |
| Contact, window, coordinates from the latest stop | `test_takes_contact_from_latest_stop` | Yes (3 stops, inserted out of order). Fails when the ordering is removed. |
| Each stop logged | `test_logs_each_stop` | Yes: entity type, field, old NULL, new JSON, not rolled back. |
| Rollback restores stops to NULL, deletes unreferenced migrated locations | `test_rollback_clears_unreferenced` | Yes, incl. master location untouched, audit row, second run no-op. |
| Referenced locations kept and listed; re-pointed stop left alone | `test_rollback_keeps_referenced_and_reports` | Yes for request stops and the "edited" (`updated_at`) path. Not for `vehicles.home_depot_id` or `updated_by` (F3). |
| T-039 F2: stamp `rolled_back_at` on every row incl. skipped | same two tests | Yes: 0 live rows after rollback, 4 rows kept; re-run after rollback revives rows but keeps the skipped stop stamped. |
| `down()` guards | `test_down_refuses_while_data_is_live_and_drops_the_column_when_clean` | Partly: the live-log guard is never exercised alone (F3). |
| Both engines | all, SQLite plus manual PG | Passes on both; CI group gap in F4. |

## Findings

### F1 (Medium, REQUIRED before merge): rollback fails on large logs (bind-parameter limit)

Evidence: `Migration013Rollback.php:74` runs `whereIn('id', $logs->pluck('entity_id')->all())` over every live log row in one query. Probe with 40000 log rows on SQLite: `SQLSTATE[HY000]: General error: 1 too many SQL variables`. SQLite's limit is 32766; PostgreSQL's native prepare limit is 65535. The failure is clean (inside the transaction, nothing changes) but the rollback is the emergency path and would be unusable above the limit. Per-stop UPDATEs (line 85) and one `exists` per location per FK column (line 118) are also one query each, slow but not wrong.
Fix: `foreach ($logs->chunk(500) ...)` for the stop lookup, and ideally one chunked UPDATE for the restored ids. Add a test that lowers the chunk (make it a class constant) or seeds above 100 rows.

### F2 (Medium, REQUIRED before merge): T-042 hand-off of `request_locations.location_id` must be written down

013 owns the column (deviation 1 is sound: 013 cannot link stops without it, and `hasColumn` makes `up()` idempotent). But DATABASE-SCHEMA §13 row 014 (line 575) and the T-042 backlog row still say 014 adds it. T-042 must: (a) guard its add with `Schema::hasColumn` (or skip it); (b) NOT drop `location_id` in 014 `down()`. Rollback order is 015, 014, 013: a 014 `down()` that drops the column would delete the link data and bypass the 013 guards and the "via procedure" rule in §13.4. (c) Keep 013's migration timestamp before 014. Fix: add one line to the T-042 acceptance block and edit §13 row 013/014 and §13.4 to say 013 adds the column. Not a code change in T-041.

### F3 (Medium, REQUIRED before merge): four surviving mutants, no test for chunking

- `down()` live-log guard (migration line 178) can be deleted and every test still passes, because the second guard (a stop still linked) fires first in the same scenario. Add: stops unlinked by hand, log row live, `down()` must throw.
- The "edited" rule `updated_by !== null` (Migration013Rollback.php:123) is untested (mutant R2). Add a location with `updated_by` set, `updated_at = created_at`, expect kept.
- `whereNull('location_id')` in the link UPDATE (line 128) is untested (mutant M9). It is the only protection if a stop is linked between the SELECT and the UPDATE. Add a test with a hook or accept as documented; at minimum see F6.
- `CHUNK = 100` is never crossed: no test has more than 100 stops or groups (my probe had 5000 and 1700, passing). Add a test with 250 distinct keys and 250 stops of one key (matches the "chunking" check in the T-040 review), plus a re-run.
- Reference scan is only tested for `request_locations`. Add a vehicle with `home_depot_id` pointing at a migrated location: expect kept (this proves the dynamic FK scan on both engines). Address `trim` (M6) is also unasserted: add a stop with padded address and check the stored value.

### F4 (Low, recommended): `LocationMigrationTest` is not in the `pgsql` group

The acceptance line says both engines. `ci/pg.sh` with `PG_FULL_SUITE=0` runs only group `pgsql` (38 tests) and never touches this class. I proved 8/8 plus the schema tests on PG by hand. Fix: confirm CI runs the full suite on PostgreSQL (I found no `PG_FULL_SUITE` in `.github`, so check the workflow), or add a thin `#[Group('pgsql')]` subclass in `tests/Feature/Pg/`.

### F5 (Low, recommended, product decision): blank names and addresses

Probe: stops `('', '')`, `('  ', '')`, `('', ' ')` collapse into ONE location with `name = ''` and `address = ''`. A nameless location will show in the master list. Null address and `''` already share a key (deviation 2 is sound, the column is NOT NULL, and `location_name` is NOT NULL so null names cannot exist). Unicode: `Ünï`/`ÜNÏ` merge (mb_strtolower); `ß` and `SS` stay separate (PG `lower` would also keep them separate, so engines agree); NBSP is collapsed. Invalid UTF-8 makes `preg_replace(...//u)` return null, so such a name becomes `''` in the stored name only (the key still differs by address). Fix: store a placeholder name such as `(tanpa nama)` when the normalised name is empty, plus one test. Do not change the key.

### F6 (Low, recommended): concurrency and memory

- Line 130 logs every id in `$stopIds`, even those the UPDATE did not change (a stop linked by something else in between). The log then claims a link that does not exist; rollback reports it as "moved to another location", so it is safe, only noisy. Fix: log only stops that now carry `$locationId`.
- Line 65 loads every unlinked stop into memory (`get()`); 5000 stops used 66 MB peak, so roughly linear. Fine for this data size; use `chunkById` and keep only ids plus the latest row per key if the table is large.
- Order by `created_at` places NULL first on SQLite and last on PostgreSQL; only matters for stops with NULL `created_at`. Add `coalesce` if such rows exist. Not a defect for normal data.
- Transaction scope is right: everything in one `DB::transaction` (savepoint inside the migration transaction on PG), rollback also one transaction including the audit row. `lockForUpdate` on `code_sequences` serialises code allocation on PG; a first-ever insert race would end in a PK error (safe).

### F7 (Low, accepted): rollback heuristics

"Edited" means `updated_by` set or `updated_at > created_at`; an edit in the same second as creation is missed (the migration creates all rows with one `$now`, so false positives do not occur). The scan covers every migrated location, not only those of this run, and every FK to `locations` (dynamic, so 014/017 additions are covered automatically; columns without an FK are invisible). Unconfirmed `--force` has no environment guard (CLI only). The non-`--force` abort is not tested: add one `expectsConfirmation(..., 'no')->assertFailed()` test.

### F8 (Info): deviations

1. Column in 013: sound, see F2. 2. `''` for null address: sound. 3. `LocationsSchemaTest` rolls 013 back before 010: required and correct (diff lines show it before `fleetDetail()->down()`). 4. `test_` prefix: matches the repo convention. 5. Three extra tests: useful (`test_rerun_links_only_new_stops...`, `test_command_and_migration_use_the_same_log_name`, down test). The name-equality test guards the duplicated constant; better to have the command read `NAME` from one place, low value.

## Checks passed

- Idempotence: re-run, re-run after rollback (location reused or recreated, log rows revived), stamped skipped rows stay stamped.
- Key matches DB §13.1 (`sha256(lower(name)|lower(address))`, trimmed and collapsed) and `insertOrIgnore` on the unique key.
- FK RESTRICT plus index on `location_id` created and dropped on both engines; `down()` throws without changing anything while data exists.
- T-039 F2 satisfied; 010 `down()` is not blocked after the procedure.
- No stops on deleted requests exist as a case: the model has no soft deletes and stops cascade with the request.

## Required before merge

F1, F2, F3. Recommended: F4, F5, F6, F7.

## Record for later tasks

- T-042: see F2 (guard the add, never drop `location_id` in 014 `down()`, keep order).
- A future rollback for 015 and 022 should chunk its `whereIn` on log ids (F1).
