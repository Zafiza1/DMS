# T-035 Security Review — DMS Sprint 2

| Field | Value |
|---|---|
| Scope | Plan/fleet authorization, separation of duties, cargo rule-table tampering, audit coverage, jsonb input handling (`backend/app/Domain/{Planning,Fleet,Audit}/**`, `routes/api.php`, Identity roles) |
| Reviewer | security-engineer agent (independent, read-only; black-box probes on a throwaway SQLite server) |
| Date | 2026-12-08 |
| Backend revision | `main` at a763f39 |
| References | SECURITY-PLAN, API-SPEC §5, SPRINT-BACKLOG-S2 §7a, APR-0004..0007, T-034 traceability |
| Verdict | **PASS WITH CONDITIONS** — one High finding (SEC-01), fixed on `sec/T-035-security-review`; the rest Medium/Low/Info |

## 1. Findings

| ID | Severity | Title | Location | Status |
|---|---|---|---|---|
| SEC-01 | **High** | HSE gate on cargo rules bypassed with non-strict booleans (`is_allowed: 1`, `is_provisional: 0`) | `CargoCompatibilityRuleController.php` (`governedChanges`) | **Fixed** (regression test `CargoRuleHseGateTest`) |
| SEC-02 | Medium | `audit_logs` has no tamper protection; `plan_versions` is append-only only at ORM level | `AuditLog.php`; migration `2026_12_03_050200`; `PlanVersion::booted()` | Open |
| SEC-03 | Low | HSE reference is format-only and self-asserted; one person can change a hazard rule | `CargoCompatibilityRuleController.php` (`HSE_REFERENCE`) | Open (accepted residual in APR-0006) |
| SEC-04 | Low | `/vehicles/{id}/availability` shows other plans' trip/plan codes to auditor, fleet, admin, bypassing the `other_trip` redaction | `VehicleController.php` (availability) | Open |
| SEC-05 | Low | No throttle on vehicle, crew, vehicle-status and cargo-rule mutations (each writes an audit row) | `routes/api.php` | Open |
| SEC-06 | Low | `planned_qty` / `proposed_change` accept JSON objects with arbitrary keys and store them as sent | `PlanRequest.php`; `PlanBuilder.php`; `StorePlanChangeRequest.php` | Open |
| SEC-07 | Low | `.env.example` ships `APP_DEBUG=true`; with JSON rendering for `api/*` a deploy from the example leaks stack traces | `.env.example`; `bootstrap/app.php` | Open |
| SEC-08 | Low | Plan-change decider may be the plan's creator/submitter/approver/editor (only ≠ requester) | `PlanChangeRequestPolicy.php`; `PlanChangeService.php` | Open (accepted in T-028 review; decision to record in APR-0005 D-04) |
| SEC-09 | Info | `reject`/`cancel` (and the role on `approve`) are not re-read under the row lock; the change service does it | `PlanLifecycle.php` | Open |
| SEC-10 | Info | Audit quirks: refused actions not audited; `crew.created` logs `is_active: null`; `auth.login` rows have no actor; free-text notes may carry PII; `GET /plans/{id}/changes` has no `orderBy` | various | Open |
| SEC-11 | Info | Crew names and plates appear in violation messages and version snapshots for non-builders | `PlanConstraintChecker.php`; `PlanController.php` | Accepted (T-033 decision, 2026-12-08) |
| SEC-12 | Info | Lock races and PostgreSQL-only behaviour not provable on SQLite | — | Unverified |

## 2. Details

### SEC-01 High — HSE gate bypass through non-strict booleans (Fixed)

`PATCH /cargo-rules/{rule}` validated `is_allowed` / `is_provisional` with Laravel's `boolean` rule, which accepts `true/false/1/0/"1"/"0"` without casting. `governedChanges()` then compared with `=== true` / `=== false`, so `1`, `"1"` and `0` skipped both HSE guards; the Eloquent boolean cast stored them as true/false and the constraint engine used them.

Evidence (manager token, pair fragile + liquid_gas, note without HSE reference):

```
PATCH /api/v1/cargo-rules/{id} {"is_allowed":true,"note":"strict bool no ref"}       -> 422 (HSE reference required)
PATCH ... {"is_allowed":"1","note":"type probe: string 1 allow"}                     -> 200 isAllowed:true   BYPASS
PATCH ... {"is_provisional":false,"note":"clear provisional without HSE"}             -> 422
PATCH ... {"is_provisional":0,"note":"clear provisional without HSE"}                 -> 200 isProvisional:false BYPASS
```

Impact: defeats APR-0006 decisions 1 and 3 and the §7a rows for T-025/T-027 — one manager could make gas/hazardous cargo mixable, or mark a rule HSE-approved, without any HSE reference.

Fix: the controller converts both flags with `filter_var(..., FILTER_VALIDATE_BOOLEAN)` right after validation, so the gate, the provisional rule and the audit row all see real booleans. Strings `"true"`/`"false"` are still refused by the validator. Regression test `tests/Feature/CargoRuleHseGateTest.php` (9 cases): `true`/`1`/`"1"` relaxing a hazard pair without reference → 422 and row unchanged; `false`/`0`/`"0"` clearing provisional without reference → 422; with a reference the change applies and the audit stores `is_allowed: true`. Without the fix 6 of the 9 cases fail.

### SEC-02 Medium — audit and snapshot tamper resistance

`audit_logs` is a plain table (no trigger, no privilege split) and `AuditLog` has no update/delete guard. `PlanVersion` blocks update/delete only through model events, which query-builder updates and raw SQL bypass. Separation of duties depends on the audit trail (`assertIndependentApprover` derives editors from `audit_logs`), so deleting a `plan.updated` row would let an editor approve.

Recommendation: PostgreSQL `BEFORE UPDATE OR DELETE` triggers on `audit_logs` and `plan_versions`, an application DB role without UPDATE/DELETE on them, model guards on `AuditLog`; consider storing plan editors on the plan. Tests: model update/delete throw; on the PostgreSQL CI job a raw update is rejected.

### SEC-03 Low — HSE reference is self-asserted

The reference is a regex over free text (`/\bHSE-\d{4}-\d{3,}\b/`); "There is no HSE-2026-001 approval" satisfies it. One manager can still weaken a safety rule with a fabricated reference (attributable via audit). Recommendation (APR-0006 follow-up): a separate `hse_reference` field checked against an HSE approvals register, or a second signatory for hazard changes; notify auditors on rule changes.

### SEC-04 Low — availability bypasses `other_trip` redaction

`GET /vehicles/{id}/availability` returns `tripCode`/`planCode` of conflicting trips in other plans to every fleet reader (auditor, fleet coordinator, admin), while plan detail and versions remove `other_trip` for non-builders. Decide whether the redaction targets only the warehouse (document it) or drop these codes for roles that cannot create plans. Test: auditor/fleet availability has no `tripCode`/`planCode`; planner keeps them.

### SEC-05 Low — missing throttles

`POST/PATCH /vehicles`, `POST /vehicles/{id}/status`, `POST/PATCH /crew`, `PATCH /cargo-rules/{id}` have no limiter; 75 consecutive vehicle PATCHes all succeeded and wrote 75 audit rows. Add `throttle:30,1` (or a named limiter) and a default API read limiter. Note the unnamed limiter shares one counter per user across routes.

### SEC-06 Low — jsonb shape not normalised

An object-shaped `planned_qty` (`{"x": {...}}`) is accepted and returned as an object; frontend code that maps over it would break for every viewer of that plan. Extra keys inside a line are dropped; persistence is Eloquent-only (no injection found). Recommendation: `array_values()` / list validation for `planned_qty` and `proposed_change` sections, a minimum for `qty` (e.g. 0.001), a max on `trips.*.shipment_keys.*`.

### SEC-07 Low — debug config in `.env.example`

With `APP_DEBUG=true`, `GET /api/v1/plans/not-a-uuid` returns 404 with exception class, file paths and stack trace. Default the example to `APP_DEBUG=false` and assert in CI that debug is off when `APP_ENV=production`.

### SEC-08 Low — plan-change decider independence

The decider must be an active manager other than the requester, re-checked under lock, but may be the plan's submitter or approver (reproduced: the plan's submitter approved a later change by another user). Either apply the plan-approval exclusions or record the accepted decision in APR-0005 D-04.

### SEC-09 / SEC-10 / SEC-12 Info

- `approve` re-checks separation of duties under the lock but not the actor's role/`is_active`; `reject`/`cancel` re-check only status. Reuse one helper in `PlanLifecycle`.
- Refused actions (403/409) leave no audit trail; `crew.created` audits `is_active: null` (read before refresh); `auth.login` rows have a null actor; notes are free text and may contain PII; the change list has no deterministic order.
- Real lock races and deadlock ordering need two PostgreSQL connections.

## 3. Verified controls (no finding)

| Area | Evidence |
|---|---|
| Authorization on every route | Each controller calls `authorize()` or a FormRequest `authorize()`; role probes on plan, change and cargo-rule routes gave the expected 200/403 |
| Mass assignment | `POST /plans` with `status`, `version`, `code`, `created_by`, `approved_by`, `submitted_by` → server values used; change requests ignore `requested_by`/`status`/`source` |
| Separation of duties (plan) | creator, submitter and editor → 403; admin, auditor, warehouse, fleet → 403; independent manager → 200 |
| Separation of duties (change) | requester cannot decide own change; non-requester cannot cancel; only an independent manager approves (version bump + snapshot) |
| IDOR in plan documents | cancelled/submitted/planned requests → 422; request in another live plan refused; change references outside the plan → 422; stop locations must belong to the plan's requests |
| Crew PII | phone, licence and user id only for fleet maintainers; never in plan resources or audit payloads |
| Cargo rules | no create/delete routes; only the manager may PATCH; pair and `updated_by` cannot be injected; every change audited with before/after |
| Input handling | Eloquent only; LIKE search escaped; array size and numeric limits; UUID ids (non-UUID → 404) |
| Row locks | submit/approve/reject/cancel/change-approve lock in a fixed order and re-check; 409 on stale state; `expected_updated_at` required |
| Throttles | plan create/submit/approve/reject/cancel 30/min, PATCH/validate 60/min, change actions 30/min, login 10/min |
| Audit coverage | plan, plan change, vehicle, crew and cargo-rule actions all audited with actor, IP and user agent |

## 4. SPRINT-BACKLOG-S2 §7a security rows

| Row | Verdict | Evidence |
|---|---|---|
| Cargo rules: manager edits, admin reads, never deleted, audited, `updated_by`, `is_provisional=false` only with HSE sign-off | Implemented (after SEC-01 fix) | policy, controller, `CargoRuleHseGateTest` |
| Deny-by-default engine; crew double booking by date+shift | Implemented | missing pair = error; `crewClashes` |
| Shared code sequence DP/SHP/TRIP | Implemented | `CodeSequence` in builder and applier |
| `planned_qty` validation | Implemented (shape issue SEC-06) | `PlanRequest::checkLines`, `QTY_MISMATCH` |
| Server fields never from input; `driver_id` derived | Implemented | mass-assignment probe |
| SoD (approver ≠ creator/submitter, decider ≠ requester, manager only); `plan_versions` append-only | Implemented, caveat SEC-02 | editors also excluded; append-only at ORM level only |
| Every action authorizes; minimal resources | Implemented | §3 |
| Submit sets `submitted_by`; approve denied when null; lock re-check; audit | Implemented | policy fails closed; `PlanLifecycle::lockIn` |
| Validate authorized, redacted, throttled; approve re-runs engine under lock | Implemented | 60/min; re-check inside the transaction |
| Warnings acknowledged; warning-severity hazard pair only via HSE-referenced change | Implemented (after SEC-01 fix) | `PlanLifecycle` acknowledgement; HSE gate |
| Submit/approve lock and re-check requests; 409 not 500 | Implemented | `ConflictHttpException` |
| Change requests: policy, SoD, lock order, block started trips, version + snapshot, audit, throttle | Implemented | `PlanChangeService`, `PlanChangeApplier` |

## 5. What was run

- Code review of the scope files after a graphify query; `php artisan route:list --path=api/v1`.
- Full test suite: 404 passed before the fix; 413 passed after (adds `CargoRuleHseGateTest`).
- Black-box probes against the throwaway server: mass assignment, request-state IDOR, jsonb shape, plan and change SoD, change RBAC, cargo-rule governance and bypass, crew PII, availability redaction, throttles, route binding and error output, cross-plan references in change requests. Probe data lives only in the throwaway database.
