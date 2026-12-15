# T-063 security review: plan audit and separation of duties

Reviewer: security-engineer (independent; did not build). Date: 2026-12-15.
Scope: branch `feat/T-063-plan-audit`, `git diff origin/main...HEAD -- backend docs`. Trace: SR-76, SOD-03, SOD-04, R-2, R-5, ST-65.

## Verdict: APPROVE WITH CHANGES

No blocking defect. The SoD check cannot be bypassed through any route I found. Two Medium items should be fixed or recorded as accepted risk before S3 sign-off.

## Test evidence
`php artisan test --filter='PlanAudit|TripCancel|PlanLifecycle|PlanChange|MultiRoleSod|PlanGherkinGaps'` (SQLite): 95 tests, 93 passed, 2 failed in PlanChangeQaTest (`test_noop_change_does_not_bump_version`, `test_input_hardening`), both a 503 on a plan approve call. Re-run of `--filter=PlanChangeQaTest` alone: 15/15 pass. Treated as load flake (sibling sessions share the worktree host); the coordinator's full PG run should confirm. No PostgreSQL run by me.

## Judgement on the five points

1. PlanGherkinGapsTest change: legitimate. APR-0009 R-5 (approved) says a Manager who rejected a plan cannot approve its resubmission. The old test had the same manager reject then approve, which R-5 forbids, so the test encoded the old behaviour. The edit uses a second Manager and still asserts `plan.approved` with that actor. It masks no regression. Note the old SoD query only matched `plan.created|plan.updated`, so the gap was real before this task.
2. Trip cancel on an active plan does not bump `version` or write a `plan_versions` snapshot: see F-1. Not acceptable as a final state.
3. SoD bypass analysis: see below. No bypass found.
4. Trip routes: authorised. See F-3, F-4 for minor gaps.
5. PG pitfalls: none found (details below).

## Findings

### F-1 Medium: cancel on an active plan changes plan content without version or snapshot
`backend/app/Domain/Planning/Services/TripService.php:81-120` (`cancel`, active branch at :109-111, `touch` at :113).
The plan keeps `version` and its last `plan_versions` snapshot while a trip, its jobs and shipments are cancelled and requests return to `validated`. FR-017 treats active-plan changes as versioned, append-only history (PlanChangeService.php:43-44, :144-145). Consequences: the version history (`GET /plans/{id}/versions`) no longer matches reality; a pending `plan_change` pinned to the old `base_version` is not invalidated by the cancel, so it can later be approved against a trip that no longer exists. The audit row `plan.trip_cancelled` gives traceability, so this is not an audit loss, but it weakens the FR-017 integrity guarantee and the unilateral Manager cancel has no second-person step (R-2 allows it by decision, so accept that part).
Required fix: for `PlanStatus::Active`, in the same transaction bump `plan.version` and write a snapshot via `PlanSnapshot` (or at minimum bump `version` so stale pending changes get a 409), and add a test for "pending change made before the cancel can no longer be approved". If deferred, record it as an accepted risk with an owner in the sprint log (builder already lists it as not done).

### F-2 Medium: plan left `active` with no live trips
`TripService.php:84-120`. Cancelling the last live trip of an active plan leaves the plan `active` and empty. Not a security hole, but downstream dispatch/closure logic may assume at least one live trip. Required fix: define the rule (auto-complete/auto-cancel the plan, or refuse cancelling the last trip and send the Manager to plan cancel) and test it. Can be bundled with F-1.

### F-3 Low: assign does not re-check permission inside the transaction
`TripService.php:44-46` (`assign` ignores `$actor`) versus `cancel` at :85-89, which re-reads the user. A user demoted or deactivated between the policy check and the locked section still completes the assign. Window is milliseconds and plan status is re-checked under lock, so impact is low. Fix: mirror the `cancel` re-check (`$actor->fresh()`, `is_active`, `trip:assign`).

### F-4 Low: `expected_updated_at` is optional on assign
`AssignTripRequest.php:21`, `TripService.php:48`. Omitting it skips the optimistic-lock check, so a client can overwrite a concurrent edit blindly. Plan approvers are protected anyway because `touch()` moves the token. Fix: make it required (API-SPEC says clients send it), or document it as optional.

### F-5 Low (info): rejecting or cancelling a trip locks the actor out of approval
By design (R-5, SOD-03): a Manager who cancels a trip on a pending plan, or assigns on a draft, becomes an editor and cannot approve that plan. With the two-Manager minimum (SOD-08) this is fine, but a deployment with only one Manager other than the creator can deadlock a plan. Operational note only.

### F-6 Info: `strict_plan_change_sod` is not applied to plan approval and the plan-change decider is not checked against the editor trail
`PlanChangeService.php:262`, `PlanChangeRequestPolicy.php:31`. Only creator/submitter are excluded, and only when the setting is on (default off, per Q-S7-6 default). Matches the spec; flag for the S8 decision.

## SoD bypass analysis (point 3)
- Approve paths: only `PlanLifecycle::approve` (PlanLifecycle.php:87-94) transitions pending to active. It calls `assertIndependentApprover` under the plan row lock (`lockIn`), after the `expected_updated_at` check, so a policy-only race cannot skip it. `DistributionPlanPolicy::approve` (:45-53) keeps the cheap creator/submitter check; the audit-trail check is service-side, which is the right place. Reject uses the policy only, which is fine (rejecting does not activate).
- Trail integrity: `PlanEditorTrail` (Audit/PlanEditorTrail.php:21-29) filters `entity_type = morph class`, `entity_id`, `action LIKE 'plan.%'`, non-null actor. `plan_change.*`, `loading_check.*`, `trip.*` do not match because of the literal `.`. The LIKE has no user input. Rows with a null actor are ignored (system events), which cannot be forged by a user.
- Actor spoofing: `AuditLogger::record` takes the actor from `Auth::id()`, never from input (AuditLogger.php:13-16). Controllers pass `$request->user()`. No input field can set the audit actor.
- Transaction: `AuditLogger::record('plan.trip_assigned'|'plan.trip_cancelled')` is called inside `DB::transaction` (TripService.php:74, :114), so a rollback removes both the change and the row; no change without a trail row, and no orphan row.
- Multi-role users: `hasPermission` unions active roles; creator/submitter/editor checks are by user id, so holding Manager plus Planner/Supervisor does not help. MultiRoleSodTest additions cover this.
- Admin / Super Admin: no `Gate::before` bypass found in `app/`; permissions come only from `PermissionCatalogue`. `plan:approve` and `plan_change:approve` are Manager only. A user with `trip:cancel` but without `plan:approve` cannot cancel a trip of an active plan (TripPolicy.php:28 and re-check at TripService.php:86-87).
- Historical gap: plans edited before this task have audit rows only for `plan.created|updated`; the broader prefix is a superset, so existing data is no weaker.

## Authorisation on the new routes (point 4)
- Both routes sit in the authenticated group (api.php:84-85) with throttles (60/min assign, 30/min cancel).
- `assign`: authorised in `AssignTripRequest::authorize` through `TripPolicy::assign` (`trip:assign`, active user). Plan must be `draft` (locked check), so an approved plan cannot be edited this way (it must go through a plan change). Good.
- `cancel`: `$this->authorize('cancel', $trip)` then service re-check under lock. R-2 is enforced twice. Started trips give 409 `TRIP_STARTED`, cancelled 409 `TRIP_STATE_INVALID`; these are state conflicts, not authz leaks. 404 for unknown ids is by route-model binding (no enumeration beyond that).
- `note` is validated (5-1000 chars); it is stored in audit and the request reason, not rendered as HTML here.
- Trip is always resolved through `plan_id` (`lockTrip`), so a trip id cannot be used with a different plan.

## PostgreSQL pitfalls (point 5)
- uuid `whereIn`: ids come from DB `pluck` (valid uuids); `AssignTripRequest` validates `uuid` for `stop_order.*` and crew ids before use. No empty-string-to-uuid casts.
- No `DISTINCT` plus `orderBy` combination: uniqueness is done in PHP (`->unique()->sort()`).
- Locks: `lockForUpdate` with `orderBy('id')` on requests, plan locked first (documented order). No lock on a join.
- Savepoints: `DB::transaction` nests as savepoints; `ApiProblem` thrown inside rolls back cleanly; no caught query exception inside a transaction that would poison the PG transaction.
- `reorderStops` uses two passes (1000+i, then i+1) to keep `(trip, seq)` unique; fine unless the constraint were deferrable-incompatible (it is plain unique), and 50-item cap prevents collision with the 1000 offset.
- `AppSettings::bool` reads `app_settings.value` as json/text; `json_decode` of a string handles both jsonb-as-string and native bool. Missing key gives default off. Fail-open concern: an unreadable value gives the default (off), i.e. the stricter rule is silently disabled; acceptable for a default-off setting.

## Required before final approval
1. F-1 (version bump and snapshot, or recorded accepted risk).
2. F-2 (define behaviour for last trip), may be done together with F-1.
3. Coordinator's PostgreSQL full-suite run (not done by me); confirm the two PlanChangeQaTest 503s do not recur.
