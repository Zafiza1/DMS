# T-038 security review (independent)

Reviewer: security-engineer. Builder: database-engineer. Scope: migration 018a, `dms:revoke-all-tokens`, RealLoginTest, TokenMigrationGuardTest, Pg/TokenUuidMorphTest. Reviewed against DATABASE-SCHEMA 8.5 and 13.3, SECURITY-PLAN (SR-42, 4.2), SPRINT-BACKLOG-S3 T-038.

## Verdict: APPROVE WITH CHANGES

The fix is correct and fail-closed in the normal case: the guard refuses on any row in either table, in both up() and down(), and a PG deploy-order mistake changes nothing. No secrets are written to the audit row. No High or Critical issue. Findings 1 and 2 should be fixed before merge; 3 is a release condition; the rest are low.

Evidence: `php artisan test --filter='Token|RealLogin'` on SQLite: 17 tests, 10 passed, 7 skipped (PG-only), 0 failed. The PG run was not repeated (builder's ci/pg.sh results not re-verified).

## Findings

### 1. Medium: `USING NULL` plus count-then-ALTER is not atomic and can silently orphan session rows
Evidence: migration lines 28 and 105-117 (count), 31-32 (`USING NULL`), 79-80 (down).
- Laravel runs PG migrations in a transaction, but `count()` takes no lock. A row committed between the count and the ALTER's ACCESS EXCLUSIVE lock is converted with `USING NULL`.
- `personal_access_tokens.tokenable_id` is NOT NULL, so that case aborts with 23502 and rolls back: safe, but with a confusing error.
- `sessions.user_id` is nullable, so a concurrent session row survives with `user_id = NULL`: silent loss of the owner link, contradicting "Nothing was changed".
- The guard is the only safeguard; `USING NULL` itself is safe only because of it.
Fix: (a) on pgsql, before assertEmpty, run `LOCK TABLE personal_access_tokens, sessions IN ACCESS EXCLUSIVE MODE` (inside the migration transaction); (b) replace `USING NULL` with `USING tokenable_id::text::uuid` / `USING user_id::text::uuid` (down: `::text::bigint`). On empty tables it is identical; on any surviving row it errors instead of nulling. Add a PG test inserting a session row with the guard bypassed (call ALTER path directly) is optional. Runbook: `php artisan down` around revoke and migrate.

### 2. Medium: audit row does not say who ran the revocation
Evidence: RevokeAllTokens.php:30-34. `actor_user_id`, `ip` and `user_agent` are all null (CLI has no Auth user or request). The row proves that every user was logged out but not by whom; DATABASE-SCHEMA 8.5 and the audit model treat `audit_logs` as the record for security-relevant actions. Content is otherwise good: counts only, no token values, entity_type non-null (NOT NULL column satisfied), written in the same transaction as the deletes (fail-closed: audit failure rolls the delete back), and `AuditLog::create` works under the future INSERT-only dms_app grant.
Fix: add to `after`: `operator` (OS user via `get_current_user()` or `posix_getpwuid(posix_geteuid())`), `host` (`gethostname()`), `forced` (bool), and a required `--reason=` option (non-empty unless interactive). No secrets involved. Test the keys exist.

### 3. Medium (release condition, outside T-038 scope): real login now works on PG, and issues non-expiring tokens
Evidence: AuthController.php:29 (`createToken` without expiry), config/sanctum.php:53 (`expiration => null`), 018a CHECK only covers `device_id IS NOT NULL`. SECURITY-PLAN 4.2 requires per-token `expires_at`, 10 h web lifetime, idle limit (PC-02), owned by T-051. Before this fix login on PG was broken, so this exposure was latent; after merge a PG deployment would mint tokens that never expire and are only removed by this command.
Fix: record the dependency in the T-038 handoff: do not deploy to a real PostgreSQL environment before T-051 (or record an accepted risk with expiry date). No code change required here.

### 4. Low: the "bug proof" test uses a hand-written table, not the stock schema
Evidence: Pg/TokenUuidMorphTest.php:41-49 creates `t038_scratch.stock_pat` with a hand-typed `bigint` column. It proves PG rejects uuid in bigint, not that this application's pre-018a schema fails login. No test in the repo was shown to fail without 018a.
Fix: build the scratch table through the framework (`Schema::create` with `$table->morphs('tokenable')` under a scratch search_path) or, simpler, run once with 018a removed/rolled back on the test DB and note in the PR that `test_token_column_types_are_uuid` and `test_web_login_works_on_postgres` fail. Record the result in the evidence.

### 5. Low: operational protection of the command
Evidence: RevokeAllTokens.php:19-27.
- Authorisation is shell access only: no route, schedule or HTTP entry (grep of app/routes/bootstrap shows none). Acceptable; non-interactive without `--force` defaults to "no" (safe). No environment guard; acceptable but state it in the runbook.
- Tokens can be issued after the revoke and before migrate; the guard then refuses (fail-closed) but wastes the window. Revoke does not check maintenance mode.
- Only the `sessions` table is purged; `.env.example` uses `SESSION_DRIVER=database` so that is correct, but with file or redis drivers the "logs out every user" message would be untrue (SPA uses Bearer only, so impact is low).
Fix: warn (or refuse without `--force`) when `! app()->isDownForMaintenance()`; print a note when `config('session.driver') !== 'database'`; document order in the deploy runbook: down, revoke, migrate, up.

### 6. Low: grants and PG coverage
- Migration 021 (DB roles) must grant `dms_app` DELETE on `personal_access_tokens` and `sessions` (not append-only, 13.3) and INSERT on `audit_logs`, or the command fails when run as the app role. Add to the 021 task or the grants test (T-060).
- The guard and up/down/up tests live in `TokenMigrationGuardTest` (plain suite), so on PG they are proven only by the full-suite run (`PG_FULL_SUITE=1`), not by the `pgsql` group. Move or duplicate `test_migration_refuses_when_tokens_exist` and `test_down_then_up_on_empty_tables` into the Pg group.

### 7. Info: traceability
- Backlog names `RevokeAllTokensTest`, `::migration_refuses_when_tokens_exist`, `::down_only_when_empty` under Pg/Token*; the revoke-command tests are inside TokenMigrationGuardTest. Split into `RevokeAllTokensTest` or update the backlog wording.
- `down()` becomes unusable once tokens exist (by design, DB 8.5); rollback after go-live means revoke first. State it in the runbook.
- SQLite rebuild path (up lines 35-54, down 82-101) recreates the stock columns; no other migration alters these tables (grep), so no column loss. SQLite cannot prove column types; `test_token_column_types_are_uuid` is PG-only, correct.

## Checked and fine
Guard in both directions and both engines; nothing partially applied on refusal; partial unique index and CHECK match DATABASE-SCHEMA 8.5; down() drops what up() added; audit content free of secrets; command transaction wraps deletes and audit; idempotent; no new route or permission surface.

## Required before merge
Fixes 1 and 2 (and a PG run of the changed tests). Findings 3 and 5 as handoff conditions; 4, 6, 7 may follow with a ticket.
