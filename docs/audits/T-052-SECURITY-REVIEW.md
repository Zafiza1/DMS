# T-052 Security Review (login hardening: PC-01, PC-02, SR-49, SEC-10)

Reviewer: security-engineer (independent; did not build). Branch `feat/T-052-login-hardening` (task commits e07e30d, d7afd80, 12a7f03, 8542b47; main merged at 0b21351). Date 2026-12-15.

## Verdict: PASS WITH CONDITIONS

No blocker in what was built: constant behaviour, order of checks, one policy on every password route, actor on login audit and no password in logs all hold. Two Medium findings (F1, F2) must be fixed or explicitly accepted by the owner before T-061; the rest are Low/Info.

Test evidence: `php -d memory_limit=2G artisan test --filter='Login|Auth|Password|Lockout'` from `backend/`: 116 tests, 113 passed, 3 skipped, 0 failed, 1163 assertions (two runs, same result). Tests run on SQLite `:memory:` with the `array` cache (`phpunit.xml:23-28`); nothing here exercises PostgreSQL or the `database` cache store that `.env.example:40` sets for production.

## What was verified as correct

- Order in `AuthController::login` (`AuthController.php:39-63`): 429 lock/backoff first (same for every username, key-only), then `Hash::check` always runs (dummy hash for unknown user, `DummyPasswordHash.php:16-21`), then the active flag, then the role error only after a correct password. Same text `INVALID_CREDENTIALS` for unknown, inactive and wrong password. No enumeration through messages or role errors.
- Success clears the key (`:65`); failure counts per `scope + lower(trim(username)) + IP` as an HMAC (`LoginThrottle.php:46-51`); case variants of the e-mail share one key; other IP does not lock (spec). Lock audited once as `auth.locked`. Issued tokens are untouched (no middleware calls the class), ST-85 holds.
- One rule set `PasswordPolicy::rules()` (min 12, local denylist, not containing e-mail) is used by admin create (`UserAdminController.php:68`), admin update (`:89`) and `change-password` (`AuthController.php:107`). No reset route exists. Privileged credential changes (`RoleChangeService.php:119`, `:350`) take the value that was already validated at request time and store only a hash. `must_change_password` flow intact: `change-password` is exempt from `EnforcePasswordChange` (`routes/api.php:27`), clears the flag, revokes other tokens.
- `change-password` has its own lockout scope (`AuthController.php:112-123`) so a stolen token cannot guess the current password freely.
- Audit: success writes `auth.login` with `actor_user_id` = user (`AuthController.php:68`, `AuditLogger.php`); failures for an unknown name store only a 16-hex HMAC `usernameRef` (`:77-80`), not the name. No password, hash or token reaches audit meta, validation messages or `ErrorRenderer` (grep: no request input echoed).
- No `whereIn` on uuid columns and no transactions or savepoints in the new code.

## Findings

### F1 Medium: client IP is not trustworthy; lockout key depends on it
`backend/bootstrap/app.php:17-22` configures no trusted proxies. Behind any reverse proxy `$request->ip()` is the proxy address, so every user shares one IP and the key becomes effectively per-username: anyone, from anywhere, can lock any known username for 15 minutes with 10 bad passwords (targeted lock-out DoS, the exact thing the per-IP design is meant to prevent). The audit `ip` column is also useless. The opposite setting (`trustProxies(at: '*')`) would let an attacker rotate `X-Forwarded-For` to get a fresh key per attempt and defeat lockout and the route throttle.
Required fix: set `$middleware->trustProxies(at: <explicit proxy CIDRs from env>)` with only the real proxy, document it in the deployment runbook, add a test that a spoofed `X-Forwarded-For` from an untrusted peer is ignored.

### F2 Medium: check and count are not atomic; backoff and the 10-attempt limit are bypassable by parallel requests
`LoginThrottle.php:54-60` (`ensureAvailable`) and `:76` (`recordFailure`) are separated by a slow `Hash::check` (`AuthController.php:39-46`). N concurrent requests all pass the check before any failure is recorded, so the backoff (1/2/4/8 s) does nothing against a burst and the lock can be exceeded by the burst size. Partly contained by the per-IP route throttle `throttle:10,1` (`routes/api.php:21`), which is why this is Medium, not High.
Required fix: reserve the attempt before the password check (atomic `RateLimiter::hit`, then `clear()` on success), or take a `Cache::lock` on the key around check, verify and record. Add a concurrency test (PG, since the SQLite array store is single-process).

### F3 Low (spec-accepted, needs a compensating control): no per-account ceiling
Key is username+IP only, so an attacker spreading over many IPs gets unlimited guesses per account (web login; `change-password` the same with a stolen token, bounded only by `throttle:10,1` per user). The row accepts this; the residual should still be visible. Required: a soft per-account counter (for example 100 failures per hour across all IPs) that audits `auth.suspected_attack` and notifies oversight, without locking the account.

### F4 Low: production cache store and PG are untested; transaction hazard for T-073
`.env.example:40` uses `CACHE_STORE=database`; all tests use `array`. Laravel's database cache `put/add` relies on insert-then-catch-update; inside an open PG transaction a failed insert aborts the transaction (25P02). Today `LoginThrottle` is called outside transactions, but T-073 will add a second caller. Required: add a note in the class docblock "never call inside `DB::transaction`", and one PG-backed test with `CACHE_STORE=database` covering lock, backoff and clear. Note also `php artisan cache:clear` silently unlocks everyone and drops the dummy hash.

### F5 Low: no admin unlock path
Lock lasts 15 minutes and can only be cleared by waiting or `cache:clear`. A locked-out legitimate user with a real incident has no supported recovery, and a Super Admin cannot clear a lock after a verified identity check. Recommend a Super Admin command or endpoint (audited, not self-service) that calls `LoginThrottle::clear()` for web scope; not required by the task row, so may be deferred to a recorded follow-up.

### F6 Low: password length bounds
`PasswordPolicy.php:19` has a minimum only. No maximum: bcrypt silently uses only the first 72 bytes, and login accepts an unbounded `password` string (`AuthController.php:35`). Required: `max:128` in the policy (and on login `password`/`current_password`), and state in the policy docs the 72-byte bcrypt behaviour or reject above 72 bytes.

### F7 Low: denylist coverage
`PasswordNotDenylisted.php:38-40` only strips trailing digits and symbols. Accepted today (verified against the file, 496 entries): `aaaaaaaaaaaa`, `qwertyuiopas`, `123password`, repeated or sequential 12-character strings, and organisation words with a prefix. Recommend: reject a single repeated character or a pure sequence, strip leading digits as well, add DMS/EBP/company terms and the account name/department.

### F8 Low: SEC-T053-14 still open (known)
The single-use reset link replacing typed passwords for privileged targets is not built (needs a token table and edits outside the row scope). Residual: whoever typed the new password for a Super Admin or Manager can complete the forced change; controls are only `forcedChange` audit flag and oversight notification (`AuthController.php:125-136`). Needs the owner decision recorded in the backlog before T-061; not a defect of the built code.

### F9 Info
- `DmsSeeder.php:48` seeds `password` for demo users, a value that the new policy refuses; guarded only by `environment('production')` (`:32`). Staging or UAT would get known credentials. Guard on an explicit `DMS_SEED_DEMO` flag instead.
- Failed login for a known user has `actor_user_id` null (subject is the user entity); SEC-10 asks the actor on success and the user is identifiable on failure through `entity_id`. Acceptable.
- Every failed attempt for an unknown name writes an audit row (`AuthController.php:47`); bounded by the route throttle, but it lets an unauthenticated caller grow `audit_logs` (about 14,400 rows per IP per day).
- `throttle:10,1` counts successful logins too (shared office NAT can be starved by one client; it also is the only cross-username limit per IP).
- Dummy hash is made at the current bcrypt rounds; if rounds are raised, existing user hashes stay cheaper and timing diverges slightly until rehash. Add `Hash::needsRehash` on successful login.
- Field-only account with a correct password returns `FIELD_ONLY_ACCOUNT` and neither counts nor clears the throttle (as the spec orders); acceptable.

## Required before T-061
F1 and F2 fixed (or owner-accepted in writing); F3, F4 and F6 fixed or recorded as follow-ups; F8 decision recorded.

## Fix response (2026-12-15)

- F1 fixed: `TRUSTED_PROXIES` env (default none; `*`, `0.0.0.0/0`, `::/0` dropped) via `App\Support\Http\TrustedProxies` in `bootstrap/app.php`; documented in `deploy/README.md` and `.env.example`; `TrustedProxiesTest` (spoofed `X-Forwarded-For` from an untrusted peer cannot rotate the key; header used only from a trusted proxy).
- F2 fixed: `ensureAvailable()` now checks and reserves the attempt under a cache lock (fail closed on lock timeout); lock and backoff are decided at reservation. `LoginAtomicThrottleTest` (burst on the array store) and PG-group `LoginThrottleDatabaseCachePgTest` (database cache store; `pgsql` group 219/219 passed). True multi-process concurrency is not exercised (single-process PHPUnit); the lock is the cache store's own.
- F3 done: per-account counter across all IPs, 100 per hour, audits `auth.suspected_attack` once per window. Oversight notification NOT done: follow-up.
- F4 partly: docblock note "never inside DB::transaction" and PG test added.
- F6 fixed: `max:128` on login `password`, `change-password` fields and `PasswordPolicy` (`MAX_LENGTH`).
- F7 fixed: leading digits/symbols stripped, repeated-character and sequence refusal, keyboard rows and DMS/EBP terms added. Account name/department as a denial term: follow-up.
- Follow-ups (backlog): F3 oversight notification; F5 Super Admin audited unlock command/endpoint; F8 SEC-T053-14 (single-use reset link) remains open for the reset-link task; F6 note: bcrypt 72-byte truncation remains (cap 128, not 72).
