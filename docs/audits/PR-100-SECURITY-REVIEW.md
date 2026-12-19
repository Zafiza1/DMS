# PR #100 Security Review: close RBAC gaps G-02 and G-06

- Date: 2026-12-19
- Reviewer: security-engineer (independent; did not write the change)
- Reviewed: commit `97b534f` (`fix(security): close RBAC gaps G-02 and G-06`), verified on `main` at `d75fb58`
- Scope: `backend/bootstrap/app.php`, `backend/routes/api.php` (`GET /request-types`), `backend/tests/Feature/Rbac/TokenAbilityMatrixTest.php`, `RbacMatrix.php`, `RequestFormLookupTest.php`

## Method

Read: the diff of `97b534f`, `RequireTokenAbility`, `FieldAuthenticate`, the full `routes/api.php`, `PermissionCatalogue`, SECURITY-PLAN 5.1 / 5.1a, the three test files above.

Ran (in an isolated worktree, `backend/`, SQLite test DB):

1. A throwaway script (not committed) that boots the app and prints `Router::resolveMiddleware()` for representative routes. This is the real, sorted middleware order, not an inference from the source. Result (key lines):
   - `GET /admin/users/{user}` (office, `whereUuid` + implicit binding): `Authenticate:sanctum, RequireTokenAbility:web, SubstituteBindings, RejectMalformedJson, EnforcePasswordChange`.
   - `GET /requests/{distributionRequest}` (no `whereUuid`), `PATCH /admin/users/{user}`, `GET /trips/{trip}/evidence/{upload}`: same shape; `ThrottleRequests` sits before `RequireTokenAbility`.
   - `GET /field/trips/{id}`, `POST /field/event-reviews/{review}/confirm`: `FieldAuthenticate, [Throttle], RequireTokenAbility:field, SubstituteBindings, RejectMalformedJson, ClientVersionGate, EnforcePasswordChange, EnforceDeviceBinding`.
   - `POST /field/assist/upload-queue`: `FieldAuthenticate, Throttle, RequireTokenAbility:field-assist, SubstituteBindings, ..., EnforceAssistToken`.
   - `GET /auth/me`: `Authenticate:sanctum, SubstituteBindings, RejectMalformedJson, EnforceDeviceBinding:ifField` (no ability middleware, unchanged).
2. The same script with the `prependToPriorityList` line temporarily removed (restored with `git checkout`): `RequireTokenAbility` then ran after `SubstituteBindings`, and `EnforcePasswordChange` before it. This confirms the line is what fixes G-06 and that the old order was the probing oracle.
3. `phpunit --filter 'TokenAbilityMatrixTest|RequestFormLookupTest'`: 18 tests, 45 assertions, all passed.

Not run: the full suite (out of scope for this review).

## What was verified (no finding)

- G-06 is closed for every office route group. `RequireTokenAbility` is placed after `Authenticate` (it needs `$request->user()`) and after `ThrottleRequests`, and before `SubstituteBindings`. Authentication still precedes it, so an unauthenticated caller still gets 401 and a bad token never reaches the ability check.
- Nothing that runs before it needs a bound model. It reads only `$request->user()->currentAccessToken()->abilities`.
- Routes with `whereUuid`: a non-UUID id is 404 at route matching, for every token, before any middleware. That depends on the string only, not on whether a row exists, so it is not an existence oracle. A well-formed id gets 403 for a non-web token whether or not the row exists (test `test_a_field_token_gets_the_same_403_for_an_existing_and_an_unknown_id`).
- `/field/*` routes: bindings are plain `string` parameters (`FieldEventReviewController::confirm(Request, string $review)`, `FieldTripController::show(string $id)`), so there is no model lookup before the field checks. Behaviour for field tokens is unchanged: exact `field` ability required, device binding enforced.
- `/auth/me` and `/auth/logout` are outside `abilities:web` and unchanged.
- The matrix test now fails on any non-403 for `field`, `field-assist`, `*`, empty and `web+*` tokens across all `office`/`office_any` rows. The coverage test (`RouteRbacMatrixTest`) forces a row for every registered route, so a new office route cannot silently skip the check.

## Findings

| ID | Severity | Area | Finding | Evidence | Recommendation |
|---|---|---|---|---|---|
| PR100-01 | Low | Middleware order | `EnforcePasswordChange` (and `ClientVersionGate`, `EnforceDeviceBinding`) are not in the priority list, so they still run after `SubstituteBindings`. A web-token user who must change the password gets a binding 404 (unknown id) versus 403 `PASSWORD_CHANGE_REQUIRED` (existing id) on bound office routes. The only caller affected already holds a valid web token, so this is a small residual of G-06, not a privilege issue. | Middleware dump above; `routes/api.php:79`; `bootstrap/app.php:28` | Add `$middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: EnforcePasswordChange::class)` and extend the matrix test with a `must_change_password` user and an unknown id. |
| PR100-02 | Low | `GET /request-types` | The check is an inline closure with `hasPermission(...)`, not a policy. Every other ERP/field/admin policy also tests `$user->is_active`; this one does not. Whether a deactivated user's tokens are revoked at deactivation was not verified here. It is also the only closure route in `routes/api.php`, which blocks `php artisan route:cache` if that is ever adopted. | `routes/api.php:98-103`; compare `ErpSyncPolicy::view`, `TripEvidencePolicy::viewAny` | Move to a small controller/policy (`SettingsPolicy::viewRequestTypes`, as SECURITY-PLAN 5.1 already names) that includes `is_active`. |
| PR100-03 | Low | Tests | `RequestFormLookupTest` covers the four default roles and "revoke `request:view`". It does not cover the OR branch: a user without `request:view` who holds `settings:request-types-read` (must pass), nor revoking both (must 403). | `RequestFormLookupTest.php:43-62` | Add those two cases. |
| PR100-04 | Info | Documentation | SECURITY-PLAN 5.1a still says the request-type read is "SA and DA; Manager none" and names `GET /settings/request-types`. No such route exists; the implemented route is `GET /request-types`. See the assessment below. | `SECURITY-PLAN.md:232,256`; `routes/api.php` has no `/settings/*` route | Amend the plan (wording below). |

## Assessment of the `/request-types` deviation (G-02)

The plan said "super_admin + dist_admin only". The change allows `request:view` OR `settings:request-types-read`, which by default is all four web roles.

- Data exposed: the active request types, `{id, code, name, requires_business_ref}`. This is reference data with no personal or commercial content, and the same four roles already hold `request:view` (lists, filters, order pool all consume it). `/departments` has the same exposure and the same rule.
- The deviation is functionally required: Manager and Supervisor use the type filter on the request list/queue/report and the order pool. Restricting the lookup to SA/DA would break those screens, or push the team to widen `settings:request-types-read`, which would also widen the settings screen.
- The write path is untouched (`PUT /settings/request-types`, `admin:settings`, SA only).
- Residual risk: Low. A fine-grained revoke of `request:view` removes the lookup, which is the intended least-privilege behaviour (test exists).

Recommendation: do not revert the code; amend the plan so the documents match. Proposed wording for SECURITY-PLAN 5.1a, replacing the Settings bullet:

> Settings: `PUT /settings/request-types` SA only. The settings screen read `GET /settings/request-types` (not yet implemented) is SA and DA, Manager none (`settings:request-types-read`). The request-form lookup `GET /request-types` (active types: `id`, `code`, `name`, `requires_business_ref`) is a separate route used by the request form, list/queue/report filters and the order pool; it needs `request:view` OR `settings:request-types-read`, so all four web roles by default, and it is refused when both are revoked. `integration:outbox` SA only.

and in the 5.1 matrix row for `settings:request-types-read`, change the description to "Read the request type list (settings screen; the request-form lookup also accepts `request:view`)".

## Verdict

APPROVE. G-06 and G-02 are closed as claimed, verified by the resolved middleware order and by passing tests. Four Low/Info follow-ups (PR100-01 to PR100-04); none blocks release.
