## Verdict: APPROVE WITH CHANGES

Reviewer: qa-engineer (independent; did not build T-047). Scope: commits 33d905e, 21fbe05. Review only: no code changed (every mutant reverted; `git status` shows only this file and the security review untracked).

Acceptance (SPRINT-BACKLOG-S3 section 4, T-047): all six named tests exist (`raw_sql_is_ciphertext`, `model_returns_original`, `rerun_skips_encrypted`, `log_has_no_values`, `decrypt_requires_approval_flag`, `decrypt_audited`) and pass. `CrewPiiMigrationTest` re-run by me: 21/21, 148 assertions. Design is sound and the test suite is strong (see mutants), but two behaviours claimed in the header or the acceptance are not pinned by a test, and the deploy hazard is untested.

## Mutation results (CrewPiiMigrationTest, SQLite)
Killed: skip row-count check (migration M2, decrypt M15); drop maintenance guard (migration M4, decrypt M10); previous-key payload treated as plaintext (M6); drop `rolled_back_at` stamping (M7); drop `rolled_back_at => null` revive (M11); undecryptable payload classed as plaintext (M12); skip empty string (M14); remove the foreign-payload refusal (M17); drop `--approved` check (M8); drop `--reason` check (M18, see note); down() guard inverted (M19); value written into the decrypt audit row (M16); chunk cursor `>=` (M13: infinite loop, run hung and was killed by timeout, so a kill but a nasty failure mode: no assertion message).
SURVIVED: M1 (skip decrypt-back verification), M3 (log the plaintext from the migration), M9 (drop the interactive confirmation), M20 (migration also touches `updated_at`).
Note: M16/M17/M18 first ran stacked on a leftover mutant after a git lock collision; M9, M17 and M18 were re-run isolated (M9 survived, M17 and M18 killed).
Not mutated, assessed by reading: skip advisory lock. `test_migration_and_decrypt_hold_the_advisory_lock_of_the_run` (PG) asserts a second connection cannot take the lock after migrate, which fails if the lock is dropped; it was not run by me (PG run was not repeated, builder reports 72/0).

## Findings

### F1 (medium) Migration can log the plaintext and no test notices
`backend/database/migrations/2026_12_05_220000_022_encrypt_crew_pii.php:150-153` (`Log::info`) and the whole `migrate()` path. `test_log_has_no_values` (CrewPiiMigrationTest.php:179) dumps `data_migration_log` and `audit_logs` only. The `MessageLogged` listener exists only in `test_decrypt_audited` (line 355), which covers the command, not the migration. Mutant M3 (`Log::info('v', [$value])` in the loop) survives. The acceptance says plaintext never goes to the log.
Fix: in `test_log_has_no_values` (or a new test) listen to `MessageLogged` around `migrate()` (and the second `migrate()`) and assert none of the four secrets appears in message plus context. Also capture exception messages from the failure tests (already done for the update failure).

### F2 (medium) Cast plus still-plaintext rows (deploy hazard) is documented but not tested
Header lines 36-38 say "the `license_no` cast cannot read a plaintext value". No test shows what happens: `CrewMember::find($legacy)->license_no` throws `DecryptException` (resource `CrewMemberResource.php:26`, `CrewMemberController` update path, and every crew list would 500). Same for "after `--decrypt` the cast still exists": after the rollback procedure the model cannot read the now-plaintext rows, so decrypt is only safe with the previous code deployed. The command docblock says "run it before migrate:rollback" but never says the code must be rolled back too.
Fix: add a test pinning the behaviour (assert the exception after decrypt, or choose a tolerant cast) and add one sentence to the decrypt docblock and the runbook (T-062): "decrypt requires deploying the pre-022 model, or never serve traffic in between; maintenance mode stays on". Decision for the coordinator: tolerant cast vs documented hazard.

### F3 (low) Decrypt-back verification and `updated_at` untouched are not pinned
Migration lines 119-121: mutant M1 survives (the branch is unreachable with a working encrypter, so it is defensive code). Migration `writeRow` (line 167): M20 survives although the header (line 32) promises `updated_at` is not touched. Fix: add an assertion in `test_raw_sql_is_ciphertext`/`test_decrypt_audited` that `updated_at` of the row is unchanged by migrate and by decrypt; accept M1 as defensive (or drop the dead check).

### F4 (low) Confirmation prompt path untested
All tests pass `--force` (CrewPiiMigrationTest.php:59). M9 survives: nothing proves that without `--force` the command asks and aborts on "no" (CrewPii.php:121). Fix: one test with `expectsConfirmation(..., 'no')` and assert exit 1 and unchanged data (PendingCommand, not `Artisan::call`). Also covers the `ask()` reason prompt.

### F5 (low) Boundaries thin
Chunk crossing: covered for migrate (450 rows) and decrypt (chunkSize 3), but a bug in the cursor fails by hanging (M13), so add a timeout-safe guard or an iteration cap in the loop (production robustness, not only tests). Not covered: multibyte value (e.g. "SIM-ñ-日本"), whitespace-only value, value exactly 40 chars vs the old varchar boundary on SQLite, a plaintext that happens to be valid base64 JSON without iv/value/mac (classified plaintext, correct but unpinned). The 300-character case is covered (`test_model_returns_original`). Fix: add a data-provider test over those values asserting migrate, model read and decrypt round trip.

### F6 (info) Round trip, factories, determinism
Migrate, decrypt, down, migrate is covered on SQLite (`test_migrate_decrypt_migrate_round_trip`) and PG (`test_decrypt_takes_the_same_lock_and_round_trips_with_row_locks`, 6 PG tests total). The full down-then-`migrate:rollback` artisan path is not driven (down() is called directly), acceptable. `CrewMemberFactory` writes `SIM-B1-########` through the cast, so existing Fleet/Crew tests (`FleetApiTest`, `CrewRoleReportTest`, `PlanBuilderApiTest`) exercise the cast and round-trip; `VehicleBlockMigrationTest:148` lists the `license_no` column only and is unaffected. Tests use fixed constants, no time or order dependence; 21 tests ran in about 2 s. Prefix `id_number` is `$hidden`; `license_no` is not hidden but the resource gates it to maintainers (unchanged).

### F7 (info) Scope items not testable here
"Columns excluded from `dms_readonly` and report views" (acceptance bullet 3) is delegated to the T-046/T-060 grants test; no test in this branch. Track it so it is not dropped.

## Required before merge
F1, F2 (test or documented decision plus docblock sentence). Recommended: F3, F4, F5.
