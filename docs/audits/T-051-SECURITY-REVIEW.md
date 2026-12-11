# T-051 Security Review: token lifetime and idle limit (PC-02)

Reviewer: security-engineer (independent). Builder: backend-engineer. Branch `feat/T-051-token-lifetime`, commits 9142e52, 148caa4. Reviewed against SECURITY-PLAN 4.2, PC-02, SPRINT-BACKLOG-S3 T-051, API-SPEC 4 and T-038 finding 3.

**Verdict: APPROVE WITH CHANGES.** The core control is correct. Required before merge: items 1 and 2 (small, no route changes). Item 3 is a tracked follow-up with a hard blocker on T-073.

Evidence: `php artisan test tests/Feature/Auth` gave 14/14 passed, 61 assertions. `ci/pg.sh` (PG_FULL_SUITE=0, db dms_t051sec_pgtest) gave 14 PG tests run, 0 failed, 0 skipped. I read the vendored Sanctum `Guard.php` to confirm the ordering claims. No source file was modified.

## What is verified correct
- **Callback ordering.** Guard.php `__invoke` calls `isValidAccessToken()` (which runs `$accessTokenAuthenticationCallback`) and returns early on failure. `updateLastUsedAt()` runs only after success. A refused request therefore never writes `last_used_at`, and refused requests cannot extend the idle window. TokenValidity is read-only. The callback sees the previous request's time, as the plan requires. Test `refused_request_does_not_refresh_last_used_at` covers it.
- **Parallel requests.** Concurrent requests within the window both pass and both write now(). No path extends the window past the absolute `expires_at` (checked first, fail closed on null).
- **Clock and timezone.** `app.timezone` is UTC. Both sides of every comparison are Carbon casts of the same table, using `now()` (travel-aware in tests). `last_used_at ?? created_at` handles never-used tokens. The comparison is "refuse when last+limit is past", so exactly at the limit is still valid and 61 min is refused. This is fine.
- **Creation paths.** The only `createToken` in `app/` is TokenIssuer. `AuthController::login` uses `issueWeb`. `sanctum.expiration` is null and asserted. The static scan in `every_creation_path_sets_expires_at` is a useful regression guard.
- **Legacy and wildcard tokens.** `$token->can('web')` is true for `['*']` tokens, so a wildcard token gets the idle limit (fail safe). Null-expiry tokens get 401. Revocation is read-only and covered.
- **Roles from DB per request.** This matches T-65. Role change takes effect on the next request (tested).
- **Privileged list.** `super_admin`, `admin` and `manager` are present. `admin` is the current name for Super Admin, so it is correct for now. `dist_admin`, `supervisor`, `driver` and `helper` are rightly excluded (SP 4.2 names only `super_admin` and `manager`).

## Findings

### 1. MEDIUM, required before merge: deactivated user keeps a working token until expiry
`TokenValidity.php:13-35`. The callback never checks `tokenable->is_active`, and `hasValidProvider` does not either. A deactivated user's token stays valid for up to 10 h (web) or 24 h (field). SP 4.2 lists deactivation as a revocation trigger. Admin deactivation is T-053's job, but the guard is the only place that can enforce it on the next request regardless of whether a revoke call is made. `AuthController::login` already refuses `! is_active`, which shows the intent.
Fix: in `check()`, after the expiry test, `if ($token->tokenable === null || ! $token->tokenable->is_active) return false;`. Add `AccessTokenIdleTest::deactivated_user_next_request_401`. This costs no extra query, since `tokenable` is loaded by the guard anyway. If the team prefers to leave it to T-053, record it as a T-053 acceptance line instead, but the guard fix is cheaper and safer.

### 2. LOW, required before merge: backlog-named tests and wording drift
The T-051 acceptance row names `RoleRemovedTokenTest`, `TokenLifetimeTest::expiration_config_is_null` and similar. The builder substituted `test_role_change_applies_to_next_request` (deviation 3, accepted: role admin is T-053). Two changes are needed. Add the removed-role case to the T-053 acceptance (ST-64) so it is not lost, and have the PR description list the test-name mapping from the backlog to what was built. Also add an explicit test that a field token is NOT refused by the idle limit but IS refused after 24 h. `test_field_token_idle_20h_still_works` covers only the first half.

### 3. MEDIUM, tracked follow-up with hard blocker on T-073: deviation 1, no `abilities:web` on office routes
`routes/api.php:16` is a bare `auth:sanctum` group. SP 4.2 says office and `/integrations/*` routes must reject `field`, `field-assist` and `*` tokens. Impact analysis:
- Today it is not exploitable. `TokenIssuer::issueField` has no caller and there is no field-login endpoint (T-073). No field token can be minted by the application.
- Once T-073 lands it matters. A field token (24 h absolute, no idle limit) would be accepted on every office endpoint. A supervisor or other office user who also logs in on a phone gets a token that bypasses both the 10 h absolute limit and the 30/60 min idle limit on office routes. That defeats PC-02 for exactly the stolen-phone case (T-40, T-42).
- Putting `abilities:web` in this PR would edit `routes/api.php`, which is a lock-conflict file serialised across T-053, T-055 and T-056 (backlog line 409) and is outside T-051's declared scope.
Decision: acceptable as a tracked follow-up, not a merge blocker for T-051, provided all of the following. (a) The backlog gets a dependency: T-073 may not merge before an office-route `abilities:web` middleware exists and passes a test that a `field` token and a `*` token get 403 on `/auth/me` and on one office route. (b) Name the owner, either T-050 (route matrix) or T-053. (c) The middleware alias must be registered in `bootstrap/app.php` (not present now). (d) Add a note in the PR body.
Cheap defence in depth that fits this PR's scope: none needed beyond the above.

### 4. LOW: 401 body is not the API-SPEC envelope
No handler maps `AuthenticationException`, so an idle or expired token returns Laravel's default `{"message":"Unauthenticated."}`. API-SPEC 4 and its 401 row require `{"error":{"code":"UNAUTHENTICATED",...,"correlationId"}}`, and a client maps its "back to login" behaviour on that code. Status code (401) is correct and this behaviour pre-dates T-051, so it is not a T-051 blocker. Fix: register a renderer in `bootstrap/app.php` for `AuthenticationException` on `api/*`. Track under the error-envelope work and add one assertion on the 401 body there. Also note that expired and idle tokens are indistinguishable from a bad token, which is the right behaviour (no oracle).

### 5. LOW: stale `admin` in `privileged_roles`
`config/sanctum.php`. SP T-66 says `admin` becomes a retired role with zero permissions after T-049. Keeping it in the list is harmless (it only shortens idle) but is a time bomb if someone reuses the name. Fix: add a T-049 or T-053 checklist item to replace `admin` with `super_admin` and add a test that `config('sanctum.privileged_roles')` contains only codes that exist in the roles table.

### 6. INFO: notes
- `TokenValidity` runs one `roles()->exists()` query per web request. That is acceptable, and could be cached per request if profiling shows a cost.
- `sanctum.guard` is `['web']`, so a session-authenticated user gets a TransientToken, which skips this callback entirely. No stateful middleware is registered today. If SPA cookie auth is ever added, idle and absolute limits must be re-implemented for it. Record in SP.
- T-038 finding 3 (login issues non-expiring tokens on PG): **closed.** `AuthController.php:30` now issues a 10 h `web` token. `test_web_token_10h`, `test_null_expiry_refused` and the PG test `TokenLifetimePgTest` prove it on SQLite and PG (14/14). Legacy null-expiry rows are refused. The T-038 deployment condition ("do not deploy to PG before T-051") can be lifted once this merges, with finding 3 above recorded as the remaining condition for field tokens.

## Test adequacy
Good: tests use the real Bearer guard, never `actingAs`, and `travel()` for time. They cover 61 and 59 min, the manager 31 min case, never-used tokens, refused-request no-refresh, field 20 h, the 10 h cap across repeated use, revoke-all and the PG path. The builder reports a mutation check (callback unregistered, 6/14 fail), which I consider credible. Gaps: deactivated user (finding 1), field token past 24 h, a `['*']` token receiving the idle limit, and a wrong-ability confusion test (finding 3, follow-up).

## Required before merge
1. Finding 1 (deactivated-user check plus test), or move it explicitly into T-053 acceptance with sign-off.
2. Finding 2 (backlog mapping note plus field-token 24 h expiry test).
3. Finding 3 recorded in the backlog as a T-073 blocker.

Findings 4 and 5 are tracked follow-ups.
