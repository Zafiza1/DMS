# T-042 Security Review: migrations 014/015 (request intake columns, data migration) and `dms:migration-015-rollback`

Reviewer: security-engineer (independent; did not build). Date: 2026-12-12. Branch `feat/T-042-intake-columns`, commits `2ec5351`, `645dbf8`.
Scope: `git diff origin/main...HEAD -- backend` (migrations 014 and 015, `Migration015Rollback`, `DistributionRequest`/`RequestAttachment`/`RequestWarning` models, the 3-line change in `DistributionRequestController::store()`, `DistributionRequestFactory`, `RequestIntakeSchemaTest`, `RequestDataMigrationTest`, `Pg/RequestIntakePgTest`). Spec: SECURITY-PLAN, DATABASE-SCHEMA §3.1, §3.2, §13, §13.2, §13.4, CR-0001 §3a, and the bar set by `T-041-SECURITY-REVIEW.md`.

## Verdict: APPROVE WITH CHANGES

The design is sound. The data pass is state based, idempotent, transactional, logs before it changes, never writes reason text to `audit_logs`, and fails closed on a concurrent edit. The rollback meets the T-041 bar on guards (maintenance mode, required `--reason`, `--force` does not waive the reason, operator/host/forced/reason/env/db_user in the audit row, ids-only console output, conditional per-field `UPDATE`, every live log row stamped). `down()` refusals are correct and tested. Mass assignment is not reachable from any current HTTP path, and the nullable `requester_user_id`/`department_id` do not open any policy (they fail closed).

Two changes are required before merge (F1, F2); both are small. F3 to F8 are recommended or tracked for T-056/T-046.

Evidence run:
- `php -d memory_limit=2G artisan test --filter='RequestIntakeSchema|RequestDataMigration'` (SQLite): 32 tests, 32 passed, 277 assertions.
- PoC for F1: `emergencyReason("a" . str_repeat(" ", 600) . "z")` returns a 500-character string whose trimmed length is 1 (run with the migration class loaded).
- Read in full: both migrations, the command, the model/controller/factory diff, `DistributionRequestPolicy`, `DistributionRequestResource`, `RequestService` (`TRANSITION_ATTRIBUTES = ['priority']`), the update path in the controller (explicit `only()` whitelist), the test method list, DB §3.1, §13.1 to §13.4, T-041 review.
- Not run by me: `ci/pg.sh` (builder reports pgsql 51/0 and full PG 657/0). The PG-only findings below come from code reading; F1 is reproducible on PG with the PoC row as `emergency_reason`.

## Checklist against the focus areas

| Area | Result |
|---|---|
| Rollback guards | Pass. Maintenance mode refused first (command:41), reason required even with `--force` (command:47-56), confirm unless forced, idempotent "nothing to roll back". Operator-supplied reason is stored (see F2 on length and operator identity). |
| Audit completeness | Mostly pass. Run row has operator, host, forced, reason, env, db_user and counts; one `request.migration_reverted` per restored request (field names only). Gaps: skipped ids not persisted, per-request rows have no link to the run, operator identity (F2). Forward pass has per-request `request.migrated` but no run-level row (F7). |
| PII/reason text in audit and log | `audit_logs`: clean (test pins "no reason text", RequestDataMigrationTest:246). Console: request ids and field names only. `data_migration_log` holds the full original `emergency_reason`: acceptable, see F9. |
| ERP dedupe key | `uq_dr_erp_key` is correct (key excludes revision, partial on `source='erp'`, created identically on both engines). Integrity of the `source` discriminator is one-directional only (F4). |
| source/channel CHECKs | Named CHECKs on PG, `enum()` CHECK on SQLite. Fine. |
| `entered_by`/`submitted_by` attribution | Set from the authenticated user, never from input (controller:46-52). `$fillable` contains them, not reachable today (F5). |
| Nullable requester/department vs policies | Fail closed today; SoD becomes vacuous for ERP and incomplete for on-behalf entry (F6). |
| PG-only cross-column CHECKs | Acceptable gap if production is PostgreSQL (DB §18). SQLite relies on the API. See F4 for the missing reverse CHECKs. |
| Production guard | Present, placed correctly (only when rows need migrating). Too narrow on environment name (F7, view on Q3). |
| Transaction and locking | Single transaction, `FOR UPDATE` on PG per chunk, conditional updates with row-count check. Rollback run is not mutually exclusive with a second run (F3). |
| `down()` refusals | Pass. 014 refuses with live 015 log rows, ERP rows, NULL requester/department, non-empty `request_warnings`; 015 refuses with live log rows; nothing changes on refusal. |

## Findings

### F1 (Medium, REQUIRED): the 500-character cut can leave fewer than 10 non-blank characters and abort the migration on PostgreSQL
`015_request_data_migration.php:66-75`. `emergencyReason()` trims, checks the length of the trimmed text, then cuts with `mb_substr($reason, 0, 500)` and does not trim again. For an `emergency_reason` such as `"a" + 600 spaces + "z"` the cut result is `"a"` plus 499 spaces. PG CHECK `distribution_requests_urgent_reason_length` uses `btrim` and requires 10 to 500, so the `UPDATE` at line 174 raises a check violation and the whole transaction (all requests) rolls back. The migration is fail-closed (nothing half applied), but a single odd row blocks the deploy, and SQLite (no CHECK) hides it in dev. Only the plain branch is exposed (the `[migrasi] ` branch keeps its 10-character prefix inside the cut).
Evidence: PoC above returns 500 characters, trimmed length 1.
Fix: after the cut, `rtrim`; if the trimmed length is below `MIN_REASON`, use `REASON_PREFIX.` plus the trimmed cut text (or `REASON_EMERGENCY_BLANK` when empty), then cut again to 500 and re-trim. Add a unit test with the PoC string and a PG test row that runs the migration over it (the full original stays in the log).

### F2 (Low-Medium, REQUIRED, bar from T-041 F1): rollback audit leaves out who really ran it, which fields were skipped, and bounds the reason
`Migration015Rollback.php:48, 116, 141, 144, 209`.
1. `operator` is `get_current_user()`, which in PHP returns the owner of the running script, not the invoking user. On a deploy host this is typically the deploy or web account for every operator. T-041 accepted the same helper; fix both in one shared helper: prefer `SUDO_USER`, `LOGNAME`/`USER`/`USERNAME`, then `posix_getpwuid(posix_geteuid())['name']` (when available), then `get_current_user()`.
2. The skipped list (request id, field, reason) exists only in the console and the returned array. Every live log row is stamped `rolled_back_at`, including skipped ones, so afterwards nobody can tell from the database which requests were left alone and why. Store the skipped list in the run audit row `after.skipped` (ids, field names and the fixed reason strings only, no values), capped (for example 1000 entries plus `skipped_truncated: true`).
3. `--reason` is free text with no length cap or control-character filter and is stored as is in a JSON column and echoed nowhere. Cap at 500 characters and strip control characters (`/[\x00-\x1F\x7F]/`). Tell the operator in the prompt not to put personal data in it.
4. The per-request `request.migration_reverted` rows have no operator and no run reference (`actor_user_id` is NULL). Add `run_at` (the shared `$now`) or the run audit id to `after` so a request's history links to the run row. Optional if 2 stores the time.
Tests to add: operator is not the empty string; skipped list present in the run audit and contains ids only; over-long reason is cut.

### F3 (Low, recommended): two concurrent rollback runs are not mutually exclusive
`Migration015Rollback.php:96-104`. The log rows are read without a lock; only the request rows are locked (PG). A second run started while the first is open reads the same live log rows, blocks on the request locks, then proceeds after commit: the conditional updates protect the data (status no longer matches, so the fields are reported "left alone"), but it writes a second `migration.015.rollback` audit row and per-request rows with confusing counts. Maintenance mode makes this unlikely, hence Low.
Fix: on PG take `pg_advisory_xact_lock(hashtext('dms:migration-015-rollback'))` at the start of the transaction, or add `lockForUpdate()` on the log select. Test on PG: second run after the first reports "nothing to roll back".

### F4 (Medium, recommended in this task; one-line CHECKs): the `source` discriminator is only enforced one way
`014_request_intake_columns.php:134-135`. The CHECKs say "manual rows have `entered_by`" and "ERP rows have the whole key". Nothing stops: an ERP row with `entered_by` set (DB §3.1 says NULL for ERP, always, and the SoD rule keys off NULL), or a manual row carrying `erp_*` values. The second case does not break dedupe (the partial unique index only covers `source='erp'`) but it can mislead any lookup by `erp_doc_no` that forgets to filter on `source`, and it is the cheapest way for a bug or a future import path to make a human row look ERP-owned. Neither direction is reachable from HTTP today (F5).
Fix (PG, same pattern as the existing CHECKs; amend DB §3.1 in the same change): `CHECK (source <> 'erp' OR entered_by IS NULL)` and `CHECK (source = 'erp' OR (erp_system IS NULL AND erp_doc_type IS NULL AND erp_doc_no IS NULL AND erp_revision IS NULL AND erp_payload_hash IS NULL))`; add both names to the `down()` list and to `test_named_checks_exist`. If the DB owner prefers to defer, record it as a T-056 precondition.
Also note for the T-056 importer (not a defect here): the unique key is case and whitespace sensitive, so the importer must store `erp_doc_no` in one normal form (the human form goes in `erp_doc_no_display`), and every lookup must filter `source = 'erp'`.

### F5 (Low, recommended): trust columns are in `$fillable`; pin the HTTP boundary with a test
`DistributionRequest.php:35-38`. `source`, `entered_by`, `completed_by`, `submitted_by`, `erp_*` and `last_human_edit_at` are mass assignable. No current path exposes them: `store()` builds an explicit array from `validated()` plus the acting user (controller:46-52), `update()` passes through `collect($data)->only([...])` (controller:158-161), `RequestService::transition()` uses `Arr::only(..., ['priority'])`. This is a standing hazard (T-056 will add intake paths).
Fix now: a regression test that posts `source=erp`, `entered_by`, `submitted_by`, `erp_system`, `erp_doc_no`, `requester_user_id` to `POST /requests` and `PUT /requests/{id}` and asserts they are ignored and the stored `entered_by`/`submitted_by` equal the acting user. Fix at T-056: make the trust columns guarded and set them with `forceFill` in the importer/intake service.

### F6 (Medium, TRACKED for T-056; not a blocker for T-042): nullable requester/department and separation of duties
Policy review (`DistributionRequestPolicy.php:33-89`): every use is `$user->id === $request->requester_user_id` (never true for NULL, so edit, submit, own-cancel fail closed) or `$user->id !== $request->requester_user_id` (always true for NULL). `request:cancel` holders can still cancel. `DistributionRequestResource` uses `whenLoaded`, which returns null for a null relation (checked in `ConditionallyLoadsAttributes::whenLoaded`), so a NULL requester/department does not crash the list or detail; `RequestListQuery` filters by department with `whereHas`, so such rows are simply not matched. No exposure is opened.
The gap is SoD: all three authority checks compare only `requester_user_id`. DB §3.1 and §13 require comparing `entered_by`, `completed_by` and `submitted_by` to the validator, NULL-safe. Today `store()` sets all of them to the same user so behaviour is identical. Once T-056 lets one person key in a request for another (`requester_name`) or the ERP flow lets a user complete it (`completed_by`), the policies as written would let the person who entered or completed a request validate it.
Required for T-056 (add to its definition of done): `validate`, `decide`, `emergencyApprove` refuse when the validator equals any non-NULL of `entered_by`, `completed_by`, `submitted_by`, `requester_user_id`; the tests named in DB §3.1 (`SodValidateTest`: ERP row with NULL `entered_by` validated by a Supervisor passes; manual row `entered_by = validated_by` refused; ERP row completed by the validator refused).

### F7 (Low): production guard is name based; no run-level audit row for the forward data pass
`015_request_data_migration.php:102`, `applyChunk` audits (186-192). (a) The guard only fires for `app()->environment('production')`. A staging, UAT or misnamed environment holding real requests runs the data pass with users active. (b) The forward run leaves one `request.migrated` row per request but no row saying who ran it, from which host, with which database user, or how many rows (same as T-041 F9). Not required by DB §13.2; recommended.
Fix: (a) refuse in any environment other than `local` and `testing` unless in maintenance mode (invert the test); (b) write one `migration.015.run` audit row at the end of `migrate()` (counts, `env`, `host`, `db_user`, `maintenance: bool`); no PII.

### F8 (Info, positive): idempotence, ordering and down() guards
Log-first inside one transaction; conditional updates with `expect()` so a concurrent edit aborts the whole run; log rows revived after a rollback keep the state found; `uq`-style `UNIQUE(migration, entity_type, entity_id, field)` protects the log; `down()` of 015 and 014 refuse while live log rows exist, so 010 can never be rolled back over an orphaned log. Rollback of `status` only while still `in_review`, `priority` only while still `urgent`, `urgent_reason` only while it still equals the migrated text: no destructive revert. PG-only CHECKs have PG tests, and `ci/pg.sh` has the SQLite negative control, which answers the SQLite gap for the cross-column CHECKs.

### F9 (Info, accepted): `data_migration_log` stores the full original emergency text
The log keeps `emergency_reason` verbatim in `old_value` so the 500-character cut is lossless. Acceptable, because (1) the same text is already kept on `distribution_requests.emergency_reason` (deprecated column, not dropped) and is served by the API, so the log adds no new audience, only a second place; (2) it is classified like the request (DataMigrationLog docblock, DB §13), 1 year retention then deletion with approval (DB §692); (3) it is never printed by the command or written to `audit_logs`; (4) nothing in `routes/` or controllers reads the table.
Conditions: keep the table out of any API, export, report or backup extract sent outside the production DB trust boundary; the retention job (T-062) must delete the 015 rows at one year; if `is_emergency`/`emergency_reason` are later dropped, the log copy must be deleted in the same change (it would otherwise be the only copy of free text no one can see).

### F10 (Info for T-046): grants
- `dms:migration-015-rollback` needs `UPDATE distribution_requests (status, priority, urgent_reason)`, `UPDATE data_migration_log (rolled_back_at)`, `INSERT audit_logs`, `SELECT` on both. Same recommendation as T-041 F7: `dms_app` gets no `UPDATE`/`DELETE` on `data_migration_log` and no `SELECT` (nothing in the app reads it); the runbook runs the command and migrations with the owner connection. The audit row records `db_user`, so a run under `dms_app` would be visible.
- `request_warnings` (new): `dms_app` `SELECT, INSERT, UPDATE`, no `DELETE`/`TRUNCATE` (rows resolve, they are not deleted; cascade on request delete is a referential action and does not need `DELETE`). Default privileges in `ci/pg.sh` currently give DML on all tables; T-046 must tighten this table and add it to the append-only/no-truncate list if S7 requires.
- `distribution_requests` new columns: single app role cannot be column-limited cleanly; if T-056 splits an importer role, grant `UPDATE (source, erp_*, completed_by, last_human_edit_at)` only to it.
- `audit_logs` raw `INSERT` by the command is compatible with append-only triggers (insert only).

## Builder's open questions

1. **`[migrasi]` texts.** Acceptable. Fixed constants, no PII, at least 10 characters so they pass the PG CHECK, and the marker keeps migrated reasons recognisable. The prefixed text embeds the original short reason, which is already visible in `emergencyReason`, so no new disclosure. Wording is a business decision (PO), not a security one. Two conditions: reports and any "urgent justification" metric must treat the `[migrasi]` prefix as "not a genuine justification", and a user's later edit removes the marker, so the log and the `request.migrated` audit row remain the only provenance (they are kept).
2. **Closed emergency to urgent.** Keep it (DB §13.2 and CR §3a say `WHERE is_emergency = true` without a status filter). Leaving closed rows alone would break the invariant "emergency implies urgent with a reason" for historical data and make reports disagree depending on status. The change is audited (`request.migrated` with the before priority) and reversible (log), and rollback only reverts while the row is still `urgent`. Add to the release note that historic priority statistics shift for closed emergency requests.
3. **Production guard.** Keep it and keep it inside the "rows need migrating" branch (an empty DB stays a no-op). Broaden per F7(a): refuse unless `local`/`testing`, or unless in maintenance mode. Add the run-level audit row (F7b) so a forced production run is attributable. The refusal message and the rollback message give the correct runbook (`down`, command, `up`).

## Summary table

| ID | Severity | Status | Where |
|---|---|---|---|
| F1 | Medium | REQUIRED | 015 migration:66-75 (cut leaves under 10 non-blank characters, PG CHECK aborts the run) |
| F2 | Low-Medium | REQUIRED | Migration015Rollback:48, 116, 141, 144, 209 (operator identity, skipped ids, reason cap, run link) |
| F3 | Low | Recommended | Migration015Rollback:96-104 (no mutual exclusion between runs) |
| F4 | Medium | Recommended in task | 014:134-135 (reverse CHECKs for `source`) |
| F5 | Low | Recommended | DistributionRequest.php:35-38 (fillable trust columns; add boundary test) |
| F6 | Medium | Tracked for T-056 | DistributionRequestPolicy (SoD uses `requester_user_id` only) |
| F7 | Low | Recommended | 015 migration:102, 186 (guard by env name; no run-level audit) |
| F8 | Info | Positive | idempotence, ordering, `down()` guards |
| F9 | Info | Accepted with conditions | `data_migration_log` keeps full emergency text |
| F10 | Info | T-046 | grants for rollback command, `request_warnings`, importer role |
