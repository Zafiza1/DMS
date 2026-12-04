# System Flow: Distribution Management System (DMS)

| Field | Value |
|---|---|
| Stage | 3 — System Flow Design |
| Version | 0.4 |
| Author | system-architect |
| Inputs | PRD-0001 v0.1, SRS-0001 v0.1 |
| Status | Draft / In review |
| Approval | Pending — Gate S3 |

## 1. Actors
| Actor | Type | Description |
|---|---|---|
| Requester | human | Department user submitting & tracking DRs |
| Approver | human | Authorizes requests/priority per matrix |
| Dispatch Planner | human | Builds DP, assigns fleet/crew/route |
| Fleet Coordinator | human | Vehicle & crew readiness |
| Warehouse Staff | human | Picks/verifies goods, issues Surat Jalan |
| Driver / Crew | human | Executes trips, captures evidence (mobile) |
| Distribution Admin | human | Documents, POD archive, reconciliation |
| Distribution Manager | human | KPIs, exceptions, overrides |
| DMS System | system | Validation, state machines, notifications, KPI calc |
| ERP / Inventory | system | Business transactions & stock system of record |

## 2. Business Process
```mermaid
flowchart TD
  A[Requester creates DR] --> B{Dept head approval}
  B -->|rejected| A2[Return for revision / reject]
  B -->|approved| C[Distribution validation & operational priority]
  C -->|incomplete / infeasible| A2
  C --> D[Distribution Plan: split loads + consolidate trips]
  D --> E{Hard constraints OK?<br/>capacity, cargo compat, safety}
  E -->|no| D
  E -->|yes| F[Warehouse: pick, verify, issue Surat Jalan]
  F --> G{Loading check & docs complete?}
  G -->|no| F
  G -->|yes| H[Dispatch: trip In Transit]
  H --> I[Field execution per stop:<br/>timestamps, qty, result, POD]
  I --> J[Trip completed / returned]
  J --> K[Reconciliation: plan vs actual,<br/>variances, returns]
  K --> L{Closure checklist passed?}
  L -->|no| K
  L -->|yes| M[Close DR/Shipment/Trip<br/>emit status to ERP]
  M --> N[Dashboard & KPI]
```

## 3. User Flows

### UF-01: Submit Distribution Request
- Actor: Requester
- Trigger: Department needs transport/field work
- Steps: open intake → pick type → fill mandatory fields → attach references/docs → submit → approval routing
- Success: DR created with unique ID, status `Submitted`
- Failure paths: incomplete form blocked; approval rejected → status `Rejected`/`Revision`; emergency flag requires a reason and expedited approval by the Distribution Manager
- After dept approval → status `In Review` (Distribution queue), not yet plannable

### UF-02: Track own request
- Actor: Requester
- Trigger: wants progress
- Steps: open My Requests → see status, linked plan/trip, expected dates → receive notifications on state changes
- Success: status visible end-to-end
- Failure paths: none critical; stale data mitigated by status timestamps

### UF-03: Emergency request
- Actor: Requester (flags, with mandatory reason) / Distribution Manager (approves)
- Trigger: urgent need outside normal flow
- Steps: create DR with emergency flag + reason → Distribution Manager emergency-approves (skips dept approval and Distribution validation) → status `Validated` → planner notified as priority interrupt
- Success: recorded DR with fast-track approval trail
- Failure paths: flag abuse → audit log + manager review

### UF-04: Work queue & prioritization
- Actor: Dispatch Planner
- Trigger: planning session
- Steps: open queue (status `In Review`) → filter by type/dept/priority/deadline/region → check completeness & feasibility → set operational priority → Validate, or Request revision / Reject with reason
- Success: validated DRs ready for planning; requester's priority kept as `requested_priority`
- Failure paths: invalid DR returned with reason

### UF-05: Create Distribution Plan (split & consolidate)
- Actor: Dispatch Planner
- Trigger: validated DRs exist
- Steps: select DR(s) → define shipments (split qty per load) → assign vehicles/crew → set schedule & stop order → system validates hard constraints → approve plan
- Success: DP active; shipments & trip jobs created
- Failure paths: a draft with constraint violations may be saved, but Submit/Approve are blocked while hard-constraint errors exist; warnings (e.g. time window) pass with acknowledgement (APR-0005 D-02)

### UF-06: Fleet & crew assignment
- Actor: Planner / Fleet Coordinator
- Steps: check vehicle availability & eligibility → assign driver/crew → confirm shift & maintenance status
- Success: trip fully staffed; vehicle status `Assigned`
- Failure paths: unavailable vehicle → reassign

### UF-07: Controlled change to plan
- Actor: Planner (initiator), authorized approver
- Steps: request change (qty/vehicle/split) → record reason → approver confirms → plan version updated → warehouse/driver notified
- Success: change logged & propagated
- Failure paths: unauthorized change rejected

### UF-08: Warehouse preparation & Surat Jalan
- Actor: Warehouse Staff
- Steps: open shipments to prepare → pick goods → verify actual qty vs plan → confirm or flag deviation → generate/print Surat Jalan per shipment
- Success: goods ready; SJ issued matching final load
- Failure paths: qty deviation → controlled change to Distribution before dispatch

### UF-09: Dispatch confirmation
- Actor: Planner / Admin
- Steps: verify loading check + SJ + docs → set trip `Ready` → confirm departure → trip `In Transit`
- Success: trip dispatched with complete docs
- Failure paths: missing docs block departure

### UF-10: Driver executes trip (mobile)
- Actor: Driver/Crew
- Steps: open today's trip → see ordered stops → per stop: record arrival, deliver/pick qty, result, exception reason, photos, signature → proceed → end trip → return
- Success: per-stop results + POD captured
- Failure paths: offline → queue updates, sync later; exception → escalate flag notifies Distribution

### UF-11: Monitor trip live
- Actor: Planner / Manager
- Steps: trip board shows per-stop progress; trip status independent of job statuses
- Success: accurate real-time view incl. partial/failed stops
- Failure paths: driver non-update → admin follow-up/escalation

### UF-12: Reconciliation
- Actor: Distribution Admin
- Steps: open reconciliation view per shipment/trip/DR → compare planned vs actual (qty out/delivered/picked/returned, variance, docs) → resolve or escalate variances → complete closure checklist
- Success: variances resolved; records ready to close
- Failure paths: unresolved variance blocks closure

### UF-13: Close request/shipment/trip
- Actor: Admin / Planner
- Steps: verify checklist (POD, qty, docs, returns) → close entities → emit final status + evidence refs to ERP/inventory
- Success: closed with audit trail; ERP notified
- Failure paths: checklist incomplete → cannot close

### UF-14: Return goods / cylinder reconciliation
- Actor: Warehouse / Admin
- Steps: record returned items/packaging/cylinders; reconcile serial lists (sent vs returned vs still out)
- Success: asset locations consistent
- Failure paths: missing serials flagged as variance

### UF-15: KPI dashboard
- Actor: Manager
- Steps: open dashboard → filter → review KPIs (OTD, OTP, utilization, consolidation, cost, failures, downtime)
- Success: performance visibility
- Failure paths: KPI definition versioning prevents misinterpretation

## 4. Use Cases
| ID | Name | Actor | Requirement IDs | Spec |
|---|---|---|---|---|
| UC-01 | Create Distribution Request | Requester | FR-001–006 | this doc §UF-01..03 |
| UC-02 | Approve / reject request | Approver | FR-003, FR-005 | §UF-01 |
| UC-03 | Triage queue | Planner | FR-010, FR-011 | §UF-04 |
| UC-04 | Build Distribution Plan | Planner | FR-012–017 | §UF-05, §UF-06 |
| UC-05 | Controlled plan change | Planner+Approver | FR-017 | §UF-07 |
| UC-06 | Warehouse pick & issue SJ | Warehouse | FR-030–033 | §UF-08 |
| UC-07 | Dispatch trip | Planner/Admin | FR-033 | §UF-09 |
| UC-08 | Execute trip stop | Driver | FR-040–045 | §UF-10 |
| UC-09 | Monitor & escalate | Planner/Manager | FR-043, FR-045 | §UF-11 |
| UC-10 | Reconcile & close | Admin | FR-050–055 | §UF-12, §UF-13 |
| UC-11 | Reconcile returns/assets | Warehouse/Admin | FR-052, FR-053 | §UF-14 |
| UC-12 | Review KPIs | Manager | FR-060–062 | §UF-15 |

## 5. Activity Diagrams
### AD-01: Request lifecycle
```mermaid
flowchart LR
  s((Start)) --> sub
  sub[Submitted] --> appr{Dept head approved?}
  appr -->|no| rev[Revision/Rejected]
  rev --> sub
  appr -->|yes| inr[In Review]
  inr --> dv{Distribution validates?}
  dv -->|no| rev
  dv -->|yes| val[Validated]
  sub -->|emergency approve| val
  val --> plan[Planned]
  plan -->|plan cancelled| val
  plan --> wh[Warehouse Ready]
  wh --> disp[In Transit]
  disp --> exec[Executing]
  exec --> rec[Reconciliation]
  rec --> closed((Closed))
```

### AD-02: Shipment/Trip status independence
```mermaid
flowchart TD
  T[Trip: In Transit] --> J1[Job1: Delivered]
  T --> J2[Job2: Pending]
  T --> J3[Job3: Failed → exception]
  T --> TC{All jobs terminal?}
  J1 & J2 & J3 --> TC
  TC -->|no| T
  TC -->|yes| TD[Trip: Completed → Reconciliation → Closed]
```

## 6. Sequence Diagrams
### SD-01: Request → Plan → Dispatch
```mermaid
sequenceDiagram
  actor R as Requester
  participant DMS
  actor P as Planner
  actor W as Warehouse
  actor DRV as Driver
  R->>DMS: submit DR
  DMS->>DMS: validate + route approval
  P->>DMS: create DP (split/consolidate)
  DMS->>W: shipments to prepare
  W->>DMS: confirm qty + issue SJ
  P->>DMS: confirm dispatch
  DMS->>DRV: trip tasks (mobile)
```

### SD-02: Field execution & closure
```mermaid
sequenceDiagram
  actor DRV as Driver
  participant DMS
  actor ADM as Admin
  actor ERP as ERP/Inventory
  DRV->>DMS: per-stop result + POD (photo/signature)
  DMS->>ADM: reconciliation queue
  ADM->>DMS: resolve variances + closure checklist
  DMS->>DMS: close DR/Shipment/Trip
  DMS->>ERP: status + evidence refs
```

## 7. Traceability
| Requirement group | User flows | Use cases | Diagrams |
|---|---|---|---|
| FR-001–006 | UF-01..03 | UC-01, UC-02 | SD-01, AD-01 |
| FR-010–018 | UF-04..07 | UC-03..05 | SD-01, AD-01 |
| FR-030–033 | UF-08, UF-09 | UC-06, UC-07 | SD-01 |
| FR-040–045 | UF-10, UF-11 | UC-08, UC-09 | SD-02, AD-02 |
| FR-050–055 | UF-12..14 | UC-10, UC-11 | SD-02 |
| FR-060–062 | UF-15 | UC-12 | — |

## 8. Open Design Questions
- ~~Plan editing model~~ — decided (APR-0005 D-01): draft editable; active immutable, changed only via approved change request → new version snapshot.
- ~~Consolidation UI~~ — decided (APR-0005 D-03): list/select assignment in S2; drag-drop later.
- Notification channels: in-app only for MVP vs. email/WhatsApp (approval needed if paid service).
- Offline driver sync conflict policy.

## Change Log
| Version | Date | Change | By |
|---|---|---|---|
| 0.4 | 2026-12-04 | T-027: request returns Planned → Validated when its active plan is cancelled (validation record kept); plan lifecycle draft → pending_approval → active / rejected → draft / cancelled | system-architect |
| 0.3 | 2026-12-04 | APR-0005: resolved plan editing model, draft-with-violations rule, consolidation UI | system-architect |
| 0.2 | 2026-12-04 | APR-0004: In Review step (Distribution validation & operational priority), requester emergency flag w/ manager approval | system-architect |
| 0.1 | 2026-12-03 | Initial draft | system-architect |
