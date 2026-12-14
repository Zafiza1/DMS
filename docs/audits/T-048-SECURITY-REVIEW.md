# T-048 Security Review: `dms:reencrypt` key rotation and `ReencryptCoverageTest`

- Reviewer: security-engineer (independent, with QA duties; did not build T-048)
- Branch: `feat/T-048-reencrypt`, commits f7d1df5, 8cc95eb, e8b60f0 on origin/main b0e0e1c (graphify commit 80e398b ignored)
- Trace: SR-31, SR-72; SECURITY-PLAN 6.3 (APP_KEY rotation), ST-31, ST-82; backlog row T-048 (S3); `deploy/db/README.md`
- Date: 2026-12-14

## Verdict: APPROVE WITH CHANGES

The command is sound where it matters. Key handling is right: a value is classified with the current key alone, then
with the facade encrypter (current key plus `APP_PREVIOUS_KEYS`), and anything else stops the run before the first
write. The run is one transaction, writes are conditional, no value reaches output, logs or audit in the tested paths,
and idempotence holds. The coverage test fails when an encrypted cast is added (mutants M1, M2). Nothing found can
corrupt or leak data in a normal run. Three things must be fixed before merge: the "no `Crypt::encrypt` outside casts"
scan is bypassable with a leading backslash (F1), the `--check` "read-only" claim has no test that would catch a
write (F2), and the runbook still names a command that does not exist and leaves the new one out of the README (F3).
F4 to F6 are low and may follow in the same PR or a ticket.

## Evidence

Run in the worktree, foreground. All results green.

| Check | Command | Result |
|---|---|---|
| PG suite | `PG_TEST_DATABASE=dms_t048_pgtest bash ci/pg.sh` (re-run on the final head e8b60f0) | pgsql group 194/194 passed, 1926 assertions, 39.8 s, 0 skipped (negative control failed as required). Full suite on PostgreSQL 17: 1042 run, 0 failed, 11 skipped by design (SQLite-only). Wall time 7 min 57 s |
| SQLite suite | `cd backend && php -d memory_limit=2G vendor/bin/phpunit` | 1053 tests, 859 passed, 194 skipped (PG-only), 2 incomplete, 9391 assertions, 172 s (3 min 15 s). The 2 incomplete are not in the Reencrypt files |
| Style | `vendor/bin/pint --test` | passed |
| T-048 tests alone | `phpunit --filter Reencrypt` (SQLite) | 16 tests, 13 passed, 3 PG-only skipped |

### Mutants

Each mutant was applied, `phpunit --filter Reencrypt` run (SQLite), then reverted with `git checkout`. The tree was
clean afterwards.

| # | Mutant | Result |
|---|---|---|
| M1 | add a new `'notes' => 'encrypted'` cast to `CrewMember` | killed (coverage test fails; 6 of 16 pass) |
| M2 | `discover()` skips `erp_connections` | killed |
| M3 | remove the "undecryptable stops the run" guard | killed |
| M4 | drop `where(column = old)` from the conditional UPDATE | killed |
| M5 | do not write the audit row | killed |
| M6 | remove the maintenance-mode guard | killed |
| M7 | remove the transaction | killed |
| M8 | `rewrite` writes the old ciphertext back | killed |
| M9 | chunk keyset always reads the first page | killed only by an endless loop (I stopped the php process); no assertion catches it, the test run never ends |
| **M10** | `--check` no longer returns before pass 2 (it writes) | **SURVIVED** (13 of 16 pass) |
| M11 | rows already under the current key are rewritten too | killed |
| M12 | scanner stops flagging `encryptString` | killed |
| **M13** | `\encrypt($x)` added in `app/Support` (leading backslash) | **SURVIVED**, the scan test passes |
| **M14** | remove `pg_advisory_xact_lock` | **SURVIVED** (13 of 16 pass on SQLite; the PG tests never use a second session, so they cannot catch it either; checked by reading, not run on PG) |

Scanner probe (token logic copied from the test): `\encrypt($x)`, `namespace\encrypt($x)`, `Crypt::{"encrypt"}($x)`,
`$m = "encrypt"; Crypt::$m($x)`, `call_user_func([Crypt::class, "encrypt"], $x)` and `openssl_encrypt(...)` are all
missed. `Crypt::encryptString`, `\...\Crypt::encrypt`, `->encryptString(`, `new Encrypter(...)->encrypt(` are caught.

### Claims checked

| # | Claim | Finding |
|---|---|---|
| 1 | Columns come from the casts | True. `EncryptedColumns::discover()` reflects over models under `app/`. Covers `encrypted`, `encrypted:*`, `AsEncryptedArrayObject`, `AsEncryptedCollection`. A subclass of those or a model with its own `$connection` would be missed (F6) |
| 2 | One transaction, advisory lock, pass 1 read-only, conditional UPDATE | True. Lock is `pg_advisory_xact_lock(hashtext('dms:reencrypt'))` taken inside the transaction before pass 1; pass 2 re-reads with `FOR UPDATE`. The lock is not the same key as `CrewPii::LOCK` and is untested (F4) |
| 3 | Idempotent, no audit row when nothing to do | True (`old === 0` returns before pass 2; test asserts one audit row after two runs) |
| 4 | One audit row, no plaintext or ciphertext | True for the tested paths: output, `MessageLogged` events and audit JSON were searched for plaintext, old and new ciphertext. Failure paths: see F5 |
| 5 | Maintenance mode outside local/testing; `--check` read-only | Maintenance guard true and mutant-tested. `--check` is read-only in the code but not proven by a test (F2) |
| 6 | Token scan forbids `Crypt::encrypt` outside casts | Partly. Bypassable (F1) |
| 7 | PG test as `dms_owner` and `dms_app` | True, both pass under the 021 triggers and grants (`crew_members`, `erp_connections` carry no triggers; a test asserts that). Each runs inside a rolled-back transaction, so the real commit path and a second session are not exercised |
| 8 | Expected set | True and asserted exactly; also asserted equal to `CrewPii::FIELDS` |

### Other points examined

- **Wrong or missing key.** New key set but old key missing from `APP_PREVIOUS_KEYS`: every value is undecryptable, the
  run refuses before writing and prints row ids only (capped at 200). Tested with a foreign-key payload and a plain
  string. A mistyped new `APP_KEY` cannot be detected by any tool; the plan's step (4) (verify, then keep the old key 35
  days) is the control.
- **Partial rotation and crash.** One transaction, so a crash or any exception rolls everything back (tested on SQLite
  by failing the last statement). A second rotation with a still-listed older key is handled (values under any listed
  key are rewritten).
- **Big tables.** Keyset chunks of 200 on the primary key, ids only kept in memory, `lockForUpdate` per chunk of 200.
  The single transaction holds row locks until the end and a PG advisory lock blocks (not fails) a second run. Fine
  for crew and ERP sizes; documented limits only (F6).
- **Running as `dms_app`.** Acceptable technically (UPDATE on both tables, INSERT on `audit_logs`; `db_user` is
  recorded in the audit row and tested). The command header and README say the owner is the runner; the README does not
  list the command (F3). `dms_app` is the credential of the running app, so a rotation run with it widens nothing, but
  owner credentials are the documented norm for rewriters.
- **PG statement logging.** The UPDATE carries old and new ciphertext as bindings; with `log_statement=all` they reach
  the PG log. Ciphertext only, never plaintext, but `dms:crew-pii` has a preflight and warning for this and this
  command does not (F6).
- **Backlog acceptance** (cast-derived list, one row per column survives rotation, no `Crypt::encrypt` outside casts):
  met by `ReencryptCoverageTest`, subject to F1.

## Findings

| Id | Severity | Where | Failure scenario | Required fix |
|---|---|---|---|---|
| F1 | Medium | `backend/tests/Feature/ReencryptCoverageTest.php` `encryptCalls()` | The scan accepts only `T_STRING` `encrypt`/`encryptString` followed by `(`. In PHP 8 a fully qualified or namespace-relative call is one `T_NAME_FULLY_QUALIFIED` / `T_NAME_RELATIVE` token, so `\encrypt($x)` (very common Laravel style) passes (M13 survived). Dynamic calls (`Crypt::$m()`, `call_user_func`) and `openssl_encrypt` / `sodium_crypto_*` in a new column writer also pass. That column would be invisible to `dms:reencrypt`, stay under the old key, and become unreadable when the old key is dropped (data loss at the end of the 35-day window). The plan (6.3 c) requires this check to be reliable | Match a name token whose last segment is `encrypt` / `encryptstring` (all `T_NAME_*` forms). Also flag `Crypt::` followed by a variable or `{`, `call_user_func`/`array_map` string `'encrypt'`, and `openssl_encrypt`, `sodium_crypto_secretbox*`, `new Encrypter` outside the allow-list. Add the probe lines above to `test_the_source_scan_detects_the_calls_it_forbids` |
| F2 | Medium | `ReencryptCommandTest`, `ReencryptCoverageTest`, `ReencryptPgTest` | M10 survived: if `--check` ever writes (it is the verify step of the runbook and is allowed in production without maintenance mode), no test notices. It would rewrite under a live app and skip the lock and the maintenance guard | After `--check` with old-key rows present, assert all three columns are byte-identical and no `key.reencrypted` row exists; run on SQLite and in the PG test as both roles |
| F3 | Medium (docs) | `docs/security/SECURITY-PLAN.md` 6.3 (step 3), ST-31, SR-72 rows; `deploy/db/README.md`; `docs/database/DATABASE-SCHEMA.md` | The plan tells the operator to run `dms:reencrypt-secrets` "(part of S8 scope)"; the command is `dms:reencrypt` (backlog name). The runbook sends the operator to a command that does not exist, mid-rotation, with the old key already moved. The README list of owner-run rewriters (`dms:crew-pii --decrypt`, rollbacks) omits the new command and the `down` / `--check` / `up` sequence | Rename in the plan to `dms:reencrypt` (backlog is authoritative) or register an alias; update ST-31 status; add to the README: owner credentials, `php artisan down`, `dms:reencrypt --check`, `dms:reencrypt`, `--check` again, `up`; note the 35-day old-key window |
| F4 | Low | `Reencrypt.php` `rotate()`; `ReencryptPgTest` | The lock key `dms:reencrypt` differs from `CrewPii::LOCK`, so `dms:crew-pii --decrypt` can run at the same time. Row locks and conditional UPDATEs make this fail closed (one side aborts), but only because of that, not by design. Nothing tests the lock (M14 survived), and the SQLite test comment says the PG variant of the rollback test is in `ReencryptPgTest`, which it is not | Take `CrewPii::LOCK` as well (or share one constant). Add a PG test with a second connection holding the lock (`pg_try_advisory_xact_lock` returns false) and a PG test that a failing last statement rolls back. Fix the comment |
| F5 | Low | `Reencrypt.php` `handle()`, `rewrite()` | Only `RuntimeException` is caught. In pass 2, `Crypt::decryptString($old)` and `Crypt::encryptString(...)` are outside the try; a value edited into a non-payload between pass 1 and pass 2 (possible when another CLI writer runs, see F4) throws `DecryptException`, and any `QueryException` from pass 1 or the audit insert escapes too. The run rolls back correctly, but the framework prints the exception and trace. `Encrypter::decrypt($payload)` and `Facade::__callStatic($args)` carry no `#[\SensitiveParameter]` (checked in vendor), so frames hold ciphertext (and, for `encryptString(decrypt(...))`, plaintext in `__callStatic` args) that can reach the console or `laravel.log` depending on `zend.exception_ignore_args`. Not reproduced end to end; by code reading | In `handle()` catch `Throwable`, print only the exception class and a fixed message, and rethrow nothing with args. Wrap the decrypt and encrypt in `rewrite()` and turn a failure into the same RuntimeException (ids only). Add a test that makes pass 2 hit a non-payload and asserts the output holds no ciphertext prefix |
| F6 | Low | `EncryptedColumns.php`, `Reencrypt.php` | (a) Detection is by name, so a custom subclass of `AsEncryptedArrayObject` or a custom `CastsAttributes` class that decrypts internally is not found (the scan in F1 only helps for the latter). (b) `DB::table()` uses the default connection; a model with its own `$connection` would be rotated on the wrong database. (c) The command has no PG logging notice (ciphertext bindings), unlike `dms:crew-pii`. (d) The chunk loop has no progress guard: a change that stops advancing the key (M9) loops forever instead of failing | Add a coverage assertion that no model under `app/` sets `$connection` and no cast class under `app/` extends or wraps an `AsEncrypted*` class; print a one-line PG logging warning; fail when a chunk's last key does not advance |

No High or Critical finding. No plaintext or ciphertext leak found in the tested output, log and audit paths.

## Required before merge

F1, F2, F3. F4 to F6 may follow in the same PR or as a ticket; do not mark T-048 done until F1 to F3 are verified by a
re-review (a second pass of the mutants M10 and M13 plus the PG suite is enough).

Backlog row T-048 stays `todo`: the verdict is not APPROVE.

## Re-verification (2026-12-14, head 81e2871)

Commits reviewed: eb510b2 (F1, F2, F4, F5, F6), 75adcb0 (PG read-only and held-lock tests), 765cfe0 (plan rename,
README runbook), 81e2871 (graphify, ignored). Every row of the findings table above was re-checked against the code.

### Verdict: APPROVE

F1 to F6 are closed. Residual points below are low, accepted, and do not block merge.

### Evidence

| Check | Result |
|---|---|
| `PG_TEST_DATABASE=dms_t048_pgtest bash ci/pg.sh` | pgsql group 196/196 passed, 0 skipped; full suite on PostgreSQL 1049 run, 0 failed, 10 skipped by design; 9 min 36 s |
| `php -d memory_limit=2G vendor/bin/phpunit` (SQLite, run after PG, not concurrently) | 1059 tests, 863 passed, 196 skipped (PG-only), 2 incomplete (same 2 as before, not in Reencrypt files), 9436 assertions, 152 s |
| `vendor/bin/pint --test` | passed |
| `phpunit --filter ReencryptPgTest` clean / with M14 | 5/5 passed / 1 failed (`test_a_held_lock_makes_the_command_refuse_and_it_shares_the_crew_pii_key`) |

### Mutants re-run by me (each reverted with `git checkout`; tree clean)

| Mutant | Result |
|---|---|
| M9 chunk cursor never advances | killed, fast (22 tests, 10 pass); the new cursor guard stops it, no hang |
| M10 `--check` writes | killed (22 tests, 16 pass) |
| M13 `\encrypt($x)` in `app/Support` | killed |
| M14 lock removed (on PostgreSQL) | killed by the new held-lock PG test |
| rewrite `catch (Throwable)` narrowed | killed |
| cursor guard removed alone | survives, as expected: with a correct cursor the guard never fires; M9 proves the guard is what stops the loop |

### Finding by finding

| Id | Status | Check |
|---|---|---|
| F1 | Closed (residual accepted) | `encryptCalls()` now handles `T_NAME_*` tokens by last segment, `\encrypt`, `namespace\encrypt`, `Crypt::$m()` / `Crypt::{...}()` (also fully qualified), any string `'encrypt'`/`'encryptString'` (call_user_func, array_map), `openssl_encrypt`, `sodium_crypto_*`. I probed 20 forms: all realistic ones detected. Still missed, all deliberate obfuscation: `use function encrypt as enc; enc()`, `$f = 'en'.'crypt'; $f()`, `strrev`, a facade alias with a dynamic method (`C::$m()`), `$e->$m()` on an encrypter instance, reflection. A static scan cannot be complete (the plan allows "grep or phpstan"); it guards against accidents. Optional hardening: flag any name token whose last segment is `encrypt` even when not followed by `(` (closes the `use function` alias) |
| F2 | Closed | M10 killed on SQLite; `test_check_is_read_only_on_postgres` added and passes |
| F3 | Closed | SECURITY-PLAN 6.3, SR-72, ST-31 name `dms:reencrypt` with a changelog row (0.5.1); README lists it among owner-run commands and gives the down / `--check` / run / `--check` / up sequence and the 35-day old-key window |
| F4 | Closed (one residual) | `Reencrypt::LOCK = CrewPii::LOCK` (same string as migration 022 and `dms:crew-pii`, so all three serialize). Using `pg_try_advisory_xact_lock` and refusing is right for this command: a rotation that waits for hours behind a PII decrypt, or the reverse, is worse than a clear refusal, and the refusal is a `ReencryptRefused` raised inside the transaction, before any read or write, with nothing held. The other two commands still take the blocking form, so they wait for a rotation; acceptable. `--check` takes no lock (read-only). Held-lock PG test added and kills M14. Residual: no PG test that a failing last statement rolls back (SQLite has it; the code path is the same `DB::transaction`) |
| F5 | Closed | `handle()` catches `ReencryptRefused` (own safe messages) and then `Throwable`, printing only the class name; `rewrite()` wraps decrypt, encrypt and UPDATE and prints the class only. A test asserts the message is hidden. Note on the catch: Laravel's `DB::transaction` rolls back before rethrowing; if the rollback itself throws, that exception reaches this catch too, is reported by class with exit 1 (not swallowed), but the fixed text then says "everything was rolled back" without having verified it. On PostgreSQL a failed rollback means the connection is gone and the server aborts the transaction, so the statement is true in practice. Low wording point, optional |
| F6 | Closed | (a) `isEncryptedCast` uses `is_a` on the two Laravel classes (subclass test added); a custom `CastsAttributes` class is still found only through the scan. (b) a model with its own `$connection` and an encrypted cast makes `discover()` throw `ReencryptRefused` (test added). (c) PG logging notice added, reusing `CrewPii::pgLoggingProblems`. (d) cursor-advance guard added; M9 proves it |

### Residual, non-blocking

1. F1 obfuscation forms above (optional: flag bare `encrypt` name tokens).
2. A PG test that a failing last statement rolls back.
3. The "everything was rolled back" wording when the rollback itself fails.
4. The scan covers `app/`, `database/` and `routes/` only (not `config/`, `bootstrap/`); no encryption code lives there today.

Backlog row T-048 set to done in a separate commit.
