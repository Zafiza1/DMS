# T-049 QA review: RBAC catalogue rewrite

Reviewer: qa-engineer (independent of the builder). Branch `feat/T-049-rbac-catalogue`, commits 33c9b17 and 44fed0c. Review only; no source changed (every mutation below was reverted, `git status` clean apart from this file).

## Verdict: APPROVE WITH CHANGES

The catalogue, seeder and policies match SECURITY-PLAN §5.1/§5.2/§5.2a and the named acceptance tests exist and prove behaviour. `RbacCatalogueTest` really fails when the catalogue or the plan drifts, the n+1 test still detects n+1, and the seeder is idempotent on a database built by the old seeder. Three test-integrity defects must be fixed before merge (F1, F2, F3). All are small test-only edits. The rest are recommendations or records for later tasks.

## Evidence

- SQLite, full suite (`artisan test`, memory_limit 2G): 576 tests, 538 passed, 38 skipped (PG-only), 2 incomplete (the two `MultiRoleSodTest` placeholders), 4154 assertions, 0 failures. Matches the builder's claim.
- PostgreSQL 17, `PG_FULL_SUITE=0 bash ci/pg.sh` (`dms_t049qa_pgtest`): pgsql group 38/38, 0 skipped, negative control (CI_REQUIRE_PG=1 on SQLite fails) ok.
- PostgreSQL 17, `PG_FULL_SUITE=1` (APP_KEY exported): 576 tests, 576 passed, 2 incomplete, 4360 assertions. Matches the builder's claim. (A first run without APP_KEY gave 2 "No application encryption key" errors in `ExampleTest` and `FleetDetailSchemaTest`; that was my shell, not the code.)
- Old-DB scenario: scratch SQLite file, `migrate:fresh`, then the origin/main `DmsSeeder` (constants rewritten to strings, class renamed) gave 9 roles, 19 permissions, 7 demo users. Then `db:seed --class=DmsSeeder` twice with the new code: 13 roles (6 active with channel web/field, 7 retired with channel none and `retired_at` set), 53 permissions, 110 `role_permission` rows, all seven Sprint 1 and 2 permission codes (`request:create`, `plan:manage`, `warehouse:operate`, `trip:driver`, ...) gone, every retired role holds 0, active roles hold SA 27, MG 30, SV 30, DA 15, DR 5, HP 3. The second run changed nothing. No error from the FK `role_permission_snapshots`.
- Mutations (each reverted with `git checkout`, then `git status` clean):

| # | Mutation | Test run | Result |
|---|---|---|---|
| M1 | remove `Role::SUPERVISOR` from `trip:cancel` in `PermissionCatalogue.php` | `RbacCatalogueTest` | FAIL `seeder_equals_matrix` ("permissions of supervisor", `trip:cancel` missing) |
| M2 | add `Role::SUPER_ADMIN` to `plan:build` | same | FAIL `seeder_equals_matrix` and `super_admin_has_no_operational_permission` |
| M3 | add an unlisted permission `x:new` | same | FAIL `seeder_equals_matrix` and `every_permission_is_classified` |
| D1 | `SECURITY-PLAN.md`: driver cell of `request:view` set to Y | same | FAIL `seeder_equals_matrix` ("permissions of driver") |
| D2 | `SECURITY-PLAN.md` §5.2a: drop `erp:sync` from the operational bullet | same | FAIL `operational_list_matches_section_5_2a` |
| D3 | `SECURITY-PLAN.md`: DA cell of `request:cancel` from "own draft only" to Y | same | FAIL `seeder_equals_matrix` |
| D4 | `SECURITY-PLAN.md`: Manager cell of `admin:users` from "v ‡" to Y | same | **passes** (F5) |
| P1 | `Role::PLANNER` constant in `FleetPolicy` | `no_policy_references_retired_role` | FAIL |
| P2 | `'fleet_coordinator'` string in `FleetPolicy` | same | FAIL |
| P3 | `RetiredRoles::ADMIN` in `FleetPolicy` | same | FAIL |
| P4 | `Role::ADMIN` in `app/Models/User.php` (outside scanned dirs) | same | **passes** (F4) |
| P5 | `->where('code', 'admin')` in `PlanChangeService` | same | **passes** (F4) |
| P6 | `hasAnyRole(['planner'])` in `PlanChangeService` | same | FAIL |
| N1 | per-row `DB::table('shipments')->count()` inside `attachLinkedPlans` | `test_no_n_plus_one` | FAIL (22 vs 7), n+1 still detected |
| N2 | delete the new warm-up line `$count(0)` | same | FAIL (6 vs 8), so the warm-up is needed and not decorative |
| R1 | `hasPermission` stops rejecting retired roles | Rbac, PlanningAuthorization, PlanningRbacMatrix | FAIL `a_user_holding_a_retired_role_has_no_role_and_no_permission` |
| R2 | `hasRole` stops rejecting retired roles | same plus AccessTokenIdle, PrivilegedRoles | FAIL same test |
| R3 | remove `$role->permissions()->sync([])` for retired roles in `RbacSeeder` | `RbacCatalogueTest` | **passes** (F1) |
| R4 | remove `whereNull('roles.retired_at')` in `TokenValidity` | `PrivilegedRolesConfigTest` | FAIL `retired_role_is_not_treated_as_privileged` |

## Acceptance criteria coverage

| Acceptance line (T-049) | Test | Proves behaviour? |
|---|---|---|
| Seeder permission set equals SP §5.1 for every role | `seeder_equals_matrix` | Yes. The expected set is parsed from the plan (rows with the 6 role columns), asserted at exactly 53 rows, compared with the DB and with the class, for each role. M1, M2, M3, D1, D3 fail it. |
| Super Admin holds no operational permission | `super_admin_has_no_operational_permission`, `every_permission_is_classified`, `operational_list_matches_section_5_2a` | Yes (M2, M3, D2). |
| `dist_admin` has no `admin:*` | `dist_admin_has_no_admin_permission` | Yes, though it is implied by `seeder_equals_matrix`. |
| Retired roles hold nothing | `retired_roles_have_no_permissions` | **Weak** (F1): survives R3. `hasPermission` still ignores retired roles (R1, R2 fail). |
| No Policy or seeder references a retired role constant | `no_policy_references_retired_role` | Yes for the listed directories (P1-P3, P6); blind spots in F4. |
| `MultiRoleSodTest` skeleton, `dist_admin`+`supervisor` and `supervisor`+`manager` | `MultiRoleSodTest` | Yes: three real tests (union of permissions, SOD-01 on a request the user entered, SOD-03 built, submitted and others' plan) and two named placeholders. See F9. |
| Sprint 2 policies keep behaviour for mapped roles; tests rewritten, not deleted | 15 edited files | No test method deleted; four renamed. See the list below. |
| `privileged_roles` has no `admin`, every configured code exists and is active | `PrivilegedRolesConfigTest` (3 tests) | Yes (R4). |
| Seed `roles.channel` and `retired_at`, `admin` never reused, retired never privileged | `six_active_roles_with_channels`, `seven_retired_roles_are_marked_and_admin_is_never_reused`, `seeder_is_idempotent_and_keeps_retired_at`, `retired_role_is_not_treated_as_privileged` | Yes. "Refused by the role-change API" is not testable until T-053 (no route yet); record it there. |

All seven test names listed in the backlog row exist (with the `test_` prefix).

## Edited existing tests: old to new

The builder said 14 files. The diff has **15** edited test files (the list below). No `test_*` method was deleted. Four were renamed: `test_requester_sees_only_own_requests` and `test_requesters_still_see_only_their_own_requests` (department and owner scoping removed, SP §5.1), `test_user_with_planner_and_manager_roles_approves_only_plans_of_others` and `test_permission_catalog_keeps_manager_only_decisions_away_from_admin` (role name only). Two of the renames assert the removal of scoping, as claimed.

Justified by the matrix (no finding): fixture user swaps (`planner@` to `supervisor@`, `fleet@` to `supervisor@`, `sales@` to `distadmin@`, `admin@` to `superadmin@`), `Role::count` 9 to 13, `assertJsonPath('data.validatedBy', 'Planner')` to `'Supervisor'` (the demo user's name), `AccessTokenIdleTest` role list `['manager','super_admin','admin']` to `['manager','super_admin']` (admin is retired and no longer privileged, covered by `PrivilegedRolesConfigTest`), the six `userWithRole('requester')` to `'dist_admin'`, `PlanningAuthorizationTest`/`PlanningRbacMatrixTest` viewer/builder/reader/maintainer constants (these equal the §5.1 columns), `FleetPolicy` readers and maintainers.

Changed expectation or weaker assertion, with the verdict:

| File and test | Old | New | Verdict |
|---|---|---|---|
| `ConstraintEngineTest::test_cargo_rules_api_permissions_and_validation` | `sales@` GET `/cargo-rules` forbidden | `distadmin@` GET OK (four web roles read, SP §5.1a); `driver@` forbidden added | Justified. A negative case is kept. |
| `DistributionRequestTest::test_requester_sees_only_own_requests` | `assertCount(1)` | renamed, `assertCount(2)` | Justified (no owner scoping). |
| `DistributionRequestTest` setUp, `otherDeptApprover` | role `approver` (other department) must not approve | role `dist_admin` | Justified: department scoping is gone; the test now proves "no `request:validate`, no decide". |
| `DistributionValidationTest::test_only_distribution_roles_can_validate` | forbidden for requester and approver | requester (DA) and driver | Justified: the approver is now the Manager, who may validate. |
| `DistributionValidationTest::test_only_manager_can_emergency_approve` | forbidden for admin, planner, approver | admin, planner, requester | Justified. |
| `DistributionValidationTest` setUp | single-role fixtures | planner, manager and admin also get `dist_admin` (multi-role) | Acceptable (they must enter requests now); the SoD assertions still hold per record. |
| `FleetApiTest::test_crew_pii_is_visible_only_to_fleet_maintainers` | readers masked: planner, auditor, manager | Manager, dist_admin | Justified (auditor retired, planner and manager collapse). Note `$this->planner` is now the Manager (F7). |
| `PlanBuilderApiTest::test_access_by_role` | POST `/plans` forbidden for sales, fleet, admin, auditor | dist_admin, super_admin, driver, helper | Justified: fleet is now Supervisor and builds. Reads: allowed for supervisor, super_admin, dist_admin; forbidden driver. |
| `PlanChangeTest` (3 tests) | forbidden sets of admin, auditor, fleet, sales | super_admin, dist_admin, driver, supervisor | Justified, same reason. |
| `PlanGherkinGapsTest` | `$this->planner` and `$this->fleet` two users | both `supervisor@` | Acceptable (one user), but see F7. |
| `PlanLifecycleTest::test_only_a_manager_other_than_builder_and_submitter_approves` | forbidden: planner, admin, auditor, fleet (4 distinct users) | planner, superadmin, **superadmin**, supervisor (2 distinct users) | **Weakened: F3.** |
| `PlanLifecycleTest::test_validate_returns_the_engine_summary_for_builders_only` | forbidden: fleet, auditor, admin | super_admin, dist_admin, driver | Justified. |
| `PlanLifecycleTest::test_viewers_do_not_see_other_plans_trip_codes_in_violations` | warehouse viewer | dist_admin viewer | Justified (still a read-only plan viewer). |
| `PlanningAuthorizationTest`, `PlanningRbacMatrixTest` | 9 roles in `ROLES` | 6 active plus 7 retired, every matrix row tested for all 13 | Stronger. Retired roles are asserted denied everywhere. |
| `RequestQueueTest::test_requesters_still_see_only_their_own_requests` | `assertSame([$mine->code])` (sort=priority) | renamed, `assertEqualsCanonicalizing([$mine, $other])` | Justified, but the order under `sort=priority` is no longer asserted (F7, Low). |
| `RequestQueueQaTest::test_approver_scope_and_region_wildcards` | `where('name', Role::APPROVER)` | `where('name', Role::MANAGER)` | **Dead branch: F2.** |
| `RequestQueueQaTest::test_no_n_plus_one` | one request, no plan, base measured on the first call | extra plan and shipment on the first row, warm-up call before `$base` | Accepted (see "n+1 test" below). |
| `PlanChangeQaTest`, `PlanStateTransitionMatrixTest`, `RequestQueueTest` setUp, `PlanLifecycleTest` validator | planner or admin fixtures | supervisor or super_admin | Pure fixture swap. |

## Findings

### F1 (Medium, REQUIRED before merge): `retired_roles_have_no_permissions` does not prove the seeder empties a retired role

Evidence: `RbacCatalogueTest.php:230` attaches a Sprint 2 code (`warehouse:operate`) to the seven retired roles, then re-runs the seeder. That code is outside the catalogue, so the seeder's final sweep (`role_permission` rows of codes not in the catalogue are deleted, `RbacSeeder.php:67-71`) removes it even when the dedicated `$role->permissions()->sync([])` at line 50 is deleted. Mutation R3 (delete that line) passes all 12 tests. With the test pre-seeded by a catalogue permission (`Permission::where('code','plan:build')`), the same mutation fails at line 237, so the defect is in the test, not the seeder. A retired role holding a catalogue permission is exactly the dev-DB case (SR-65 "retired roles empty").

Fix: in `test_retired_roles_have_no_permissions`, attach `plan:build` (and one more, for example `fleet:manage`) instead of or in addition to the old code, run the seeder, and assert 0. Keep the old-code attach as a second case if wanted. Required before merge: yes (acceptance line "retired roles hold nothing").

### F2 (Medium, REQUIRED before merge): `test_approver_scope_and_region_wildcards` has a dead branch whose assertion now contradicts the spec

Evidence: `RequestQueueQaTest.php:128` looks up `User::whereHas('roles', fn ($q) => $q->where('name', Role::MANAGER))`. It filters on role `name`, not `code`. Seeded names are 'Distribution Manager' and so on, never `manager`, so the query returns null and `if ($approver)` skips the whole block. The old line (`where('name', Role::APPROVER)`) was dead the same way (name 'Dept Head (Approver)'), so this is a pre-existing vacuity, but the builder edited the symbol instead of the logic. If the branch ever ran, `assertCount(DistributionRequest::where('department_id', ...)->count(), $codes)` would fail, because department scoping no longer exists. A reader sees an apparently live department-scope test that the matrix forbids.

Fix: delete the approver block and keep the region wildcard part, or replace it with an assertion that a `request:view` holder sees all departments (a live test, using `User::where('email','manager@dms.local')`). Required before merge: yes (small, avoids a misleading test and a latent failure).

### F3 (Medium, REQUIRED before merge): `PlanLifecycleTest` approve-forbidden loop lost distinct cases and duplicates entries

Evidence: `PlanLifecycleTest.php:133` (was `[$this->planner, admin, auditor, fleet]`) is now `[$this->planner, superadmin, superadmin, supervisor]`. `$this->planner` is `supervisor@`, so the first and last entries are the same user and `superadmin` appears twice: two distinct principals instead of four. `dist_admin` and `driver` are no longer checked for approve on a submitted plan in this test. Other tests (`PlanningRbacMatrixTest`, `PlanningAuthorizationTest`) do cover approve for all 13 roles, so no behaviour is unguarded, but the edit removes cases the matrix does not justify and looks like a mechanical sed result.

Fix: use `[$this->planner, superadmin, distadmin, driver]` (supervisor, super_admin, dist_admin, driver). Required before merge: yes (one line).

### F4 (Low, recommended): `no_policy_references_retired_role` has blind spots

Evidence: it scans `app/Domain/*/Policies/*.php` (the `**` glob is not recursive), seeders, `Http/Requests` and `Http/Queries`, and, for the rest of `app/`, only `hasRole/hasAnyRole(` arguments written as quoted strings. Mutation P4 (`hasRole(Role::ADMIN)` in `User.php`) and P5 (`->where('code', 'admin')` in a service) both pass. P4 would be a fatal "undefined constant" the first time it runs, so it is self-detecting; P5 is a silent retired-role check. Real policies, seeder, requests and queries are covered (P1-P3, P6 fail as they should).

Fix: scan every `*.php` under `app/` and `database/seeders/` recursively and test word-boundary `\b(requester|approver|planner|fleet_coordinator|warehouse|admin|auditor)\b` inside quotes, excluding `RetiredRoles.php` and the seeder's own use of `RetiredRoles::CODES`. Required before merge: no.

### F5 (Low, recommended): deviation cells in the plan parser are hard-coded, so drift in them is invisible

Evidence: `RbacCatalogueTest::grants()` (lines 65-78) hard-codes four readings: "own draft only", "add via request form only", "template only", and Manager on `admin:users` and `admin:roles`. D4 (changing the Manager cell of `admin:users` in the plan from "v ‡" to Y) leaves the test green. The row count is also a hard-coded 53, which is a good guard against zero rows (a parse of 0 rows fails at `assertCount(53)`), but it means a deliberate plan edit adding a row needs a test edit; that is acceptable and intended.

Fix: for the four deviation cases assert the raw cell text equals the expected literal (for example `$this->assertSame('v ‡', $cell)` for MG on `admin:users`), so a plan change forces a decision. Required before merge: no.

### F6 (Low, decision to record): two readings of §5.1 deny a permission the plan table appears to grant

Evidence: (a) `readiness:view` is "template only" for driver and helper. The seeder grants it to neither (SP §5.2: "field permissions only"). T-067 and the field app need those roles to read the checklist template, and no other permission carries it. (b) Manager "v ‡" on `admin:users`/`admin:roles` (read) is not granted until T-053 splits read from write. Both are recorded in the test docblock, which is good.

Fix: add both to the T-067 and T-053 rows (or to a recorded decision) so the T-050 matrix expects 403 now and the change is deliberate later. Required before merge: no.

### F7 (Low): misleading names and one weaker ordering assertion

Evidence: `FleetApiTest` keeps `$this->planner` for the Manager and `$this->fleet` for the Supervisor; `PlanGherkinGapsTest` sets `planner` and `fleet` to the same user; test names `test_warehouse_cannot_validate` (uses helper), `test_requester_cannot_read_fleet_data` (driver), `test_auditor_reads_show_and_unknown_or_anonymous_requests_fail` (manager), `test_planner_cannot_register_but_can_list_vehicles` (manager) still use retired role words. `RequestQueueTest` swaps `assertSame([$mine->code])` for `assertEqualsCanonicalizing`, dropping the `sort=priority` order check on that list (the order is still covered by `test_emergency_flag_sorts_first_even_if_low` and the sort tests).

Fix: rename in T-050's rewrite of the planning and fleet tests (it already owns them); use `assertSame` with a deterministic expected order if both requests have known priority. Required before merge: no.

### F8 (Low, record): dev DB keeps seven active demo users on retired roles

Evidence: after the old-seeder then new-seeder run, `sales@`, `sales.head@`, `planner@`, `fleet@`, `admin@`, `auditor@` plus the pre-existing `manager@` keep their rows. The six retired accounts stay `is_active` with password `password` and hold a retired role (no permissions, so they cannot do anything except `view` their own requests through the `requester_user_id` clause in `DistributionRequestPolicy::view`). README no longer lists them. This is by design (the seeder never touches `user_role`; T-054 owns the cutover) and idempotent, but nothing tells a dev to remove them.

Fix: one line in the README or the T-054 runbook: "after pulling T-049 on an existing dev DB, delete or deactivate the six legacy demo users". Required before merge: no.

### F9 (Info, accepted): placeholders and the n+1 change

Incomplete placeholders: `test_placeholder_sod_rows_for_dist_admin_plus_supervisor` and `..._supervisor_plus_manager` call `markTestIncomplete` with named tasks: T-056 (SOD-01/02), T-063 (SOD-03/04), T-064 (SOD-09), T-067 (SOD-05, SOD-18). All four exist in the backlog with matching scope. The skeleton also contains three real passing tests. Acceptable. T-090 (traceability) must list both as open; incomplete counts as a pass in CI, so nothing else will remind anyone.

n+1 test: the warm-up call is needed because `User::hasPermission` loads `roles` and `permissions` once per model (2 queries), which the first request pays and later ones do not; without it the baseline is 8 and the final count 6 (N2). The change also makes the baseline include a row with a linked plan and shipment, which makes the test stricter than before. A genuine per-row query still fails it (N1: 22 vs 7). Pre-existing limit, not introduced here: the resource uses `whenLoaded`, so dropping an eager load removes data and does not add queries; a missing eager load is not detected by this test. Accept.

### F10 (Info, accepted): small deviations and the transitional `decide`

`DistributionRequestPolicy::decide` is kept as a transitional rule for `request:validate` holders (Manager, Supervisor) who did not submit a request; SP §5.1 has no department approval at all, so T-056 must remove it with its tests. `PlanChangeService:255` still checks `hasRole(Role::MANAGER)` rather than a permission; harmless (active role), but T-063 should move it to `plan_change:approve`. The builder's "14 files" is 15 files; the claim "two tests renamed" is four renames, none of which weakens an assertion beyond what the matrix requires.

## Checks passed

- All named T-049 tests present and green on SQLite; pgsql group green on PostgreSQL 17.
- The seeder matrix is checked three ways (DB, `PermissionCatalogue::matrix()`, parsed plan) and fails on drift in either the code or the document.
- Seeder is idempotent on an old-seeder database and on a fresh one; `retired_at` is not rewritten; `admin` is not reused; Sprint 2 permission codes are removed; a code still referenced by `role_permission_snapshots` is kept, ungranted.
- `hasRole`, `hasAnyRole`, `hasPermission` and `TokenValidity` ignore a retired role even when a grant remains (R1, R2, R4).
- `config/sanctum.php` `privileged_roles` is `['super_admin', 'manager']` and verified against `roles`.
- Retired-role principals (seven) and an inactive user are asserted denied on every row of `PlanningRbacMatrixTest` and `PlanningAuthorizationTest`.

## Record for later tasks

- T-050 (matrix rewrite): keep the seven retired-role principals in `ALL_ROLES`; use the permission names, not role arrays, in the data provider; rename the stale tests of F7; add the Manager "v" on `admin:*` as 403 until T-053.
- T-053: split read from write for `admin:users` and `admin:roles` (Manager), test that a retired role is refused by the role-change API (F7 and F11 of the T-045 review).
- T-056: remove `DistributionRequestPolicy::decide` and its tests; fill SOD-01 and SOD-02 in `MultiRoleSodTest`.
- T-063, T-064, T-067: fill the remaining `MultiRoleSodTest` placeholders; give driver and helper a permission for the checklist template (F6).
- T-090: list the two incomplete placeholders until filled.
