# System Flow: Distribution Management System (DMS)

| Field | Value |
|---|---|
| Stage | 3 — System Flow Design |
| Version | 0.5 |
| Author | system-architect |
| Inputs | PRD-0001 v0.5, SRS-0001 v0.1, CR-0001 v0.3.1 (APR-0008), APR-0004..0007 |
| Status | Draft / In review |
| Approval | Pending — Gate S3 (re-approval needed: CR-0001 changes user flows, pipeline §4) |

Superseded by CR-0001 / APR-0008: department-head approval before `in_review` and the emergency flag with manager emergency approval (APR-0004 decisions 1 and 2); drag-drop "later" (APR-0005 D-03). Everything else in APR-0004..0007 stays in force.

## 1. Actors
Roles follow CR-0001 §3b. Display names in the UI are in Indonesian where quoted. A user may hold several roles; separation of duties (SoD) is checked per user and per record.

| Actor | Code | Type | Description |
|---|---|---|---|
| Super Admin | `super_admin` | human, web | IT / system owner. Users and roles (four-eyes for Super Admin and Manager grants), settings, ERP connection and credentials, master data, audit log. Read access to everything. Does no operational work (no request entry or validation, no plan build or approval, no `downtime` clearing, no loading check). |
| Manager | `manager` | human, web | Distribution Manager. Approves plans and plan changes, manages cargo rules. May validate requests and build plans. KPI, audit log, manual-intake control view, ERP "Sync now". |
| Supervisor | `supervisor` | human, web | Validates requests and sets operational priority; builds and submits plans; assigns vehicles and crew; maintains vehicle, crew and location data; clears `downtime`; records the loading check; receives readiness and expiry warnings. |
| Admin ("Admin Distribusi") | `dist_admin` | human, web | Enters, edits (draft) and submits manual requests; completes ERP drafts; fixes requests returned for revision; adds locations from the request form; ERP "Sync now". Views queue, plans, schedule board. Reconciliation and POD only when those modules exist (not Sprint 3). Never `admin` (retired code). |
| Driver (supir) | `driver` | human, field app (PWA) only | Own trips only: check-in, pre-trip checklist, start and finish trip, stop events and evidence. |
| Helper (kernet) | `helper` | human, field app (PWA) only | Own trips only: check-in, stop events and evidence. An external helper without a login is checked in and recorded by the driver (`recorded_by` = driver, `on_behalf_of` = helper). |
| DMS System | — | system | Validation, state machines, ERP sync worker, daily readiness job, notifications, KPI. |
| ERP | — | external system | Source of SO and PO documents. Pull only in this CR (push-back stays FR-054, OQ-10). A mock ERP (fixtures) is used until the API spec exists (OQ-7). |

Retired actors: Requester, Approver (Dept Head), Dispatch Planner and Fleet Coordinator (merged into Supervisor), Warehouse Staff and Auditor (no role until their modules or OQ-12 are decided). Departments do not log in (OQ-2 default); Admin gives them status.

## 2. Business Process
```mermaid
flowchart TD
  E1[ERP pull: schedule or Sync now] --> E2{Document complete?}
  E2 -->|yes| C0[in_review, entered_by = system]
  E2 -->|no| D0[draft with warning: needs completion]
  M1[Admin enters manual request on behalf of department] --> D0
  D0 -->|Admin completes or submits| C0
  C0 --> C[Supervisor or Manager validates + sets operational priority]
  C -->|incomplete or infeasible| R0[Return for revision to Admin]
  R0 --> D0
  C -->|rejected| X[Rejected]
  C --> D[Plan: split loads, consolidate trips, move cylinders one by one]
  D --> E{Hard constraints OK?<br/>weight capacity, cargo compat,<br/>readiness FR-025, no double booking}
  E -->|no| D
  E -->|yes| A[Manager approves plan<br/>not the builder or submitter]
  A --> RC[Daily re-check of approved trips FR-025b]
  A --> H[Day of trip in PWA: check-in, checklist,<br/>loading check, start]
  RC --> H
  H --> I[Per stop: arrival, qty, result, evidence]
  I --> J[Finish trip]
  J --> K[Reconciliation and closure - later phase]
  K --> N[Dashboard and KPI]
```
Warehouse pick, Surat Jalan and dispatch confirmation (FR-030..033) are not built before Sprint 3 ends; until then the start-trip gate (UF-17) replaces them, with a Supervisor loading check for non-general cargo (OQ-9).

## 3. User Flows

### UF-01: Enter a manual request
- Actor: Admin
- Trigger: a department asks by memo, email, WhatsApp, phone or other channel
- Steps: open Request → "Request baru" → fill type, requesting department, requester name and contact, channel, channel reference, evidence (required for memo and email), priority, stops chosen from the location master (add a location inline if missing, FR-008a), items with qty, UoM and weight (kg) → if priority is `urgent`, "Kenapa urgent?" appears at once (10–500 characters after trim) → Save (`draft`) → Submit (`in_review`)
- Success: request in the Distribution queue, with the line "Dientry oleh Rina atas permintaan Budi (Sales) via telepon"; `entered_by` and `submitted_by` recorded; create, submit and priority change audited
- Failure paths: memo or email without attachment → submit refused "Lampirkan memo sebagai bukti"; missing urgent reason → 422 `URGENT_REASON_REQUIRED` / `URGENT_REASON_TOO_LONG` ("Alasan urgent wajib diisi (min. 10 karakter)"); missing weight → warning on entry, error `WEIGHT_MISSING` later at plan validate; inactive location not selectable; other roles get 403
- A `draft` never appears in the Distribution queue; manual drafts are listed with their `entered_by`

### UF-01b: Complete an ERP draft
- Actor: Admin (any Admin; ERP drafts have no owner and are visible to all Admins)
- Trigger: ERP document imported as `draft` with a "needs completion" warning (UF-16)
- Steps: open the draft → see the missing fields (e.g. "Lokasi pemasok belum ada di master lokasi") → fix them (add the location from the form, enter the weight, map the item) → Save (records `completed_by`) → Submit (records `submitted_by`, status `in_review`)
- Success: request in the Distribution queue; `entered_by` stays `system`
- SoD: whoever completed or submitted it can never validate it ("Anda tidak dapat memvalidasi request yang Anda lengkapi sendiri")
- Failure paths: still incomplete → submit refused with the missing fields; an ERP update that arrives after Admin touched the draft does not overwrite Admin's edits (UF-16 step 5)

### UF-02: Track requests
- Actor: Admin (owner of intake), Supervisor, Manager, Super Admin (view)
- Steps: request list with filters (status, source, type, department, priority, needed-by, created range, location, cargo class, entered-by, text; kept in the URL, FR-009) → request detail with origin badge (ERP / Manual), history, linked plan and trip
- Success: Admin can tell the department the status; manager's control view lists manual requests without evidence and the urgent share per enterer (FR-003a)
- Failure paths: empty result shows active filters and "clear filters"; stale data mitigated by status timestamps

### UF-03: Urgent priority (replaces the emergency flow)
- Actor: Admin (on entry), Supervisor or Manager (on validation)
- Rule: `urgent` is a normal priority with a mandatory reason. There is no emergency flag, no expedited approval and no skipped validation. An urgent request waits in the queue like any other; the reason ("Kenapa urgent?") is shown in the queue, the plan builder and the request detail (any ordering is a UI choice, not a flow rule)
- Failure paths: abuse → manager control view (FR-003a) and audit; priority changed away from urgent keeps the reason in history

### UF-04: Validate queue and set priority
- Actor: Supervisor or Manager
- Trigger: planning session
- Steps: open queue (status `in_review`) → filter → check completeness and feasibility → set operational priority (urgent needs a reason here too) → Validate, or Return for revision (to Admin) / Reject with reason
- SoD gate (server, FR-003): validator must not be `entered_by`, `completed_by` or `submitted_by` of that request. A user holding Admin and Supervisor is refused with "Anda tidak dapat memvalidasi request yang Anda entry sendiri" or "...yang Anda lengkapi sendiri". ERP requests (`entered_by` = system) may be validated by any validator unless that user completed or submitted them
- Success: status `validated`; Admin's `requested_priority` kept, operational priority set
- Failure paths: invalid request returned to Admin with reason (FR-005); Super Admin and Admin get 403

### UF-05: Create Distribution Plan (split, consolidate, cylinders)
- Actor: Supervisor or Manager
- Trigger: validated requests exist
- Steps: filter the pool of validated requests (FR-012a: text, type, department, priority, needed-by, region, location, cargo class, source; AND; count shown/total) → select items → define shipments (split quantity per load) → assign vehicle and crew from the schedule board (UF-18) → set date, shift and stop order → system validates hard constraints → submit → Manager approves
- Cylinder items (UoM "tabung" or cargo class `pressurized_gas` / `liquid_gas`): see §7.3
- Success: plan active; shipments and trip jobs created
- Failure paths: a draft with violations may be saved, but Submit and Approve are blocked while errors exist; warnings (time window, tentative booking, document expiring) pass with acknowledgement (APR-0005 D-02, APR-0007)
- Approval SoD: the Manager never approves or returns a plan they created, edited or submitted; no Super Admin override; Supervisor and Super Admin get 403 on approve

### UF-06: Fleet and crew assignment and readiness
- Actor: Supervisor (Manager may also)
- Steps: pick vehicle and crew → server checks eligibility (§7.2) and double booking (§7.1) on assign, validate, submit and approve → conflicts are shown with both plans named
- Success: trip fully staffed; vehicle and crew eligible on every trip date
- Failure paths: `VEHICLE_DOCUMENT_EXPIRED`, `CREW_DOCUMENT_EXPIRED`, `VEHICLE_DOUBLE_BOOKED`, `CREW_DOUBLE_BOOKED` (errors); `*_TENTATIVELY_BOOKED` and expiring-soon (warnings)

### UF-07: Controlled change to plan
- Actor: Supervisor (initiator), Manager (decides)
- Steps: request change (qty, vehicle, crew, split) with reason → Manager confirms → plan version snapshot updated → driver and helper app shows the new version → affected PWA queues see a conflict on stale events
- SoD: the Manager does not decide a change request they raised (APR-0005 D-04)
- This is also how a blocked trip (FR-025a, FR-025b) is made startable again

### UF-08: Warehouse preparation and Surat Jalan (later phase)
- Not built in Sprint 3; who operates it is decided with the module (OQ-12). Unchanged from v0.4 apart from the actor: operator role TBD

### UF-09: Dispatch confirmation (later phase)
- Not built in Sprint 3. Until FR-030..033 exist the start-trip gate (UF-17) is the dispatch control

### UF-10: Driver and helper execute trip
- Superseded by UF-17

### UF-11: Monitor trip live
- Actor: Supervisor, Manager
- Steps: trip board shows per-stop progress from synced PWA events; trip status independent of job statuses; unsynced and conflicting events are visible as warnings
- Failure paths: driver non-update → Supervisor follow-up

### UF-12: Reconciliation (later phase)
- Actor: Admin, Manager (per §3b, when the module is built)
- Otherwise unchanged from v0.4

### UF-13: Close request, shipment, trip (later phase)
- Actor: Admin, Manager. Unchanged from v0.4 apart from actors

### UF-14: Return goods and cylinder reconciliation (later phase)
- Actor: operator TBD (OQ-12), Admin. Unchanged

### UF-15: KPI dashboard
- Actor: Manager, Super Admin
- Unchanged from v0.4 apart from actors (Supervisor and Admin have no KPI access)

### UF-16: ERP pull (schedule and Sync now)
- Actor: DMS System (scheduled, default every 15 min); Admin or Manager ("Sync now"); Super Admin configures the connection; the sync log is visible to all four web roles
- Steps:
  1. Acquire the sync lock; if held, a scheduled run is skipped and "Sync now" says "Sinkronisasi sedang berjalan"
  2. Read changed documents since the cursor (last successful change timestamp) from the ERP adapter (mock until OQ-7); timeout 30 s, up to 3 retries with backoff
  3. Per document, in its own transaction: validate the payload as untrusted input → look up by key (ERP system + doc type + doc no)
  4. New and complete → create request `source = erp`, `in_review`, `entered_by = system`. New and incomplete (unknown location, missing weight, unknown item) → create `draft` with warning "needs completion" listing the fields (e.g. "Lokasi pemasok belum ada di master lokasi"), hidden from the queue
  5. Existing: revision ≤ stored → skip. Revision > stored and request is `draft` or `in_review` (FR-006a) → update and store revision, except that if Admin has already edited or completed a `draft` (or a returned `revision` request) the Admin's edits are kept, nothing is overwritten, and a warning "Revisi ERP baru tersedia" is raised to Admin. A request in `revision` status is not covered by FR-006a; treating it like `draft` here is a flow assumption (Q-5). Request `validated` or later → no change, raise warning to Supervisors and Manager. ERP document cancelled after import → warning; Distribution decides (cancel the request or keep it)
  6. A malformed document is logged `failed` with the reason; others continue
  7. Advance the cursor only to the last successful change timestamp; release the lock; write the run log (start, end, read, created, updated, skipped, failed + reasons)
- Success: exactly one request per ERP document (run twice → 1 created, 1 skipped)
- Failure paths: ERP unreachable or run failed → log + warning banner to Admin and Manager; manual intake and planning are never blocked (ADR-0003); credentials never appear in logs

### UF-17: Day of trip in the driver and helper PWA
- Actors: Driver, Helper, Supervisor (loading check, downtime), DMS System
- Preconditions: plan approved; users have linked logins (an external helper is recorded by the driver); each user sees only their own trips (other trips → 404 "Perjalanan tidak ditemukan")
- Steps (the numbering is also the gate order):
  1. Open "Perjalanan hari ini": trip detail, stops in order, cargo including cylinder counts, contacts, map link
  2. Check-in (driver and helper, each). Opens 3 hours before planned start (OQ-3 default); a second check-in is a no-op
  3. Pre-trip checklist (driver only; items OQ-3). A failed critical item sets the vehicle to `downtime` (date-scoped block from now until cleared), notifies Supervisors and the trip cannot start until the plan is changed (UF-07). A failed non-critical item is a warning. Only a Supervisor clears `downtime`, with a note; it is audited and notifies the Manager
  4. Loading check (web app, Supervisor) when the trip carries every cargo class except `general` / `fragile`: it is recorded by a Supervisor who did not create, edit or submit the plan (§3b, CR-0001 v0.3.1)
  5. "Mulai perjalanan" (driver only). The server evaluates the start gate (AD-03) when the event arrives. Helper tapping it → 403 "Hanya supir yang dapat memulai perjalanan"; helper not checked in → "Kernet Joko belum check-in"
  6. Per stop: arrival, actual quantity, result, exception reason, photo and signature (driver or helper; every event records who did it)
  7. "Selesai perjalanan" (driver only)
- Success: per-stop results and evidence stored once; app shows 0 "belum terkirim"
- Failure paths: any rejected event is shown as a conflict to the driver and never dropped; events that depend on a rejected start are kept `blocked` and shown (Q-4); photo upload failure keeps the event queued; expired session re-authenticates on reconnect without losing the queue; exception at a stop notifies Supervisors

### UF-18: Schedule board
- Actor: all four web roles (read-only); Supervisor uses it while planning
- Steps: choose range (day, week) and filters (date range, vehicle type, ownership, depot, readiness status, crew role) → rows per vehicle and per crew member (driver, helper) → trips of submitted or active plans solid, draft plans tentative (APR-0007), maintenance, downtime, leave and "not ready" periods blocked → clashes (§7.1): red only when both overlapping bookings are committed (submitted or approved); any overlap involving a draft is amber → click through to each plan
- Failure paths: loading, empty and error states shown (NFR-010)

### UF-19: Daily readiness re-check
- Actor: DMS System (scheduled job), recipients Supervisors and Manager
- Steps: daily at a configured time before the earliest check-in window (default 01:00 server time, i.e. the earliest check-in of the day minus 1 h; with the default 06:00 shift and 3 h check-in window the earliest check-in is 03:00; Q-6) → for each approved, not-started trip within the horizon (default all future trips, so a SIM expiring before a trip two weeks out is found early) → run the §7.2 eligibility on the trip date → on a new error raise warning `VEHICLE_DOCUMENT_EXPIRED` or `CREW_DOCUMENT_EXPIRED` once per trip and cause (no repeat spam) → trip is flagged "tidak siap" on the board
- The plan is not modified (active plans are immutable, APR-0005 D-01). The start-trip gate enforces the block; a Supervisor raises a controlled change (UF-07)
- Related control: an edit of STNK, KIR, insurance or SIM expiry is audited; an edit within 7 days of a trip that uses that vehicle or driver notifies the Manager

### UF-20: Role migration cutover (operational flow)
- Actors: Super Admin (executes), Manager (signs off), devops (deploys), DMS System
- Preconditions: at least two active Manager and two active Super Admin accounts (go-live condition, OQ-11); snapshot of the previous user-role rows taken
- Steps:
  1. List every user whose roles change or disappear (mapping table in CR-0001 §3b). Users left with no role are deactivated, including department users (OQ-2)
  2. Manager and a Super Admin sign off the list; recorded in the deployment log
  3. Deploy code and data migration together (maintenance window); migrate requests per CR-0001 §3a (`submitted` → `in_review` with audit note, emergency → urgent with reason fix-up, free-text stops → locations)
  4. Revoke all API tokens and sessions at cutover so no open session keeps old rights
  5. Move `admin` users to `super_admin` explicitly; the old `admin` role row keeps no permissions and is never reused; `planner` and `fleet_coordinator` → one `supervisor`; `manager` unchanged; `driver` unchanged; new `helper` rows. `requester`, `approver`, `warehouse` and `auditor` are kept as role rows with no permissions; users left with no role are deactivated
  6. Super Admins assign `dist_admin` to the distribution admins after cutover (a Super Admin cannot change their own roles; Super Admin and Manager grants need a second Super Admin to confirm)
  7. Verify: smoke login per role, `dist_admin` holds no `admin:*` permission, audit shows every role change with Manager and Super Admins notified
- Rollback: delete every `super_admin`, `dist_admin`, `supervisor` and `helper` grant made since cutover, restore only the snapshot of the previous user-role rows, revoke all tokens and sessions again; a test proves that a user given `dist_admin` after cutover has no system rights after rollback
- Failure paths: sign-off missing → cutover does not start; fewer than two Managers or Super Admins → go-live blocked

```mermaid
flowchart TD
  P[Precondition: 2 Managers, 2 Super Admins, role snapshot] --> L[List affected users]
  L --> S{Manager and Super Admin sign off?}
  S -->|no| L
  S -->|yes| DP[Deploy code and data together]
  DP --> RV[Revoke all tokens and sessions]
  RV --> MV[Map roles, deactivate users without role]
  MV --> AS[Super Admins assign dist_admin]
  AS --> VF{Smoke tests and permission checks pass?}
  VF -->|yes| OK[Go live]
  VF -->|no| RB[Rollback: delete new grants, restore snapshot, revoke tokens]
```

## 4. Use Cases
| ID | Name | Actor | Requirement IDs | Spec |
|---|---|---|---|---|
| UC-01 | Enter and submit manual request | Admin | FR-001, FR-003, FR-004, FR-008a | §UF-01, §UF-03 |
| UC-02 | Pull requests from ERP | System, Admin, Manager | FR-006, FR-006a..e | §UF-16 |
| UC-03 | Validate / return / reject request | Supervisor, Manager | FR-003, FR-005, FR-007, FR-010, FR-011 | §UF-04 |
| UC-04 | Build Distribution Plan | Supervisor, Manager | FR-012..016, FR-012a/b, FR-016a..c | §UF-05, §UF-06 |
| UC-05 | Approve plan / controlled change | Manager (+ Supervisor initiates) | FR-017 | §UF-05, §UF-07 |
| UC-06 | Warehouse pick & issue SJ (later) | TBD (OQ-12) | FR-030–033 | §UF-08 |
| UC-07 | Start-trip control (interim dispatch) | Driver, Supervisor | FR-025a, FR-046 | §UF-17 |
| UC-08 | Execute trip stop | Driver, Helper | FR-040–045, FR-046a..d | §UF-17 |
| UC-09 | Monitor, schedule board, escalate | Supervisor, Manager, all (board) | FR-024..024b, FR-043, FR-045 | §UF-11, §UF-18 |
| UC-10 | Reconcile & close (later) | Admin, Manager | FR-050–055 | §UF-12, §UF-13 |
| UC-11 | Reconcile returns/assets (later) | TBD, Admin | FR-052, FR-053 | §UF-14 |
| UC-12 | Review KPIs | Manager, Super Admin | FR-060–062 | §UF-15 |
| UC-13 | Daily readiness re-check | System | FR-025, FR-025b | §UF-19 |
| UC-14 | Role migration cutover | Super Admin, Manager | CR-0001 §3b | §UF-20 |
| UC-15 | Maintain locations, vehicles, crew | Super Admin, Supervisor, Admin (add location) | FR-008, FR-020, FR-020a, FR-021 | §7.2 (rules); screens in UI-UX |

## 5. Activity and State Diagrams
### AD-01: Request lifecycle (state machine)
```mermaid
stateDiagram-v2
  [*] --> draft: Admin saves manual request
  [*] --> draft: ERP document incomplete
  [*] --> in_review: ERP document complete
  draft --> in_review: Admin submits (all rules pass)
  in_review --> validated: Supervisor or Manager validates (SoD ok)
  in_review --> revision: return for revision to Admin
  revision --> in_review: Admin fixes and resubmits
  in_review --> rejected: Supervisor or Manager rejects with reason
  draft --> cancelled: Admin discards or Distribution cancels
  in_review --> cancelled: Distribution cancels (e.g. ERP cancelled)
  revision --> cancelled: Admin or Distribution cancels
  validated --> planned: plan approved
  planned --> validated: plan cancelled (validation record kept)
  planned --> in_transit: driver starts trip
  in_transit --> reconciliation: trip finished
  reconciliation --> closed: closure checklist passed
  validated --> cancelled: ERP cancelled and Distribution decides to cancel
  closed --> [*]
  rejected --> [*]
  cancelled --> [*]
```
Notes: a `planned` request cannot be cancelled directly: its plan must first be cancelled (request returns to `validated`) or changed (UF-07). `revision` as a target of ERP updates is a flow assumption (Q-5). `submitted` is no longer produced; existing rows are migrated to `in_review` (UF-20). There is no emergency path and no direct jump to `validated`. `draft` is invisible to the queue. `revision` returns to Admin for both manual and ERP requests. Statuses after `planned` follow earlier APRs; warehouse-ready appears again when FR-030..033 are built. The `in_transit` and `reconciliation` names here map to existing statuses `Executing` / `Reconciliation`; exact enum names are an S5/S6 concern.

### AD-02: Shipment and trip status independence
```mermaid
flowchart TD
  T[Trip: In Transit] --> J1[Job1: Delivered]
  T --> J2[Job2: Pending]
  T --> J3[Job3: Failed → exception]
  T --> TC{All jobs terminal?}
  J1 & J2 & J3 --> TC
  TC -->|no| T
  TC -->|yes| TDone[Trip: Completed → Reconciliation → Closed]
```

### AD-03: Start-trip gate (server, evaluated on arrival of the event)
```mermaid
flowchart TD
  S[Start-trip event arrives: client UUID, client_at, plan version] --> U{UUID already stored?}
  U -->|yes| NOOP[Return stored result, no change]
  U -->|no| R{Sender is the assigned driver?}
  R -->|no| F403[Reject 403 - helper or other user]
  R -->|yes| V{Plan version still current and plan active?}
  V -->|no| C1[Conflict PLAN_CHANGED]
  V -->|yes| DT{Vehicle has downtime block?}
  DT -->|yes| C2[Conflict VEHICLE_DOWNTIME]
  DT -->|no| EL{FR-025 eligibility still ok on trip date?}
  EL -->|no| C3[Conflict VEHICLE_DOCUMENT_EXPIRED or CREW_DOCUMENT_EXPIRED]
  EL -->|yes| CK{Checklist done, no failed critical item?}
  CK -->|no| C4[Refuse CHECKLIST_INCOMPLETE]
  CK -->|yes| CI{All assigned driver and helper checked in?}
  CI -->|no| C5[Refuse CREW_NOT_CHECKED_IN, names the person]
  CI -->|yes| LC{Any cargo class except general or fragile: loading check by a Supervisor who did not create, edit or submit the plan?}
  LC -->|no| C6[Refuse LOADING_CHECK_MISSING]
  LC -->|yes| OK[Accept: trip In Transit, received_at = server time]
```
Error codes are working names; the catalogue is fixed in API-SPEC (NFR-011).

## 6. Sequence Diagrams
### SD-01: Request → Plan → Start (current scope)
```mermaid
sequenceDiagram
  actor A as Admin
  participant DMS
  actor S as Supervisor
  actor M as Manager
  actor DRV as Driver
  A->>DMS: create + submit request (draft then in_review)
  S->>DMS: validate + operational priority (SoD check)
  S->>DMS: build plan (assign vehicle, crew, move cylinders)
  S->>DMS: submit plan
  M->>DMS: approve plan (not builder or submitter)
  DMS->>DRV: trip appears in PWA
  DRV->>DMS: check-in, checklist, start trip
```

### SD-02: Field execution and closure (closure is a later phase)
```mermaid
sequenceDiagram
  actor DRV as Driver
  participant DMS
  actor ADM as Admin
  actor ERP as ERP
  DRV->>DMS: per-stop result + evidence (photo/signature)
  DMS->>ADM: reconciliation queue (when module exists)
  ADM->>DMS: resolve variances + closure checklist
  DMS->>DMS: close request, shipment, trip
  DMS-->>ERP: status + evidence refs (FR-054, Phase 5, not in CR-0001)
```

### SD-03: ERP sync run
```mermaid
sequenceDiagram
  actor U as Admin or Manager
  participant SCH as Scheduler
  participant SYN as Sync worker
  participant ERP as ERP adapter (mock or real)
  participant DB as DMS database
  actor N as Admin and Manager (banner)
  SCH->>SYN: scheduled run (every 15 min)
  U->>SYN: Sync now
  SYN->>DB: acquire sync lock
  alt lock held
    SYN-->>U: Sinkronisasi sedang berjalan
  else lock acquired
    SYN->>DB: read cursor
    SYN->>ERP: fetch changes since cursor (timeout 30 s, 3 retries with backoff)
    alt ERP unreachable
      SYN->>DB: log run failed with reason
      SYN->>N: warning banner
    else documents returned
      loop each document, own transaction
        SYN->>SYN: validate payload as untrusted input
        SYN->>DB: find by key (system, doc type, doc no)
        alt new and complete
          SYN->>DB: create request in_review, entered_by system
        else new and incomplete
          SYN->>DB: create draft with missing-field warning
        else existing, revision higher
          SYN->>DB: update if draft, in_review or revision; else warn Supervisors and Manager
        else existing, revision equal or lower
          SYN->>DB: skip
        else malformed
          SYN->>DB: log document failed with reason
        end
      end
      SYN->>DB: advance cursor to last successful change, write run log
    end
    SYN->>DB: release lock
  end
```

### SD-04: Intake, validation and return for revision
```mermaid
sequenceDiagram
  actor A as Admin
  participant DMS
  actor V as Supervisor or Manager
  A->>DMS: save request (draft), attach evidence, priority
  alt priority urgent without reason of 10 to 500 chars
    DMS-->>A: 422 URGENT_REASON_REQUIRED
  end
  A->>DMS: submit
  alt memo or email without attachment
    DMS-->>A: refused, Lampirkan memo sebagai bukti
  else ok
    DMS->>DMS: status in_review, submitted_by = Admin, audit
  end
  V->>DMS: validate
  DMS->>DMS: SoD check against entered_by, completed_by, submitted_by
  alt same user
    DMS-->>V: 403 Anda tidak dapat memvalidasi request yang Anda entry sendiri
  else different user
    DMS->>DMS: status validated, operational priority set
    DMS-->>V: ok
  end
  V->>DMS: return for revision with reason (alternative to validate)
  DMS-->>A: notification, status revision
  A->>DMS: fix and resubmit
```

### SD-05: Start trip with offline replay
```mermaid
sequenceDiagram
  actor DRV as Driver (PWA)
  participant Q as Offline queue (IndexedDB)
  participant API as DMS API
  participant DB as DMS database
  actor S as Supervisors
  actor M as Manager
  DRV->>Q: check-in (UUID-1, client_at)
  DRV->>Q: checklist, one critical item failed (UUID-2)
  DRV->>Q: start trip (UUID-3)
  Note over DRV,Q: offline, app shows 3 belum terkirim
  Q->>API: reconnect: replay in order, re-authenticate first if session expired
  API->>DB: UUID-1 new, store with received_at
  API->>DB: UUID-2 new, store, vehicle set to downtime
  API->>S: notify downtime
  API->>DB: UUID-3 evaluate start gate on server state
  API-->>Q: UUID-3 rejected, conflict VEHICLE_DOWNTIME
  Q-->>DRV: show conflict, keep it visible, later stop events blocked
  Q->>API: network retry sends queue again
  API-->>Q: UUID-1..3 already stored, return stored results, no duplicates
  Note over DRV,Q: unsent count falls to 0, conflict stays until driver acknowledges
  S->>API: request controlled change (UF-07), clear downtime with note
  M->>API: decide the change request (not the one who raised it)
  API->>DB: new plan version, downtime cleared, Manager notified
  DRV->>API: start trip again, new UUID, gate re-evaluated
```

## 7. Flow Rules

### 7.1 Schedule board overlap (FR-024a, FR-025, APR-0007)
CR-0001 left the definition of "overlapping shift" to this stage. A trip occupies a resource (a vehicle, or a crew member in `trip_crew`) for a time interval `[start, end)` in server local time:
1. Shifts are a configured catalogue (label, start time, end time). Default assumption (Q-1): `1` 06:00–14:00, `2` 14:00–22:00, `3` 22:00–06:00 next day. A shift whose end is not after its start crosses midnight and belongs to the `trip_date` it starts on.
2. `start` = `trip_date` + shift start. `end` = `planned_return_at` when set, otherwise `trip_date` + shift end (next day for a midnight-crossing shift). A trip with no shift (shift NULL, column is nullable) occupies the whole `trip_date` from 00:00 to 24:00.
3. Multi-day trips: the interval simply extends to `planned_return_at`, so every date in between counts.
4. Two trips of the same resource overlap when `a.start < b.end` and `b.start < a.end`. Equal boundaries (one ends exactly when the next starts) do not overlap. The same shift label on the same date always overlaps itself.
5. Examples: shift 1 and shift 2 on the same date: no overlap. Shift 3 on 14 Dec (22:00 to 06:00 on 15 Dec) and shift 1 on 15 Dec (06:00): no overlap (boundary). Shift 3 on 14 Dec with return planned 08:00 on 15 Dec and shift 1 on 15 Dec: overlap. Trip with NULL shift on 14 Dec and any shift on 14 Dec: overlap.
6. Resources held: trips of plans that are cancelled or superseded hold nothing (APR-0007). Blocked periods (maintenance, downtime, leave, not ready) overlap by the same rule using their date ranges (whole days unless they carry times).
7. Severity and colour (coordinator decision, the resolved reading of FR-024a, matching APR-0007 and the CR scenario "Clash is visible before approval"): the board shows red only when both overlapping bookings are committed (submitted or approved); any overlap involving a draft is amber. The hard error `VEHICLE_DOUBLE_BOOKED` / `CREW_DOUBLE_BOOKED` is raised only at submit and approve, when the other plan is submitted or active; against a draft the validator gives the warning `*_TENTATIVELY_BOOKED`. First plan approved gets the resource; the approval re-check under lock gives the other plan the error.
8. The board and the validator use the same service (`VehicleAvailability`) so the picture and the rule cannot differ.

### 7.2 Readiness eligibility (FR-025, FR-025b, FR-025a)
Checked on assign, validate, submit and approve (errors), daily for approved not-started trips (warnings, FR-025b), and again at start-trip (errors, AD-03).
- Vehicle eligible for a trip only if: no maintenance or downtime block on the trip dates (date-scoped; global status is not used), not retired, STNK, KIR and insurance valid on every trip date (valid through the expiry date inclusive; a multi-day trip checks its last date), rental contract covers the dates.
- Driver eligible only if: active, not on leave on the trip dates, SIM valid on the date and of the class the vehicle requires. Helper: active and not on leave.
- Expiring inside the warning window (default 30 days) → warning. Boundary for a trip on 14 Dec 2026: expiry 13 Dec error; 14 Dec warning; 13 Jan 2027 warning; 14 Jan 2027 no message.
- Day-of readiness (FR-025a) is separate: pre-trip checklist with no failed critical item and every assigned driver and helper checked in. Only the Supervisor clears `downtime`.

### 7.3 Cylinder per-unit moves (FR-016a, FR-016b, FR-016c)
Applies to items in UoM "tabung" or cargo class `pressurized_gas` / `liquid_gas` (final rule OQ-5). Other items move as one quantity.
1. The builder shows each cylinder item as unit cards (serial shown when known, FR-016b; otherwise anonymous). Drag one card, multi-select and drag, or type a count and choose a trip (the keyboard-only path).
2. Over 50 units: the first 50 cards and a count with a "move N" input.
3. Every move is a quantity allocation `(request item, trip) += N` on the draft plan; no per-unit rows (unless serials are known). Server checks per move: N is a whole number greater than 0 and not more than the remaining unassigned quantity (else "Sisa hanya 2 tabung"); weight capacity (kg only, FR-014; 4000 kg ok, 4001 `CAPACITY_EXCEEDED`; unit weight = item weight / quantity); cargo compatibility (strict default, APR-0005 D-05).
4. Plan validate: the sum over trips equals the requested quantity, else `QTY_MISMATCH`. Moves are only in draft plans (active plans change via UF-07). The move API is idempotent by explicit target quantity or request key, so a double drop does not move twice.

## 8. Traceability
| Requirement group (CR-0001 / PRD) | User flows | Use cases | Diagrams / rules |
|---|---|---|---|
| FR-001, FR-001 weight | UF-01 | UC-01 | SD-04 |
| FR-003, FR-003a, FR-005, FR-007 | UF-01, UF-02, UF-04 | UC-01, UC-03 | AD-01, SD-04 |
| FR-004 (urgent reason, no emergency) | UF-01, UF-03, UF-04 | UC-01, UC-03 | AD-01, SD-04 |
| FR-006 | UF-16 | UC-02 | SD-03 |
| FR-006a, FR-006e | UF-16 | UC-02 | SD-03, AD-01 |
| FR-006b | UF-16, UF-01b | UC-02 | SD-03, AD-01 |
| FR-006c | UF-16 | UC-02 | SD-03 |
| FR-006d | UF-02 | UC-03 | list badge, filters (UI-UX) |
| FR-008, FR-008a, FR-008b | UF-01, UF-05, UF-18 | UC-15, UC-01 | location master; region filter |
| FR-009 | UF-02 | UC-03 | filters in URL (UI-UX) |
| FR-010, FR-011 | UF-04 | UC-03 | AD-01 |
| FR-012a, FR-012b | UF-05 | UC-04 | filters (UI-UX) |
| FR-014 weight only | UF-05 | UC-04 | §7.3 |
| FR-016a, FR-016b, FR-016c | UF-05 | UC-04 | §7.3 |
| FR-017 controlled change | UF-07 | UC-05 | SD-05 |
| FR-020, FR-020a, FR-021 | UF-06, UF-19 | UC-15 | §7.2 |
| FR-024, FR-024a, FR-024b | UF-18, UF-06 | UC-09 | §7.1 |
| FR-025, FR-025b | UF-06, UF-19 | UC-04, UC-13 | §7.2 |
| FR-025a | UF-17 | UC-07 | AD-03, SD-05 |
| FR-046, FR-046a, FR-046b | UF-17 | UC-07, UC-08 | SD-05 |
| FR-046c | UF-17 | UC-08 | SD-05, AD-03 |
| FR-046d | UF-17 | UC-08 | S7 and ADR-0006 (not drawn here) |
| FR-040–045 (as used by app) | UF-17, UF-11 | UC-08, UC-09 | AD-02 |
| FR-030–033, FR-050–055 | UF-08, UF-09, UF-12..14 | UC-06, UC-10, UC-11 | later phase |
| FR-060–062 | UF-15 | UC-12 | — |
| NFR-008..NFR-011 (feedback, error codes, states, catalogue) | all flows (error paths and banners), UF-16, UF-18 | all | AD-03 codes; catalogue in API-SPEC |
| NFR-012 (UX review) | none (process task) | — | docs/design/UX-REVIEW-0001.md |
| §3b role model, SoD, migration | UF-04, UF-05, UF-07, UF-17, UF-20 | UC-14 | §1 actors, UF-20 |
| §3a data migration | UF-20 | UC-14 | AD-01 note |

## 9. Open Design Questions
- ~~Plan editing model~~ — decided (APR-0005 D-01).
- ~~Consolidation UI~~ — superseded: cylinders per unit now in scope (CR-14, §7.3).
- ~~Offline driver sync conflict policy~~ — resolved here at flow level: server authoritative, UUID idempotency, ordered replay, conflicts shown, dependent events blocked (UF-17, SD-05). Token and storage details stay in ADR-0006 / S7.
- Notification channels: in-app only for MVP vs. email/WhatsApp (approval needed if paid service).
- Q-1 (new): shift catalogue and times. §7.1 assumes 06:00–14:00, 14:00–22:00, 22:00–06:00 and "NULL shift = whole day". Owner: Fleet team.
- ~~Q-2 loading check cargo classes~~ — resolved by CR-0001 v0.3.1 (every class except `general` / `fragile`). Numbering of Q-3..Q-7 kept.
- Q-3 (new): FR-025a "failed critical item sets the vehicle to `downtime`" conflicts with FR-025 "global status is not used". This flow models `downtime` as a date-scoped block record from now until a Supervisor clears it. Owner: database-engineer (S6).
- Q-4 (new): events after a rejected start (stop events recorded offline) are kept `blocked` and visible, not dropped. Needs a rule for the driver to discard or resend. Owner: ADR-0006.
- Q-5 (new): FR-006a allows ERP updates only in `draft` / `in_review`. What a higher ERP revision does to a `revision` (returned) request is a flow assumption: treated like `draft` (update unless Admin already edited, then keep Admin's edits and warn). Owner: product owner.
- Q-6 (new): daily re-check time (assumed 01:00 = earliest check-in of the day minus 1 h) and horizon (all future approved trips). Owner: Fleet team.
- Q-7 (new): priority mapping from ERP. If an ERP document says urgent there is no reason text; assumed ERP requests arrive `normal` and the validator raises priority. Owner: product owner.

## Change Log
| Version | Date | Change | By |
|---|---|---|---|
| 0.5 (review fixes) | 2026-12-10 | v0.5 review fixes (product-analyst S3 review): board colour rule R-1, re-check time 01:00, Q-2 removed and CR v0.3.1 cited, ERP update vs Admin edits, UF-01b, cancel edges in AD-01, sync log visible to all web roles, urgent reason display, FR-017 mapping, retired-role handling in cutover, Manager in SD-05, AD-02 node rename | system-architect |
| 0.5 | 2026-12-10 | CR-0001 / APR-0008: actors replaced by §3b roles (Requester, Approver, Planner, Fleet Coordinator, Warehouse removed from scope); department approval and emergency path removed; request state machine with `draft`; ERP pull (UF-16), manual entry by Admin (UF-01), validation SoD (UF-04); urgent with reason (UF-03); readiness eligibility, daily re-check, shift overlap definition (§7.1, §7.2); cylinder per-unit moves (§7.3); schedule board (UF-18); driver/helper PWA day-of flow and start gate (UF-17, AD-03); role migration cutover (UF-20); sequence diagrams SD-03..05; traceability for CR-0001; open questions Q-1..Q-7. Status Draft / In review | system-architect |
| 0.4 | 2026-12-04 | T-027: request returns Planned → Validated when its active plan is cancelled (validation record kept); plan lifecycle draft → pending_approval → active / rejected → draft / cancelled | system-architect |
| 0.3 | 2026-12-04 | APR-0005: resolved plan editing model, draft-with-violations rule, consolidation UI | system-architect |
| 0.2 | 2026-12-04 | APR-0004: In Review step (Distribution validation & operational priority), requester emergency flag w/ manager emergency approval | system-architect |
| 0.1 | 2026-12-03 | Initial draft | system-architect |
