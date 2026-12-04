# ERD & Schema: Distribution Management System (DMS)

| Field | Value |
|---|---|
| Stage | 6 — Database Engineering |
| Version | 0.3 |
| Author | database-engineer |
| Engine | PostgreSQL 16 |
| Status | Approved (v0.1 APR-0003; v0.2 APR-0004; v0.3 refinements within APR-0005 scope) |
| Inputs | PRD-0001 v0.3, SRS-0001, ARCHITECTURE v0.1, API-SPEC 0.2-draft, APR-0004 |

## 1. ERD
```mermaid
erDiagram
  DEPARTMENT ||--o{ DISTRIBUTION_REQUEST : submits
  USER ||--o{ DISTRIBUTION_REQUEST : requests
  DISTRIBUTION_REQUEST ||--|{ REQUEST_ITEM : has
  DISTRIBUTION_REQUEST ||--o{ REQUEST_APPROVAL : routed_to
  DISTRIBUTION_REQUEST ||--o{ SHIPMENT : splits_into
  DISTRIBUTION_PLAN ||--|{ SHIPMENT : defines
  DISTRIBUTION_PLAN ||--o{ PLAN_TRIP : assigns
  SHIPMENT ||--o| TRIP_JOB : executed_by
  TRIP ||--|{ TRIP_JOB : contains
  TRIP ||--|{ TRIP_STOP : visits
  VEHICLE ||--o{ TRIP : performs
  CREW_MEMBER ||--o{ TRIP_CREW : staffs
  TRIP ||--|{ TRIP_CREW : crewed_by
  DISTRIBUTION_PLAN ||--o{ PLAN_CHANGE_REQUEST : changed_by
  SHIPMENT ||--o| SURAT_JALAN : documented_by
  SHIPMENT ||--o{ POD : proven_by
  DISTRIBUTION_REQUEST ||--o{ RECONCILIATION : checked_by
  RECONCILIATION ||--o{ VARIANCE : finds
  ASSET_MOVEMENT_REF }o--|| SHIPMENT : tracks
  OUTBOX_EVENT }o--o| DISTRIBUTION_REQUEST : relates
  AUDIT_LOG }o--o| DISTRIBUTION_REQUEST : audits
```

## 2. Tables

### `users`
| Column | Type | Null | Default | Constraint | Description |
|---|---|---|---|---|---|
| id | uuid | no | uuidv7() | PK | |
| department_id | uuid | no | | FK→departments | Home dept |
| name | varchar(120) | no | | | |
| email | varchar(190) | no | | UK | Login |
| phone | varchar(30) | yes | | | Driver contact |
| password_hash | varchar(255) | no | | | |
| is_active | bool | no | true | | |
| created_at/updated_at | timestamptz | no | now() | | |
- Classification: Confidential · Retention: employment + 1y

### `departments`
| id uuid PK · code varchar(20) UK (SALES, PURCH, WH, ...) · name · is_active | Classification: Internal |

### `roles` / `permissions` / `role_permission` / `user_role`
Standard RBAC tables. Roles seeded: requester, approver, planner, fleet_coordinator, warehouse, driver, admin, manager, auditor. Object-level scoping (driver→own trips, requester→own requests) enforced in Policies, mirrored by `scope` columns where cheap (`distribution_requests.requester_user_id`, `trips.driver_id`).

### `request_types` (configurable categories — PRD Q1)
| id uuid PK · code varchar(10) UK (DLV/PUP/RET/MOV/TRF/SRV/DOC/SPC) · name · requires_business_ref bool · is_active | Classification: Internal |

### `distribution_requests` (DR)
| id uuid PK · code varchar(20) UK (`DR-000123`) · request_type_id FK · requester_user_id FK · department_id FK · business_ref_type varchar(20) (SO/PO/RET/TO/OTHER) · business_ref_no varchar(60) · requested_priority enum(low,normal,high,urgent) (set by requester) · priority enum(low,normal,high,urgent) (operational, set by Distribution at validation; initialised from requested_priority) · is_emergency bool · emergency_reason text NULL (required when is_emergency) · needed_by timestamptz · status enum(submitted,in_review,validated,revision,rejected,planned,in_progress,reconciliation,closed,cancelled) · submitted_at · decided_at · validated_by FK→users NULL · validated_at NULL · created_by/updated_by uuid · timestamps | Classification: Internal · Retention ≥7y (tax-relevant chain) |

### `request_items` (cargo/activity lines)
| id uuid PK · request_id FK CASCADE · line_no int · direction enum(outbound,inbound,transfer,service) · description text · qty numeric · uom varchar(20) · weight_kg numeric · volume_m3 numeric · special_requirements text · asset_tracking_mode enum(none,qty,serial) · cargo_class enum(general,pressurized_gas,liquid_gas,hazardous,fragile) default general (input for FR-013 hard constraints; list provisional pending HSE) | Classification: Internal |

### `request_locations` (multi-stop)
| id uuid PK · request_id FK CASCADE · seq int · role enum(pickup,delivery,service_point,return) · location_name varchar(200) · address text · contact_name varchar(120) · contact_phone varchar(30) · time_window_start / time_window_end time NULL (opening hours / appointment, consolidation factor) · lat/lng numeric(10,7) NULL (Phase 7) | Classification: Internal |

### `request_attachments`
| id uuid PK · request_id FK CASCADE · file_path varchar(500) · mime varchar(100) · size_bytes bigint · uploaded_by FK · created_at | Classification: Confidential |

### `request_approvals`
| id uuid PK · request_id FK CASCADE · approver_user_id FK · action enum(approve,reject,revision,emergency_approve,validate) · note text · decided_at | Classification: Internal — append-only |

### `distribution_plans` (DP) + `plan_versions`
`distribution_plans`: id uuid PK · code `DP-000045` UK · status enum(draft,pending_approval,active,superseded,cancelled) · version int · notes text NULL *(v0.3)* · created_by FK · submitted_by FK NULL · submitted_at NULL *(v0.3)* · approved_by FK NULL · approved_at NULL · timestamps. Only `draft` is editable; `active` changes only via approved `plan_change_requests` (APR-0005 D-01).
`plan_versions`: id uuid PK · plan_id FK · version int · snapshot jsonb · created_by FK NULL *(v0.3)* · created_at · UNIQUE(plan_id,version) — full snapshot for audit/revert of controlled changes (FR-017).

### `plan_change_requests` (controlled change — SOP #9, FR-017) — *migrated in Sprint 2 (T-022)*
| id uuid PK · plan_id FK · shipment_id FK NULL · trip_id FK NULL · kind enum(qty,vehicle,split,schedule,crew,other) · source enum(planner,warehouse_deviation,driver_exception) · reason text NOT NULL · proposed_change jsonb · requested_by FK · requested_at · status enum(pending,approved,rejected,cancelled) · decided_by FK NULL · decided_at NULL · decision_note text · resulting_plan_version int NULL | Approver ≠ requester (app-enforced) |

### `shipments`
| id uuid PK · code `SHP-000201` UK · plan_id FK · distribution_request_id FK · seq int · planned_qty jsonb `[{request_item_id, qty}]` · actual_qty jsonb NULL (same shape) · status enum(pending,ready,loaded,in_transit,delivered,picked_up,reconciled,closed,cancelled) · timestamps | Core entity — split unit (FR-016) · UNIQUE(plan_id, distribution_request_id, seq) |

### `trip_jobs` (N:M shipment↔trip with per-job status)
| id uuid PK · trip_id FK · shipment_id FK · request_id FK (denormalized for per-request status) · seq int · status enum(pending,in_progress,delivered,picked_up,partial,failed,deferred,escalated,cancelled) · result_note text · completed_at NULL · UNIQUE(trip_id,shipment_id) | Trip status independent from job status (FR-043) |

### `trips`
| id uuid PK · code `TRIP-00088` UK · plan_id FK · vehicle_id FK NULL (draft may be unassigned; FR-011 enforced at submit) · driver_id FK→users NULL (driver's login for object scope; external drivers have none) · status enum(draft,planned,assigned,ready,in_transit,partially_completed,completed,returned,closed,cancelled) · trip_date date · shift varchar(20) NULL *(v0.2)* · scheduled_depart_at · planned_arrival_at NULL *(v0.2)* · planned_return_at NULL *(v0.2)* · actual_depart_at NULL · actual_return_at NULL · ~~route_order jsonb~~ (v0.3: stop order lives in `trip_stops.seq`) · version int (optimistic lock / offline sync, ADR-0004) · timestamps | Classification: Internal |

### `trip_crew` (driver + helpers per trip) — *migrated in Sprint 2 (T-022)*
| id uuid PK · trip_id FK CASCADE · crew_member_id FK · role enum(driver,helper,crew) · UNIQUE(trip_id,crew_member_id) | `trips.driver_id` kept as denormalised driver scope for policies/indexes; must match the `driver` row |

### `trip_stops`
| id uuid PK · trip_id FK CASCADE · seq int · request_location_id FK NULL · role enum(depot,pickup,delivery,service_point,return) *(depot v0.3)* · label varchar(200) · planned_arrival_at NULL *(v0.3, checked against location time window)* · arrived_at NULL · departed_at NULL · UNIQUE(trip_id,seq) | |

### `cargo_compatibility_rules` (FR-013 hard constraints; APR-0005 D-05) — *v0.3*
| id uuid PK · class_a enum(cargo classes) · class_b enum(cargo classes) (unordered pair, normalised to class_a < class_b on save) · is_allowed bool default false · severity enum(error,warning) default error (applies when not allowed) · is_provisional bool default true · note text · updated_by FK NULL · timestamps · UNIQUE(class_a,class_b) | **Complete pair matrix, fail closed**: a pair with no row is forbidden, so a new cargo class mixes with nothing until its rows are added (test guards completeness). Same class always mixes. Strict default (only general+fragile allowed) inserted by the migration as reference data; editable by authorised role with audit (T-025); provisional until HSE confirms |

### `vehicles`
| id uuid PK · plate_no varchar(15) UK · type varchar(40) (pickup,box_truck,wingbox,…) · ownership enum(own,rental,vendor) · capacity_weight_kg numeric · capacity_volume_m3 numeric · capacity_dims jsonb · equipment jsonb (tailgate,strap,…) · eligible_cargo jsonb (hard-constraint tags) · status enum(available,assigned,maintenance,downtime,retired) · timestamps | Model confirmed: own + rental/vendor |

### `crew_members`
| id uuid PK · user_id FK NULL (nullable — external crew) · name · role enum(driver,helper,crew) · phone · license_no varchar(40) NULL · is_active | |

### `surat_jalans`
| id uuid PK · code `SJ-000512` UK · shipment_id FK UNIQUE (one SJ per shipment — confirmed) · sj_number varchar(40) UK (legal no, format TBD) · issued_by FK · issued_at · file_path NULL · status enum(issued,loaded,voided) · void_reason text NULL | Legal format template pending (PRD Q4 follow-up) |

### `pods` (proof of delivery/service)
| id uuid PK · trip_job_id FK · stop_id FK NULL · delivered_qty jsonb · received_by_name varchar(120) · received_by_phone varchar(30) NULL · signature_path varchar(500) NULL · notes text · captured_at · captured_by FK (driver) · client_event_id uuid UK (idempotent offline sync) | Classification: Confidential (PII: signature/name) |

### `evidence_files`
| id uuid PK · pod_id FK NULL · trip_job_id FK NULL · shipment_id FK NULL · file_path · mime · kind enum(photo,signature,doc) · uploaded_by FK · created_at | Classification: Confidential |

### `reconciliations`
| id uuid PK · request_id FK · status enum(open,resolved,blocked) · checked_by FK NULL · checked_at NULL · notes text · UNIQUE(request_id) while open (partial unique index) | |

### `variances`
| id uuid PK · reconciliation_id FK · shipment_id FK · kind enum(qty_short,qty_over,damage,refused,returned,missing_serial,doc_missing) · expected_qty numeric · actual_qty numeric · disposition enum(returned_to_stock,at_customer,escalated,written_off) NULL · resolved_by FK NULL · resolved_at NULL · note text | |

### `asset_movement_refs`
| id uuid PK · shipment_id FK · asset_tracker_id varchar(60) NULL (external ref) · asset_type varchar(40) (cylinder,…) · tracking_mode enum(qty,serial) · serial_list jsonb NULL · qty numeric NULL · direction enum(out,in,transfer) · recorded_at | DMS stores movement records; serial master lives in Asset_Tracker (PRD Q8) |

### `outbox_events`
| id uuid PK · aggregate_type varchar(40) · aggregate_id uuid · event_type varchar(60) · payload jsonb · status enum(pending,sent,failed,dead) · attempts int · next_retry_at · last_error text · created_at | ADR-0003 |

### `audit_logs`
| id uuid PK · actor_user_id FK NULL · action varchar(60) · entity_type · entity_id uuid · before jsonb NULL · after jsonb NULL · ip inet · user_agent text · created_at | Append-only; no UPDATE/DELETE grants |

### `notifications`
| id uuid PK · user_id FK · channel enum(in_app,email) · template varchar(60) · payload jsonb · read_at NULL · sent_at NULL · status enum(queued,sent,failed) | |

### `kpi_definitions`
| id uuid PK · code varchar(40) UK · name · formula text · version int · effective_from date · is_active | FR-062 versioned definitions |

## 3. Relationships & Referential Actions
| From | To | Cardinality | ON DELETE | Rationale |
|---|---|---|---|---|
| distribution_requests | departments/users/request_types | N:1 | RESTRICT | Master data protected |
| request_items/locations/attachments/approvals | distribution_requests | 1:N | CASCADE | Child data dies with draft; approved requests never hard-deleted (cancel instead) |
| shipments | distribution_plans, distribution_requests | N:1 | RESTRICT | Financial/audit trail |
| trip_jobs | trips, shipments | N:1 | RESTRICT | Never delete executed work |
| surat_jalans | shipments | 1:1 | RESTRICT | One SJ per shipment |
| pods/evidence | trip_jobs | 1:N | RESTRICT | Evidence retention |
| outbox/audit/notifications | — | — | RESTRICT | Append-only |

## 4. Indexes
| Table | Index | Columns | Type | Query it serves |
|---|---|---|---|---|
| distribution_requests | idx_dr_queue | status, priority, needed_by | btree | Planner queue |
| distribution_requests | idx_dr_requester | requester_user_id, created_at | btree | My Requests |
| shipments | idx_shp_status | status, plan_id | btree | Warehouse pick list |
| trips | idx_trip_driver | driver_id, scheduled_depart_at | btree | Driver "my trips" |
| trips | idx_trip_status_date | status, scheduled_depart_at | btree | Trip board |
| trip_jobs | idx_tj_trip | trip_id, seq | btree | Stop ordering |
| pods | idx_pod_event | client_event_id | unique btree | Idempotent sync |
| outbox_events | idx_outbox_pending | status, next_retry_at | btree | Worker polling |
| audit_logs | idx_audit_entity | entity_type, entity_id, created_at | btree | Audit queries |
| surat_jalans | idx_sj_shipment | shipment_id | unique btree | 1:1 enforcement |

## 5. Constraints & Business Rules in the DB
DB-enforced: UK codes, FKs, CHECK constraints on enums, `trip_jobs UNIQUE(trip_id,shipment_id)`, `surat_jalans.shipment_id UNIQUE`, partial unique on open reconciliations, non-negative qty checks.
App-enforced (cannot be DB constraints): state machines, approval matrix, hard cargo-compatibility rules, capacity math, closure checklist — all in domain services + policies.

## 6. Migration Plan
| # | Migration | Reversible? | Risk |
|---|---|---|---|
| 001 | extensions (uuidv7/pgcrypto), departments, users, roles | yes | low |
| 002 | request_types, distribution_requests + children | yes | low |
| 003 | plans, shipments, trips, trip_jobs, trip_stops | yes | low |
| 004 | vehicles, crew, surat_jalans, pods, evidence | yes | low |
| 005 | reconciliation, variances, asset refs | yes | low |
| 006 | outbox, audit, notifications, kpi_definitions | yes | low |
| 007 | (`2026_12_04_000000_add_distribution_validation_fields.php`) v0.2 request fields: requested_priority (back-fill from priority), emergency_reason, validated_by/at, request_items.cargo_class (default general), request_locations.time_window_* | yes | low |
| 008 | (`2026_12_04_100000_create_fleet_tables.php`) vehicles, crew_members (T-021) | yes | low |
| 009 | (`2026_12_04_110000_create_planning_tables.php`) distribution_plans, plan_versions, shipments, trips, trip_jobs, trip_stops, trip_crew, plan_change_requests, cargo_compatibility_rules + strict default rules (T-022) | yes | low |
Order: expand → migrate → contract per template; no destructive changes planned.

## 7. Seed & Test Data
Synthetic only: 3 departments, 9 roles, 8 request types, ~5 vehicles, ~8 crew, sample customers/locations. No real PII.

## 8. Security Review
- Row-level access: not needed (single org); object-level scoping via `requester_user_id`, `driver_id` + Policies.
- Encrypted columns: none at rest initially; signatures/photos in private storage disk, served via authorized endpoint only.
- Least-privilege DB roles: `dms_app` (DML, no DDL), `dms_migrate` (DDL, deploy only), `dms_readonly` (reporting).
- `audit_logs`, `outbox_events`: INSERT/SELECT only for app role.

## 9. Change Log
| Version | Date | Change | By |
|---|---|---|---|
| 0.3 | 2026-12-04 | T-022 review: cargo rules redesigned as a complete fail-closed pair matrix (`is_allowed`); indexes `idx_trip_slot(trip_date,shift)` and `trip_crew(crew_member_id)` for double-booking checks; plan_versions append-only in the model. CI runs migrations and tests on PostgreSQL 17 | database-engineer |
| 0.3 | 2026-12-04 | T-022: planning tables migrated; added `cargo_compatibility_rules` (APR-0005 D-05), plan notes/submitted_by/at, plan_versions.created_by, trip_stops depot role + planned_arrival_at, shipments UNIQUE(plan,request,seq); trips.vehicle_id nullable for drafts, driver_id → users; route_order dropped in favour of trip_stops.seq. Enum columns are DB-checked (enum()) | database-engineer |
| 0.2 | 2026-12-04 | APR-0004: requested vs operational priority, emergency_reason, validated_by/at, cargo_class, location time windows (migrated); plan_change_requests, trip_crew, trip shift/planned arrival/return (documented, migrate Phase 2–3); validate approval action | database-engineer |
| 0.1 | 2026-12-03 | Initial schema | database-engineer |
