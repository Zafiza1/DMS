# Sprint Backlog: DMS — Sprint 2 (Phase 2: Dispatch Planning & Scheduling)

| Field | Value |
|---|---|
| Stage | 8 — Implementation Planning |
| Author | project-manager |
| Sprint dates | 2026-12-07 → 2026-12-25 (3 weeks, D-10) |
| Sprint goal | Planner turns validated DRs into an approved Distribution Plan (split, consolidate, vehicle/crew/schedule/stop order) with hard cargo/capacity constraints enforced; manager approval moves DRs to `planned`; plan changes are controlled. Fleet & crew master data exists to support it. |
| Sprint budget | Subscription mode — 8,200k tokens total across 21 tasks (below); $0 paid services; no Tier-1 tasks |
| Status | Approved (APR-0005, 2026-12-04) |
| Inputs | PRD-0001 v0.3 (FR-010..018, FR-020..022, M2), SYSTEM-FLOW v0.2 (UF-04..07, UC-03..05, §8), UI-UX v0.2 (SCR-02, SCR-03), API-SPEC 0.2-draft §5.2/§5.4, DATABASE-SCHEMA v0.2, SECURITY-PLAN v0.2 §5, APR-0004 |

Out of scope (later phases): shipments/Surat Jalan warehouse actions (FR-030..033, Phase 3/4), trip execution and driver mobile (FR-040..045), FR-023 utilization, driver data scoping (only keep `trips.driver_id`), reconciliation, KPI, ERP.

## 1. Modules
| Module | Description | Source artifacts |
|---|---|---|
| M-FLEET | Vehicle & crew master data, status, availability | FR-020..022, API §5.4, SECURITY §5 |
| M-PLAN | Plan schema, builder, constraint engine, lifecycle, controlled changes | FR-010..018, UF-04..07, API §5.2, DB v0.2 |
| M-PLANUI | Queue (SCR-02), Plan Builder (SCR-03), fleet and plan screens | UI-UX SCR-02/03 |
| M-FOUND | Carry-over from S1: CI, notifications, OpenAPI, E2E, `/v1` prefix | S1 backlog, API-SPEC |

## 2. Tasks
Carry-over rows keep their S1 IDs. New IDs start at T-020.

| ID | Title | Module | Owner agent | Skill | Depends on | Files / area (lock scope) | Size | Model tier | Budget (tokens) | Verifiers | Status |
|---|---|---|---|---|---|---|---|---|---|---|---|
| T-002 | (carry) CI pipeline as a local script runnable before every merge (repo has no remote yet): pint --test, phpunit, oxlint + vite build, gitleaks, composer/npm audit; same steps mirrored in `.github/workflows/ci.yml` for when a remote exists | M-FOUND | devops-engineer | ci-cd-pipeline | — | `ci/`, `.github/workflows/` | S | tier2 | 150k | auditor | done |
| T-020 | Add `/v1` route prefix (backend routes + frontend client + tests); align API-SPEC drift note | M-FOUND | backend-engineer | api-development | — | `backend/routes/api.php`, `frontend/src/api/client.js`, `backend/tests/Feature/**` (existing) | S | tier2 | 150k | qa | done |
| T-021 | Migrations + factories + seeder: `vehicles`, `crew_members` (~5 vehicles, ~8 crew, synthetic) | M-FLEET | database-engineer | database-migration | — | `backend/database/migrations/` (fleet file), `backend/database/factories/`, `backend/database/seeders/Fleet*` | S | tier2 | 150k | backend, security | done |
| T-022 | Migrations + models + factories: `distribution_plans`, `plan_versions`, `plan_change_requests`, `shipments`, `trips` (+shift/planned_arrival/planned_return), `trip_jobs`, `trip_stops`, `trip_crew`, `cargo_compatibility_rules`; CHECKs, indexes, code sequences (DP/SHP/TRIP) | M-PLAN | database-engineer | database-migration | T-021 | `backend/database/migrations/` (plan file), `backend/app/Domain/Planning/Models/**`, `backend/database/factories/` | M | tier2 | 400k | backend, security | done |
| T-023 | RBAC: permissions `plans.*`, `plan_changes.approve`, `fleet.*` in seeder; policies for plans/fleet (planner build/submit, manager approve, fleet_coordinator/admin master data, auditor read) | M-PLAN | backend-engineer | api-development | T-022 | `backend/app/Domain/Identity/**` (roles/permissions), `backend/app/Domain/{Planning,Fleet}/Policies/**`, `backend/database/seeders/` | S | tier2 | 150k | security, qa | done |
| T-024 | Fleet API: `/vehicles`, `/crew` CRUD, `POST /vehicles/{id}/status`, `GET /vehicles/{id}/availability` (conflict check by trip date/shift) | M-FLEET | backend-engineer | api-development | T-020, T-021, T-023 | `backend/app/Domain/Fleet/**` | M | tier2 | 400k | qa, security | done |
| T-025 | Hard-constraint engine (concept §7.3): capacity (weight/volume), cargo_class vs `vehicles.eligible_cargo`, incompatible class pairs on one trip, vehicle not `available` or double-booked in the same date/shift, driver/crew double-booked or inactive (errors); stop schedule outside location time window and needed-by deadline missed (warnings), DB-driven `cargo_compatibility_rules` (admin-editable, versioned, seeded with provisional default); returns structured violations (code, severity, entity) | M-PLAN | backend-engineer | business-logic-design | T-022 | `backend/app/Domain/Planning/Constraints/**` | L | tier2 | 1000k | qa, security, auditor | done |
| T-026 | Plan Builder API: `POST/GET/PATCH /plans`; create from validated DR IDs; define shipments (split one DR into N with per-item planned qty), trips (consolidate N DRs), assign vehicle/driver/crew/schedule/stop order; qty sum per DR item must equal requested qty | M-PLAN | backend-engineer | api-development, business-logic-design | T-020, T-022–T-025 | `backend/app/Domain/Planning/Http/**`, `.../Services/PlanBuilder*` | L | tier2 | 1000k | qa, security | done |
| T-027 | Plan lifecycle: `POST /plans/{id}/validate` (violations), `submit`, `approve` (manager only, approver != builder), `cancel`; on approve DRs `validated`→`planned` and shipments/trip jobs activate; FR-011 no unassigned job (vehicle, driver, schedule, planner set); `plan_versions` snapshot v1 | M-PLAN | backend-engineer | business-logic-design | T-025, T-026 | `backend/app/Domain/Planning/**`, `backend/app/Domain/Requests/Services/RequestService.php` (transition only) | M | tier2 | 400k | qa, security | done |
| T-028 | Controlled change: `POST /plans/{id}/changes`, `POST /plan-changes/{id}/approve|reject`; approver != requester; approval re-runs constraints, bumps plan version + snapshot, notifies; `source=warehouse_deviation|driver_exception` accepted by model/service for later phases | M-PLAN | backend-engineer | business-logic-design | T-027 | `backend/app/Domain/Planning/Changes/**` | M | tier2 | 400k | qa, security | done |
| T-029 | Queue API: `GET /requests?status=validated` filters (type, dept, priority, deadline, region), sort by priority/needed-by, include linked plan code (FR-010) | M-PLAN | backend-engineer | api-development | T-020, T-027 | `backend/app/Domain/Requests/Http/**` (query only) | S | tier2 | 150k | qa | done |
| T-010 | (carry) Notifications in-app (+email queue if SMTP confirmed): S1 request events + S2 plan submitted/approved/change decided | M-FOUND | backend-engineer | api-development | T-027, T-028 | `backend/app/Domain/Notifications/**` | S | tier2 | 150k | qa | todo |
| T-030 | Frontend: Distribution Queue SCR-02 (filters, overdue/emergency badges, Plan action → builder with preselected DRs) | M-PLANUI | frontend-engineer | component-driven-development | T-029 | `frontend/src/pages/Queue*`, `frontend/src/App.jsx` (route) | M | tier2 | 400k | qa | done |
| T-031 | Frontend: Fleet screens — vehicles (capacity, eligible cargo, status) and crew lists/forms | M-PLANUI | frontend-engineer | component-driven-development | T-024 | `frontend/src/pages/Fleet*` | M | tier2 | 400k | qa | done |
| T-032 | Frontend: Plan Builder SCR-03 — load split, trip assignment (style per D-03), live constraint panel via `/validate`, save draft / submit | M-PLANUI | frontend-engineer | component-driven-development | T-026, T-027, T-030 | `frontend/src/pages/PlanBuilder*`, `frontend/src/components/plan/**` | L | tier2 | 1000k | qa | done |
| T-033 | Frontend: plan list/detail, manager approve/reject, version history, change-request form and approval | M-PLANUI | frontend-engineer | component-driven-development | T-027, T-028, T-032 | `frontend/src/pages/Plan*` | M | tier2 | 400k | qa | done |
| T-034 | Backend feature/unit tests for all Gherkin below + constraint rule matrix, state transitions, RBAC matrix | M-PLAN | qa-engineer | test-generation | T-025–T-028 | `backend/tests/**` (Planning, Fleet) | M | tier2 | 400k | auditor | done |
| T-035 | Security review: plan/fleet authz, separation of duties, rule-table tampering, audit coverage, injection on jsonb inputs | M-PLAN | security-engineer | security-review | T-027, T-028 | read-only + findings in `docs/security/` | S | tier2 | 150k | auditor | done |
| T-015 | (carry) OpenAPI export of all implemented endpoints (S1 + S2, `/v1`) + Postman collection | M-FOUND | backend-engineer | api-development | T-028 | `docs/api/` | S | tier3 | 150k | qa | todo |
| T-016 | (carry) E2E: DR submit → approve → validate (S1) | M-FOUND | qa-engineer | e2e-testing | T-020 | `frontend/e2e/` | M | tier2 | 400k | auditor | todo |
| T-036 | E2E: validated DRs → plan (split + consolidate) → constraint block → submit → manager approve → DR `planned`; plan change flow | M-PLANUI | qa-engineer | e2e-testing | T-032, T-033, T-016 | `frontend/e2e/plans/` | M | tier2 | 400k | auditor | todo |

Status values: `todo`, `queued`, `in_progress`, `in_review`, `done`, `needs_human`, `blocked`.
Totals: 21 tasks (4 carry-over + 17 new); 8,200k tokens (carry 850k, new 7,350k). Tier mix: tier2 20, tier3 1.

## 3. Acceptance Criteria (key tasks)
### T-026/T-027: Split (FR-012, FR-016)
```gherkin
Scenario: Split 100 units into 60 + 40
  Given validated DR-0102 for 100 tabung, Truk-01 and Truk-02 available and eligible
  When the planner creates a plan with Shipment 1 (60, Truk-01) and Shipment 2 (40, Truk-02)
  Then 2 shipments exist, each referencing DR-0102 and the plan, with own planned qty and trip
  And validate returns no violations
  But if the split sums to 90 or 110 then validate returns violation QTY_MISMATCH and submit is rejected (422)
```
### T-026/T-027: Consolidation (FR-015)
```gherkin
Scenario: Consolidate 4 DRs into one trip
  Given validated DR-1 and DR-2 (deliveries, same corridor), DR-3 (delivery) and DR-4 (pickup on return leg), all general cargo
  When the planner puts all four on TRIP-001 with ordered stops within capacity
  Then TRIP-001 has 4 trip jobs with stop order Gudang → ... → Gudang
  And each DR keeps an independent status
  And after manager approval all four DRs are `planned`
```
### T-025: Hard-constraint block (FR-013/014)
```gherkin
Scenario Outline: Unsafe or oversize assignment is blocked
  Given a draft plan with a trip on <vehicle> carrying <cargo>
  When the planner calls POST /plans/{id}/validate
  Then violations include <code> with severity error
  And POST /plans/{id}/submit returns 422 listing the violations
  Examples:
    | vehicle | cargo | code |
    | Truk-01 (cap 1000 kg) | 1200 kg general | CAPACITY_WEIGHT |
    | Pickup (eligible: general) | pressurized_gas | CARGO_NOT_ELIGIBLE |
    | Truk-01 (eligible: all) | pressurized_gas + liquid_gas on one trip | CARGO_INCOMPATIBLE |
    | Truk-01 already on TRIP-002 same date/shift | general | VEHICLE_DOUBLE_BOOKED |
    | Truk-02 with driver D1 already on TRIP-002 same shift | general | CREW_DOUBLE_BOOKED |
Scenario: Time window is a warning, not a block
  Given a delivery stop with time window 08:00–12:00 scheduled at 14:00
  When validate runs Then warning TIME_WINDOW_MISSED is returned and submit is allowed after acknowledgement
Scenario: Rule table is configurable
  Given an authorised user sets the pair (pressurized_gas, fragile) to allowed in cargo_compatibility_rules
  When the same plan is validated Then CARGO_INCOMPATIBLE no longer appears, and the change is audited
```
### T-027: Approval by manager only (SECURITY §5)
```gherkin
Scenario: Only the Distribution Manager approves a plan
  Given plan DP-1 in pending_approval built by planner P
  When planner P, admin or auditor calls POST /plans/{id}/approve Then 403 and plan unchanged
  When the manager calls it and validate is clean Then plan is `active`, DRs `planned`, audit row written
  And a plan with unresolved errors cannot be approved even by the manager (422)
  And a plan with an unassigned driver, vehicle or schedule cannot be submitted (FR-011/FR-018)
```
### T-028: Controlled change (FR-017)
```gherkin
Scenario: Vehicle change after approval needs approval
  Given active plan DP-1 version 1
  When the planner PATCHes the active plan directly Then 403 (changes only via change request; API-SPEC status semantics)
  When the planner submits a change (kind=vehicle, reason required) Then it is `pending` and plan is unchanged
  When the manager approves and the new vehicle passes constraints Then plan version = 2, snapshot saved, requester notified
  And approving own change request returns 403; a change that fails constraints is rejected with violations
```
### T-024: Fleet
- Given fleet_coordinator When POST /vehicles with plate, capacity, eligible_cargo Then 201; planner POST -> 403; duplicate plate -> 422; vehicle in `maintenance` returns unavailable in availability and cannot be assigned
### T-032: Plan Builder UI
- Given two validated DRs selected from the queue When planner splits one, assigns vehicles and drags/assigns to a trip Then constraint panel updates; a violation disables Submit
- Evidence: Playwright spec + screenshots (T-036)
- Evidence for all tasks: PHPUnit test names, CI job (after T-002), migration up/rollback/up output, screenshots for UI.

## 4. Dependency Graph
```mermaid
flowchart LR
  T020 --> T024 & T026 & T029
  T021 --> T022 & T024
  T022 --> T023 & T025 & T026
  T023 --> T024 & T026
  T025 --> T026 & T027 & T034
  T026 --> T027 & T034
  T027 --> T028 & T029 & T032 & T035
  T028 --> T033 & T034 & T010 & T015
  T029 --> T030 --> T032 --> T033
  T024 --> T031
  T016 --> T036
  T032 & T033 --> T036
  T002
```

## 5. Parallelization
- Start immediately and in parallel: T-002, T-020, T-021 (disjoint scopes). Note T-020 touches existing routes/tests, so no other task edits `routes/api.php` until it merges.
- After T-022: T-023 and T-025 in parallel. After T-021/T-023/T-020: T-024 (fleet) parallel with T-025/T-026 (planning); T-031 frontend fleet in parallel with all planning backend.
- Frontend chain T-030 → T-032 → T-033 can start against the API-SPEC contract once T-029/T-026 stubs exist.
- T-016 can run any time after T-020; T-036, T-015, T-035 last. Max 4 workers per orchestrator config.
- Lock conflicts: T-027 and T-029 both touch Requests domain (transition vs query) — serialize.

## 6. Risks & Blockers
| Item | Impact | Owner | Action |
|---|---|---|---|
| HSE cargo compatibility list not confirmed (APR-0004 condition) | High (safety) | human/HSE | Rules in DB table, provisional default (D-05); sprint demo must label rules provisional |
| Real vehicle/crew capacity data unavailable (PRD Q2) | Med | company ops | Seed synthetic data; CSV import deferred; confirm D-06 |
| Dev DB is SQLite, target PG: jsonb, CHECK enums, partial indexes behave differently | Med | database-engineer | Keep portable; run T-022 migrations on a scratch PG in CI if available (service container is free) |
| Plan versioning model (D-01) unresolved delays T-022/T-027 | High | human | Decide before approval |
| `/v1` prefix change breaks frontend and existing 35 tests | Low | backend | T-020 first, single PR |
| Concurrent edits to shared Requests domain | Med | PM | Serialize T-027/T-029; explicit path staging |
| SMTP unknown | Low | devops | In-app only for T-010 unless confirmed |
| Constraint engine L task may overrun | Med | PM | Split rule evaluators (capacity vs cargo) if >1000k, report at 80% |

## 7. Decisions (resolved — APR-0005: recommendation adopted for every item)
| # | Decision | Options | Recommendation |
|---|---|---|---|
| D-01 | Plan editing model (SYSTEM-FLOW §8) | A: `draft` editable in place, `active` immutable; edits only via change request creating version n+1 snapshot. B: free edits on active plan with audit. C: clone-to-new-plan, old `superseded` | A (matches DB `plan_versions`, FR-017). C is a later option |
| D-02 | May a plan with constraint violations be saved as draft? (UF-05 TBD) | A: save draft with errors, block submit/approve. B: block save. | A: draft saved with violations stored, Submit/Approve blocked on errors; warnings (non-hard) allowed through with acknowledgement |
| D-03 | Consolidation UI style | A: list/select assignment (dropdown per shipment). B: drag-drop. | A for S2 (accessible, cheaper, testable); drag-drop later as enhancement |
| D-04 | Who approves plan changes; do warehouse-deviation changes auto-create change requests | Approver: A manager only; B manager or delegated planner lead. Deviation: A auto-create `pending` request (API-SPEC §5.3); B manual | Manager only (SECURITY §5); auto-create supported by model now, wired in Phase 3/4 |
| D-05 | Cargo compatibility default pending HSE | A: strict — only `general`+`fragile` may mix; every other class alone per trip, eligible_cargo required. B: permissive until HSE confirms. | A (fail safe); rules editable in table, mark provisional |
| D-06 | Vehicle/crew data source and capacity data | A: manual entry by fleet_coordinator + seed. B: CSV import from company sheet. C: HR/fleet system API | A now, B if company supplies a sheet; capacity values needed from company ops before pilot |
| D-07 | Rental/vendor vehicle availability and external crew (user_id NULL) | A: same table, `ownership` flag. B: separate vendor booking | A |
| D-08 | Carry-over scope | Include T-002, T-010, T-015, T-016 (proposed). T-010 email part deferred unless SMTP confirmed | Include as listed |
| D-09 | `/v1` prefix | Apply now (T-020) vs. amend API-SPEC to unversioned | Apply now |
| D-10 | Sprint dates | Proposed 2 weeks; 8.2M tokens may need 3 weeks under subscription limits | Human to set dates; fall back to dropping T-016/T-036 first if capacity-limited |

## 7a. Carry-forward requirements (from T-022 verification, 2026-12-04)
| For | Requirement | Source |
|---|---|---|
| T-023/T-025 | Only an authorised role (Distribution Manager, per D-04 spirit; admin read) may edit cargo rules; rules are never deleted; every edit writes an audit record with old and new values and sets `updated_by`; `is_provisional=false` only after HSE sign-off | security |
| T-025 | Engine is deny-by-default: use `CargoCompatibilityRule::allows()`; a missing pair is forbidden. Double-booking checks use `trip_crew` (authoritative for driver and crew, incl. external crew without login) on `trip_date`+`shift`, not `trips.driver_id` | security, backend |
| T-026 | Move `RequestService::nextCode()` into a shared code-sequence service and use it for `DP-`, `SHP-`, `TRIP-` codes (T-022 deferred this) | backend |
| T-026 | Validate `planned_qty` lines: `request_item_id` belongs to the shipment's request, qty > 0, per-item sum equals requested qty (QTY_MISMATCH); keep `trip_jobs.distribution_request_id` equal to the shipment's request | backend |
| T-026/T-027 | Never take from user input: status, version, submitted_by/at, approved_by/at, decided_by/at, requested_by, source, resulting_plan_version, driver_id. Use FormRequest `validated()` whitelists; set these server-side from `auth()` and the state machine. `trips.driver_id` is derived from the `trip_crew` driver row (exactly one driver per trip) | security |
| T-027/T-028 | Separation of duties: approver ≠ plan creator/submitter; change decider ≠ requester; manager-only approval. `plan_versions` append-only | security |
| T-024..T-028 | Every controller action calls `authorize` (incl. validate, reject, cancel, requestChange); FormRequests deny by default; list endpoints scope results; API resources expose only needed plan fields to warehouse/fleet viewers | security (T-023) |
| T-027 | Submit always sets `submitted_by`/`submitted_at` from `auth()` (approve is denied when it is null); approve/reject/cancel re-check status under `lockForUpdate` in a transaction; audit-log approve, reject, decide, cancel | security (T-023) |
| T-027 | `POST /plans/{id}/validate`: authorize via DistributionPlanPolicy; redact `context.other_trip` / crew names for roles that may not see other plans; rate-limit (heavy eager loads). Approve re-runs `PlanConstraintChecker` inside a transaction with `lockForUpdate` on the plan's trips, vehicles and crew rows (close check-then-act race); any error blocks; persist the violation snapshot (incl. rule_id/provisional) with the approved plan version | security (T-025) |
| T-027 | Warnings need explicit acknowledgement on submit; a warning-severity CARGO_INCOMPATIBLE on a gas/hazardous pair can only exist through an HSE-referenced rule change (APR-0006) | security (T-025) |
| T-027 | Submit/approve lock the plan row and its requests and re-check request status + one-live-plan exclusivity (same rule as `PlanBuilder::lockAndRecheckRequests`); stale or wrong-state actions return 409 (ConflictHttpException), never 500; every transition audited | security/QA (T-026) |
| T-028 | Change requests: `requestChange` policy; requester ≠ decider (manager); lock plan → requests → vehicles → crew; re-check SoD and the reviewed version under lock; any error blocks; approval bumps `plan.version` and writes the next append-only `plan_versions` snapshot (actors + violations) in one transaction; block changes to trips under way; audit, 409 on races, throttle, redact `other_trip` for non-builders | security/QA (T-027) |
| Follow-up | T-032 (QA): server messages (e.g. DEADLINE_MISSED) print UTC times; T-030 queue "needed by" date still uses the browser zone (builder uses WIB); T-036 e2e should run with `timezoneId: 'Asia/Jakarta'` and cover 409/stale-submit; drag-drop assignment remains a later enhancement (D-03) | QA (T-032) |
| Follow-up | T-031 (QA): link a driver-app login to a crew member in the UI; form inputs lack `aria-invalid`/red borders; client `min=0.01` vs API `> 0`; setting an `assigned` vehicle to available gives no warning about its trips; booked/tentative availability badges untested in the browser (seed has no trips) | QA (T-031) |
| Follow-up | T-030 (QA): SCR-02 row actions Request revision / Reject and the detail drawer still go through the request detail page; no `dueAfter` input; Queue nav link also shown to approvers (backend scopes them to their department); 390 px layout scrolls horizontally because of the shared header | QA (T-030) |
| Follow-up | T-028 accepted as-is (review): warnings appearing between request and approval are recorded, not re-acknowledged (same as plan approval); an error anywhere on the plan blocks every change until repaired by a change; a second pending change on the same base version can only be rejected/withdrawn after the first is approved (UI should say so); decider only ≠ requester per D-04 (not ≠ plan builder); DB-level append-only/SoD constraints and pagination of `GET /plans/{id}/changes` for later | QA/security (T-028) |
| Follow-up | UI refresh (QA): builder reorder buttons (↑ ↓ ×) are small touch targets; "Draft saved" notice disappears after the first save (page remounts on navigate); server messages can still mention internal refs such as "(APR-0006)" — change the backend wording; vehicle type is free text (e.g. `box_truck`) — a type list would read better | QA (UI refresh) |
| Follow-up | T-035 (security, open): SEC-02 DB-level append-only for `audit_logs`/`plan_versions` (Medium); SEC-03 HSE reference register or second signatory; SEC-04 availability shows other plans' codes to auditor/fleet/admin; SEC-05 throttles on fleet/crew/cargo-rule mutations; SEC-06 list-shape for `planned_qty`/`proposed_change`; SEC-07 `.env.example` APP_DEBUG=false; SEC-08 accepted 2026-12-08 (decider ≠ requester only; APR-0005 addendum); SEC-09/10 lock re-checks and audit quirks — see `docs/security/T-035-SECURITY-REVIEW.md` | security (T-035) |
| Follow-up | Show the last reject/cancel reason on the plan (today only in the audit log); notify on active-plan cancellation | QA/security (T-027) |
| Follow-up | T-033 (QA): warehouse viewers see crew names in plan trips (`PlanResource` crew.name) although `/crew` is 403 for them — **decided 2026-12-08 (user, on recommendation): keep** — warehouse needs the driver/crew names and plate to hand over goods and check the Surat Jalan; phone and licence stay hidden (crew PII only to fleet maintainers); version history names crew from the plan's current trips + active crew list (inactive crew no longer on the plan show as "crew member"); split/other change kinds API-only in the UI; tabs/forms lack `aria-invalid`; frontend flows covered by T-036 | QA (T-033) |
| T-023 decision | Separation of duties is per plan, not per role combination: a user holding planner+manager may approve plans they neither built nor submitted. Permission catalog documents roles; enforcement is in the Policies | orchestrator |
| T-022 decision | `planned_qty` stays jsonb as approved in schema v0.2 (no `shipment_items` table for MVP); revisit if partial-delivery reporting needs SQL aggregation | backend, recorded by orchestrator |

## 8. Sprint Report (fill at close)
| Metric | Value |
|---|---|
| Tasks done / planned | — / 21 |
| Total cost (USD) | $0 (subscription mode) |
| Cost per completed task (tokens) | — |
| First-pass success rate | — |
| Tasks escalated to human | — |

## 9. Progress Log
| Date | Update |
|---|---|
| 2026-12-08 | Plan Builder vehicle drawings (user request) on `feat/plan-truck-visual`, frontend only: each trip shows its vehicle drawn by type (box truck, wingbox, pickup, van, tanker, gas-cylinder truck; dashed outline when no vehicle) and goods are dragged into its cargo space; every shipment appears as a block in the request's colour, as wide as its share of the binding capacity (weight or volume), with code and quantity; fill % on the drawing, red "Overloaded" when over; cargo space highlights while dragging. Waiting cards carry the matching colour. Playwright: drag-drop regression 15/15, vehicle drawings 6/6. SEC-08 accepted (APR-0005 addendum). |
| 2026-12-08 | T-035 done on `sec/T-035-security-review` (independent security-engineer agent, read-only review + black-box probes): `docs/security/T-035-SECURITY-REVIEW.md`, verdict PASS WITH CONDITIONS. High SEC-01 (cargo-rule HSE gate bypassed with `1`/`"1"`/`0` instead of JSON booleans, reproduced) fixed in `CargoCompatibilityRuleController` by converting the flags to booleans after validation; regression `CargoRuleHseGateTest` (9 cases, 6 fail without the fix). Other findings Medium/Low/Info, open as follow-ups (§7a). All §7a security rows verified implemented (append-only caveat SEC-02). 413 tests, pint clean. |
| 2026-12-08 | T-034 done on `test/T-034-planning-tests` (written by an independent qa-engineer agent, tests only): traceability table `docs/testing/T-034-TRACEABILITY.md` maps every §3 Gherkin line and §7a T-025..T-028 row to its tests (§3: 32 lines — 23 already covered, 12 of them strengthened, 8 added, 1 gap = T-032 UI → T-036; §7a: 14 covered/added, 2 gaps). New: `PlanningRbacMatrixTest` (every fleet/plan/plan-change/cargo-rule endpoint × 9 roles, inactive users, anonymous), `PlanStateTransitionMatrixTest` (5 states × 8 actions incl. request status side effects, 422 input, 409 stale actions), `CargoRuleMatrixTest` (every cargo-class pair and class × vehicle eligibility), `PlanGherkinGapsTest` (HTTP-level unsafe-assignment rows, 90/110 split, time-window warning acknowledgement, missing driver/vehicle/schedule, consolidation → all planned, maintenance vehicle, audit actors, validate throttle). No app bug found. 404 tests (was 228), pint clean. Open: real lock races need two PostgreSQL connections (not provable on SQLite); change-endpoint throttles untested (same limiter proven on validate); `PlanStatus::Superseded` is never set by the app; the throttle limiter is shared across a user's throttled routes. |
| 2026-12-08 | T-033 done on `feat/T-033-plan-screens`: `/plans` list (status filter in the URL, managers start on awaiting approval, cursor paging, Plans nav link) and `/plans/:id` detail — header with creator/submitter/approver, last reject/cancel reason (`lastDecision` from the audit log, closes the T-027 follow-up), actions per role and state mirroring the policies (approve/reject only for a manager who neither created nor submitted; cancel; open in builder; request change on active plans), tabs Plan (constraint check, trips, shipments) / Change requests (proposal in plan terms with current values, approve → v+1, reject with reason, withdraw own; stale requests on an older base version say they can only be rejected or withdrawn) / Versions (`GET /plans/{id}/versions`, newest first, change kind + reason, diff of trips and shipment quantities against the previous version, snapshot). Change form for vehicle, crew, schedule (WIB) and quantity, pinned to `base_version`, 422 field/constraint errors and warning acknowledgement, 409 reload. Backend: `versions` endpoint, actor ids/names and `lastDecision` on the plan resource. QA PASS WITH CONDITIONS → fixed: version snapshots leaked `other_trip` of other plans to non-builders (now redacted like the detail, regression test); approver now sees the proposed plate/crew/qty next to the current ones; version diff covers quantities, removed trips and new shipments; crew names in history also from the plan's trips; header separates first approval from the current version's approver; helper picker no longer lists drivers; tabs use tablist/tab/tabpanel. 228 backend tests; pint, lint (2 pre-existing warnings) and build clean; Playwright smoke 17/17 (Asia/Jakarta) plus QA's role × state matrix (8 users × 5 states), stale change, 409/422 paths and America/New_York run against a throwaway SQLite backend. T-032 merged via PR #15. |
| 2026-12-05 | T-032 done on `feat/T-032-plan-builder`: `/plans/new?requests=…` (from the queue) and `/plans/:id/edit`. Requests start as one shipment each, consolidated on one trip; split adds a shipment taking the open quantity; shipments go to trips by dropdown (D-03); per-line planned/requested balance; trips with vehicle, driver, helpers, date/shift/times (departure sets the trip date), ordered jobs and stops (generated from the shipments' request locations, editable); add/remove requests (validated, not planned) and trips. Save draft (POST/PATCH with `expected_updated_at`, 409 → reload) returns the server check (D-02), shown in the constraint panel and next to each trip/shipment; Re-check via `/validate`; client load preview vs capacity; submit only when saved, unchanged and error-free, warnings acknowledged; read-only once submitted. Replaces the T-030 placeholder. QA PASS WITH CONDITIONS → fixed: backend `PlanRequest` checked crew and job uniqueness across all trips (one driver on two trips gave a raw 422) — now per trip, and a cross-trip clash is saved and reported as `CREW_DOUBLE_BOOKED` (D-02); submit accepts `expected_updated_at` (409 when stale) and the builder sends it, reloading the latest version on 409/422; times entered and shown in WIB (Asia/Jakarta) regardless of the browser zone; 422 paths shown as "Trip 2, crew 1: …"; split stays on its source trip; negative quantities blocked, balance rounded; inputs locked while saving; acknowledgement reset by Re-check; request-level findings on the request card; save announced. 224 backend tests; lint + build clean; Playwright end-to-end 18/18 with the browser in Asia/Jakarta, UTC and America/New_York. T-031 merged via PR #14. |
| 2026-12-05 | T-031 done on `feat/T-031-fleet-ui`: `/fleet/vehicles` list (status/ownership/type filters in the URL, capacity, eligible cargo, status badges, cursor paging) and detail/create/edit (field-level 422 errors, status change with note, availability check per date/shift with booked vs tentative conflicts); `/fleet/crew` list (role/active filters; phone and licence columns only for fleet maintainers, as the API returns them) and create/edit (licence required for drivers, deactivate instead of delete). Read-only views for planner/manager/auditor; Fleet nav link in `Layout.jsx`. Driver-app login linking not in the UI yet (existing links kept). QA PASS WITH CONDITIONS → fixed: availability asked afresh on every Check and after a status change; list-item errors (`equipment.0`, `capacity_dims.*`) shown at their field; detail pages no longer retry 4xx (friendly 404/403 instead of model names); create URLs refused for non-maintainers; logout clears the query cache so no crew PII stays in memory for the next user (`AuthContext.jsx`); null-safe plan status. Lint + build clean; Playwright smoke 22/22 against a throwaway SQLite backend. T-030 merged via PR #13. |
| 2026-12-05 | T-030 done on `feat/T-030-queue-ui`: `/queue` page (SCR-02) on `GET /requests` — filters kept in the URL (status, type, dept, region debounced, needed-by, in plan, priority chips, overdue, emergency, sort), priority/emergency (pulsing) and overdue badges, requested vs operational priority, linked plan, age, cursor Previous/Next, Validate link for in-review rows, Plan per row and multi-select (validated, not in a live plan) → `/plans/new?requests=…` (placeholder until T-032). QA PASS WITH CONDITIONS → fixed: selection cleared on filter change and visible-but-unplannable rows never handed off; region input stays in step with the URL (1 character clears the filter with a hint, Back/Forward re-sync); needed-by date sent as end of the planner's local day in UTC; typed filters replace history; no retries on 4xx/5xx; unknown status shown as custom; table caption/scope, aria-live count, row-specific button labels; backend `dueBefore`/`dueAfter` validated (422, was 500). Lint + build clean; Playwright smoke 21/21 against a throwaway SQLite backend; 221 backend tests. T-029 merged via PR #12. |
| 2026-12-05 | T-029 done on `feat/T-029-queue-api`: `GET /requests` filters dept, priority list, overdue, region, inPlan; queue sorts `priority`/`needed_by` with cursor pagination over a derived table; `linkedPlan` per row; logic moved to `RequestListQuery`. Region has no master data yet, so it searches location name/address text (provisional — a region/area master can replace it without changing the parameter). T-028 merged via PR #11. QA PASS WITH CONDITIONS → fixed: `overdue` excludes closed/cancelled/rejected; `inPlan`/`linkedPlan` ignore cancelled shipments and pick deterministically; LIKE escape `!` instead of a backslash. Accepted: `limit` > 100 now 422 (was capped), region text search is unindexed (fine at 20–100 requests/day). 220 tests (incl. QA regression file). |
| 2026-12-05 | T-028 done on `feat/T-028-plan-changes`: `POST /plans/{id}/changes` with targeted operations per kind (vehicle, crew, schedule, qty, split, other), dry-run against the plan (422 on reference or constraint errors, warnings acknowledged), pinned to `base_version` (409 when the plan moved on); `POST /plan-changes/{id}/approve|reject|cancel`, `GET /plans/{id}/changes`, `GET /plan-changes/{id}`; approval re-applies under lock and re-runs the engine, bumps plan version and writes the next snapshot; manager ≠ requester; plan cancel closes pending changes; `PlanChangeRequested`/`PlanChangeDecided` events for T-010. PATCH on an active plan stays 403 per API-SPEC status semantics (Gherkin said 409). T-027 merged via PR #10. QA + security PASS WITH CONDITIONS → fixed: only pending shipments whose jobs are on unstarted trips can be moved, added or dropped (incl. trip cancel); plan cancel audits each closed change and emits `PlanChangeDecided`; duplicate crew member → 422 (was 500); no-op changes refused; departure must be on the trip date; max 20 pending changes per plan, smaller caps; decider's manager role re-read under lock; Gherkin PATCH line aligned to 403. 208 tests (incl. QA regression file). |
| 2026-12-04 | Draft created by project-manager; awaiting gate S8 approval and decisions D-01..D-10. |
| 2026-12-04 | T-027 done on `feat/T-027-plan-lifecycle`: validate/submit/approve/reject/cancel; locks + re-checks (requests, engine; vehicles/crew on approve); errors block, warnings need acknowledgement; manager-only approval with SoD; requests → planned on approval and back to validated on cancel; plan_versions v1 snapshot incl. violations; 409 on races; other plans' trip codes hidden from non-builders. T-026 merged via PR #9. QA + security PASS WITH CONDITIONS → fixed: SoD re-checked on the locked row incl. editors, approve requires the reviewed version (`expected_updated_at`), cancel never reverts requests of other live plans; user decision APR-0007 (draft plans hold vehicles/crew only tentatively → warnings). 176 tests. |
| 2026-12-04 | T-026 done on `feat/T-026-plan-builder`: `GET/POST/PATCH /plans` (draft document: shipments split request lines, trips consolidate shipments with vehicle/crew/schedule/stops); shared `CodeSequence` for DR/DP/SHP/TRIP codes; requests must be validated and in one live plan only; structural errors 422, constraint violations saved and returned (D-02); server-side codes/status/actors, driver_id from crew; no crew PII. T-024/T-025 merged via PR #7/#8. QA + security PASS WITH CONDITIONS → fixed: requests locked and re-checked in the save transaction, optimistic concurrency on PATCH (`expected_updated_at`, 409), stable SHP/TRIP codes via keys, job→shipment ids in the response, schedule order validated, notes clearable, rate limits. 161 tests. |
| 2026-12-04 | T-025 done on `feat/T-025-constraint-engine` (based on T-024): `PlanConstraintChecker` — capacity weight/volume, cargo eligibility, fail-closed compatibility matrix, vehicle availability via `VehicleAvailability`, crew clashes via `trip_crew`, no-unassigned-job checks, split quantity integrity (errors); time window, deadline, unknown weight (warnings). `/cargo-rules` list + manager-only PATCH with audit. QA + security PASS WITH CONDITIONS → fixed; user decisions recorded in APR-0006 (HSE reference for relaxing gas/B3 pairs and sign-off, unknown weight blocks, provisional resets on change); cancelled trips/shipments ignored, shipment on two trips and duplicate lines flagged, stable order, rule matrix loaded once. 146 tests. |
| 2026-12-04 | T-024 done on `feat/T-024-fleet-api`: vehicles/crew list, create, update (no delete), vehicle status endpoint, availability with date/shift conflicts; FormRequests authorize via policies; audited (no PII). QA + security PASS WITH CONDITIONS → fixed: `VehicleAvailability` service (shared with T-025/T-026), crew PII only for fleet maintainers, login link only to active drivers, licence on role change, validated filters/limit; 117 tests. T-023 merged via PR #6. |
| 2026-12-04 | T-023 done on `feat/T-023-planning-rbac`: policies for plans, plan changes, cargo rules, fleet (role-based, registered in AppServiceProvider); permission catalog aligned, admin excluded from manager-only decisions; demo fleet coordinator + auditor (demo users never seeded in production); 98 tests (RBAC matrix per role, inactive users, closed statuses, SoD edge cases). Security + QA review PASS WITH CONDITIONS → fixed. T-022 merged via PR #5 (PostgreSQL CI green). |
| 2026-12-04 | T-022 done on `feat/T-022-plan-tables`: 9 planning tables + fail-closed cargo matrix; 62 tests; backend & security review PASS WITH CONDITIONS → fixed (matrix redesign, indexes, append-only versions, extra tests, PostgreSQL CI job); carry-forward requirements in §7a. Batch 1 (T-002, T-020, T-021) merged via PR #2–#4. |
| 2026-12-04 | Gate S8 approved by user (APR-0005): all recommendations D-01..D-09 adopted, D-05 strict cargo rules, D-06 manual entry + synthetic seed, D-10 3 weeks. |
| 2026-12-04 | Orchestrator review: T-002 made local-first (no git remote yet, no Vitest in frontend); T-023 paths corrected (no `Domain/Authorization`); T-025 extended with vehicle/crew double-booking (errors) and time-window/deadline (warnings) per concept §7.3. |
