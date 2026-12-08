# API Specification: DMS Internal API

| Field | Value |
|---|---|
| API version | v1.0.0-draft (`/api/v1`) |
| Document version | 0.7-draft (see §8) |
| Status | Frozen direction (approved via APR-0002); openapi.yaml to be generated at Stage 8/9 |
| Base URL | `/api/v1` (same host as SPA) |
| Owner | backend-engineer |
| OpenAPI file | ./openapi.yaml (to be generated at Stage 8/9) |

## 1. Overview
REST API for the DMS SPA (requesters, planners, warehouse, admin, manager) and driver mobile routes. External systems (ERP, Asset_Tracker) consume dedicated inbound endpoints under `/api/v1/integrations/*` and receive outbound events via the outbox (ADR-0003).

## 2. Conventions
- JSON, UTF-8. **Responses** use `camelCase` fields; **request bodies** use `snake_case` (Laravel validation keys), e.g. `emergency_reason`, `items[].cargo_class`, `locations[].time_window_start`
- Routes are served under `/api/v1` (T-020, APR-0005 D-09)
- Timestamps ISO 8601 UTC; display TZ Asia/Jakarta
- IDs: UUIDv7 internally; human numbers (`DR-000123`) exposed as `code`
- Pagination: cursor-based `?cursor=&limit=` → `meta.nextCursor`
- `Idempotency-Key` header required on POST creates
- Filtering: `?status=`, `?type=`, `?departmentId=`, `?priority=`, `?dueBefore=` etc. per resource

## 3. Authentication & Authorization
- Sanctum bearer token; roles: `requester`, `approver` (dept head), `planner`, `fleet_coordinator`, `warehouse`, `driver`, `admin`, `manager`, `auditor`
- Permissions enforced server-side via policies; drivers only access own assigned trips (`driver` scope)
- Every write endpoint lists required permission below

## 4. Standard Error Format
```json
{ "error": { "code": "VALIDATION_FAILED", "message": "...", "details": [{"field":"qty","issue":"required"}], "correlationId": "..." } }
```
| HTTP | code | When |
|---|---|---|
| 400 | VALIDATION_FAILED | Input invalid |
| 401 | UNAUTHENTICATED | Bad/missing token |
| 403 | FORBIDDEN | Lacks permission / not your trip |
| 404 | NOT_FOUND | Missing or not visible |
| 409 | CONFLICT | Illegal state transition / duplicate / stale tripVersion |
| 422 | BUSINESS_RULE_VIOLATION | Hard constraint fail (capacity, cargo compat) |
| 429 | RATE_LIMITED | Too many requests |
| 500 | INTERNAL_ERROR | Unexpected |

## 5. Endpoints

### 5.1 Requests (`/requests`)
| Method & path | Permission | Purpose |
|---|---|---|
| `POST /requests` | requester | Create DR (FR-001); `Idempotency-Key`; `is_emergency` requires `emergency_reason`; `items[].cargo_class` (default `general`), `locations[].time_window_start/end` (`HH:mm`, end after start) |
| `GET /requests` | requester (own), approver (own dept), planner/manager/admin/auditor (all) | List and Distribution queue (FR-010, T-029). Filters: `status` (comma list), `type` (type code), `dept` (department code), `priority` (comma list), `emergency`, `dueBefore`/`dueAfter`, `overdue` (needed_by in the past; closed/cancelled/rejected excluded), `region` (2-100 chars, case-insensitive text in a location's name or address — no region master yet), `inPlan` (0/1: a non-cancelled shipment in a draft/pending/active plan). `sort`: `created` (default, newest first), `priority` (emergency, urgent, high, normal, low, then earliest `needed_by`, none last), `needed_by` (earliest first, none last, then priority). Cursor pagination `limit` 1-100 (`meta.next_cursor`); invalid sort/limit/region/overdue/inPlan → 422. Each row has `linkedPlan {id, code, status}` or null |
| `GET /requests/{id}` | owner or distribution roles | Detail + status timeline |
| `PATCH /requests/{id}` | owner while `Revision` | Revise (request type and emergency flag are fixed after creation) |
| `POST /requests/{id}/submit` | owner | Submit for approval |
| `POST /requests/{id}/approve` | approver (dept head) | Approve/reject w/ note (FR-003). Implemented as `POST /requests/{id}/decide` `{action: approve|reject|revision, note}`; only while `submitted`; approve → `in_review` |
| `POST /requests/{id}/validate` | planner/manager/admin (never own request) | Distribution validation (FR-007) `{decision: validate|reject|revision, priority, note}`; validate → `validated` with operational priority; reject/revision require note |
| `POST /requests/{id}/emergency-approve` | manager (never own request) | Expedited path (FR-004) from `submitted`/`in_review` → `validated`; audit action `request.emergency_approved` |
| `POST /requests/{id}/request-revision` | planner | Return for revision (FR-005) — served by `/decide` (`action: revision`, dept head) and `/validate` (`decision: revision`, Distribution); no separate route |
| `POST /requests/{id}/cancel` | owner/planner | Cancel w/ reason |
| `GET /requests/{id}/history` | owner/distribution | Audit timeline |

### 5.2 Distribution Plans (`/plans`)
| Method & path | Permission | Purpose |
|---|---|---|
| `POST /plans` | planner/manager | Create a **draft** from a document (T-026): `notes`, `shipments[] {key, distribution_request_id, planned_qty[] {request_item_id, qty>0}}`, `trips[] {vehicle_id?, trip_date, shift?, scheduled_depart_at?, planned_arrival_at?, planned_return_at?, crew[] {crew_member_id, role} (a member once per trip; the same member on two trips is saved and reported as CREW_DOUBLE_BOOKED), shipment_keys[] (job order; once per trip), stops[] {role depot/pickup/delivery/service_point/return, label, request_location_id?, planned_arrival_at?}}`. Requests are those of the shipments; each must be `validated` and not in another draft/pending/active plan. 422 for structural errors only; constraint violations are saved and returned in `validation {errors, warnings, violations[]}` (D-02). Codes `DP-`/`SHP-`/`TRIP-`, status, version, actors and `trips.driver_id` (from the driver crew row's login) are server-side. Requests are locked and re-checked inside the save transaction (concurrent saves cannot plan one request twice). Rate limit 30/min |
| `GET /plans`, `GET /plans/{id}` | planner/manager/admin/auditor/fleet_coordinator/warehouse | List (`?status=&limit=`) / detail with shipments, trips (vehicle, crew names, jobs, stops), `validation`, actor ids and names (`createdById`, `submittedById/By`, `approvedById/By` — first approval), `lastDecision {action: rejected|cancelled, note, at, by}` from the audit log; no crew PII; `context.other_trip` removed for non-builders (T-033) |
| `GET /plans/{id}/versions` | plan viewers | Approved versions newest first (max 100): `version`, `createdAt`, `createdBy` (approver), `change` (the change request that produced it, null for v1), `snapshot` (codes, crew ids, quantities, `violations_at_approval` with `other_trip` removed for non-builders) (T-033) |
| `PATCH /plans/{id}` | planner/manager while `draft` | Same document plus required `expected_updated_at` (the plan's `updatedAt` as last read; stale → **409**). Replaces the draft's shipments and trips (drafts are not executed work; ids change). Codes stay stable when an item's `key` is its existing code — the response returns `key` for shipments and trips and `shipmentId`/`shipmentKey` on jobs. `notes: null` clears notes. `planned_arrival_at ≥ scheduled_depart_at`, `planned_return_at ≥ both`. Non-draft → 403 (D-01); status race → 409. Rate limit 60/min |
| `POST /plans/{id}/validate` | planner/manager (draft or pending) | Run the constraint engine → `{errors, warnings, violations[]}` |
| `POST /plans/{id}/submit` | planner/manager, draft | `{acknowledge_warnings?, expected_updated_at?}` (when given, a draft changed since → **409**; the Plan Builder always sends it). Under lock: requests re-checked (409 if changed), engine re-run — any error → 422 `{message, validation}`; warnings → 422 unless acknowledged. → `pending_approval`; `submitted_by/at` from the session |
| `POST /plans/{id}/approve` | manager, never the plan's creator, submitter or any editor | `{note?, expected_updated_at}` (required — the version reviewed; changed since → 409). Under lock (plan, requests, vehicles, crew): requests re-checked (409), engine re-run — any error → 422. → `active`; trips `planned`; requests `validated → planned`; immutable `plan_versions` v1 snapshot incl. violations at approval. Audited |
| `POST /plans/{id}/reject` | manager, same SoD as approve | `{note}` required → back to `draft` (submitted_by cleared). Audited |
| `GET /plans/{id}/changes`, `GET /plan-changes/{id}` | plan viewers | Change requests of a plan (latest first, max 100) / one change: `kind`, `source`, `status`, `reason`, `baseVersion`, `proposedChange`, requester, decider, `decisionNote`, `resultingPlanVersion` |
| `POST /plans/{id}/changes` | planner/manager, `active` plan | Controlled change (FR-017, T-028): `{kind, reason (≥5), base_version, acknowledge_warnings?}` plus targeted sections — `trips[] {trip_id, vehicle_id?, crew[]?, trip_date?, shift?, scheduled_depart_at?, planned_arrival_at?, planned_return_at?, stops[]?, shipments[]? (job order: shipment ids or new keys), cancel?}`, `shipments[] {shipment_id, planned_qty[]}`, `new_shipments[] {key, distribution_request_id (already in the plan), planned_qty[]}`, `new_trips[] {vehicle_id, trip_date, …, crew[], stops[], shipments[]}`. Allowed per kind: `vehicle` → trips.vehicle_id; `crew` → trips.crew; `schedule` → trips date/shift/times/stops; `qty` → shipments; `split` → shipments, new_shipments, trips.shipments/cancel, new_trips; `other` → all. Only trips not yet started (`planned`/`assigned`) and `pending` shipments. The change is dry-run against the plan: reference/kind problems → 422 (field errors), constraint errors → 422 `{message, validation}`, warnings → 422 unless acknowledged; `base_version` ≠ plan version → 409. Created `pending`; the plan is unchanged. Rate limit 30/min |
| `POST /plan-changes/{id}/approve` | manager ≠ requester | `{note?}`. Under lock (plan → change → requests → vehicles → crew): change still `pending` and plan still `active` at `base_version` (else 409), change re-applied (no longer applicable → 409), engine re-run — any error → 422 and the change stays pending. Plan `version` + 1, next `plan_versions` snapshot with `change {id, kind, reason, requested_by, decided_by, from_version}`, `resultingPlanVersion` set. Audited (`plan_change.approved`, `plan.changed`); `PlanChangeDecided` event for notifications (T-010) |
| `POST /plan-changes/{id}/reject` | manager ≠ requester | `{note}` required → `rejected`. Audited |
| `POST /plan-changes/{id}/cancel` | requester | `{note?}` → `cancelled` (withdrawn). Cancelling the plan also cancels its pending changes |
| `POST /plans/{id}/cancel` | planner/manager (draft/pending), manager only (active) | `{note}` required. Trips and shipments → `cancelled`; for an active plan its requests return `planned → validated` (validation record kept) and the action is refused (409) once any trip is under way. Audited |
| — | — | Status semantics for lifecycle actions: an action not allowed in the plan's current state → **403** (policy); a state change by someone else between reading and acting → **409**; constraint errors / unacknowledged warnings → **422** with `validation` |

### 5.3 Shipments & Surat Jalan (`/shipments`, `/surat-jalan`)
| Method & path | Permission | Purpose |
|---|---|---|
| `GET /shipments` | warehouse/planner/admin | Pick list w/ filters |
| `GET /shipments/{id}` | warehouse/distribution | Detail: DR link, planned vs actual qty |
| `POST /shipments/{id}/confirm-qty` | warehouse | Confirm actual picked qty (FR-031); deviation → auto change request |
| `POST /shipments/{id}/ready` | warehouse | Mark goods ready |
| `POST /shipments/{id}/surat-jalan` | warehouse | Issue SJ doc (FR-032); returns PDF/print payload |
| `GET /surat-jalan/{id}` | warehouse/admin | SJ document data |
| `POST /surat-jalan/{id}/void` | admin | Void SJ w/ reason (audit) |

### 5.2a Cargo compatibility matrix (`/cargo-rules`) — T-025
| Method & path | Permission | Purpose |
|---|---|---|
| `GET /cargo-rules` | planner/manager/admin/auditor/fleet_coordinator | Full pair matrix: `pair`, `isAllowed`, `severity` (when not allowed), `isProvisional`, `note`, `updatedBy` |
| `PATCH /cargo-rules/{id}` | manager only | `{is_allowed?, severity?, is_provisional?, note (required, ≥10 chars)}`; pair is immutable; audited with previous values. APR-0006: relaxing a pair with `pressurized_gas`/`liquid_gas`/`hazardous` (allow, or error→warning) and setting `is_provisional=false` require an HSE reference `HSE-YYYY-NNN` in the note (else 422); changing `is_allowed`/`severity` without one sets `is_provisional=true`. No POST/DELETE (matrix fixed by migrations, fail closed) |

Constraint engine (`PlanConstraintChecker`, used by validate/submit/approve and the plan detail; non-builder viewers do not receive `context.other_trip`) returns `violations[]` of `{code, severity, message, entity{type,id,code}, context}`. Error codes: `CAPACITY_WEIGHT`, `CAPACITY_VOLUME`, `CARGO_NOT_ELIGIBLE`, `CARGO_INCOMPATIBLE` (or warning if the rule's severity is warning), `VEHICLE_UNAVAILABLE`, `VEHICLE_DOUBLE_BOOKED`, `CREW_DOUBLE_BOOKED`, `CREW_INACTIVE`, `TRIP_NO_VEHICLE`, `TRIP_NO_DRIVER`, `TRIP_MULTIPLE_DRIVERS`, `TRIP_NO_SCHEDULE`, `TRIP_NO_JOBS`, `SHIPMENT_NOT_ON_TRIP`, `SHIPMENT_ON_MULTIPLE_TRIPS`, `QTY_MISMATCH`, `INVALID_SHIPMENT_LINE`, `WEIGHT_UNKNOWN` (APR-0006). Warning codes: `TIME_WINDOW_MISSED`, `DEADLINE_MISSED` (once per request per trip), `VOLUME_UNKNOWN` (only when a trip's volume data is partial), `VEHICLE_TENTATIVELY_BOOKED` / `CREW_TENTATIVELY_BOOKED` (clash with another **draft** plan — APR-0007; clashes with submitted/active plans are the `*_DOUBLE_BOOKED` errors). Entity types: `trip`, `shipment`, `request`, `stop`. Cancelled/closed trips and cancelled shipments are ignored; output order is stable (trip date, departure, code). Load model: `request_items.weight_kg`/`volume_m3` are line totals; a shipment carries its share by quantity.

### 5.4 Fleet (`/vehicles`, `/crew`)
| Method & path | Permission | Purpose |
|---|---|---|
| `GET /vehicles`, `GET /vehicles/{id}` | read: fleet_coordinator/admin/planner/manager/auditor | List (`?status=a,b&ownership=&type=&limit=1..100&cursor=`; invalid filter → 422) / detail |
| `POST /vehicles`, `PATCH /vehicles/{id}` | fleet_coordinator/admin | Vehicle master (FR-020): `plate_no` (unique), `type`, `ownership` own/rental/vendor, `capacity_weight_kg` > 0, `capacity_volume_m3`, `capacity_dims{length_m,width_m,height_m}`, `equipment[]`, `eligible_cargo[]` (≥1 known cargo class). `status` is ignored here |
| `POST /vehicles/{id}/status` | fleet_coordinator/admin | `{status: available\|maintenance\|downtime\|retired, note}` (FR-022); `assigned` is system-set; audited |
| `GET /vehicles/{id}/availability?date=YYYY-MM-DD&shift=` | read roles | `{available, vehicleStatus, conflicts[] {tripCode, planCode, planStatus, committed, ...}}` — trips of live plans holding the vehicle that date/shift; only `committed` (submitted/active plan) conflicts make `available` false (APR-0007) (trip without shift blocks the whole day; cancelled/closed ignored; vehicle status `available` or `assigned` counts as usable — `assigned` only means it has trips; maintenance/downtime/retired → unavailable). Same rules as `VehicleAvailability` service used by planning |
| `GET /crew`, `GET /crew/{id}` | read roles | List (`?role=&active=0\|1&limit=1..100`) / detail. `phone`, `licenseNo`, `userId` returned only to fleet_coordinator/admin; others get `hasLogin` |
| `POST /crew`, `PATCH /crew/{id}` | fleet_coordinator/admin | Crew master (FR-021): `name`, `role` driver/helper/crew, `phone`, `license_no` (required for new drivers), `user_id` (optional unique link to an **active user with the driver role**), `is_active`. A driver (new or via role change) needs `license_no`. Audit omits phone/licence |
| — | — | No DELETE routes: vehicles are retired, crew deactivated (405) |

### 5.5 Trips & Driver Execution (`/trips`, `/driver/*`)
| Method & path | Permission | Purpose |
|---|---|---|
| `GET /trips` | planner/admin/manager | Trip board w/ per-stop status |
| `GET /trips/{id}` | planner/admin/assigned driver | Trip detail |
| `POST /trips/{id}/assign` | planner | Assign vehicle+crew+schedule+stop order (FR-012/023) |
| `POST /trips/{id}/dispatch-check` | admin/planner | Verify loading+docs → `Ready` (FR-033) |
| `POST /trips/{id}/depart` | driver/admin | Trip → In Transit |
| `POST /trips/{id}/return` | driver/admin | Trip → Returned |
| `POST /trips/{id}/cancel` | planner/manager | Cancel w/ cascade handling |
| `GET /driver/trips` | driver | Own assigned trips (today/upcoming) |
| `GET /driver/trips/{id}` | driver (assigned only) | Trip + ordered stops (FR-040/044) |
| `POST /driver/stops/{stopId}/arrive` | driver | Timestamp arrival |
| `POST /driver/stops/{stopId}/complete` | driver | Result + actual qty + exception (FR-041) |
| `POST /driver/stops/{stopId}/evidence` | driver | Upload photo/signature refs (FR-042) |
| `POST /driver/events/sync` | driver | Batch replay of queued events (ADR-0004) |

### 5.6 Reconciliation & Closure (`/reconciliation`)
| Method & path | Permission | Purpose |
|---|---|---|
| `GET /reconciliation` | admin | Queue of completed/returned trips awaiting recon |
| `GET /reconciliation/{requestId}` | admin | Plan-vs-actual comparison (FR-050) |
| `POST /reconciliation/{requestId}/variances/{vid}/resolve` | admin/warehouse | Resolve variance w/ disposition |
| `POST /requests/{id}/close-check` | admin | Evaluate closure checklist → returns blockers |
| `POST /requests/{id}/close` | admin | Close DR (cascades shipment/trip) + enqueue ERP emission (FR-051/054) |
| `GET /assets/movements` | warehouse/admin | Movement log incl. Asset_Tracker refs (FR-053) |

### 5.7 Reporting (`/reports`)
| Method & path | Permission | Purpose |
|---|---|---|
| `GET /reports/kpis` | manager/admin | KPI values for period + filters (FR-061) |
| `GET /reports/kpis/definitions` | all | Versioned KPI formulas (FR-062) |
| `GET /reports/trips`, `/reports/cost` | manager | Drill-down datasets |

### 5.8 Integrations (`/integrations/*`)
| Method & path | Permission | Purpose |
|---|---|---|
| `POST /integrations/erp/business-references` | ERP service token | Register SO/PO refs for DR linking (FR-006) |
| `POST /integrations/events` | ERP/AT service token | Inbound events (e.g., asset status change) |
| `GET /integrations/outbox` | admin | Outbound queue status (ops monitoring) |
| `POST /integrations/outbox/{id}/replay` | admin | Manual replay dead-letter |

### 5.9 Admin (`/admin`)
| Method & path | Permission | Purpose |
|---|---|---|
| `GET/POST/PATCH /users`, `/roles` | admin | User & role management |
| `GET /audit-logs` | admin/auditor | Audit trail query (FR-055) |
| `GET/PUT /settings/request-types` | admin | Job category config (FR-001 extensibility) |

## 6. Webhooks / Events (outbound, via outbox)
| Event | Payload summary | Consumers |
|---|---|---|
| `request.status_changed` | requestId, code, from, to | ERP |
| `trip.completed` | tripId, stops summary | ERP, dashboards |
| `pod.captured` | shipmentId, evidence refs | ERP |
| `asset.movement_recorded` | assetRef, from, to, qty/serials | Asset_Tracker |
| `closure.completed` | requestId, reconciliation summary | ERP |

## 7. Versioning & Deprecation
- `/api/v1` frozen at S5; breaking changes → `/api/v2`; old version ≥ 6 months with `Deprecation`/`Sunset` headers.

## 8. Change Log
| Version | Date | Change |
|---|---|---|
| 0.7-draft | 2026-12-04 | T-027: plan lifecycle endpoints; approve requires `expected_updated_at`; APR-0007 tentative bookings |
| 0.6-draft | 2026-12-04 | T-026: plan builder endpoints as implemented (incl. review fixes: optimistic concurrency, stable codes via keys, request lock) |
| 0.5-draft | 2026-12-04 | T-025: cargo rules endpoints and constraint violation codes; APR-0006 governance; review fixes |
| 0.4-draft | 2026-12-04 | T-024: fleet endpoints detailed as implemented (incl. review fixes: PII visibility, login-link rule, validated filters/limit) |
| 0.3-draft | 2026-12-04 | T-020: routes now served under `/api/v1` |
| 0.2-draft | 2026-12-04 | Audit follow-up: request bodies are snake_case; `/decide` body field is `action`; validate permission incl. admin; PATCH only in `Revision`; version header split into API vs document version |
| 0.2-draft | 2026-12-04 | APR-0004: `/validate` endpoint; emergency reason; cargo class & time window fields; documented `/decide` as implemented form of approve/request-revision |
| 0.1-draft | 2026-12-03 | Initial endpoint map from PRD/SYSTEM-FLOW |
