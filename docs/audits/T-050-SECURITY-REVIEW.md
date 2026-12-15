# T-050 Security Review (independent)

Reviewer: security-engineer. Branch `test/T-050-rbac-matrix` (task commit 87016e3, main merged at 78340ed). Date 2026-12-15.
Scope: `backend/tests/Feature/Rbac/{RbacMatrix,RunsRbacMatrix,RouteRbacMatrixTest,TokenAbilityMatrixTest}.php`, `Feature/Planning/PlanningRbacMatrixTest.php`. Production code untouched by this task.

## Verdict: APPROVE WITH CHANGES

The harness is sound and fail-closed. Two spec items (R-1 absence, R-4 definitions row) and a few hardening points are missing. None blocks merge, but F1 and F2 must be closed or explicitly handed to T-090 in the backlog.

## Evidence
- `php -d memory_limit=2G artisan test --filter='Rbac|Matrix|Permission'` (SQLite): 273 tests, 268 passed, 5 skipped, 13 incomplete (the documented gaps G-01, G-02, G-03, G-07 as `markTestIncomplete`), 0 failed, 4190 assertions.
- `php artisan route:list --path=api`: 60 method+URI pairs (HEAD/OPTIONS dropped). `RbacMatrix::routes()` has 60 rows, so API coverage is complete. The only routes without `abilities:web` are `POST /auth/login`, `POST /auth/logout`, `GET /auth/me`, and each has the matching kind (`public`, `auth_any`).
- Non-API routes are exempt only through `IGNORED_ROUTES` (6 entries, each with a reason).

## What is confirmed
- Coverage: `test_every_route_has_a_matrix_row` fails on any unlisted route and prints the row to add. `test_no_matrix_row_names_a_route_that_does_not_exist` catches stale rows. `test_a_pending_row_is_promoted_as_soon_as_its_route_exists` forces pending rows to be enforced when the route lands.
- Kind versus middleware (`test_row_kind_agrees_with_the_route_middleware`): the route must carry `auth:sanctum` and `abilities:web` as the row says. Dropping `abilities:web` from a route fails.
- Deny cases: every non-listed principal must get the row's `denied` status, default exactly 403 (RunsRbacMatrix.php:113-114, 129-134), 404 where noted. The principals are 6 active roles, 7 retired roles (RunsRbacMatrix.php:41-44), 3 deactivated users (401 or 403), and anonymous (exact 401, line 110). A route whose Policy or permission check is missing makes every other role return non-403, so the matrix fails. Missing policy is caught.
- Token abilities (`TokenAbilityMatrixTest`): `field`, `field-assist`, `*` and no-ability tokens get 403 on every office route (lines 64-80). Expired, no-expiry and revoked tokens get 401 (line 138). A deactivated user's token is refused.
- Retired roles are asserted to be denied everywhere, and `/auth/me` handling is covered.
- Planning rewrite: `PlanningRbacMatrixTest` asserts exact success statuses per allowed role.

## Findings

| # | Severity | Location | Finding | Required fix |
|---|---|---|---|---|
| F1 | Medium | `RbacMatrix.php:95-111` (`pending()`) | Spec bullet "R-1 as a documented row ... reconciliation and Surat Jalan routes must not be registered; the test asserts absence" is not implemented. There is no void/Surat Jalan/reconciliation absence test anywhere under `tests/Feature/Rbac`. Void Surat Jalan being Manager-only is therefore unrecorded. | Add a test that no registered route URI matches `surat-jalan|delivery-order|reconcil|void`, and a documented pending row for the Manager-only void. Otherwise move it to T-090 explicitly. |
| F2 | Medium | `RbacMatrix.php:105-109` | Spec R-4 row `GET /reports/kpis/definitions` (four web roles 200, field roles 403, anonymous 401) is absent. Only `GET /reports/kpis` is pending. | Add the pending row for `/reports/kpis/definitions` with the four web roles. |
| F3 | Low | `RbacMatrix.php:98-110` | Spec lists ST-01 routes as pending: `PUT checklist-template`, `/plan-changes/{id}/cancel`, manual downtime creation, all `/trips*`. Only `GET /trips` is listed. The "pending" mechanism only promotes rows that exist. | Add the missing pending rows so each later task is forced to promote them. |
| F4 | Low | `RunsRbacMatrix.php:113,130` | An allowed role passes on "reaches" (anything except 401/403/405 and 5xx) when `ok` is null. A policy that wrongly denies via 404 or 422 would still pass, so the matrix proves denial of others better than success of the allowed. | Set `ok` for office rows, as the planning rows already do. Acceptable for non-planning rows if tracked. |
| F5 | Low | `RbacMatrix.php:126-129` | `EnforcePasswordChange` (forced password change before any office route) is not asserted in the matrix. Only the route kind is checked. | Add one case that a user with `must_change_password` gets the documented refusal on a sample office route and is allowed on `change-password`. |
| F6 | Low | `RouteRbacMatrixTest.php:126-140` | The unknown-id test checks 404 for a super admin only. G-06 (a wrong-ability token gets 404 or 403 depending on whether the id exists, so ids can be probed) is recorded but still open and outside the rows. | Keep G-06 on the follow-up list. Add an owner and a task id in the backlog. |
| F7 | Info | `RbacMatrix.php:66-73` | Known gaps G-01, G-02, G-03, G-07 are real code-versus-plan differences, reported as incomplete, not green. G-02 (any token reads `/request-types`) and G-07 (attachment download returns 500 for every role) are the ones with security or availability weight. The mechanism fails when a gap is fixed but left listed, which is good. | Ensure T-056 owns G-01..G-03 and G-07 and that the sprint report lists the 13 incomplete tests. |
| F8 | Info | `RbacMatrix.php:79-86` | `IGNORED_ROUTES` covers `/storage/{path}` (PUT and GET) and the `_boost` route. These are framework or dev-only. | Confirm in the T-054 cutover checklist that `_boost` is absent and `/storage` is not served in production. |

## Required before merge
F1 and F2 (add the rows and the absence test, or record in the backlog that T-090 owns them). F3 to F6 are recommended.

## Review response (builder, 2026-12-15)
- F1 closed: `RouteRbacMatrixTest::test_warehouse_and_void_routes_are_absent` fails if any registered URI matches `RbacMatrix::ABSENT_URI_PATTERN` (surat-jalan, delivery-order, reconcil, void, shipments, pod). The Manager-only void is documented as `RbacMatrix::WAREHOUSE_PENDING` and must be promoted when the warehouse module lands.
- F2 closed: pending row `GET /reports/kpis/definitions` (four web roles, others 403).
- F3 closed: pending rows for `GET /trips/{id}`, assign, dispatch-check, depart, return, cancel, `GET /trips/{id}/events`, `PUT /readiness/checklist-template`, `POST /vehicles/{id}/downtime/clear`. Manual downtime creation and plan-change cancel are already enforced rows. Pending matching now ignores parameter names, so `{id}` matches `{trip}`.
- F4 closed for non-planning office rows: `ok` is the measured exact status (200, or 422/409 where the empty payload passes authorization and fails validation or state).
- F5 closed: `test_must_change_password_blocks_every_office_route_except_the_exempt_routes`.
- F6 OPEN: G-06 stays open, owner security follow-up of T-051 (middleware priority); tracked in the backlog progress log.
- F7, F8: unchanged, tracked for T-056 and the T-054 cutover checklist.
