# T-047 Security Review: migration 022 (encrypt crew PII) and `dms:crew-pii --decrypt`

Reviewer: security-engineer (independent; did not build). Date: 2026-12-12. Branch `feat/T-047-crew-pii-encryption`, commits `33d905e`, `21fbe05`.
Scope: `git diff origin/main...HEAD -- backend` (migration `2026_12_05_220000_022_encrypt_crew_pii.php`, `CrewPii` command, the `license_no` cast on `CrewMember`, `CrewPiiMigrationTest`, `Pg/CrewPiiPgTest`; graphify ignored). Spec: SECURITY-PLAN §6.3, SR-72, S7-06, ST-82; DATABASE-SCHEMA §13.4, §13.4a, §14, §18; bar from T-041 and T-042 reviews.

## Verdict: APPROVE WITH CHANGES

The forward migration is well built: three-way classification is correct for the cases the plan names (APP_KEY, APP_PREVIOUS_KEYS, unknown key refuses), it is all-or-nothing, round-trip verified, advisory-locked, guarded by maintenance mode, ids-only in `data_migration_log`, counts-only in audit and log, and the failure path strips SQL and bindings. The decrypt command meets the T-041/T-042 bar on guards, reason caps, OperatorIdentity, lock, conditional writes and audit. Three things must change before merge: the decrypt is not scoped to what 022 encrypted (so it is not a true undo and writes plaintext that never was plaintext, F1); the rollback leaves the application unable to read the data and nothing in the change says what must ship with it (F2); and the forward pass sends every plaintext value to PostgreSQL as a bound parameter of a WHERE clause, which PostgreSQL logs on error or when statement logging is on (F3).

Evidence run:
- Read in full: migration 022, `CrewPii`, `CrewMember` diff, `CrewMemberController`/`Request`/`Resource` (consumers of the columns), `CrewPiiMigrationTest` (setup, helpers, foreign-key and maintenance tests), PG test list; DB §13.4a, §14, §18 text; T-041 and T-042 reviews.
- `php -d memory_limit=2G artisan test --filter=CrewPiiMigration` on SQLite, 6 runs: passes alone (21/21, 148 assertions) but failed in 4 of 6 runs with a different test each time while another `phpunit CrewPiiMigrationTest.php` process was running (see F9). I did not run `ci/pg.sh`; builder's PG result (739/0, pgsql group 72/0) is taken as given.
- Computed: the string `eyJpdiI6MSwidmFsdWUiOjEsIm1hYyI6MX0=` (36 characters, base64 of `{"iv":1,"value":1,"mac":1}`) satisfies `CrewPii::classify` as FOREIGN and fits `license_no` varchar(40) and the API rule `max:40` (F4).

## Checklist against the focus areas

| Area | Result |
|---|---|
| Plaintext in exception messages / QueryException | OK for writes: `writeRow` (both files) catches `Throwable` and throws a new message without SQL or bindings, no `previous`. Gap: the new exception's trace still holds `$old`/`$set` frames (F5). |
| Console, `Log`, audit, `data_migration_log`, failed jobs | OK: console prints ids and field names; `Log::info` carries counts; audit rows carry counts, operator, host, env, db_user, approval ref, reason; log rows `old_value NULL`, `new_value {"encrypted":true}`. No queue job is involved. `reason` is free text (capped 500, no control chars; prompt tells operator not to put personal data). The pre-existing `crew.updated` audit keeps `pii_changed` as a boolean (checked, `CrewMemberController.php:67-70`). |
| PostgreSQL statement logs | NOT OK: F3. |
| Three-way classification | Correct and fail-closed. Edge: crafted payload-shaped plaintext blocks the migration (F4). A payload-shaped plaintext cannot be skipped silently: it is refused, not left plaintext. A real ciphertext of APP_KEY or a previous key is skipped, never double-wrapped. |
| Decrypt-back verification | OK: `decryptString(encryptString(v)) === v` before write; row count must be 1; transaction rolls back everything on any failure. |
| `--approved` format check | Adequate only as a recorded reference, not as a control (F6). |
| Decrypt scope | Over-broad (F1). |
| Deploy hazard and rollback usability | F2. |
| `down()` | Correct: guard only, never shrinks the column, no data change, throws while live 022 log rows exist; order "procedure, then `migrate:rollback`" is right. Note it passes when the log is empty even if ciphertext exists (harmless: it changes nothing). |
| Maintenance guard, `--reason`, OperatorIdentity, advisory lock, conditional writes, ids-only logs, audit completeness | Meet the T-041/T-042 bar. The guard in the migration runs only when something must be written (so a no-op deploy is not blocked); the column ALTER precedes it and is harmless. |
| Grants and backups | F7, F8. |

## Findings

### F1 (Medium, REQUIRED): `--decrypt` decrypts every decryptable value, not the values 022 encrypted
`CrewPii.php:184-213`. Candidates are all rows with a non-NULL column, and every ENCRYPTED value is written back as plaintext. `data_migration_log` already lists exactly what 022 changed (`entity_id`, `field`), as T-041 F3 required for 013.
Evidence: `CrewMember` on `main` already had `'id_number' => 'encrypted'` (context line in the diff), so `id_number` values written by the application since 011 are ciphertext that 022 never touched. After `--decrypt` those become plaintext as well. Consequences: (a) it writes plaintext PII that never was plaintext, widening exposure beyond the pre-022 state; (b) it is not an undo: the pre-022 release still has the `id_number` cast and throws `DecryptException` on every such row, so even "code revert plus decrypt" does not restore a working system.
Required fix: derive candidates from live 022 log rows (`migration = '022_encrypt_crew_pii' AND rolled_back_at IS NULL`, `entity_id`, `field`), decrypt only those pairs that are still ciphertext (leave others, count them in the report), then stamp. If a "decrypt everything" mode is wanted for an emergency (log lost), make it a separate explicit flag (`--all-encrypted`) that needs its own confirmation and is recorded in the audit row. Add tests: an `id_number` ciphertext written by the app before 022 stays ciphertext after `--decrypt`; a pair not in the log is untouched.

### F2 (Medium, REQUIRED): after a decrypt the application cannot read the data; the change does not say what ships with the rollback
`CrewMember.php` casts `license_no` and `id_number` (so does `main` for `id_number`); `CrewMemberResource.php:26` and `CrewMemberRequest.php:58` read `license_no` through the model. Laravel's `encrypted` cast throws `DecryptException` on a plaintext value. So after `--decrypt` with the new release still running, `GET/PATCH` of any affected crew member returns 500, and the same happens in the other direction if the new release runs before 022 (the docblock states this for deploy; nothing states it for rollback). The old release without the `license_no` cast would read plaintext correctly, but it would show ciphertext and write plaintext for any value 022 encrypted and decrypt did not reach.
Required fix (small, no code path change needed beyond the message):
1. Put the runbook in DB §13.4a (and the devops runbook when it exists): `php artisan down` -> `dms:crew-pii --decrypt --approved=... --reason=...` (new release, it uses `DB::table`, so casts do not matter) -> `migrate:rollback` while the 022 file is still present -> deploy the previous release -> `php artisan up`. Reverse order fails: the old release has no 022 file to roll back and no `dms:crew-pii`.
2. Make the command print one line after a successful decrypt: "Deploy the release without the license_no cast before `php artisan up`; the running code cannot read plaintext."
3. Add a test that pins the known behaviour (model read of a plaintext value throws after decrypt) so nobody assumes the rollback is hot.
A tolerant cast (returns plaintext when the value is not a payload) would make both directions safe but silently accepts plaintext written by a bypass; do not add it without a decision record.

### F3 (Medium, REQUIRED for the forward pass; runbook for decrypt): plaintext reaches PostgreSQL as a bound parameter
`2026_12_05_220000_022_encrypt_crew_pii.php:163-167`: `WHERE id = ? AND license_no = <plaintext> AND id_number = <plaintext>`. With native prepares (pdo_pgsql default), PostgreSQL logs bound parameters in `DETAIL: parameters: $1 = ...` for every statement when `log_statement` is `all` or `mod`, when `log_min_duration_statement` triggers, and on any statement error (`log_parameter_max_length_on_error`, default unlimited in PG 13+, `log_min_error_statement` default `error`). The PHP-side stripping does not touch the server log. The same applies to `SET license_no = <plaintext>` in the decrypt direction, which cannot be avoided.
Required fix: on PostgreSQL drop the old-value predicate from the forward UPDATE. The rows are already locked with `FOR UPDATE` in the same transaction (line 97), so the compare-and-set adds nothing there; keep it on SQLite, which has no server log and no row lock. The row-count check stays. For decrypt (and as defence for the forward pass) add a PostgreSQL preflight: `SHOW log_statement`, `SHOW log_min_duration_statement`, `SHOW log_parameter_max_length`, `SHOW log_parameter_max_length_on_error`; refuse (or at minimum warn and record the values in the audit row) when statements or parameters are logged. These settings are superuser-only to change, so the runbook must say the DBA sets `log_statement = 'none'` (or `'ddl'`), `log_min_duration_statement = -1`, `log_parameter_max_length = 0`, `log_parameter_max_length_on_error = 0` for the window and reloads. Also state that pgBadger/pg_stat_statements consumers are in scope of "PII-bearing logs".
Test: a PG test that reads `current_setting` for those four values is enough as the preflight's test; for the forward fix, a test with a trigger that fails the UPDATE already exists (`blockUpdates`), extend it to assert the PG server log is not needed (cannot) or simply assert no `where license_no` binding is issued (`DB::listen`).

### F4 (Low-Medium, recommended): an attacker-shaped plaintext can block the migration
`CrewPii.php:80-83`: FOREIGN is any base64 JSON object with non-null `iv`, `value`, `mac`. The 36-character string above passes, fits `license_no` varchar(40) and the request rule `max:40`, so any user who can write a crew record before deploy can make 022 refuse (availability, at deploy time only; fail-closed, nothing is written). It cannot cause a plaintext to be skipped. After the cast ships the issue disappears (the cast encrypts whatever it is given).
Fix: tighten the shape to a real Laravel payload: `iv` base64 decoding to 16 bytes (cipher block) or 12 for GCM (use `openssl_cipher_iv_length(config('app.cipher'))`), `mac` 64 hex characters (or empty with a `tag`), `value` non-empty base64. A `license_no` of at most 40 characters can then never be FOREIGN. Document the manual remedy for the rest (the refusal already lists id and field): the operator corrects the row, then re-runs.

### F5 (Low, recommended): plaintext in stack-trace arguments
`writeRow(string $id, array $old, array $set)` exists in the migration and the command; the replacement `RuntimeException` is constructed inside it, so its trace holds a `writeRow` frame whose arguments are the plaintext. `getTraceAsString()` truncates strings to 15 characters, but a reporter that serialises arguments (Sentry, Flare, Ignition, `zend.exception_ignore_args = Off` as in `php.ini-development`) keeps them. `Crypt::encryptString($value)` frames have the same issue on a missing-key error.
Fix: PHP >= 8.3 is required (`composer.json`), so add `#[\SensitiveParameter]` to `$old` and `$set` (both files), and state in the runbook that production runs with `zend.exception_ignore_args = On`.

### F6 (Low, recommended; builder decision 1): `--approved` is format-only
`CrewPii.php:98-103`. `APR-0000` passes. The operator who runs the command is the same person who types the reference, so it adds no separation of duties; the real controls are the audit row (`approved`, `operator`, `host`, `db_user`) and a reviewer reading it afterwards, plus that this role can run SQL anyway. That is acceptable for an emergency back-out of a single table, if stated honestly. Cheap alternatives, in order of preference: (a) the deploy environment carries the approved reference (`DMS_PII_DECRYPT_APPROVAL=APR-nnnn`, set by whoever approves/deploys, not by the person at the shell) and the command requires equality; (b) the command checks that `docs/approvals/APR-nnnn.md` exists and contains `approved` when that path is deployed (fails open when `docs/` is absent, so weaker than (a)); (c) keep as is and add to the runbook that the on-call reviewer verifies the `approved` value in the `migration.022.decrypt` row against the APR record within one working day. Take (a) or (c); no code change is a blocker.

### F7 (Info for T-046/T-060): grants
- Migration 022 runs as `dms_owner` (ALTER TYPE keeps column ACLs).
- `dms:crew-pii --decrypt` needs `SELECT` and `UPDATE (license_no, id_number)` on `crew_members`, `SELECT, UPDATE (rolled_back_at)` on `data_migration_log`, `INSERT` on `audit_logs`. As in T-041 F7, `dms_app` should not have `UPDATE` on `data_migration_log`, so the runbook runs it with the owner connection (`DB_USERNAME=dms_owner`); recommended in the command: refuse in production when `current_user` is not the owner role (audit already records `db_user`).
- `dms_readonly`: no `SELECT` on `crew_members.license_no` and `id_number` (column list grant, DB §14, §18); T-060 test: as `dms_readonly`, `select license_no from crew_members` fails with 42501 and `select *` fails or is not granted. No view, export or report reads these columns today (`grep`: only `CrewMemberController`, `Request`, `Resource`, factory, seeder, the command and migration); the resource exposes `licenseNo` only to maintainers.
- The status mode (`dms:crew-pii` without flags) is read-only and counts only; it needs `SELECT` on the two columns, so under the ruling above it also runs as owner.

### F8 (Medium operationally, runbook): backups, dead tuples, APP_KEY
- Every backup taken before 022 holds plaintext (DB §13.4a); every backup taken after a decrypt does too. List them in the deployment log; destroy per policy once verified. Also in scope: replicas, WAL archives and PITR base backups (they hold the old tuples), and `crew_members` dead tuples in the heap until vacuumed: run `VACUUM FULL crew_members` (owner, maintenance window) after 022 verifies, then rotate the WAL archive window.
- APP_KEY: before running 022 confirm the key is escrowed separately from database backups (DB §18) and record `APP_PREVIOUS_KEYS` presence; loss of the key makes the encrypted columns unrecoverable, and the post-022 backups are useless without it. Never put the key on the command line, in the deploy log or in the `--reason`.
- Take the pre-022 backup, then run `dms:crew-pii` (status, counts only) before and after as the verification, and keep the output in the deployment log.

### F9 (Low, test hygiene): maintenance tests use the real `down` file
`CrewPiiMigrationTest.php:57-71` calls `Artisan::call('down')`/`up`, which writes `storage/framework/down` in the worktree. While another process ran the same test file in the same worktree, 4 of 6 of my runs failed in different tests (plaintext classified as FOREIGN, "nothing to decrypt" mismatches, maintenance-refusal assertions). Alone it passes 21/21. This is not a product defect, but it will flake in CI with parallel workers and in shared worktrees. Fix: replace the file with a bound fake `MaintenanceMode` (or stub `app()->isDownForMaintenance()`), and add the missing tests named in F1, F2 and F4.

### F10 (Info, positive and tracked)
- Idempotence, previous-key handling, foreign refusal listing ids only, `rolled_back_at` revival on re-encrypt, advisory lock shared by migration and command, `updated_at` untouched, forward audit row only when rows changed, round trip before write: all as designed.
- Refused attempts (wrong approval, no maintenance mode) write no audit row; accepted for the same reason as T-042 F7 (the console message and the process log are the record).
- `data_migration_log` has ids only, so it is safe for `dms_readonly` to read, but keep it out of exports until T-055 retention is settled.

## Builder decisions
1. `--approved` format-only: see F6; acceptable with (a) or (c).
2. SQLite gets no DDL: fine (declared length not enforced); PG widens in `up()` and the column stays `text` on `down()`.
3. FOREIGN refuses the whole run (stricter than DB §13.4a, which only says "does not decrypt with the current key"): agreed, safer. DB §13.4a should be edited to say so.

## Summary table

| # | Severity | Status | Where to fix |
|---|---|---|---|
| F1 | Medium | REQUIRED before merge | `CrewPii::decrypt` (log-scoped candidates) + tests |
| F2 | Medium | REQUIRED before merge | DB §13.4a runbook, command closing message, pinning test |
| F3 | Medium | REQUIRED before merge (forward predicate); preflight + runbook for decrypt | migration `writeRow`, command preflight |
| F4 | Low-Medium | Recommended | `CrewPii::classify` |
| F5 | Low | Recommended | `#[SensitiveParameter]`, runbook ini |
| F6 | Low | Recommended (a) or (c) | command or runbook |
| F7 | Info | Follow-up | T-046 grants, T-060 test, optional owner check |
| F8 | Medium (ops) | Runbook before the production run | devops/DB §13.4a |
| F9 | Low | Recommended | tests |
| F10 | Info | None | n/a |

Re-review: after F1 to F3, re-run `CrewPiiMigration` on SQLite, `ci/pg.sh` with `PG_TEST_DATABASE`, and the security-engineer checks the candidate scope, the PG forward predicate and the runbook text in the diff only.
