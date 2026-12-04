# UI/UX Design Notes: Distribution Management System (DMS)

| Field | Value |
|---|---|
| Stage | 4 — UI/UX Design |
| Version | 0.1 |
| Author | ui-ux-designer |
| Inputs | PRD-0001 v0.2, SYSTEM-FLOW v0.1 |
| Status | Approved |
| Approval | Pending — Gate S4 (UX = approval area) |
| Note | Figma/MagicPath tools not configured; wireframes delivered as structured markdown. Convert to Figma when tool access is granted. |

## 1. Design Principles
1. **Three surfaces, three complexity levels** — requester (simple form), planner/admin (dense workbench), driver (glanceable mobile).
2. **Status is always visible** — every DR/Shipment/Trip shows its state and next expected action; no "where is my job" calls.
3. **Hard constraints surface early** — incompatible cargo/vehicle conflicts shown at plan time, not at dispatch.
4. **Mobile-first for driver** — one-handed, big targets, offline-tolerant, camera-first evidence capture.
5. **Consistent with company design system** — reuse Asset_Tracker visual language (React + Tailwind) for brand coherence.

## 2. Information Architecture
```
DMS Web App
├── /request            New Distribution Request (all requesters)
├── /my-requests        My Requests (status tracking)
├── /queue              Distribution queue (planner)
├── /plans              Distribution Plans (builder + list)
├── /trips              Trip board (planner/admin)
├── /warehouse          Pick/verify + Surat Jalan (warehouse)
├── /reconciliation     Reconciliation & closure (admin)
├── /fleet              Vehicles, drivers, crew (fleet coordinator)
├── /reports            KPI dashboard (manager)
└── /admin              Users, roles, matrices, audit log

Driver Mobile (same app, /driver/*)
├── /driver/trips       Today's trips
├── /driver/trip/:id    Trip detail → ordered stops
└── /driver/stop/:id    Stop execution (result, qty, POD capture)
```

## 3. Key Screens — Wireframes

### SCR-01: New Distribution Request (`/request`)
```
+----------------------------------------------------------+
| New Distribution Request              [Save draft] [Submit] |
+----------------------------------------------------------+
| Request type *   [DLV v]   Requested priority * [Normal v] [!! Emergency] |
|   (Emergency checked → Emergency reason * [...............]) |
| Needed by *      [date] [time]      Business ref [SO-0012    ] |
| Requester dept * [Sales v]  (auto: your name)              |
|                                                          |
| STOPS (add multiple)                                     |
|  1. [Pickup v]  Location [Gudang utama............]       |
|     Time window (optional) [08:00]-[16:00]               |
|  2. [Delivery]  Location [Customer A, Jl. .......] [+ Add] |
|                                                          |
| CARGO / ACTIVITY                                         |
|  Description [Tabung LPG 3kg .................]          |
|  Qty [100] UoM [tabung]  Cargo class * [Pressurized gas v] |
|  Weight/dims (optional)                                  |
|  Special requirements [forklift, liftgate, contact...]   |
|                                                          |
| ATTACHMENTS  [ SO scan.pdf ] [+ Add file/photo]          |
|                                                          |
| [Submit for approval]        Draft autosaves every 30s   |
+----------------------------------------------------------+
```
- Validation: all `*` fields required; multi-stop supported; type-specific required fields (e.g., DOC requires document description).
- After submit → status `Submitted`, routed to dept-head approval; after approval → `In Review` ("Menunggu validasi Distribution").

### SCR-02: Distribution Queue (`/queue`)
```
+----------------------------------------------------------+
| Distribution Queue        Filters: [Type][Dept][Prio][Due][Region] |
+----------------------------------------------------------+
| ID      Type  Dept     Prio   Needed-by   Status     Age |
| DR-0102 DLV   Sales    High   03/12 14:00 Planned    2h  |
| DR-0103 PUP   Purchasing Norm 03/12 16:00 Validated  5h  |
| DR-0104 RET   CS       Urgent 03/12 10:00 Submitted  30m |
| ...                                        [Next >]     |
+----------------------------------------------------------+
Click row → detail drawer: full request, attachments,
approval trail, linked plan/shipment/trip, history.
```
- Color coding: priority badges, overdue highlight (red), emergency flag (pulsing).
- Planner actions per row: Validate (sets operational priority; requested priority shown beside it) / Request revision / Plan / Reject. Validate is offered for rows in `In Review`.

### SCR-03: Distribution Plan Builder (`/plans/new`)
```
+----------------------------------------------------------+
| DP Builder — select requests, then assign               |
+----------------------------------------------------------+
| SELECTED REQUESTS (drag to add)                          |
| [DR-0102 DLV 100 tabung] [DR-0103 PUP 20 karton]         |
|                                                          |
| LOAD SPLIT                                                |
| Shipment 1: DR-0102 → 60 tabung | Vehicle [Truk-01 v]    |
| Shipment 2: DR-0102 → 40 tabung | Vehicle [Truck-02 v]   |
| Shipment 3: DR-0103 → 20 karton | Vehicle [Truk-01 v]    |
|                                                          |
| TRIPS                                                    |
| TRIP-001: Truk-01 + Driver Budi + Helper Andi            |
|   Stops: Gudang → CustA(60) → CustA(40)... wait no      |
|   Route order: [Gudang] → [Cust A] → [Supplier C] → [Gudang] |
|   Schedule: depart [08:00] return est [16:00]           |
|                                                          |
| ⚠ CONSTRAINT CHECK                                       |
|   Capacity Truk-01: 65% used ✓                           |
|   Cargo compat: tabung LPG + karton = OK ✓               |
|   [tabung + gas cair dalam 1 trip] → BLOCKED ✗ (example) |
|                                                          |
| [Save draft] [Submit for approval]                       |
+----------------------------------------------------------+
```
- Hard-constraint violations disable submit (FR-013/014).
- Consolidation = multiple DRs into one TRIP; split = one DR into multiple shipments — same screen, two gestures.

### SCR-04: Trip Board (`/trips`)
```
+----------------------------------------------------------+
| Trips — Today 03/12/2026        [Day][Week] [Fleet v]    |
+----------------------------------------------------------+
| TRIP-001  Truk-01 B 1204 XYZ  Driver: Budi  Status: ▓▓▓░ In Transit |
|   ● Gudang (departed 08:02)                                |
|   ◐ Cust A — DR-0102a Delivered 09:40 ✓                   |
|   ○ Cust A — DR-0102b In progress                         |
|   ○ Supplier C — DR-0103 Pending                          |
|   ○ Gudang — return Pending                               |
| TRIP-002  Truk-02 ...        Status: ○ Planned            |
+----------------------------------------------------------+
```
- Trip status bar independent of per-stop job chips (FR-043).
- Click trip → detail: timeline, PODs, documents, cost capture.

### SCR-05: Warehouse Preparation (`/warehouse`)
```
+----------------------------------------------------------+
| Shipments to prepare                                     |
+----------------------------------------------------------+
| SHP-0012  DR-0102a  60 tabung LPG  → SJ-0012 [Issue SJ]  |
|   Planned 60 | Picked [60] | Verified [60] | Diff [0]      |
|   [Confirm ready]                                        |
| SHP-0013  DR-0102b  40 tabung LPG  → SJ-0013 [Issue SJ]  |
|   Planned 40 | Picked [38] | ⚠ deviation → notify Distribution |
+----------------------------------------------------------+
```
- Actual qty entry triggers controlled-change workflow if ≠ plan.
- "Issue SJ" generates printable Surat Jalan (per shipment — confirmed rule).

### SCR-06: Driver Mobile — Trip Detail (`/driver/trip/:id`)
```
+----------------------------+
| TRIP-001 — Truk-01         |
| Driver: Budi   Helper: Andi|
| Departed 08:02  ETA back 16:00 |
+----------------------------+
| NEXT STOP                   |
| 1. Customer A — Delivery    |
|    60 tabung LPG 3kg        |
|    Jl. Merdeka No. 10       |
|    Contact: Pak Hendra 0812..|
|    [Navigate] [Call]        |
|                            |
|    On arrival:              |
|    [Arrived 09:35]          |
|    Delivered qty [60]       |
|    Result ( ) Done          |
|           ( ) Partial       |
|           ( ) Failed        |
|           ( ) Deferred      |
|    [Take photo] [Signature] |
|    [Submit stop]            |
+----------------------------+
| Later: 2. Supplier C pickup |
|        3. Return to Gudang  |
+----------------------------+
```
- Offline: submissions queue locally, sync indicator, conflict = last-write-wins with server timestamp warning.
- No commercial data, no other drivers' trips (FR-044).

### SCR-07: Reconciliation (`/reconciliation`)
```
+----------------------------------------------------------+
| Reconciliation — DR-0102                    [Close eligible] |
+----------------------------------------------------------+
| Shipment | Planned | Actual out | Delivered | Variance | SJ | POD |
| SHP-0012 | 60      | 60          | 60        | 0       | ✓  | ✓  |
| SHP-0013 | 40      | 38          | 38        | -2 ⚠    | ✓  | ✓  |
|                                                          |
| Variance SHP-0013: 2 tabung short —                      |
|   [x] Returned to stock  [ ] Still at customer           |
|   [x] Escalated to Warehouse  [Resolve...]               |
|                                                          |
| Closure checklist: POD ✓ | SJ ✓ | Variances resolved ✓  |
| Stock impact: emitted to ERP pending ✓                   |
| [Close request] (enabled when all ✓)                     |
+----------------------------------------------------------+
```

### SCR-08: KPI Dashboard (`/reports`)
```
+----------------------------------------------------------+
| DMS Dashboard          Period: [Nov 2026 v] [Dept v]...  |
+----------------------------------------------------------+
| ┌──────────┐ ┌──────────┐ ┌──────────┐ ┌──────────┐      |
| │ OTD 92%  │ │ OTP 88%  │ │ Util 71% │ │ Consol.  │      |
| │ ▲ +3%    │ │ ▼ -2%    │ │          │ │ Rate 34% │      |
| └──────────┘ └──────────┘ └──────────┘ └──────────┘      |
| Charts: requests/day by type | trips by region |         |
|         failures by reason | cost per trip trend         |
| Exceptions queue: [3 overdue] [2 failed] [1 variance]    |
+----------------------------------------------------------+
```

## 4. Component / State Notes
- Shared components: `StatusBadge`, `PriorityChip`, `Timeline`, `StopCard`, `QtyInput`, `EvidenceCapture` (photo+signature), `ConstraintWarning`.
- State machines (client mirrors server): DR `Submitted→Validated→Planned→InProgress→Reconciliation→Closed` (+`Rejected/Revision`); Trip `Draft→Planned→Assigned→Ready→InTransit→PartiallyCompleted→Completed→Returned→Closed`; Shipment `Pending→Ready→Loaded→InTransit→Delivered/PickedUp→Reconciled→Closed`.
- Notifications: in-app + email for MVP; WhatsApp/push deferred (cost approval needed for any paid channel).

## 5. Accessibility & Responsive
- Web: WCAG 2.2 AA; keyboard-navigable queue/plan builder; color never sole status indicator (icons + text).
- Driver mobile: ≥44px targets, high contrast, works on 360px width, camera API with fallback file upload.

## 6. Open UX Questions
- Consolidation UI preference: split-pane list vs. Kanban drag-drop (planner feedback needed).
- Print formats: Surat Jalan template (legal format TBD — PRD Q4).
- Bahasa Indonesia as primary UI language (assumed; confirm).

## Change Log
| Version | Date | Change | By |
|---|---|---|---|
| 0.2 | 2026-12-04 | APR-0004: emergency reason, cargo class, time window on SCR-01; Validate action on SCR-02 | ui-ux-designer |
| 0.1 | 2026-12-03 | Initial wireframes & notes | ui-ux-designer |
