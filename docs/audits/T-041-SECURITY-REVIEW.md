# T-041 Security Review: migration 013 (stops to locations) and `dms:migration-013-rollback`

Reviewer: security-engineer (independent; did not build). Date: 2026-12-11. Branch `feat/T-041-stops-to-locations`, commits `51b8c21`, `7899625`.
Scope: `git diff origin/main...HEAD` (migration 013, `Migration013Rollback`, `LocationMigrationTest`, the edit to `LocationsSchemaTest`). Spec: SPRINT-BACKLOG-S3 T-041 + notes, DATABASE-SCHEMA §13.1, §13.4, SECURITY-PLAN §6.1 (PII), §8 (roles and grants, audit), T-038 review F-audit finding on `dms:revoke-all-tokens`.

## Verdict: APPROVE WITH CHANGES

The forward migration is sound: idempotent, no raw SQL, no PII in `data_migration_log` (ids only), no PII in the audit row or console output, and it fails closed (a unique-key surprise rolls the whole transaction back). The rollback follows DB §13.1 and §13.4 for the cases the tests cover. Three changes are required before merge, all in the rollback command: an audit trail that says who ran it and why (F1), a lost-update and check-then-delete race against a live application (F2), and a delete scope wider than the migration's own log (F3). The rest are follow-ups.

Evidence run:
- `php -d memory_limit=2G artisan test --filter=LocationMigration` (SQLite): 9 tests, 9 passed, 77 assertions.
- Read the full migration, command, both test files, migration 010 (table shape, `down()` guards), `RevokeAllTokens`, `AuditLog`, DB §13/§13.1/§13.4, SECURITY-PLAN §3.4, §6.1, §8 and the permission matrix row `location:manage`.
- Not run: PostgreSQL CI (`ci/pg.sh`); concurrency findings below are from code reading and are reproducible with two sessions on PG at READ COMMITTED.

## Checklist against the focus areas

| Area | Result |
|---|---|
| SQL injection | None. No raw SQL anywhere in the three files. The dynamic FK scan (command:137-154) takes table and column names from `Schema::getTables()` / `getForeignKeys()` (catalog data, not user input) and passes them to `DB::table()` / `where()`, which quote identifiers. Migration values go through the query builder with bindings (migration:93-110, 128, 144, 147). |
| PII in `data_migration_log` | Clean. `old_value` is NULL, `new_value` is `{"location_id": uuid}` only (migration:141, 147-154). Matches DB §13.4a "ids, not values". |
| PII in audit row and console | Clean. Audit `after` holds counts only (command:97-103). Console prints stop ids, location ids and LOC-M codes, never names, addresses, contacts (command:49-55). No test pins this (F6). |
| PII copied onto `locations` | Specified: DB §13.1 says contact and window come from the latest stop. Audience is unchanged (SECURITY-PLAN §6.1: stop contacts are visible to all four web roles, and `location:view` is the same four). Retention is the open point (F6). |
| Authorization of the command | Console only, no HTTP route. Anyone with shell and DB credentials can run it. Nothing identifies or restricts the operator (F1, F7). |
| `LOC-M-*` collisions | No collision with factory/app codes (`LOC-######`, LocationFactory:18). Sequence is not reset by rollback, so a re-run issues new numbers (F8). Silent skip on a `code` conflict (F4). |

## Findings

### F1 (Medium, REQUIRED before merge): no operator, host, reason or forced flag in the audit row; no maintenance-mode check
`Migration013Rollback::handle` (command:33-58) and `rollback` (command:94-104) write `migration.013.rollback` with five counters and nothing else. `RevokeAllTokens` (RevokeAllTokens.php:32-52) records `operator`, `host`, `forced` and `reason`, and warns when the app is not in maintenance mode (RevokeAllTokens.php:19-21); T-038's review required exactly those keys for the same reason. This command is more destructive than token revocation: it deletes master data rows and rewrites request links. With `--force` (command:35) there is no second signal at all, and no `--reason`.
Impact: after an incident nobody can tell who rolled 013 back, from which host, or why; a forced run in production is indistinguishable from a rehearsal.
Fix:
1. Add `--reason=` (required when `--force`; refuse with FAILURE if empty) and record `operator` (`get_current_user()` fallback to env as in RevokeAllTokens), `host` (`gethostname()`), `forced`, `reason`, `app.env` and the DB `current_user` in the audit `after`. Keep ids out of values: `after` may also hold the kept/skipped counts it holds today.
2. Warn (as RevokeAllTokens does) when `! app()->isDownForMaintenance()`, and in `production` refuse unless the app is down or `--force` was given together with `--reason`.
3. Write the audit row even when `log_rows === 0`? Optional; at minimum audit refused/aborted production attempts via `Log::warning` without PII.
4. Tests: audit `after` has `operator`, `host`, `forced`, `reason`; `--force` without `--reason` fails and changes nothing.

### F2 (Medium, REQUIRED before merge): unconditional restore update and unlocked check-then-delete
(a) Lost update. The command reads the stop's current `location_id` once (command:74), compares in PHP (command:76-83) and then runs `UPDATE request_locations SET location_id = NULL WHERE id = ?` (command:85) with no `AND location_id = :expected`. If a user re-points the stop to another location between the read and the update (the app is not required to be down, see F1), their choice is overwritten with NULL. Under READ COMMITTED a transaction does not prevent this.
(b) TOCTOU on delete. `settleLocations` checks each FK column with `exists()` (command:117-121) and later deletes by id (command:130). A request created in that window that picks the migrated location (T-055 picker) is protected only by the FK. Today every FK to `locations` is RESTRICT (vehicles.home_depot_id, request_locations.location_id, locations.created_by/updated_by are on users), so the delete fails and the whole transaction, including the restored stops, aborts: safe, but the operator gets an unhandled `QueryException` and no report. Any future FK to `locations` with SET NULL or CASCADE (the plan allows `nullOnDelete` elsewhere, e.g. `locations.created_via_request_id`; T-043/T-044 add FKs) would turn the same race into silent loss of child data, because the scan will see it as "unreferenced" at check time.
Fix:
1. Make the restore conditional: `->where('id', $id)->where('location_id', $expected)->update(...)` and count the affected rows; if 0, report "moved since".
2. Lock before judging: `DB::table('request_locations')->whereIn('id', ...)->lockForUpdate()->get()` for the stops, and on PostgreSQL `LOCK TABLE locations IN SHARE ROW EXCLUSIVE MODE` (or lock the candidate location rows `FOR UPDATE`) before the reference scan. SQLite: the transaction is already exclusive for writers.
3. Delete atomically in one statement: `DELETE FROM locations WHERE id = ? AND NOT EXISTS (SELECT 1 FROM <t> WHERE <c> = locations.id) ...` built with the builder (`whereNotExists` per scanned column), so a late reference prevents the delete instead of racing it.
4. Wrap each location delete in a savepoint (`DB::transaction` nested) and turn a `QueryException` (FK violation) into a "kept: referenced concurrently" entry.
5. Test (PG-only if needed): stop moved after the read is left alone; a delete that hits an FK is reported as kept and the rest completes.

### F3 (Medium, REQUIRED before merge): delete scope is every `source='migration'` location, not the ones this log created; reference scan covers declared FKs only
`settleLocations` iterates `locations WHERE source='migration' AND migration_key IS NOT NULL` (command:115). That is wider than DB §13.1 ("delete `locations` with `source='migration'` that nothing references") in one way that matters: locations from an earlier 013 run whose log rows were stamped and whose location was kept (still referenced then) are candidates again the next time any live 013 log row exists. Such a location may by now be unreferenced only because a user cleared a request, yet be relied on by something the scan cannot see (see below), or be a location a Supervisor adopted without editing it (`updated_by` NULL, `updated_at = created_at`, for example only `is_active` untouched). The log tells exactly which locations this rollback owns; use it.
Scan completeness: `referencingColumns` (command:137-154) finds declared foreign keys only. It does not see a `location_id` stored without a FK, in JSON (plan snapshots, trip stop copies, ERP mapping payloads) or in `erp_partner_code` joins. `erp_partner_code` is covered indirectly by the edited check (ERP sync bumps `updated_at`), not by design. `Schema::getTables()` / `getForeignKeys($name)` are called with unqualified names (command:140-144); on PostgreSQL with more than one schema in the search path the scan can miss or mis-resolve a table.
Can a normal user get a needed location deleted? Not through this command (console only). A user who references a migrated location only protects it (keeps it), which can at worst delay a rollback. The realistic loss path is the scan blind spot above after later sprints add location references.
Fix:
1. Restrict candidates to `location_id` values taken from the live log rows' `new_value` (`$logs->map(json new_value.location_id)->unique()`), intersected with `source='migration' AND migration_key IS NOT NULL`.
2. Pass the schema-qualified name from `getTables()` (`$other['schema'].'.'.$other['name']` when present) to `getForeignKeys`.
3. Add a guard test in the test suite: every column named `*location_id` (or `home_depot_id`, any uuid column) in the migrated schema either has an FK to `locations` or is on an explicit allow-list in the test. Future sprints adding a non-FK location reference then fail CI instead of losing data.
4. Keep the "edited" test but also treat `is_active = false` or `erp_partner_code IS NOT NULL` as edited.

### F4 (Low, recommended in this task): `insertOrIgnore` hides a `code` conflict; whitespace-only stops create a junk location
`insertOrIgnore` (migration:113) maps to `ON CONFLICT DO NOTHING` / `INSERT OR IGNORE`, which on SQLite swallows any unique violation and on PG (without a target) any unique violation, including `locations.code` (a manually created `LOC-M-000001`, or code_sequences reset by an operator). The row is skipped, `$ids[$key]` is then undefined (migration:126) and the run dies with an "Undefined array key" `ErrorException` that rolls the transaction back. It fails closed, but the message is useless to the operator and `code_sequences` is rolled back with it.
Separately, stops whose name and address are both empty or whitespace normalise to the same key (`sha256('|')`, migration:49-54) and become one location with `name = ''`.
Fix: use `upsert([...], ['migration_key'], [])` semantics (conflict target `migration_key` only) so a code clash raises; or insert one by one and catch. Skip (leave NULL, count and report) stops with an empty normalised name, or give them an explicit name and review marker. Test both.

### F5 (Info, positive): idempotence, key, and down() guard
The unique `migration_key` plus re-read by key (migration:116-122) makes a concurrent or repeated run safe; log rows are insert-or-ignore with revive of rolled-back rows (migration:138-155); `down()` refuses while live 013 log rows or linked stops exist (migration:178-184) and the 010 guard covers the rest. No change required.

### F6 (Low): PII is clean in logs; pin it with a test; retention of copied contacts is open
Add a test that runs 013 and the rollback with distinctive contact names/phones and asserts none appears in `data_migration_log` (any column), the `audit_logs` row, or `Artisan::output()`. For retention: SECURITY-PLAN §6.1 keeps stop contacts "with the request", but a migrated location copies the contact of one stop for good (one requester's contact becomes shared master data). Record: location contact retention and the "contact of latest stop may belong to another requester" caveat belong to Q-S7-3 and T-055 (location edit and duplicate review). No code change in T-041.

### F7 (Info for T-046): grants; the command and `down()` need owner rights
Under `dms_owner`/`dms_app` (SECURITY-PLAN §8):
- 013 `up()` and `down()` run `ALTER TABLE request_locations` (add column, FK, index), so migrations need `dms_owner`. The data step inside `up()` then also runs as owner; fine.
- `dms:migration-013-rollback` needs `UPDATE request_locations`, `UPDATE data_migration_log`, `DELETE locations`, `INSERT audit_logs`. The plan has "no hard delete of locations for any role" (permission matrix row `location:manage`) and `data_migration_log` should not be writable by the web role. T-046 should therefore not grant `dms_app` `DELETE` on `locations` or `UPDATE` on `data_migration_log` for this command.
- Required for T-046 (deploy/db/grants.sql and its tests): `dms_app` has no `DELETE` on `locations`, no `UPDATE`/`DELETE` on `data_migration_log`; the runbook runs the command with the owner connection (`DB_USERNAME=dms_owner`).
- Recommended in the command (can be added with F1): refuse in production unless `current_user` is the owner role (config `database.owner_role`), consistent with SECURITY-PLAN §8 "retention deletion only as owner in an audited maintenance command". The PG grant test (T-060) should assert the command fails as `dms_app` and passes as `dms_owner`.
- Catalog reads used by the FK scan work for both roles.

### F8 (Low, T-042 / T-055 / T-062): sequence, free-text sync and cutover runbook
- `code_sequences` keeps its `LOC-M` counter after a rollback, so a re-run issues `LOC-M-000004...` rather than reusing numbers. Acceptable (codes are identifiers, not contiguous); T-062 rehearsal should expect it. The backlog acceptance text shows `LOC-M-000001` for a first run only.
- T-055 (request_form locations) must use a prefix other than `LOC-M` and must not reuse `code_sequences` row `LOC-M`; add a test there.
- The rollback relies on the stops still carrying their free-text name and address. T-042/T-055 must keep those columns populated (DB §13.1: dropping columns is out of plan) or the rollback loses the place text. Record it in T-055.
- Cutover runbook (T-062) must state: run 013 and its rollback with the app in maintenance mode (see F1/F2), take the pre-migration backup first (SECURITY-PLAN T-73).

### F9 (Low, optional follow-up): the forward migration is not summarised in `audit_logs`
`up()` writes N `locations` rows and N stop updates with only the `data_migration_log` as trace (migration:112-132). DB §13.1 does not require an audit row (§13.2 does for 015), and SECURITY-PLAN §8 lists `migration.rollback` as the cutover audit action; consider one `migration.013.applied` row with counts (locations created, stops linked) for symmetry and for the T-062 dry-run report. Not required.

## Summary table

| # | Severity | Status | Where to fix |
|---|---|---|---|
| F1 | Medium | REQUIRED before merge | T-041 (command: audit keys, `--reason`, maintenance-mode check) |
| F2 | Medium | REQUIRED before merge | T-041 (conditional restore, locks, atomic delete, savepoint) |
| F3 | Medium | REQUIRED before merge | T-041 (log-derived candidates, qualified FK scan, non-FK guard test) |
| F4 | Low | Recommended in T-041 | T-041 |
| F5 | Info | None | n/a |
| F6 | Low | Test now (T-041); retention follow-up | T-041 test; Q-S7-3 / T-055 |
| F7 | Info | Follow-up | T-046 (grants), T-060 (grant test) |
| F8 | Low | Follow-up | T-055, T-042, T-062 |
| F9 | Low | Optional | T-041 or T-062 |

Re-review: after F1 to F3, re-run `LocationMigration` tests on SQLite and `ci/pg.sh`; the security-engineer will check the audit keys, the conditional update and the candidate scope in the diff only.
