# T-073 security review - field auth (independent)

- Reviewer: security-engineer (independent; did not build the task)
- Scope: commit 4addc49 (`origin/main..HEAD`) on `feat/T-073-field-auth`: `POST /auth/field-login`, field token ability, device binding, revoke/reenable, client version gate. ADR-0006 D4/D9/D12, SR-42, SR-49, PC-01, PC-09.
- Note: the worktree also held uncommitted builder WIP (`/field/change-password`, device list, `FieldPasswordChangeAndDeviceListTest`). It is NOT part of this verdict; section 3 reviews the design it implies.
- Tests run (backend, `--filter='Field|RoleRemovedToken|ChangePassword|RouteRbacMatrix|LoginThrottle|Login'`): 248 tests, 190 passed, 57 skipped (PG), 3 incomplete, 1 failed. The single failure is `FieldPasswordChangeAndDeviceListTest::test_device_list_filters_paginates_and_hides_secrets`, an untracked WIP file, not in the commit. No PG database was created.

## Verdict: APPROVE WITH CHANGES

The core is sound: login reuses `LoginThrottle` (scope `field`, check-and-reserve before the password check, cleared outside any transaction) and `DummyPasswordHash`; unknown user and wrong password share one answer; account, role, crew and device state are disclosed only after the password is proven; the token is `['field']` with a 24 h absolute `expires_at` from `TokenIssuer`; `RequireTokenAbility` refuses `*` and `web` tokens on `/field/*` and `field` tokens on office routes; the binding compares in constant time and does not revoke on mismatch; revoke deletes tokens in the same transaction as the audit row; grants cover `field_devices` (SIU) and `personal_access_tokens` (SIUD). F1 must be fixed before merge. F2 must be fixed before the first data route under `/field/*` ships.

## Findings

### F1 - Medium - Revoke can be undone by a concurrent login (TOCTOU)
`FieldAuthController.php:64` calls `isRevoked()` outside any transaction, then `FieldDeviceService::issue()` (`:33-55`) creates the token and row. If a Supervisor revokes between the two, `revoke()` (`:60-67`) deletes the tokens that exist and marks the rows that exist; the login then commits a fresh token and a NEW `field_devices` row (`revoked_at` NULL) for a device that was just revoked. The lost phone keeps a valid 24 h token. Narrow window, but it is exactly the moment an admin reacts to a theft, and the thief or driver may be re-trying login.
Required fix (either, preferably both):
1. In `issue()` take `pg_advisory_xact_lock(hashtext(device_id))` (or `SELECT ... FOR UPDATE` on the device rows) in BOTH `issue()` and `revoke()`, and re-run `isRevoked()` inside the issue transaction after the lock. Add a PG test.
2. Defense in depth: have `EnforceDeviceBinding` reject (401 `SESSION_EXPIRED`, delete the token) when the device is revoked. One indexed query per request (`field_devices_device_id_index`); this also covers any future path that creates a token for a revoked device.

### F2 - Low now, Medium once data routes exist - Field session outlives crew/role eligibility
Deactivating the user (`UserAdminService:149`) and role changes (`RoleChangeService:366`) revoke tokens; deactivating the `crew_members` row (`CrewMemberController`, `is_active`) does not, and `/field/session` never re-checks. A driver removed from the crew keeps a working field token up to 24 h. Harmless for `/field/session`, not for trip, event and upload routes.
Required fix: before T-074+ routes, either revoke the user's field tokens when crew `is_active` goes false / user is unlinked, or add a cheap per-request check (user active, still a Driver/Helper, active crew row) in the field middleware stack. Add a test.

### F3 - Low - `EnforceDeviceBinding` fails open for non-PAT authentication
`EnforceDeviceBinding.php:30` skips the whole check when `currentAccessToken()` is not a `PersonalAccessToken` (a Sanctum `TransientToken`, i.e. cookie SPA auth). `RequireTokenAbility` also passes such requests. Not exploitable today (no `statefulApi()` registered, bearer tokens only), but a later switch to cookie auth would silently drop binding and ability checks on `/field/*`.
Fix: on `/field/*` fail closed when the token is not a `PersonalAccessToken` (tests then need `Sanctum::actingAs` with a real token, which `FieldAuthTestCase` already supports).

### F4 - Low - `auth.device_mismatch` audit is unbounded
`EnforceDeviceBinding.php:35-39` writes one audit row per bad request; a holder of a copied token can write rows at the route rate limit (or unlimited where no throttle is set on `/field/*`). Fix: add `throttle` to the `/field/*` group, and/or write at most one mismatch row per token per N minutes (cache key). The row content itself is fine (invalid device id values are masked).

### F5 - Low - Revoke audit does not record who was affected
`FieldDeviceService.php:64` records the single `$device` row plus a token count. Revoke acts on every user of the device id, so the audit trail should list the affected user ids (and the number of rows marked). Add `'userIds' => [...]`, `'rowsMarked' => n`.

### F6 - Low - First login concurrency and unbounded device rows
`FieldDeviceService.php:43-51` does read-then-insert. Two simultaneous first logins of the same user and device id race on `field_devices_user_device_unique` and on `uq_pat_device` and return 500 (SQLSTATE 23505). The delete-then-create of the token has the same race. Fix: lock the user row (or the advisory lock from F1) at the start of `issue()`. Also cap active device rows per user (for example 5, oldest unused rows pruned or refused with 422): `device_id` is client chosen, so a credential holder can mint unlimited rows.

### F7 - Low - IP throttle will bite a shared depot network
`routes/api.php` `throttle:10,1` is per IP. Drivers behind one office or depot NAT logging in at shift start can exhaust 10/min and get 429 although nobody attacks. The brute-force control is `LoginThrottle` (username+IP), so the IP cap can be higher (for example 60/min) or keyed on IP+device_id. Confirm the trusted-proxy setting so the IP is the real client.

### F8 - Low - `/auth/me` and `/auth/logout` accept a field token and `/auth/me` skips device binding
Both sit under `auth:sanctum` without `abilities:web` (intended so a `must_change_password` user can still log out). `me` returns the office profile payload (roles, department) to a token whose `X-Device-Id` is wrong. Fix: give the field app its own `GET /field/me` (bound) or add a bound variant, and make `/auth/me` `abilities:web`. `logout` may stay (deleting your own token only).

### F9 - Low - Wrong-password answer is `UNAUTHENTICATED` / "Sesi berakhir" (see Q6)

### F10 - Info - Device id is not a secret; revoke is a speed bump
`device_id` is a client-chosen UUID sent on every request. Binding only stops a thief who copies the token but not the device id (for example a leaked bearer token from a log); anyone who exfiltrates the PWA storage gets both. A credential holder can log in again with a new UUID, so a device revoke does not contain a stolen PASSWORD. Containment for that is deactivate user or password reset (both delete all tokens). State this in ADR-0006 D4/D12 and the runbook so nobody treats revoke as account lockout. Collateral note: a device id shared by two users means revoking one user's phone kills the other's session; acceptable and intended (lost-phone case), but the admin UI must show the affected users before confirming.

### F11 - Info - Client version gate is a UX control, not a security control
`X-Client-Version` is attacker controlled. The gate is correctly ordered before throttle and auth (a gated request never reaches a password check, so it cannot be used to brute force, and the 426 does not leak account state). It discloses the minimum version pre-auth, which is harmless. Do not cite PC-09 as a defense against a hostile client; real enforcement of a vulnerable build is token revocation plus server-side validation.

## Checks that passed (evidence)
- Login order and constant behaviour: `FieldAuthController.php:39-59`; `test_password_checked_first`, `test_throttle`, `test_role_not_allowed`.
- Ability separation both ways: `RequireTokenAbility` (exact ability, `*` refused), routes `api.php` middleware list order FieldAuthenticate -> EnforcePasswordChange -> abilities:field -> EnforceDeviceBinding; `test_field_token_is_refused_on_office_routes_and_web_token_on_field_routes`; `RoleRemovedTokenTest` now requires `abilities:field` on every `/field/*` route.
- `must_change_password` enforced on `/field/*`: `test_must_change_password_is_reported_and_enforced_on_field_routes`; the route-walk test in `ChangePasswordTest` fails if a new authenticated route lacks the middleware.
- One token per user and device in one transaction: `issue()` delete-then-create plus `uq_pat_device`; `test_relogin_revokes_old`.
- Token lifetime: `sanctum.field_lifetime_minutes = 1440`, per-token `expires_at`, global expiration null (T-051); `test_token_ability_and_expiry`, `test_expired_token_is_session_expired`.
- Revoke authorization: policy checks `is_active` and `admin:field-devices`; route has `throttle` and `whereUuid`; RBAC matrix rows added (`FieldRouteRbacMatrixTest`); field tokens cannot revoke (`test_other_roles_and_field_tokens_cannot_revoke`).
- No secrets or PII in audit: failed-login rows for unknown names store an HMAC `usernameRef`, never the name or password; ErrorCatalogue and `lang/id` entries present for `CLIENT_TOO_OLD`, `DEVICE_REVOKED`, `SESSION_EXPIRED`, `ROLE_NOT_ALLOWED_ON_FIELD`.
- Grants: `field_devices=SIU`, `personal_access_tokens=SIUD` in `deploy/db/grants.sql`; the `dms_readonly` column allowlist correctly omits `device_name` and `revoke_reason`.
- Test gaps to close with F1-F6: concurrent revoke vs login (PG), crew deactivation, `*`-token on `/field/*`, non-PAT auth on `/field/*`, per-user device cap.

## Answers to the builder's product questions

1. No device list endpoint. Needed: without it an admin cannot learn the `field_devices.id` the revoke route takes, so revoke is unusable in practice. Add `GET /admin/field-devices` gated by `admin:field-devices`, paginated, filterable by user and revoked state. Return `id`, `device_id`, `device_name`, user id and name, `first_seen_at`, `last_seen_at`, `revoked_at`, `revoke_reason`. Never return `token_id` or any token material. Treat `device_name` as untrusted text (escape on render, max 100 already). Read access needs no audit row. Group rows by `device_id` so the admin sees every user the revoke will hit (F10).
2. Reenable endpoint. Acceptable and recommended: ADR/catalogue already promise re-enable by Supervisor or Super Admin, and without it a mistaken revoke is permanent. Security conditions: same permission as revoke (done), audited (done), throttled (done), tokens are NOT restored (they were deleted; the driver must log in again with the password, which is the desired outcome). Consider requiring a short reason, as for revoke. Apply the F1 lock to it too.
3. Field-only user with `must_change_password` cannot change it. Recommended safe path: a dedicated `POST /field/change-password` that keeps `abilities:field`, `ClientVersionGate`, `FieldAuthenticate` and `EnforceDeviceBinding`, and is the ONLY field route with `withoutMiddleware(EnforcePasswordChange)`, plus `throttle` and the same logic as `AuthController::changePassword`: current password required, `LoginThrottle` scope `password-change`, `PasswordPolicy::rules`, `different:current_password`, clear the flag, revoke all other tokens (web and other devices) while keeping the current one, same audit and forced-change notification. Do NOT widen `/auth/change-password` to `field` tokens and do NOT issue web tokens to field-only users; both would erode the ability split. The uncommitted WIP route matches this shape; its change-password body must reuse the shared logic rather than a copy so SEC-T053-14 notifications stay in one place.
4. Username = email. Acceptable (same lookup as web login, one identity namespace, no second identifier to enumerate). Make it case-insensitive and trimmed on lookup (the throttle already lower-cases and trims, but `where('email', ...)` is exact, so a phone that auto-capitalizes locks nobody out but fails the login), and store emails lowercased. Keep the API field named `username` so a future employee id can be added only with its own uniqueness and throttle key.
5. Dual web+field role users. Allow. Tokens are separate (`web` vs `field`), throttle scopes are separate (this doubles the guess budget per IP to 20 per window: accepted, still bounded by the 100/hour per-account suspicion alarm per scope), password change and role change revoke every token of both kinds, and device revoke removes only `device_id` tokens, leaving the web session (correct, the web session is not on that phone). The `role` field in the login response is derived from Driver/Helper only, so an office role never leaks into the field payload. Ensure a Supervisor with both roles cannot approve their own on-behalf field events in later tasks (separation of duties, T-07x).
6. Wrong password returns `UNAUTHENTICATED` with "Sesi berakhir...". Keep one answer for unknown user and wrong password (no enumeration), but stop reusing the session-expired meaning: the field app treats `UNAUTHENTICATED`/`SESSION_EXPIRED` as "enter needs-auth, keep the queue", which is wrong on the login screen and tells a driver their session ended when they mistyped. Add a dedicated `INVALID_CREDENTIALS` (401, "Email atau kata sandi salah") returned identically for unknown user and wrong password on `/auth/field-login` (and ideally `/auth/login` for consistency; update ErrorCatalogue, `lang/id`, API-SPEC, tests). 429 lockout stays as is.

## Required before merge
F1 (with test). F2 can be a tracked follow-up only if no data route ships first; F3-F9 are recommended, none blocks.
