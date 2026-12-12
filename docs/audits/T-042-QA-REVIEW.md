# T-042 QA review: migrations 014 and 015 (request intake columns, request data migration, rollback by log)

Reviewer: qa-engineer (independent of the builder). Branch `feat/T-042-intake-columns`, commits 2ec5351 and 645dbf8 (graphify commit ignored). Review only; no source changed (mutations were reverted with `git checkout`, `git status` clean apart from this file).

## Verdict: APPROVE WITH CHANGES

The implementation is correct against DATABASE-SCHEMA 3.1, 3.2, 13 and 13.2, CR-0001 3a and the T-042 backlog row. I found no defect in the shipped code. Every rule, the idempotency, re-run after rollback, conditional restore, chunking (450 rows on the migration, chunk size 2 and 3 on the rollback), mixed rows, the `down()` refusals and the PG-only CHECKs are tested with real assertions. The changes required are test gaps that leave two real code paths unguarded (F1, F2) and document drift that the next task would trip over (F4). None needs a change to production code.

## Evidence

- SQLite: `artisan test` on `RequestIntakeSchemaTest`, `RequestDataMigrationTest`, `DistributionRequestTest`: 43 passed, 320 assertions. `RequestDataMigrationTest` alone: 20 tests, 169 assertions.
- PostgreSQL 17: `PG_TEST_DATABASE=dms_t042qa_pgtest PG_FULL_SUITE=0 bash ci/pg.sh`: negative control failed as required, `pgsql` group 51/51, 0 skipped, 314 assertions. (The builder's full PG run of 657 was not repeated.)
- `php artisan migrate`, `migrate:rollback --step=3`, `migrate`, `migrate:rollback --step=2` on a fresh SQLite file through the real runner: all DONE, no error (019, 015, 014 order is correct).
- Mutation probes (3, each reverted): (a) `mb_strlen` replaced by `strlen` in the 10-character threshold: **survived** (20/20 pass), see F1; (b) `expect()` made a no-op: **survived**, see F2; (c) terminal-status filter removed from the rule 3 branch in `applyChunk`: survived, but equivalent, because `candidates()` already filters (not a gap). The builder's nine mutants were not re-run.

## Acceptance criteria coverage

| Criterion | Test | Proves behaviour? |
|---|---|---|
| submitted becomes in_review, other statuses and `submitted_at`, `requested_priority` untouched, logged | `submitted_to_in_review` | Yes (old and new JSON, entity type, not rolled back). |
| Emergency becomes urgent, reason rules: trimmed, edge 10 and 9, prefix, empty, whitespace, NULL, already urgent | `emergency_to_urgent_reason_rules` | Yes, eight cases; old priorities logged; `is_emergency`, `emergency_reason`, `requested_priority` kept; each result is asserted to meet the PG length CHECK. |
| Cut to 500, original in the log | `long_reason_cut_to_500_original_logged` | Yes, multi-byte (character cut, not byte cut). |
| Legacy urgent gets placeholder; reasoned and high untouched | `legacy_urgent_gets_placeholder` | Yes. |
| Closed/cancelled/rejected urgent untouched, no log, no audit | `closed_requests_untouched` | Yes (full row equality). |
| Second run no-op | `rerun_is_noop`, `noop_on_empty_database` | Yes (snapshot of requests, log, audit equal). |
| One log row per change, one `request.migrated` audit row per request, no reason text in audit | `audit_row_per_change` | Yes, including emergency AND submitted. |
| Chunk boundary | `chunks_cross_the_chunk_size_and_rerun_is_noop` | Yes: 450 rows (150 per rule), counts, logs, audits, re-run. |
| Rollback restores unchanged rows, stamps every log row, summary audit, second run "nothing to roll back" | `rollback_restores_unchanged_rows` | Yes, including emergency AND already urgent (priority not counted as restored). |
| Rows that moved on are listed and left alone, still stamped | `rollback_reports_moved_on_rows` | Yes for status, priority, urgent_reason_legacy; unchanged fields of the same request still restored. |
| migrate, rollback, migrate on both engines | `migrate_rollback_migrate`, `rerun_after_rollback_logs_the_state_it_found`, PG `data_migration_results_satisfy_the_checks_and_roll_back` | Yes: rows equal before and after, revived log rows, no duplicates (`uq_dml_entity_field`). |
| `down()` refusals | `down_refuses_while_the_log_is_live`, schema `down_stops_when_the_old_shape_cannot_be_restored`, PG `down_refuses_with_erp_rows_and_changes_nothing` | Yes (nothing changed after refusal). |
| ERP partial unique, PG-only CHECKs | PG `erp_key_partial_unique_index`, `entered_by_is_required...`, `erp_rows_need_the_whole_key`, `urgent_reason_length_check`, `named_checks_exist`; SQLite `erp_key_is_unique_only_for_erp_rows` | Yes: 23505/23514/23503 asserted, partial predicate asserted, ON CONFLICT arbiter usable. |
| 013 owns `request_locations.location_id` (T-041 F2) | PG `down_and_up_round_trip...` | Yes: column count equal before and after 014 down. |
| T-039 F2 (stamp skipped rows) | both rollback tests | Yes. |

## Findings

### F1 (Medium, REQUIRED): the 10-character threshold is not tested with multi-byte text

`backend/database/migrations/2026_12_05_150000_015_request_data_migration.php:72`: `mb_strlen($text) >= self::MIN_REASON`. Evidence: replacing `mb_strlen` by `strlen` leaves all 20 tests green. With that bug, a 5-character reason such as `ééééé` is 10 bytes, is stored unprefixed, and violates `distribution_requests_urgent_reason_length` (`char_length(btrim(...)) BETWEEN 10 AND 500`) on PostgreSQL, which aborts the whole 015 transaction at cutover. The existing multi-byte test only covers the 500 cut, the threshold tests are ASCII.
Fix: add a case `emergency_reason = 'ééééé'` (expect `[migrasi] ééééé`) and `'éééééééééé'` (10 characters, expect unchanged) to `emergency_to_urgent_reason_rules` and one of them to `RequestIntakePgTest::data_migration_results_satisfy_the_checks_and_roll_back`.

### F2 (Medium, REQUIRED): the concurrent-edit guard (`expect()`) and its "nothing applied" promise are untested

`015...php:196-201`, comment at line 165. Evidence: `expect()` made a no-op passes all tests. The docblock promises that a short update fails the whole run and applies nothing; that is the safety net if maintenance mode was skipped outside production, and it is the only thing keeping the log and the data consistent.
Fix: a test that installs a SQLite trigger (`CREATE TRIGGER ... BEFORE UPDATE ON distribution_requests WHEN OLD.status='submitted' BEGIN SELECT RAISE(IGNORE); END`) so the conditional UPDATE changes 0 rows, then asserts `RuntimeException`, the row still `submitted`, zero `data_migration_log` rows and zero audit rows (single transaction). SQLite only is acceptable.

### F3 (Low): three branches have no test

(a) A row that is both `submitted` and legacy urgent without reason (only submitted+emergency is mixed-tested). (b) `writeLog` live-row path (`:228`, a live log row keeps its original `old_value`; reached only if a row is reverted by hand without the procedure). (c) Rollback "the request no longer exists" (`Migration015Rollback.php:113`) and `unknown log field`. Behaviour reads correct; add one short test each, or delete the dead branch if it cannot be reached.

### F4 (Low, REQUIRED as a doc fix): backlog and schema documents no longer match what was built

- T-042 backlog row names `IntakeColumnsMigrationTest::{down_stops_when_erp_rows_exist, erp_key_unique}`; the tests are `RequestIntakeSchemaTest::{down_stops_when_the_old_shape_cannot_be_restored, erp_key_is_unique_only_for_erp_rows}` plus PG `down_refuses_with_erp_rows_and_changes_nothing`, `erp_key_partial_unique_index`. Update the row (project-manager) so the trace stays true.
- DATABASE-SCHEMA 13.2 rule 2 says `WHERE is_emergency = true`; the code adds `AND urgent_reason IS NULL` (correct and needed for idempotency, but a deliberate deviation). The "Idempotency: the log's unique key means a second run finds nothing" sentence is not how it works (state-based rules; the unique key `uq_dml_entity_field` only prevents duplicate log rows, rolled-back rows are revived). Reword both. Also document the three new placeholder constants, the `urgent_reason_legacy` field name, the production maintenance guard and that `down()` of 014/015 refuse while live 015 rows exist (rollback order 015 procedure, 015 down, 014 down, 013 procedure).
- Cutover runbook (T-062): the old `store()` still writes `status = submitted` until T-056 ships, so 015 must run (or re-run, it is idempotent) after the last old-code deploy.

### F5 (Info, T-056 must cover): what SQLite does not enforce

Cross-column and added-to-existing-table CHECKs are PG-only (`014...php:134-137`): `entered_by IS NOT NULL` for manual rows, the ERP key set (system, doc type, doc no, revision), `erp_revision >= 0`, `urgent_reason` 10..500 after trim, plus value-set CHECKs on added columns (SQLite uses `enum()` for new columns, so those are enforced). The docblock is honest about it and PG tests prove them. Gap for T-056: the API validator must enforce all four, with SQLite-run feature tests (the CI default) that assert the API error code, not rely on the DB; also "priority = urgent requires `urgent_reason`" has no DB constraint and is the very rule 015 rule 3 protects. Also `DistributionRequest::$fillable` now includes `source`, `entered_by`, `erp_*`, `urgent_reason`, `last_human_edit_at`. Current writers use whitelists (`validated()`, `Arr::only`, `collect()->only`) so this is safe today; T-056 must never fill from request input (add a test that `source=erp` in a payload is ignored).

### F6 (Info): out-of-scope changes are minimal and safe

`DistributionRequestController::store()` (+`entered_by`, +`submitted_by` = acting user), `DistributionRequestFactory` (`entered_by` defaults to the requester, overridable to `null`), `DistributionRequestTest` (one explicit `entered_by` in a raw insert): all three are needed only because the PG CHECK `entered_by IS NOT NULL` would otherwise fail the full PG suite. `submitted_by` is not required by any CHECK, but it matches the 014 back-fill (`submitted_at` set means `submitted_by` set) and is semantically right, so accept it; T-056 replaces `store()` anyway. No behaviour change on any existing endpoint (43 tests green, PG full suite green per builder).

### F7 (Info): partial restore can leave `priority` restored with an edited `urgent_reason`

If an Admin edited `urgent_reason` after 015 and priority is still `urgent`, rollback restores the old priority (e.g. `normal`) and leaves the edited reason (skipped, listed). That request then has a non-urgent priority with a reason; harmless (no constraint), and it is reported in the skip list, so no change required. Mention it in the runbook so the operator reads the list.

## Views on the builder's open questions

1. **`[migrasi]` placeholder texts (OQ-S6-1):** accept. The three strings are the ones in DATABASE-SCHEMA 13.2 and the backlog row, each is at least 10 characters (the shortest, `[migrasi] 1 char`, is 11), so the PG CHECK holds for every possible input (verified by the PG test with 'ab', whitespace, NULL, 700 characters). They are constants and documented as the only user-visible strings. The product owner should confirm the wording (Indonesian, bracket tag so Admin Distribusi can filter them) before cutover; it is not a merge blocker.
2. **Closed emergency requests becoming urgent (literal 13.2 rule 2):** keep the literal rule. Rule 2 has no status filter by design, `is_emergency` is retained, and the change is logged and reversible, so reports can still tell them apart. The test `emergency_flag_is_migrated_whatever_the_status` pins the decision. Caveat: it does rewrite `priority` on history, so ask the product owner to confirm in the same approval as OQ-S6-1; if refused, the fix is one `whereNotIn('status', TERMINAL)` in `candidates()` and `applyChunk`. Note the backlog test name `closed_requests_untouched` is narrower than it sounds (closed urgent without reason only).
3. **Production guard refusing outside maintenance mode:** agree. It fires only when rows need migrating (a no-op migrate never blocks a deploy), it throws before any write so nothing is half-applied, and it matches the maintenance runbook of 13.3 and the rollback command. It needs a line in the cutover runbook: `php artisan down` before `migrate --force`. `env('production')` only is a fair scope (staging can run without it).

## Test strength against the requested focus areas

| Focus | Result |
|---|---|
| Each rule proven | Yes (F1 aside). |
| Idempotency, re-run after rollback | Yes, snapshot equality; revived log rows, no duplicates, state found now is logged. |
| Conditional restore | Yes for status, priority, legacy reason. Not for emergency `urgent_reason` edited alone (same code path as legacy, low). |
| Chunk boundaries | Migration 450 rows over 200; rollback chunk 2 (SQLite) and 3 (PG, DISTINCT + ORDER BY + row lock). Default rollback chunk of 200 is not crossed, acceptable since the logic is the same. |
| Mixed rows | emergency+submitted, emergency+already urgent covered; submitted+legacy urgent not (F3). |
| `down()` refusals | Yes, both migrations, both engines, nothing changed after refusal. |
| migrate, rollback, migrate both engines | Yes (tests plus my runner cycle on SQLite). |
| PG-only CHECKs tested on PG | Yes, with SQLSTATE codes. |
| Determinism | Ordered by id, one timestamp per chunk, no randomness except UUIDs; second-run snapshots equal. |

Residual risk: the PG full suite and the builder's nine mutants were taken from the builder's report, not re-run.
