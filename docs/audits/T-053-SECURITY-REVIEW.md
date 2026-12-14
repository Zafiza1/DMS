# T-053 Security Review: Role administration API (API-SPEC 5.9)

| Field | Value |
|---|---|
| Report ID | SEC-T053 |
| Reviewer | security-engineer (independent: did not build T-053) |
| Audit type | Security (code review plus runtime probes) |
| Commit audited | `027bd82` on `feat/T-053-role-admin` (4 commits plus merge over origin/main `03951d5`) |
| Date | 2026-12-14 |
| Verdict | **APPROVE WITH CHANGES** (two High findings must be fixed or formally ruled on before merge) |

## 1. Summary

The core of T-053 is sound. Every `/admin/*` route sits behind `auth:sanctum` and `abilities:web`, with a policy on top and the SoD rules re-checked in the service under row locks. APR-0011 is implemented exactly: `admin:role-confirm` belongs to Super Admin and Manager only, the confirmer is never the requester or the target, a Manager gets read plus confirm/reject and nothing else (no create, no request, no cancel), and no other role gains anything. Two concurrent confirmations apply once. Two concurrent removals that would breach `LAST_PRIVILEGED_ROLE` yield one `OK` and one 409 (PostgreSQL probe). Retired role codes cannot be granted, mass assignment is ignored, tokens are revoked on every applying path, and the audit trail is complete.

Two things block a clean approval. First, the credential change stores `password_hash` and `email` in `role_change_requests.payload` and nulls the column on decision; DATABASE-SCHEMA 10.2 forbids both (and T-046's trigger will then make every decision fail). Second, `SetupMode` keeps its irreversible flag as a plain `audit_logs` row, so setup mode reopens silently if that row is ever pruned, which fails open. There is also a spec deviation where a lone Super Admin can add operational roles to a Manager or Super Admin without four-eyes, and `mustChangePassword` is promised but not enforced.

| Severity | Count |
|---|---|
| Critical | 0 |
| High | 2 |
| Medium | 3 |
| Low | 4 |
| Info | 3 |

## 2. Scope

- In scope: `git diff origin/main...HEAD`: `app/Domain/Identity/Admin/**`, `RequireTokenAbility`, `routes/api.php`, `routes/console.php`, `PermissionCatalogue`, `AppServiceProvider`, tests, APR-0011, SECURITY-PLAN v0.6 and API-SPEC 5.9 changes.
- Out of scope: T-058 error catalogue (parallel), T-046 migration 021 (read only to check compatibility), login and the self-service password route (T-052), frontend.
- Authorization for active testing: local throwaway test databases only (SQLite in-memory, local PostgreSQL 17 `dms_t053_pgtest`). Probes were temporary test files and have been deleted.
- Authority used: SECURITY-PLAN (authorisation) over API-SPEC; DATABASE-SCHEMA (table shape).

## 3. Build state (confirmed green first)

| Run | Command | Result |
|---|---|---|
| SQLite full suite | `php -d memory_limit=2G vendor/bin/phpunit` | 912 tests, 806 passed, 106 skipped (PG-only group), 2 incomplete, 8262 assertions, 0 failures |
| PostgreSQL | `PG_TEST_DATABASE=dms_t053_pgtest bash ci/pg.sh` (from repo root) | pgsql group 106/106 passed, 0 skipped; negative control ok; full suite on PG 912 tests, 904 passed, 8 skipped by design, 0 failures, 9002 assertions; exit 0 |
| Probes (SQLite, temporary) | 12 tests | all behaved as expected except the findings below; deleted afterwards |
| Probe (PG, temporary) | concurrent confirm of two removals leaving 1 of 3 Managers | `OK applied` plus `PROBLEM LAST_PRIVILEGED_ROLE`, 2 Managers left; deleted afterwards |

Environment note: `composer install` left `vendor/phpunit/phpunit` half extracted (long Windows path); I restored it by copying the identical package from a sibling worktree with the same `composer.lock`. No source change, `vendor` is ignored by git.

## 4. Findings

### SEC-T053-01 (High): credential payload stores a password hash and is cleared on decision, against DATABASE-SCHEMA 10.2 and T-046's trigger
| Field | Value |
|---|---|
| Location | `backend/app/Domain/Identity/Admin/Services/RoleChangeService.php:104-109` (store), `:155`, `:216`, `:322`, `:335` (`'payload' => null`), `:312` |
| Status | Open |

DATABASE-SCHEMA 10.2 says for `payload`: credentials carries `{"action":"reset_requested"}` only, "Never store a password, hash, token or secret here; the application rejects extra keys and a test asserts it". It also says `payload` is immutable after insert (only `status`, `decided_by`, `decided_at`, `updated_at` may change). The implementation stores `{email, password_hash}` and sets `payload = null` on confirm, reject, cancel and expiry.

Evidence: `dms-t046` migration `2026_12_05_210000_021_harden_attribution_and_append_only.php:69` guards `role_change_requests` with `once => [decided_by, decided_at]`, `forward => [status]`, `free => [updated_at]`; every other column, `payload` included, is immutable. When T-046 merges, every `UPDATE ... payload = NULL` raises, so confirm, reject, cancel and the hourly expiry job all fail on PostgreSQL. T-053 passes today only because 021 is not in its base.

Impact: functional break of the whole four-eyes flow on merge of T-046 (High), plus a bcrypt hash of a Super Admin or Manager password at rest for up to 24 h in a Confidential table, which the schema owner explicitly ruled out (the requester also knows the plaintext).

Fix: pick one and record it. (a) Follow the schema: the privileged credential change stores `{"action":"reset_requested"}` only; on confirm the system issues a reset (single-use token mailed to the target or a forced-reset flag) instead of applying a requester-chosen password, and the e-mail change carries the new address in a column or via an ADR-approved exception. (b) Keep the payload but amend DATABASE-SCHEMA 10.2 and T-046's trigger list through an approval record (store the hash encrypted, never null the column, set status only). Either way add the schema test "payload has no secret keys", and rebase T-053 on T-046 and run `ci/pg.sh` before merge.

### SEC-T053-02 (High): setup-mode flag is a mutable audit row, so closure is not irreversible and fails open
| Field | Value |
|---|---|
| Location | `backend/app/Domain/Identity/Admin/Services/SetupMode.php:22`, `Console/CloseSetupMode.php:53` |
| Status | Open |

`isClosed()` is `AuditLog::where('action','system.setup_closed')->exists()`. SECURITY-PLAN 4.5 requires a flag that only the command can set, that no API route can clear, and that needs an owner-role migration (itself audited) to reopen. Evidence: on this branch `audit_logs` has no append-only trigger. Probe: after `closeSetupMode()` the second-to-last Manager removal gave 409 `LAST_PRIVILEGED_ROLE`; after `AuditLog::where('action','system.setup_closed')->delete()` (1 row) the same request returned 202, i.e. setup mode reopened with no audit trace. T-046's trigger refuses UPDATE but allows DELETE of `audit_logs` rows older than a retention horizon (`'delete' => 'created_at'`), so the retention job (T-086) will silently reopen setup mode after the horizon. The docblock admits this ("must never purge this row").

Impact: loss of the SOD-08 guard (a lone admin can then remove or deactivate the last Super Admin or Manager with only a warning). It fails open.

Fix: store the flag outside the audit table: a one-row table or `system_flags` row (`key`, `closed_at`, `closed_by`) that is insert-only (trigger refuses UPDATE and DELETE; reopening is an owner-role migration), written by the command in the same transaction as the audit row; or at minimum exempt `action='system.setup_closed'` from the audit retention delete trigger and from any prune job. Fail closed: if the flag cannot be read treat setup as closed. Add `SetupModeTest::deleting_audit_rows_cannot_reopen` on PostgreSQL.

### SEC-T053-03 (Medium): a lone Super Admin can add non-privileged roles to a holder of `super_admin` or `manager`
| Field | Value |
|---|---|
| Location | `backend/app/Domain/Identity/Admin/Services/RoleChangeService.php:63` |
| Status | Open |

SECURITY-PLAN 4.5 line 169: the change is pending "for targets that **hold**, or would receive, `super_admin` or `manager`". The code sets `$privileged` only when the added or removed role is privileged. Probe: Super Admin A adds `dist_admin` to a Manager and `supervisor` to another Super Admin, both `200 applied`, no confirmation. That gives a Super Admin operational permissions (the SOD-10 intent: Super Admin holds none) and gives a Manager the enter-request role, and it is the cheapest way for two colluding accounts to build a both-sides SoD actor. SECURITY-PLAN line 174 ("other role changes apply immediately") and API-SPEC 5.9 ("changes that touch `super_admin` or `manager`") read the other way, which is why this is a spec conflict. Per the F5 rule SECURITY-PLAN wins on authorisation.

Impact: Medium (collusion path bypassing four-eyes for effective privilege; notification and audit still fire, so it is detectable).

Fix: set `requires_confirmation` when the target currently holds an active `super_admin` or `manager` (any add or remove), and add a test; or, if the product owner prefers the narrow reading, amend SECURITY-PLAN 4.5 and add an explicit refusal of `super_admin` plus operational role combinations. Needs a PO ruling; do not leave both texts.

### SEC-T053-04 (Medium): `mustChangePassword` is promised but not enforced
| Field | Value |
|---|---|
| Location | `RoleChangeService.php:312` (comment), `UserAdminService.php:119` |
| Status | Open |

SECURITY-PLAN 4.5 and API-SPEC 5.9: tokens revoked and a password change forced at next login after a credential change. No column or flag exists (`grep mustChangePassword` finds only the comment). Probe: Super Admin sets a Manager's password through the pending flow, another Manager confirms, the Super Admin logs in as that Manager with the password they chose: `200` with a token and `roles: ["manager"]`, no change-required indication. This is exactly the T-62 bypass the four-eyes is meant to contain: the requester ends up knowing a Manager's live password. The same holds for immediate resets of ordinary users.

Fix: add `users.must_change_password` (migration), set it on every admin-applied password change, have login return it and have a middleware refuse everything but the self-service password route, while it is set. Until T-052 lands, record it as an accepted gap with an owner and date in the approval log. Pairs naturally with SEC-T053-01 option (a).

### SEC-T053-05 (Medium): lock order differs between `update` and `decide` (deadlock, no bypass)
| Field | Value |
|---|---|
| Location | `UserAdminService.php:86` then `RoleChangeService.php:95-96` versus `RoleChangeService.php:191-213` |
| Status | Open |

`PATCH /admin/users/{id}` locks the target user first, then calls `requestPrivilegedUserChange`, which locks the privileged role rows, then the target. `decide` locks the role rows, then the change, then the target. A concurrent PATCH on a user and a confirm of a change targeting the same user can deadlock; PostgreSQL aborts one with 40P01 and it surfaces as a 500. Rolled back, so no integrity or authorisation effect.

Fix: in `UserAdminService::update` take `lockPrivilegedRoles()` before locking the target (expose a method on `RoleChangeService`), so the order is always roles, change, target. Add a PG test.

### SEC-T053-06 (Low): reactivating a deactivated Manager or Super Admin is immediate
| Field | Value |
|---|---|
| Location | `backend/app/Domain/Identity/Admin/Services/UserAdminService.php:115-118` |
| Status | Open |

Probe: `PATCH {is_active:true}` on a deactivated Manager returned 200 and the account is live, one Super Admin alone, with its old credentials. The plan lists deactivation, not reactivation, but reactivation restores a privileged identity. Fix: treat reactivation of a holder of either privileged role as a four-eyes change, or document it as accepted (notification and audit exist).

### SEC-T053-07 (Low): case-variant duplicate e-mail accepted
| Field | Value |
|---|---|
| Location | `UserAdminController.php:67`, `RoleChangeService.php:271` |
| Status | Open |

`unique:users,email` is case-sensitive and there is no `lower(email)` unique index. Probe: existing `MixedCase@Example.test`, then create `mixedcase@example.test` returns 201. Login is an exact match, so this is account confusion (and sock-puppets that look the same in the oversight notifications), not takeover. Fix: unique index on `lower(email)` (migration, after a duplicate check) and case-insensitive checks in both places.

### SEC-T053-08 (Low): an unseeded role row would give a 500
| Field | Value |
|---|---|
| Location | `RoleChangeService.php:286-291` |
| Status | Open |

`$roles[$code]` is read without existence check; if a role in `Role::ACTIVE` is missing or `retired_at` is set in the table, validation passes and `applyChange` fails with an undefined index (and a retired-flagged row would be attachable). Fix: build the role set from `Role::whereIn(...)->whereNull('retired_at')` and refuse with 422 if any is absent.

### SEC-T053-09 (Low): `RoleChangeController::respond` unused parameter, `Gate::policy(User::class)` is global
| Field | Value |
|---|---|
| Location | `RoleChangeController.php:61`, `AppServiceProvider.php` |
| Status | Open |

`UserAdminPolicy` is registered for `User::class` for the whole app, so any future `Gate::authorize(..., $user)` for another feature resolves to it. Fix: name the abilities distinctly (they are `viewAny/view/create/update/changeRoles` today) or document the ownership; remove the dead parameter.

### SEC-T053-10 (Info): setup-mode sign-off is a typed e-mail
`CloseSetupMode` verifies that the named people are an active Manager and Super Admin but not that they agreed (SECURITY-PLAN: sign-off by Manager and Super Admin). One user holding both roles satisfies both options. Acceptable for a one-time devops command if the runbook records the real sign-off; consider requiring two distinct users.

### SEC-T053-11 (Info): error envelope
`AdminProblem` renders `{message, error:{code,message,details}}` with stable codes. Gate denials (`AuthorizationException`) still use Laravel's default body without `error.code` (the `abilities:web` 403 does carry `FORBIDDEN`). T-058 will unify this; not required here.

### SEC-T053-12 (Info): 2FA reset and `admin:users-view` data
SECURITY-PLAN 4.5 lists "2FA reset" among four-eyes credential changes; no 2FA exists in this codebase yet, so nothing to protect. When it lands it must go through `requestPrivilegedUserChange`. `UserAdminResource` returns `phone`, which the Manager can now read through `admin:users-view`; confirm that fits the PII inventory (it is a user, not crew, phone).

## 5. Checklist results

| Check | Result |
|---|---|
| Authz on every admin route | Pass. All 10 routes under `auth:sanctum` and `abilities:web`; reads `admin:users-view` (SA, Manager); writes `admin:users` / `admin:roles` (SA only); confirm and reject `admin:role-confirm` (SA, Manager); cancel `admin:roles` and requester only. Inactive actors refused. Probe: Supervisor, a demoted Manager and an inactive Manager get 403 on confirm, reject and cancel; wildcard and `field` tokens 403; `web` token 200 |
| APR-0011 exactness | Pass. Catalogue gives `admin:role-confirm` to SA and Manager only and `admin:users-view` to the same two; Manager lacks `admin:users`, `admin:roles`, cannot request or create or cancel; Manager as target or requester refused (`SOD_OWN_ROLE`, `CONFIRMATION_SAME_USER`), DB CHECKs back both; the requester must still hold `admin:roles` and be active at confirm (`ROLE_CHANGE_STALE`) |
| Self-approval and collusion | Pass for self (service plus DB CHECKs plus `requested_by <> target_user_id`). SA plus Manager collusion is the accepted APR-0011 risk; confirmer is audited (`role.confirmed.after.confirmedBy`, actor id), all oversight users are notified. See SEC-T053-03 for the bypass-by-extra-role gap |
| Race: double confirm | Pass (existing PG test with real child processes: `OK applied` plus `ROLE_CHANGE_STALE`) |
| Race: LAST_PRIVILEGED with concurrent removals | Pass (my PG probe, see section 3); the count is re-checked on confirm under the privileged-role row locks. Deadlock only in SEC-T053-05 |
| Setup mode bypass | No API route reads or writes the flag; command refuses below 2 and 2, is idempotent and locked. Closure is not durable: SEC-T053-02 |
| Token revocation | Pass on every applying path: immediate role change, confirmed role change, confirmed credential change, confirmed deactivation, immediate credential change and deactivation of ordinary users. Not revoked on reject, cancel, expire (nothing applied) |
| Retired role codes | Pass. `admin`, `requester`, `approver`, `warehouse`, `auditor`, mixed case: 422 `Rule::in(Role::ACTIVE)`; a trailing space is trimmed by the framework and means the real code |
| Audit entries | Pass. `role.change_requested`, `role.confirmed`, `role.applied`, `role.rejected`, `role.cancelled`, `role.expired`, `role.setup_warning`, `user.created/updated/deactivated/reactivated/credentials_changed`, `system.setup_closed`; credential audit carries field names only (probe: password text not in any audit row; payload column stores no plaintext) |
| Mass assignment | Pass. Probe with `requires_confirmation:false`, `status`, `requested_by`, `decided_by`, `payload`, `expires_at`, `target_user_id` in the body: stored row has server values (pending, true, actor, target, +24 h). User create ignores `roles`, `is_admin`, `id` |
| Error envelope | See SEC-T053-11 |

## 6. Required before merge

1. SEC-T053-01 (schema conflict and T-046 trigger) and SEC-T053-02 (setup flag durability).
2. A product-owner ruling on SEC-T053-03; implement the chosen reading and align SECURITY-PLAN 4.5 with API-SPEC 5.9.
3. SEC-T053-04 fixed or recorded as an accepted gap with owner and date; SEC-T053-05 fix is small and recommended.
4. After rebasing on T-046, rerun `ci/pg.sh` and include the PG probe above (concurrent removals) as a permanent test.

Independence statement: I did not build T-053. I changed no source code; probe tests were created in the worktree and removed before the commit; only this report is committed.

## Re-verification 2026-12-14

Scope: fix commits e1a5e33 (APR-0012 and documents), 7291182 (code, migrations 023-026, tests), 267f296 (graphify), independently re-verified by the security engineer (not the builder). Method: code read of every changed file, throw-away probe tests (route enumeration, token types, leak scan, bypass matrix, change-password surface, setup flag), migration up/down on SQLite, full suites. The probe file was removed; the worktree is clean apart from this report.

**Verdict: APPROVE.** All twelve original findings are closed (SEC-T053-10, -11, -12 were informational and are unchanged). Four new Low or Info observations are listed below; none blocks the merge of T-053. Merge requirements for T-046 are listed at the end.

### Test evidence
- `php -d memory_limit=2G vendor/bin/phpunit` (SQLite): 928 tests, 820 passed, 108 skipped (the PG group), 2 incomplete, 8380 assertions, 0 failures.
- `PG_TEST_DATABASE=dms_t053_pgtest bash ci/pg.sh` (PostgreSQL 17): pgsql group 108 of 108 passed, 0 skipped (CI_REQUIRE_PG=1, negative control failed as required); full suite on PG 928 tests, 920 passed, 8 skipped by design, 2 incomplete, 9128 assertions, 0 failures. Migrations 023-026 apply on PG.
- Concurrency tests are real: `RoleAdminPgTest` spawns two child PHP processes that queue behind a held `FOR UPDATE` on the privileged role rows (separate `pgsql_owner` connection), and asserts exactly one `OK applied` and one `LAST_PRIVILEGED_ROLE`; the lock-order test holds the role rows, starts `update_child.php`, then takes `FOR UPDATE NOWAIT` on the user row and requires it to succeed (the old order fails there).

### Per finding
| ID | Result | Evidence |
|---|---|---|
| SEC-T053-01 | Closed | Payload is `{"action":"credential_change"}` or `{"action":"reactivate"}`, written once; the only writers of `role_change_requests` after insert touch `status`, `decided_by`, `decided_at` (T-046 compatible). New e-mail and hash live in `pending_credentials` (CHECKs, PK = FK). Leak probe: after request, list, show, user list, confirm: plaintext and the bcrypt hash appear in no response body, no `audit_logs` row, no `notifications` row and not in `storage/logs/laravel.log`. `PendingCredential` hides `password_hash`, is `guarded ['*']`, and every API eager load selects `role_change_request_id,new_email,sets_password` only. The row is deleted by `clearCredentials` on confirm (`applyChange`), reject, cancel, `markExpired` (job, on-demand in request paths, decide-after-expiry, cancel-after-expiry); tested for reject, cancel and the job, read for the other two. |
| SEC-T053-02 | Closed | Probe: close setup mode, delete the `system.setup_closed` audit rows: `isClosed()` still true. Drop the table: true (fail closed). Table is one row (`id = 1` CHECK plus PK), written in the same transaction as the audit row under the role-row locks; no API route touches it. Residual until T-046: nothing but code convention stops a DELETE of the flag row on this branch (the CI role has full DML, probe: delete then `isClosed()` is false). That is the documented T-046 dependency. |
| SEC-T053-03 | Closed | Bypass matrix on a lone Super Admin requester: add `dist_admin` to a Manager 202; add `supervisor` to a Super Admin 202; add `super_admin` to a supervisor 202; add `manager` plus remove `supervisor` 202; remove `supervisor` from a Super Admin 202; add `driver` to a supervisor 200 applied; removing a role the target does not hold: 422 (no change). `$privileged` is computed from `add + remove + held`. SECURITY-PLAN, API-SPEC, DATABASE-SCHEMA, APR-0012 and the service docblock agree. |
| SEC-T053-04 | Closed | `users.must_change_password` (025), set on admin create, admin password change on an ordinary user and confirmed credential change; not set by name or phone changes. Route enumeration over the whole router: every `auth:sanctum` route carries `EnforcePasswordChange` except `logout`, `me`, `change-password`. With the flag set, web and field tokens get 403 `PASSWORD_CHANGE_REQUIRED` on `/requests`, `/admin/users`, `/locations`, `/plans`; `me` and `logout` 200; `change-password` 422 for web, 403 `FORBIDDEN` (ability) for field. The flag is read from the database per request. Tokens: admin change revokes all; the user's own change keeps the current token and deletes the others (probe: other token 401 after). Login with the old password fails, the new one works. Throttle `10,1` per user: requests 4 to 12 of a 12-request burst were 429 (shared with other calls in the probe). |
| SEC-T053-05 | Closed | `UserAdminService::update` takes `lockPrivilegedRoles()` before locking the user; real PG child-process test (above). |
| SEC-T053-06 | Closed | Reactivating a holder of `super_admin` or `manager`: 202 pending, applies only on confirm; ordinary user immediate. Reactivation combined with password: 422 `ONE_SENSITIVE_CHANGE`; with a name: name applied, activation stays pending. Deactivation plus password: 422. Email plus password: one `credentials` change. Case-only e-mail change is a no-op (not a bypass). `isReactivation()` reads the immutable payload. |
| SEC-T053-07 | Closed | Migration 024 (`UNIQUE (lower(email))`, refuses to run on existing case duplicates, drop in `down()`), case-insensitive validation in create and update, case-insensitive re-check on confirm; PG test `test_database_refuses_case_variant_email` passes. |
| SEC-T053-08 | Closed | `assertRolesAvailable` gives 422 `ROLE_UNAVAILABLE`; `applyChange` re-reads non-retired rows and answers stale instead of an undefined index. |
| SEC-T053-09 | Closed | Dead parameter removed; policy ownership documented in `UserAdminPolicy` and `AppServiceProvider`. |

### Migrations 023-026
Up and down on SQLite: rollback of 026, 025, 024, 023 then migrate again succeeds. Guard: with a closure row present, rollback stops at 023 with "Migration 023 down refused" (026 refuses while undecided credentials exist, same pattern). 024 refuses on duplicates. 025 is a boolean default false (existing users unaffected). All four apply on PostgreSQL through `ci/pg.sh`; PG `down()` paths use plain `DROP INDEX IF EXISTS`, `dropColumn`, `dropIfExists` and were not executed on PG. One caution: `migrate:rollback --step=4` rolls 026-024 back before 023 refuses, so a partial rollback is possible; harmless but worth a runbook line.

### Documents
APR-0012 (status Approved, decided by the product owner 2026-12-14) matches the code on all four rulings, and SECURITY-PLAN 4.5, API-SPEC 5.9, DATABASE-SCHEMA 10.2, 10.2a, 10.4 and the migration lists say the same thing. No conflicting text found. API-SPEC mentions `POST /auth/change-password` only inside the users row; a dedicated auth row would help T-052.

### New findings
| ID | Sev | Where | Finding and fix |
|---|---|---|---|
| SEC-T053-13 | Low | `backend/app/Domain/Identity/Http/Controllers/AuthController.php:63` | The self-service rule refuses any password containing the e-mail local part with no minimum length, unlike `UserAdminController::notContainingEmail` (local part of 4 or more characters). With a local part like `ab`, a password containing `ab` fails (probe: 422). The forced change then needs an odd password. Fix: share one rule class and apply the `>= 4` guard in both. |
| SEC-T053-14 | Low | `AuthController::changePassword`, `RoleChangeService::applyChange` | Residual of the accepted design (the requester types the password): after a confirmed change the requester knows the live password and can log in first and complete the forced change themselves, which locks the real Manager or Super Admin out. The four-eyes confirmer and the audit (`user.password_changed`, self) are the controls; there is no alert. Fix (small): when `change-password` completes for a user who holds `super_admin` or `manager`, call `notifyOversight` and audit `forcedChange: true`; longer term, issue a single-use reset link instead (T-052). Accept the residual or ticket it. |
| SEC-T053-15 | Info | `backend/routes/api.php:24`, middleware order (`SubstituteBindings` before `EnforcePasswordChange`) | A flagged user gets 404 for an unknown UUID and 403 for an existing one on bound routes (probe 403 vs 404). UUIDs are not guessable and no data is returned. Fix if wanted: place the middleware ahead of bindings via the middleware priority list. |
| SEC-T053-16 | Info | `Console/CloseSetupMode.php:26`, `SetupMode.php:28` | Fail-closed on any read error also makes the command print "already closed, nothing changed" with exit 0 when the flag table is missing (migration 023 not applied). Safe for the guard, misleading for the operator. Fix: the command should read the table directly and fail loudly. |

Also noted, not findings: `change-password` has a 10 per minute per-user throttle but no lockout (T-052); the `hashed` cast keeps an already-hashed value only while the bcrypt cost is unchanged between request and confirm (a cost change inside the 24 h window would double-hash and lock the target out; the user then needs another reset).

### T-046 merge requirements (not required for T-053)
1. Append-only trigger for `setup_mode_closures` (refuse UPDATE, DELETE, TRUNCATE) and revoke UPDATE and DELETE from `dms_app`; add the PG test that a DELETE by the app role fails (today it succeeds, see SEC-T053-02).
2. `pending_credentials`: grants `dms_app` SELECT, INSERT, DELETE (no UPDATE); no access for `dms_readonly`; keep it out of report views.
3. Confirm 021's `role_change_requests` guard list (`once` decided_by, decided_at; `forward` status; `free` updated_at) still passes the whole T-053 flow, including the cancel and expiry paths, then rerun `ci/pg.sh`.
4. Migration numbers 023-026 sort after 021 and 022; keep the order when rebasing.
5. `users` trigger or grants, if any, must allow `must_change_password` and `is_active` updates by the application.

## Low findings verification 2026-12-14

Scope: builder commits 7fbbed3 (code and tests), 7c2ed43 (docs), 648b017 (graphify), QA approval 0165b05; head 0165b05. Independent re-check by the security engineer (code read of every changed app file, test review, full suites). No source changed; worktree clean.

**Verdict: APPROVE. SEC-T053-13, -14 and -16 are closed; no new findings above Info.** SEC-T053-15 stays accepted (Info).

### Evidence
- `vendor/bin/pint --test` (whole backend): passed.
- SQLite suite `php -d memory_limit=2G vendor/bin/phpunit`: 961 tests, 851 passed, 110 skipped (PG group), 2 incomplete, 8655 assertions, 0 failures.
- `PG_TEST_DATABASE=dms_t053_pgtest bash ci/pg.sh`: negative control failed as required; pgsql group 110 of 110 passed, 0 skipped; full suite on PostgreSQL 961 tests, 953 passed, 8 skipped by design, 2 incomplete, 9418 assertions, 0 failed. Run in the foreground, one after the other; no process of mine remains.

### Per finding
| ID | Result | Evidence |
|---|---|---|
| SEC-T053-13 | Closed | One rule `Auth/PasswordNotContainingEmail` (`ValidationRule`): refuses the full address always, the local part only when it has at least 4 characters; case-insensitive; empty address or non-string value is a no-op (other rules still reject). Used by admin create, admin update (address from input or the user) and self-service `change-password`. Tests: `ChangePasswordTest::test_password_may_not_contain_the_email_address_or_a_long_local_part` and `test_short_local_part_is_not_a_forbidden_substring_but_the_full_address_still_is`. |
| SEC-T053-14 | Closed (residual accepted) | When a user completes a forced change and holds `super_admin` or `manager` (`isPrivileged`, read from the database), the audit row carries `forcedChange: true` and `notifyOversight('user.forced_password_change_completed')` fires; ordinary users and non-forced changes stay quiet. The flag is read before it is cleared. Tests `test_forced_change_by_a_privileged_user_is_flagged_in_the_audit_and_notified` and `test_privileged_change_that_was_not_forced_...`. The notice detects the takeover; it does not prevent it. The single-use reset link remains the T-052 follow-up. |
| SEC-T053-16 | Closed | `SetupMode::readFlag()` lets a read error through; the guard `isClosed()` still fails closed; `dms:close-setup-mode` reads the flag directly and exits FAILURE with "Is migration 023 applied?" instead of "already closed" with exit 0. Test `test_close_fails_loudly_when_migration_023_is_not_applied`. |

### New surface
- **QA-11, distinct sign-offs:** the command refuses (exit FAILURE) when the Manager and Super Admin sign-off resolve to the same user. It runs before any write. Strengthens SOD-08, no bypass found (both signers are still resolved as active holders of the matching role).
- **QA-12, reactivation notice:** the immediate reactivation of an ordinary user now notifies oversight (`user.reactivated`, added to the notification doc). Payload is ids and names only, no credentials.
- **TransientToken fix in `AuthController::changePassword`:** `$currentId` is set only when the current token is a stored `PersonalAccessToken`. Every real request authenticates with a bearer `PersonalAccessToken` (`auth:sanctum` plus `abilities:web`), so production behaviour is unchanged: keep the current token, delete the rest. A transient or session token has no id, so all stored tokens are deleted: fails safe, not open. Not reachable by an attacker as a downgrade.
- **Test scripts:** `tests/Support/confirm_child.php` (now confirm, reject or cancel) and `update_child.php` live under `tests/`, are loaded only by `autoload-dev`, are not referenced from `app`, `routes`, `config`, `bootstrap` or `ci` except as test fixtures, are CLI scripts with no web route, and no `tests/` path is served. They must not be shipped: the production image should be built with `composer install --no-dev` and exclude `tests/` (T-046 or the deploy task should assert it).
- Pre-existing `php.exe` and `postgres.exe` entries seen in the process list belong to the PG service and other sessions, not to this run.

### T-046 merge checklist
The authoritative T-046 and T-053 merge checklist is now `deploy/db/README.md` on `feat/T-046-db-hardening`. QA found the checklist in my earlier "T-046 merge requirements" list and in T-046-SECURITY-REVIEW.md partly wrong (for example `pending_credentials` is SELECT, INSERT, DELETE for `dms_app`, with the row identified by the request id); follow the README, not those lists.
