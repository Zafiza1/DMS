# T-049 Security Review: RBAC catalogue rewrite

Reviewer: security-engineer (independent; did not build). Date: 2026-12-11. Branch `feat/T-049-rbac-catalogue`, commits `33c9b17`, `44fed0c`.
Scope: `git diff origin/main...HEAD -- backend docs`. Spec: SPRINT-BACKLOG-S3 T-049 row and block (with the T-051 and T-045 review notes), SECURITY-PLAN §5.1, §5.2, §5.2a, §5.3 (SOD-03/04/05/09/10/15), `T-045-SECURITY-REVIEW.md` (F7, F11), `T-051-SECURITY-REVIEW.md`.

## Verdict: APPROVE WITH CHANGES

The matrix in `PermissionCatalogue` equals SECURITY-PLAN §5.1 in 312 of 318 cells; the six differing cells are exactly builder deviations 1, 2 and 3, and all five fail closed. Super Admin holds no §5.2a operational permission. Retired roles with `retired_at` set contribute nothing through `hasRole`, `hasAnyRole` or `hasPermission`, and the Policies, FormRequest and list query no longer name a retired role. The SoD rules that existed before T-049 (plan approve, plan change decide, request validate, loading of the manager role in `PlanChangeService`) are still enforced per record and per user id, so a multi-role union does not widen them.

Four changes are required before merge (F1 to F4). F1 is the important one: the permission model is correct, but one existing route lets the Super Admin do what SOD-09 and SOD-10 forbid. F5 to F9 go to later tasks.

Evidence run:
- Independent cell-by-cell comparison: my own parser (Python) read the 53 table rows of SP §5.1 (lines 193 to 248 of the plan, `| \`code\` |` rows, six role columns) and the 53 `Role::` lists of `PermissionCatalogue.php`. It did not use the builder's `grants()` function. Code sets are identical. Role cells differ in 6 places: `request:cancel`/DA ("own draft only"), `location:manage`/DA ("add via request form only"), `readiness:view`/DR and HP ("template only"), `admin:users`/MG and `admin:roles`/MG ("v ‡"). Role counts from the catalogue: SA 27, MG 30, SV 30, DA 15, DR 5, HP 3, as the builder reports.
- §5.2a: SA permission set intersected with the operational list (20 named codes plus every `field:*` and `trip:field-read`): empty. Every one of the 53 codes sits in exactly one of the two lists, none in both, none missing. `dist_admin` holds no `admin:*`.
- `php -d memory_limit=2G artisan test --filter="Rbac|PrivilegedRoles|AccessTokenIdle"`: 68 passed, 1039 assertions, 2 incomplete (the two `MultiRoleSodTest` placeholders, which are intentional).
- Read every authorization path: `grep` for `hasRole|hasAnyRole|roles()|Gate::|can(|authorize(|middleware|abilities|tokenCan` over `app routes bootstrap config`; read `routes/api.php`, all five Policies, `VehicleController`, `DistributionRequestController`, `PlanChangeService`, `AuthController`, `TokenValidity`, `RbacSeeder`, `DmsSeeder`, migration FKs.

## Builder deviations: decisions

1. **No Manager `admin:users` / `admin:roles` (‡ rows): ACCEPTED.** The code also writes (`POST /admin/users`), §5.2 says Manager lacks `admin:*` write, and the ‡ rows are open to product-owner veto. Fails closed. T-053 splits read from write (new read codes) and then restores the Manager read. The test parser hard-codes this reading, so record it in the SP text (see F9).
2. **No `readiness:view` for driver or helper ("template only"): ACCEPTED, doc follow-up.** Granting the code would hand drivers readiness status and warnings, which the cell denies. The template read needs its own code (F9).
3. **No `request:cancel` / `location:manage` for DA: ACCEPTED.** The cell names `request:enter` as the carrier ("own draft", "via request form"). `DistributionRequestPolicy::cancel` does allow an entering user to cancel their own request through `request:enter`, which matches.
4. **Qualified cells (v, SoD, own) grant the code, per-record rule in code: ACCEPTED, verified.** `plan:approve` (SoD) keeps creator and submitter exclusion (`DistributionPlanPolicy::approve`), `plan_change:approve` keeps requester exclusion and the `fresh()` re-read in `PlanChangeService::assertIndependentDecider`, `plan_change:cancel` (own) now also requires the code and the requester, `request:validate` keeps `id !== requester_user_id`. "v" cells (DA plans, MG and DA fleet, SA request warnings) are read-only because the only write gates use other codes.
5. **`DistributionRequestPolicy::decide` and cancel-by-enterer kept as transitional rules: ACCEPTED, see F8.** No retired authority is recreated. `decide` is now gated by `request:validate`, not the retired admin and approver roles.
6. **`view` also allows the requester: NOT ACCEPTED, see F3.**
7. **Department scoping removed, every `request:view` holder sees every request: ACCEPTED, SP-backed.** SP §5.1 line for `request:view`: "no department scoping any more". The four holders (SA, MG, SV, DA) are the whole office; the roles that had department scoping (`requester`, `approver`) are retired and `RequestListQuery::scope` still limits a non-holder to own rows (the route is gated by `viewAny` first, so a non-holder gets 403 anyway). This is not an information-disclosure regression against the plan. Residual exposure is F3 (requester fallback after the role is gone) and, by design, `dist_admin` across all departments. Product owner may want to confirm that last point; no change required.
8. **Demo emails changed: ACCEPTED, but see F4 for the account's password and scope.**
9. **Test role mapping: ACCEPTED.** planner and fleet_coordinator to supervisor, admin to super_admin, as T-049 says.
10. **SA maintains fleet and reads plans; DA reads plans, fleet and cargo rules: SP-BACKED, but it opens F1.** §5.1 gives SA `fleet:manage`, `fleet:pii-view`, `location:manage`, `trip:events`, `trip:evidence-view`, and §5.2a lists all five as non-operational. They are correct in the catalogue and are not findings. The problem is not the catalogue but an existing route that `fleet:manage` reaches (F1).

## Requirement-by-requirement check

| Rule | Plan | Where | Result |
|---|---|---|---|
| Seeder permission set equals §5.1 | T-049 | `PermissionCatalogue.php:22-76`, `RbacSeeder` | Match (6 declared cells) |
| SA holds no operational permission | SOD-10, §5.2a | catalogue | Match |
| `dist_admin` no `admin:*` | SOD-10 | catalogue | Match |
| Retired roles hold nothing | SOD-10, §5 intro | `User.php:45-65`, seeder | Match for `retired_at` set; gap F2 |
| No Policy or seeder names a retired role | T-049 | grep of `app/` and `database/seeders` | Match |
| Privileged roles config exists in `roles` | T-051 note | `config/sanctum.php`, `PrivilegedRolesConfigTest` | Match |
| `roles.channel`, `retired_at` seeded | T-045 F7, F11 | `RbacSeeder.php:712-728` | Match |
| SA cannot create or clear `downtime` | SOD-09 | `VehicleController::changeStatus` | **Gap F1** |
| Unknown or retired roles contribute no permissions | §5 intro | `User::hasPermission` | Partial, F2 |
| SoD per user and per record | SOD-15 | Policies compare `$user->id`, not roles | Match |

## Findings

### F1 (High, REQUIRED before merge): Super Admin can create and clear a `downtime` block through `POST /vehicles/{id}/status`
`VehicleController::changeStatus` (line 86) authorizes only `update`, which `FleetPolicy::update` maps to `fleet:manage`. `SETTABLE_STATUSES` (line 27) includes `VehicleStatus::Downtime`. T-049 gives Super Admin `fleet:manage` (correct per §5.1), so a Super Admin can now set `downtime` on any vehicle, and can clear one by setting the vehicle back to `available`. SP §5.1 (`fleet:downtime-create`, `fleet:clear-downtime`) and SOD-09 say Super Admin, Manager and Admin get 403 and only a Supervisor creates or clears downtime; §5.1a repeats it ("`downtime` is SV only; other statuses SV and SA"). Before T-049 the same route was reachable by `admin` and `fleet_coordinator`, but SOD-09 did not apply then; after T-049 the SA role exists, SOD-10 is the headline assertion of this task, and the operational effect (a vehicle blocked or released for dispatch, with no note and no Manager notification) is reachable by the one role the plan says must be unable to act operationally.
Fix: add `FleetPolicy::createDowntime` (`fleet:downtime-create`) and `FleetPolicy::clearDowntime` (`fleet:clear-downtime`). In `changeStatus`: if the requested status is `downtime`, authorize `createDowntime`; if the vehicle's current status is `downtime` and the new one is not, authorize `clearDowntime` (note of at least 10 characters is T-064). Keep `update` for the other statuses. The Policies are in T-049's scope; the controller guard is two lines. If the team prefers to leave the full SOD-09 flow (note, notification, `vehicle_blocks`) to T-064, the permission gate itself must still land here.
Tests: SA, MG and DA get 403 setting `downtime`; SA gets 403 moving a `downtime` vehicle to `available`; SV succeeds; SA still sets `maintenance` and `retired`.

### F2 (Medium, REQUIRED before merge): "retired" is decided only by `retired_at`; there is no allow-list of active roles
`User::hasRole`, `hasAnyRole` and `hasPermission` (`User.php:45-65`) reject a role only when `retired_at` is set. `hasPermission` otherwise trusts any `role_permission` row. SP §5 says "Unknown or retired roles contribute no permissions". Two ways a grant leaks:
(a) Deployment window. A database that still has the Sprint 1 and 2 role rows (`admin`, `fleet_coordinator`, `planner`, `warehouse`, with `retired_at` NULL and the old grants, among them `fleet:manage`, `plan:view`, `fleet:view`, `kpi:view`, `admin:users`, `audit:view`, `cargo_rules:view`, whose codes are reused by the new catalogue) runs the new Policies before `RbacSeeder` has run. The old `fleet_coordinator` and `admin` users then hold new-catalogue permissions through a role the plan calls retired. `retired_roles_have_no_permissions` and the "leftover grant" test only cover rows the seeder has already stamped.
(b) Any role row whose code is not one of the six (a stray or hand-made role) keeps whatever grants it has, because `RbacSeeder` only syncs the six active and the seven retired codes.
Fix: make the allow-list the rule. In the three methods require `in_array($role->code, Role::ACTIVE, true) && ! $role->isRetired()`. In the seeder, after the two loops, `sync([])` every role whose code is in neither list. Optionally also reject `channel = 'none'`.
Tests: a role `admin` with `retired_at` NULL and a granted `plan:build` gives `hasPermission` false and `hasRole('admin')` false; a role `tester` with grants gives false; reseeding empties the grants of `tester`.

### F3 (Medium, REQUIRED before merge): `DistributionRequestPolicy::view` lets any active user read their own request without any permission
`DistributionRequestPolicy.php:17-20` returns true for `request:view` or for `$user->id === $request->requester_user_id`. The SP row for `request:view` has no "own" semantics: only SA, MG, SV and DA read requests. A user whose roles were retired or removed (the 020 cutover removes retired roles but the seeder alone does not), or a driver or helper who once created a request, keeps read access to that request, and to its attachments (`DistributionRequestController.php:256`, `can('view', $dr)`). That contradicts "retired roles hold nothing" and the deviation text, and it means removing the `dist_admin` role from someone (SOD-06/07 outcomes) does not remove their read access. The old fallback existed because the retired `requester` role had no other way to see own rows; that role is gone.
Fix: `return $user->is_active && $user->hasPermission('request:view');`. `RequestListQuery::scope` then no longer needs the `where requester_user_id` branch (the list is gated by `viewAny` already). The transitional cancel and edit rules (`request:enter` plus own) stay.
Tests: a user with no role (and a user with a retired role) who is `requester_user_id` gets 403 on `show` and on the attachment download.

### F4 (Medium, REQUIRED before merge): `DatabaseSeeder` creates a Super Admin demo account with password `password` in every environment
`DatabaseSeeder` calls `DmsSeeder` unconditionally (only `FleetSeeder` is guarded by `! production`). `DmsSeeder` now creates `superadmin@dms.local` with `Hash::make('password')` and attaches `super_admin` through `roles()->sync()`, which bypasses the four-eyes grant (SOD-07), `granted_by` and the audit row. `admin@dms.local` had the same pattern before T-049, but it now is the new top role, and T-054 and T-053 assume super_admin grants are four-eyed. A `php artisan db:seed` run in production (CI runs it at `ci.yml:85`) creates known credentials for the highest role plus Manager.
Fix: create the demo users only when `! app()->environment('production')`; keep the role, permission and retired-role seeding (`RbacSeeder`) unguarded. Alternatively take the password from an env value and fail when it is absent in production.
Test: seeding under `APP_ENV=production` leaves no `@dms.local` user.

### F5 (Low, follow-up T-050): `/request-types` and `/auth/me` ignore the catalogue
`routes/api.php:20` serves the request-type list to any authenticated token; SP gives `settings:request-types-read` to SA and DA only. `AuthController::userPayload` (line 60) returns every role code including retired ones. Neither reaches data beyond what the front end needs, but the route matrix harness (T-050) must give both a row, and `/auth/me` should return active role codes and effective permission codes so the UI does not decide from stale or retired roles.
Fix: authorize `/request-types` with `hasPermission('settings:request-types-read')` (check the request form still works for DA), and filter roles to active in the payload.

### F6 (Medium, follow-up T-054 and the cutover runbook): seeding before the cutover blanks every old user and discards the old grants
`RbacSeeder` retires the seven roles, deletes all their `role_permission` rows and deletes the old permission rows (except snapshot-referenced ones). `user_role` is untouched, so after the seeder and before `dms:role-cutover` every user on an old role has no permission, and nobody holds `super_admin` (the role row exists, the grants come only from the cutover). The seeder also removes the grants that the cutover snapshot (`role_permission_snapshots`) and its rollback need if the snapshot is taken afterwards. This is correct fail-closed behaviour, but it makes the order a hard requirement: backup, then maintenance mode, then seeder and cutover in one window.
Fix (T-054): the cutover command runs `RbacSeeder` itself inside its transaction after the snapshot is written, and the runbook states that `db:seed` is never run separately on an existing database; test that the snapshot contains the old grants.

### F7 (Low, follow-up T-053): role state is memoised per `User` instance
`hasPermission` reads `$this->roles` and `permissions` once per instance, with no cross-request cache (no `Cache::` use, no Octane in `composer.json`), so a stale cache cannot grant revoked rights across requests; Sanctum resolves a fresh `User` per request and `TokenValidity` queries roles on every request. Inside one request, or in a queued job holding an old instance, a role change is not seen. The existing `PlanChangeService` already uses `$actor->fresh()`.
Record for T-053: the confirm step re-reads the actor with `fresh()` (or `unsetRelation('roles')`) under the row lock, and revokes the target's tokens. Performance is fine: two queries per instance, then in-memory `contains`.

### F8 (Low, transitional, T-056 and T-063): decide and validate by the same person; editor trail
`decide` (`request:validate`, Submitted to InReview) and `validate` (InReview onward) exclude only the requester. A Supervisor or Manager who is not the requester can now do both steps; before T-049 only `admin` could. SP removes department approval entirely in T-056, and SOD-02 (`submitted_by`, `completed_by`) needs the columns T-056 adds. Likewise `DistributionPlanPolicy::approve` checks `created_by` and `submitted_by` only; the `plan.%` editor prefix check (SOD-03, SOD-05) is T-063. Not new exposure, recorded so the two `MultiRoleSodTest` placeholders do not get lost: the two marked incomplete tests name the right tasks.

### F9 (Info, doc and T-065/T-053): decouple codes from their enforcement and fix the SP wording
- `fleet:pii-view` is granted but unused: `CrewMemberResource.php:17` reveals PII to anyone who `can('update')`, i.e. `fleet:manage`. SA and SV hold both, so no leak today; T-065 must switch to `fleet:pii-view`.
- The template read for driver and helper ("template only") has no code. Add a code (for example `readiness:template-read`) or amend the SP cell to name the permission that carries it; likewise state the Manager ‡ read split in the SP. The test parser `RbacCatalogueTest::grants()` and the catalogue share these four readings (six cells) by design, which is why my independent comparison matters: both agree with the SP everywhere except these six cells, each a fail-closed reading.
- `RbacSeeder` docblock says it "never clears an existing `retired_at`"; the active-role loop sets `retired_at = null` (correct, but the comment should say so).

## Seeder safety on an existing database (checked)
- One `DB::transaction` covers roles, retired roles, permissions, the matrix and the cleanup; a failure rolls back everything, so no half-seeded matrix. PostgreSQL MVCC means a concurrent request sees the old or the new matrix, never a mix.
- FK behaviour: `role_permission.permission_id` is `ON DELETE CASCADE`; `role_permission_snapshots.permission_id` is `RESTRICT`. The cleanup deletes the `role_permission` rows first, then deletes permission rows that no snapshot references (`whereNotIn` subquery over a NOT NULL column, so no NULL trap). A snapshot row inserted concurrently would make the delete fail and roll the whole seed back: safe. `roles` rows are never deleted. `user_role` is untouched (see F6 for what that means).
- Idempotent and does not reuse `admin`: verified by `test_seeder_is_idempotent_and_keeps_retired_at` and the seven-retired-roles test.

## `TokenValidity` privileged lookup (checked)
`TokenValidity.php:46-49` reads the user's current roles from the database on every request, filtered by `config('sanctum.privileged_roles')` and `whereNull('roles.retired_at')`. A retired `admin` is no longer privileged and `privileged_roles` now lists only `super_admin` and `manager`, with `PrivilegedRolesConfigTest` asserting both exist and are active. No finding. A user with no active role gets the web idle limit (60 minutes) but also holds no permission.

## Required before merge
F1, F2, F3, F4. Then re-run the Rbac, planning, fleet and request suites; F1 to F3 each need the negative test named above.
## Follow-ups
F5 (T-050), F6 (T-054), F7 (T-053), F8 (T-056, T-063), F9 (T-065, T-053, SP edit by system-architect).
