# Change Request CR-0001: Management review updates (December 2026)

| Field | Value |
|---|---|
| Document ID | CR-0001 |
| Version | 0.3 |
| Status | Approved 2026-12-10 (APR-0008) |
| Author | product-analyst |
| Date | 2026-12-10 |
| Source | Meeting between the product owner (Zafiza1) and their manager, reported in session on 2026-12-10 (14 points, quoted below) |
| Changes | PRD-0001 v0.3 → v0.4; APR-0004 decisions 1 (department-head approval before `in_review`) and 2 (emergency flag and manager emergency approval) superseded; DMS roles reduced to Super Admin, Manager, Supervisor, Admin (D-5, §3b) |
| Approval | [APR-0008](../approvals/APR-0008.md) |

## 1. Why
After the Sprint 2 demo, management reviewed DMS and asked for 14 changes. Several of them change rules that were approved in APR-0004 (who enters a request, who approves it, the emergency path) and the capacity model approved in schema v0.2. Pipeline §4 says an approved artifact changes only through a change entry, and changes to user flows and architecture need a new approval record. This document is that change entry. No code is written until APR-0008 is approved.

## 2. Decisions already taken by the product owner (2026-12-10)
| # | Question | Decision |
|---|---|---|
| D-1 | How are manual requests entered? | **Admin Distribusi enters them** on behalf of the requesting department (request comes by memo, email, WhatsApp or phone). No department-head approval inside DMS. The request goes straight to `in_review`. |
| D-2 | Does `urgent` need manager approval? | **No.** Urgent is a normal priority with a mandatory reason. No expedited approval path. |
| D-3 | Driver and helper app form | **PWA first** (installable mobile web app, offline per ADR-0004, zero cost). A native APK can follow later. |
| D-4 | ERP integration while the ERP API is unknown (Q5) | **Build the pull adapter with a mock ERP now**; plug in the real connector when the ERP API spec arrives. |
| D-5 | Which roles does DMS have? | **Four web roles, as discussed earlier: Super Admin, Supervisor, Manager, Admin.** "Admin Distribusi" in the meeting points is the role **Admin**. Drivers and helpers use only the field app (CR-10). Role mapping, permissions and migration: §3b. |

## 3. Change items

Each item quotes the meeting point, states the new or changed requirement, and gives acceptance criteria. IDs: `FR-0xx` existing (modified), `FR-0xx` new where marked **new**.

### CR-01 — Automatic intake from ERP (point 1)
> "DMS ini bisa otomatis dan bisa manual, untuk otomatis akan menarik dari ERP."

| ID | Requirement | Priority |
|---|---|---|
| FR-006 (modified, Should → Must) | DMS shall pull distribution-relevant ERP transactions (SO → delivery `DLV`, PO → pickup `PUP`, other mappings configurable) on a schedule (default every 15 min) and on demand ("Sync now"), and create one Distribution Request per ERP document with `source = erp` and the ERP document as business reference. |
| FR-006a **new** | Pulling is idempotent. Key = ERP system + doc type + doc no (unique); the ERP revision is stored as an attribute and must increase. A higher revision updates the request while it is `draft` or `in_review`; once `validated` or later it only raises a warning for Distribution (no change). A lower or equal revision is skipped. A document cancelled in ERP after import raises a warning; Distribution decides (cancel the request or keep it). Sync runs hold a lock, so a scheduled run and "Sync now" never overlap; the adapter keeps a cursor (last successful change timestamp). "Sync now" may be triggered by Admin and the Manager (§3b); the Super Admin configures the connection and sees the sync log. |
| FR-006b **new** | An ERP document that cannot be mapped completely (unknown location, missing weight, unknown item) creates the request as `draft` with a "needs completion" warning listing the missing fields; Admin Distribusi completes it and sends it to `in_review`. |
| FR-006c **new** | Every sync run is logged (start, end, documents read, created, updated, skipped, failed with reason). One bad document is logged as failed and the others are still processed. Failed runs show a warning banner to Admin Distribusi and the Distribution Manager. Requests time out after 30 s and retry up to 3 times with backoff. ERP being unreachable never blocks manual intake or planning (ADR-0003). ERP payloads are untrusted input and are validated like a form; the ERP endpoint and credentials are configured only by the Super Admin and stored as secrets. |
| FR-006e **new** | A complete ERP document goes straight to `in_review` (OQ-1 decided as default) with `entered_by = system`. No human has authorised its content in DMS, so the validator checks it like any manual request; any validator may validate it. |
| FR-006d **new** | Every request shows its origin (ERP / Manual) as a badge and filter. |

Until the ERP API spec exists the adapter runs against a mock ERP (fixtures). The real connector is a separate task once Q5 is answered.

```gherkin
Scenario: ERP sales order becomes a delivery request once
  Given ERP sales order SO-1001 with a known customer location and item weights
  When the ERP sync runs twice
  Then exactly one request exists with source "erp", type "DLV", business ref "SO-1001", status "in_review"
  And the sync log shows 1 created on the first run and 1 skipped on the second

Scenario Outline: ERP revision handling
  Given request DR from SO-1001 revision 1 in status <status>
  When the sync reads SO-1001 revision <rev>
  Then <outcome>
  Examples:
    | status    | rev | outcome                                                    |
    | in_review | 2   | the request is updated to revision 2                       |
    | planned   | 2   | the request is unchanged and a warning is raised           |
    | in_review | 1   | the document is skipped                                    |

Scenario: One bad document does not stop the run
  Given the ERP returns SO-1 (valid), SO-2 (malformed) and SO-3 (valid)
  When the sync runs
  Then SO-1 and SO-3 become requests and SO-2 is logged as failed with the reason

Scenario: Incomplete ERP document waits for Admin Distribusi
  Given ERP purchase order PO-2002 whose supplier has no matching location
  When the ERP sync runs
  Then a request with status "draft" is created with the warning "Lokasi pemasok belum ada di master lokasi"
  And it does not appear in the Distribution queue until Admin Distribusi completes it

Scenario: ERP down does not stop manual work
  Given the ERP endpoint is unreachable
  When the sync runs
  Then the run is logged as failed with the reason and a warning banner is shown
  And Admin Distribusi can still create manual requests and Supervisors can still plan
```

### CR-02 — Manual requests entered by Admin Distribusi (point 2)
> "Untuk manual, di menu request itu minta ke distribusi dan yang data entry adalah admin distribusi."

| ID | Requirement | Priority |
|---|---|---|
| FR-001 (modified) | Manual requests are entered only by **Admin Distribusi** (role **Admin**, internal code `dist_admin`; §3b) on behalf of the requesting department. Additional fields: requesting department, requester name and contact (need not be a DMS user), request channel (memo / email / WhatsApp / phone / other), channel reference, evidence attachment (required for memo and email, optional otherwise). |
| FR-003 (modified) | Department-head approval inside DMS is removed for both manual and ERP requests. A new status `draft` is added: a saved manual request is `draft`; "Submit" moves it to `in_review`. Separation of duties stays: the user who entered, completed or submitted a request may not validate it (FR-007); ERP requests have `entered_by = system` and record `completed_by` / `submitted_by` when a human finishes them. APR-0004 decisions 3 (schema v0.2) and 4 (no self-validation, incl. admin) remain in force. |
| FR-004 | **Replaced** (see CR-12). |
| FR-005 (modified) | Return for revision now returns the request to Admin Distribusi (not to the requester). |
| FR-003a **new** | Control on manual intake: the manager's view lists manual requests without evidence and the share of urgent requests per enterer; every create, submit and priority change is audited. |

Roles: the Requester and Dept Head (Approver) roles are retired (§3b). Historic approval records are kept read-only. Whether departments still log in to track their requests is open question OQ-2.

```gherkin
Scenario: Admin Distribusi records a phoned-in request
  Given Admin Distribusi "Rina"
  When Rina creates a request for department "Sales", requester "Budi", channel "phone", priority "normal"
  And submits it
  Then the request status is "in_review" and it appears in the Distribution queue
  And the request shows "Dientry oleh Rina atas permintaan Budi (Sales) via telepon"

Scenario: The person who entered a request cannot validate it
  Given Rina holds both the Admin and Supervisor roles and entered DR-010
  When Rina tries to validate DR-010
  Then the action is refused with "Anda tidak dapat memvalidasi request yang Anda entry sendiri"

Scenario Outline: Intake permissions
  When a user with role <role> tries to <action>
  Then the response is <result>
  Examples:
    | role        | action                          | result |
    | dist_admin  | create and submit a request     | 201    |
    | dist_admin  | validate a request              | 403    |
    | supervisor  | create a request                | 403    |
    | supervisor  | validate an ERP request         | 200    |
    | manager     | validate an ERP request         | 200    |
    | super_admin | create a request                | 403    |
    | super_admin | validate a request              | 403    |
    | supervisor  | approve a plan                  | 403    |
    | super_admin | approve a plan                  | 403    |
    | manager     | approve a plan they did not build or submit | 200 |

Scenario: Completing an ERP draft counts as entering it
  Given ERP request DR-011 was created as "draft" (entered_by = system)
  And Rina holds both the Admin and Supervisor roles and completed and submitted DR-011
  When Rina tries to validate DR-011
  Then the action is refused with "Anda tidak dapat memvalidasi request yang Anda lengkapi sendiri"

Scenario: Memo request without evidence is refused
  When Admin Distribusi submits a request with channel "memo" and no attachment
  Then submit is refused and the attachment field shows "Lampirkan memo sebagai bukti"
```

### CR-03 — Fleet schedule dashboard (point 3)
> "Buatkan dashboard untuk jadwal armada supaya tidak tabrakan."

| ID | Requirement | Priority |
|---|---|---|
| FR-024 **new** | A schedule board shows, per vehicle and per crew member (driver, helper), the trips by date and shift for a chosen range (day / week). Trips of submitted or approved plans are solid; draft plans are shown as tentative (APR-0007). Maintenance, downtime, leave and "not ready" (CR-08) periods are shown as blocked. |
| FR-024a **new** | Any overlap (same resource, same date, overlapping shift) is highlighted in red with both trips named and a link to each plan; tentative overlaps are amber. |
| FR-024b **new** | Filters: date range, vehicle type, ownership, depot, readiness status, crew role. Visible to all four web roles; read-only. |

```gherkin
Scenario: Clash is visible before approval
  Given approved plan DP-001 uses truck B 1234 CD on 2026-12-14 shift 1
  And draft plan DP-002 also uses B 1234 CD on 2026-12-14 shift 1
  When the Supervisor opens the schedule board for 2026-12-14
  Then the truck row shows DP-001 solid and DP-002 tentative with an amber clash marker linking both plans
```

### CR-04 — Filter orders in Distribution Plan (point 4)
> "Di menu distribution plan, orderan harus bisa di filter."

| ID | Requirement | Priority |
|---|---|---|
| FR-012a **new** | In the Plan Builder, the pool of validated requests (orders) is filterable by: text search (request code, business ref, location), type, department, priority, needed-by range, region, delivery/pickup location, cargo class, source (ERP/manual). Filters combine (AND) and can be cleared in one click; the count of shown/total orders is visible. |
| FR-012b **new** | The plan list is filterable by status, plan date range, vehicle, driver, plan builder and request code. |

### CR-05 — Location master data (point 5)
> "Buatkan master data lokasi."

| ID | Requirement | Priority |
|---|---|---|
| FR-008 **new** | Location master: code (unique), name, type (customer, supplier, warehouse/depot, project site, vendor, other), address, city, region, latitude/longitude, contact name and phone, default time window, access notes (e.g. max vehicle size, gate hours), active flag, optional ERP partner code (for CR-01 mapping). |
| FR-008a **new** | Request stops are chosen from the location master (searchable). Admin Distribusi may add a new location from the request form; it is saved to the master. Inactive locations cannot be chosen; locations used by requests cannot be deleted, only deactivated. |
| FR-008b **new** | Region filters (FR-010, FR-012a) use the location's region. Existing free-text stops are migrated by creating locations from distinct name + address pairs (S6 migration plan). |

### CR-06 — Filter the request list (point 6)
> "Untuk request list harus bisa difilter."

| ID | Requirement | Priority |
|---|---|---|
| FR-009 **new** | The request list is filterable by status, source, type, department, priority, needed-by range, created range, location, cargo class, entered-by, and text search (code, business ref, requester name). Filters are kept in the URL so a filtered list can be bookmarked or shared; an empty result shows which filters are active and a "clear filters" action. |

### CR-07 — Complete vehicle details (point 7)
> "Fleet vehicles nya harus lengkap detailsnya."

| ID | Requirement | Priority |
|---|---|---|
| FR-020 (modified) | Vehicle master adds: brand, model, year, colour, chassis no., engine no., STNK no. + expiry, KIR no. + expiry, insurance policy + expiry, annual tax due date, fuel type, odometer (last reading + date), required driving licence class (SIM), home depot (location master), GPS device id (optional), photos, document attachments (STNK, KIR, insurance). Rental/vendor vehicles add vendor name, contract no. and contract period. Capacity is **weight only** (CR-13); dimensions stay as information, not checked. |
| FR-020a **new** | The vehicle detail page shows all fields grouped (Identity, Documents, Capacity & equipment, Ownership, History of trips and status changes) and flags documents expiring within the warning window (default 30 days, OQ-4) in amber and expired documents in red. |

### CR-08 — Vehicle, driver and helper must be ready (point 8)
> "Armada, Supir & Kernet harus siap baru bisa bekerja atau baru bisa di pakai."

| ID | Requirement | Priority |
|---|---|---|
| FR-025 **new** | **Planning eligibility** (checked when assigning, on validate, submit and approve — error): a vehicle is eligible for a trip only if it has no maintenance/downtime block on the trip dates (date-scoped, consistent with APR-0007; the global status is not used for this), is not retired, and STNK, KIR and insurance are valid on every trip date (a document is valid through its expiry date inclusive; multi-day trips check the last date) and the rental contract covers them. A driver is eligible only if active, not on leave, SIM valid on that date and of the class the vehicle requires. A helper is eligible only if active and not on leave. Documents expiring within the warning window give a warning, not an error. |
| FR-025b **new** | Because active plans are immutable (APR-0005 D-01), a daily job re-checks approved, not-yet-started trips; a document or SIM that became invalid raises a warning to the Supervisors and the Manager, and the start-trip gate (FR-025a) blocks it. |
| FR-025a **new** | **Day-of readiness** (checked before a trip may start — error): the driver completes the pre-trip vehicle checklist in the app (OQ-3 for the items) with no failed critical item, and every assigned driver and helper has checked in for that trip. A failed critical item sets the vehicle to `downtime`, notifies the Supervisors, and the trip cannot start until the plan is changed (controlled change, FR-017). Only a Supervisor can clear `downtime`, with a note (audited). A failed non-critical item is a warning only. Check-in opens 3 hours before the planned start (default, OQ-3); a second check-in is a no-op. The server decides: start-trip rules are evaluated on the server when the event arrives (client time kept as `client_at`, server time as `received_at`); a start recorded offline that arrives after the plan changed or the vehicle went to `downtime` is rejected with a conflict shown to the driver. |
| FR-021 (modified) | Crew master adds: role (driver / helper), SIM class + number + expiry (driver), ID number, phone, photo, leave/unavailability periods, linked login (required for app use). |

```gherkin
Scenario: Expired KIR blocks assignment
  Given truck B 1234 CD whose KIR expires on 2026-12-12
  When the Supervisor assigns it to a trip on 2026-12-14
  Then validation returns error VEHICLE_DOCUMENT_EXPIRED "KIR B 1234 CD habis 12-12-2026"
  And the plan cannot be submitted

Scenario Outline: Document expiry boundaries (trip on 2026-12-14, warning window 30 days)
  Given the vehicle's KIR expires on <expiry>
  When the Supervisor validates the plan
  Then the result is <result>
  Examples:
    | expiry     | result                      |
    | 2026-12-13 | error VEHICLE_DOCUMENT_EXPIRED |
    | 2026-12-14 | warning (expires on trip date) |
    | 2027-01-13 | warning (30 days)           |
    | 2027-01-14 | no message (31 days)        |

Scenario: Document expires after approval
  Given an approved trip on 2026-12-20 and the driver's SIM expires on 2026-12-18
  When the daily re-check runs on 2026-12-19
  Then the Supervisors get warning CREW_DOCUMENT_EXPIRED
  And the driver cannot start the trip until the plan is changed

Scenario: Trip cannot start until crew is ready
  Given an approved trip with driver Andi and helper Joko
  And Andi has completed the pre-trip checklist but Joko has not checked in
  When Andi taps "Mulai perjalanan"
  Then the app refuses with "Kernet Joko belum check-in"
```

### CR-09 — Error handling and warnings everywhere (point 9)
> "Terapkan error handling (warning) di setiap keadaan."

| ID | Requirement | Priority |
|---|---|---|
| NFR-008 **new** | Every user action gives clear feedback in Indonesian: inline field errors on forms (before and after submit), a toast or banner for server results, a confirmation dialog for destructive or irreversible actions (cancel plan, reject, deactivate). |
| NFR-009 **new** | Every API error carries a stable code and a human message; the UI never shows raw exceptions, stack traces or HTTP status text. 401 → back to login with a message; 403 → "Anda tidak punya akses"; 404 → not-found state; 409 → "Data sudah diubah orang lain, muat ulang"; 422 → field errors; 429 → "Terlalu banyak percobaan, coba lagi dalam N detik"; 5xx and network loss → retry banner. |
| NFR-010 **new** | Every list and board has loading, empty and error states. Soft conditions are warnings, not silent: deadline at risk, tentative booking, documents expiring, ERP sync failed, unsynced offline events in the app. A global error boundary catches rendering errors and offers reload. |
| NFR-011 **new** | The catalogue of error and warning codes is documented in API-SPEC and covered by tests. |

### CR-10 — App for drivers and helpers (point 10)
> "Buatkan APP untuk DMS untuk supir dan kernet."

| ID | Requirement | Priority |
|---|---|---|
| FR-046 **new** | An installable PWA for drivers and helpers (field roles `driver` = supir and `helper` = kernet, app only, no web access; §3b). Login with own account; each user sees only trips they are assigned to (NFR-004). |
| FR-046a **new** | App features: today's and upcoming trips; trip detail with stops in order, cargo (incl. cylinder counts), contacts and map link; check-in; pre-trip checklist (driver); start trip; per-stop arrival, departure, actual quantities, result and exception reason (FR-041); photo and signature evidence (FR-042); finish trip; offline queue with visible "belum terkirim" count (ADR-0004). |
| FR-046b **new** | Helpers can check in, view the trip and record stop evidence; starting and finishing the trip are driver-only. Every event records who did it. App use needs a linked login (FR-021); an external helper without a login is checked in and recorded by the driver (`recorded_by` = driver, `on_behalf_of` = helper). |
| FR-046c **new** | Offline (ADR-0004): every queued event carries a client UUID, so replay is idempotent; events replay in order; the server is authoritative (FR-025a). A rejected event is shown as a conflict, never dropped silently. A photo that fails to upload keeps its event queued. An expired session re-authenticates on reconnect without losing the queue. |
| FR-046d **new** | Device security (designed in ADR-0006 and SECURITY-PLAN): token type and lifetime, offline token expiry, IndexedDB wiped on logout, the service worker never caches authenticated API responses, upload size/type limits for photos and signatures. |

This moves FR-040, 041, 042, 043 (trip status as far as used by the app), 044 and 045 (milestone M4) forward. Warehouse handoff and Surat Jalan (FR-030..033) are **not** pulled forward. Until they exist, "start trip" requires FR-025a readiness, and for cargo other than `general`/`fragile` also a loading check recorded in the web app by a Supervisor who did not create, edit or submit that plan (§3b) (keeps the HSE intent of APR-0005 D-05; OQ-9).

```gherkin
Scenario: Offline events replay exactly once
  Given the driver is offline and records arrival, quantity and photo at stop 1
  When the phone reconnects and the queue is sent twice
  Then the server stores each event once and the app shows 0 unsent events

Scenario: Helper cannot start the trip
  When helper Joko taps "Mulai perjalanan" on his trip
  Then the action is refused with 403 "Hanya supir yang dapat memulai perjalanan"

Scenario: Driver sees only own trips
  When driver Andi opens the trip of driver Budi by its link
  Then the app shows "Perjalanan tidak ditemukan" (404)
```

### CR-11 — Polish the UI/UX (point 11)
> "UI UX nya di poles lagi karena masih ada yang kurang bagus dan bikin bingung."

| ID | Requirement | Priority |
|---|---|---|
| NFR-012 **new** | The ui-ux-designer runs a heuristic and accessibility review of every implemented screen (login, requests, queue, plan builder, plan list/detail, fleet) and records each issue with severity and screenshot in `docs/design/UX-REVIEW-0001.md`. Fixes for High/Medium issues are planned in the sprint; the product owner adds the points management found confusing (OQ-6). Consistent Indonesian labels and terms across all screens (glossary in UI-UX.md). |

### CR-12 — Priorities: low, normal, high, urgent; urgent needs a reason (point 12)
> "Priority sudah ada low, normal, high, urgent maka tidak usah ditambahkan emergency, dan saat urgent dipilih langsung muncul 'Why is this urgent?'"

| ID | Requirement | Priority |
|---|---|---|
| FR-004 (replaced) | Priority values are `low`, `normal`, `high`, `urgent`. The separate emergency flag and the emergency approval path are removed. When `urgent` is selected (on entry, or by the Supervisor or Manager on validation), a mandatory field "Why is this urgent?" ("Kenapa urgent?") appears immediately; 10–500 characters after trimming, enforced by the API (422 `URGENT_REASON_REQUIRED` / `URGENT_REASON_TOO_LONG`). The reason is shown in the queue, the plan builder and the request detail. Changing away from urgent keeps the reason in the history. |
| Migration | See §3a. |

```gherkin
Scenario: Urgent asks why immediately
  Given Admin Distribusi is filling a new request
  When they select priority "urgent"
  Then the field "Kenapa urgent?" appears at once and is required
  And submitting with an empty reason shows "Alasan urgent wajib diisi (min. 10 karakter)"

Scenario Outline: Urgent reason length
  When the reason is <reason>
  Then submit is <result>
  Examples:
    | reason                 | result                        |
    | 9 characters           | refused                       |
    | 10 characters          | accepted                      |
    | 10 spaces              | refused                       |
    | 501 characters         | refused                       |

Scenario: Supervisor raises priority to urgent during validation
  When the Supervisor validates DR-030 with priority "urgent" and no reason
  Then validation is refused with URGENT_REASON_REQUIRED
```

### CR-13 — Weight only, no volume (point 13)
> "Untuk weight pake itu saja, ndak perlu pake volume."

| ID | Requirement | Priority |
|---|---|---|
| FR-014 (modified) | Capacity check uses **weight (kg) only**. Volume is no longer read, checked, shown or accepted (the API ignores a `volume` field and API-SPEC notes the change). The volume columns are kept but deprecated (APR-0004 additive rule) and dropped only in a later release after a separate decision. Dimensions are informational. |
| FR-001 (modified) | Request items carry qty, UoM and weight (kg); weight is required for planning (missing weight → warning on entry, error `WEIGHT_MISSING` on plan validate). |

```gherkin
Scenario Outline: Weight-only capacity (vehicle capacity 4000 kg)
  When the trip load is <load> kg
  Then validation gives <result>
  Examples:
    | load | result                  |
    | 4000 | no capacity error       |
    | 4001 | error CAPACITY_EXCEEDED |
```

### CR-14 — Drag cylinders one by one (point 14)
> "Untuk tabung itu bisa di drag & drop satu persatu, ndak harus satu bundle."

| ID | Requirement | Priority |
|---|---|---|
| FR-016a **new** | In the Plan Builder, a request item counted in cylinders (UoM "tabung", or cargo class `pressurized_gas` / `liquid_gas`; final rule OQ-5) is shown as individual cylinder units. The Supervisor can drag a single cylinder to a trip/vehicle, select several and drag them together, or type a count. The per-item total must still equal the requested quantity (QTY_MISMATCH) and every move re-runs the capacity and cargo-compatibility checks. |
| FR-016c **new** | Large quantities: up to 50 unit cards are shown per item; above that the item shows a count with "move N" input and the first cards. Moving more than the remaining quantity is refused; quantities must be whole numbers > 0. A keyboard-only path (select item, type count, choose trip) exists. Non-cylinder items keep moving as one quantity. This supersedes APR-0005 D-03 (drag-drop later). Cylinders stay quantity splits of the request item (no per-unit rows) unless serials are known. |
| FR-016b **new** | Serial numbers are optional here: when known (Asset_Tracker, FR-053) a unit card shows its serial; otherwise units are anonymous counts. |

```gherkin
Scenario: Split 10 cylinders 7 / 3 by dragging
  Given validated DR-020 with 10 tabung oxygen (pressurized_gas)
  And trips T1 (truck A) and T2 (truck B), both eligible for pressurized_gas
  When the Supervisor drags 7 single cylinders to T1 and 3 to T2
  Then T1 shows 7 tabung and T2 shows 3 tabung of DR-020
  And the plan validates without QTY_MISMATCH

Scenario: Cannot move more than remains
  Given 2 tabung of DR-020 are still unassigned
  When the Supervisor types 3 for trip T1
  Then the move is refused with "Sisa hanya 2 tabung"
```
(Under the strict cargo default, APR-0005 D-05, each of T1 and T2 carries only the oxygen of DR-020.)
```gherkin
Scenario: Large quantity stays usable
  Given validated DR-021 with 5000 tabung
  When the Supervisor opens the plan builder
  Then DR-021 shows a count of 5000 with a "move N" input and at most 50 cards
```

## 3a. Data and role migration (input for S6 / S7)
| Existing data | After v0.4 | Rollback |
|---|---|---|
| Requests in `submitted` (waiting for dept-head approval) | Moved to `in_review`, audit note "migrated: dept approval removed" | Back to `submitted` |
| `is_emergency = true` | `priority = urgent`; `emergency_reason` copied to `urgent_reason`; reason shorter than 10 chars or empty → "[migrasi] " + original text (or "[migrasi] emergency tanpa alasan") | Columns kept, values restored from them |
| `is_emergency`, `emergency_reason` columns | Deprecated, no longer written; dropped later with a separate decision | — |
| `requested_priority` | Kept: the priority Admin Distribusi entered; operational priority set on validation | — |
| Historic dept approvals (`request_approvals`, `ApprovalAction`) | Kept read-only for audit | — |
| User roles | Mapped to the four web roles and two field roles, see §3b | §3b |
| Free-text request stops | Locations created from distinct name+address pairs; re-running is idempotent | Location link nulled |
| Volume columns | Deprecated, not dropped (FR-014) | — |

Tests to rewrite: T-016 (intake E2E), T-036 (weight-only, cylinder units), request approval / emergency / RBAC matrix tests (all role-based policy tests, §3b), T-034 capacity and vehicle-eligibility rows.

## 3b. Role model (D-5, input for S6 / S7)
Owner decision 2026-12-10: DMS has **four web roles**: Super Admin, Supervisor, Manager and Admin. Drivers and helpers work only in the field app (CR-10) with field roles that have no web access. Internal role codes differ from display names where an old code would be ambiguous: Admin uses the new code `dist_admin`; the old code `admin` (today's system administrator) is retired and never reused (F-01). A user may hold more than one role; separation of duties is checked per user and per record, not per role.

| Role (code) | Who | Responsibilities |
|---|---|---|
| **Super Admin** (`super_admin`) | IT / system owner | Users and role assignment (four-eyes rules below), system settings, ERP connection and credentials (FR-006c), master data maintenance (vehicles, crew, locations), audit log. Read access to everything. Does no operational work: does not enter or validate requests, build or approve plans, clear `downtime` or record loading checks. |
| **Manager** (`manager`) | Distribution Manager | Approves plans and plan changes and manages cargo rules (reserved to this role, APR-0005 D-04/D-05). May validate requests and build plans. KPI, audit log, manual-intake control view (FR-003a), ERP "Sync now". |
| **Supervisor** (`supervisor`) | Distribution supervisor (former planner and fleet coordinator duties) | Validates requests and sets operational priority (FR-007), builds and submits plans, assigns vehicles and crew; maintains vehicles, crew, locations and readiness: clears `downtime`, records the loading check (CR-10), receives readiness and expiry warnings. |
| **Admin** (`dist_admin`), shown as "Admin" / "Admin Distribusi" | Distribution admin | Enters, edits (draft) and submits manual requests; completes ERP drafts; receives and fixes requests returned for revision (FR-005); adds locations from the request form; ERP "Sync now". Views queue, plans and the schedule board. POD and reconciliation are added only when those modules are built (not in Sprint 3). |
| Driver (`driver`), field app only | Supir | Own trips only: check-in, pre-trip checklist, start/finish trip, stop events and evidence (CR-10). |
| Helper (`helper`), field app only | Kernet | Own trips only: check-in, stop events and evidence (CR-10). |

### Capabilities
| Capability | Super Admin | Manager | Supervisor | Admin |
|---|---|---|---|---|
| Users, roles, settings, ERP connection and credentials | ✅ | — | — | — |
| Enter, edit draft and submit a manual request; complete an ERP draft | — | — | — | ✅ |
| Validate, return or reject a request; set operational priority | — | ✅ | ✅ | — |
| Build, validate and submit a plan; assign vehicle and crew | — | ✅ | ✅ | — |
| Approve or return a plan; decide a plan change; manage cargo rules | — | ✅ | — | — |
| Vehicle and crew master data | ✅ | view | ✅ | view |
| Readiness: clear `downtime`, record loading check | — | — | ✅ | — |
| Location master (add, edit, deactivate) | ✅ | — | ✅ | add from request form |
| ERP "Sync now" | — | ✅ | — | ✅ |
| ERP sync log | ✅ | ✅ | ✅ | ✅ |
| View requests, plans, fleet, schedule board | ✅ | ✅ | ✅ | ✅ |
| KPI, audit log (incl. role changes), manual-intake control view | ✅ | ✅ | — | — |
| Reconciliation, POD (later phase, not in Sprint 3) | — | ✅ | — | ✅ |

Separation of duties:
- The user who entered, completed or submitted a request cannot validate it (FR-003). A user holding both Admin and Supervisor is refused on those requests, including ERP drafts they completed.
- The Manager never approves or returns a plan they created, edited or submitted (current `PlanLifecycle` rule), and never decides a plan-change request they raised (APR-0005 D-04). There is no Super Admin override.
- For every trip that needs a loading check (CR-10: any cargo class other than `general` and `fragile`), the loading check is recorded by a Supervisor who did not create, edit or submit that plan. Clearing `downtime` needs a note, is audited and notifies the Manager.
- Role assignment: nobody can assign, remove or change their own roles. Granting or removing Super Admin or Manager needs a second Super Admin to confirm (four-eyes). Every role change is audited and notified to the Manager and all Super Admins.
- Editing a vehicle or crew document expiry (STNK, KIR, insurance, SIM) is audited; an edit made within 7 days of a trip that uses the vehicle or driver notifies the Manager (merging planner and fleet duties into Supervisor would otherwise let one person bypass FR-025 unseen).
- Go-live conditions: at least two active Manager accounts and two active Super Admin accounts (OQ-11).

### Role migration
| Existing role | New role | Note |
|---|---|---|
| `admin` (system administrator today) | `super_admin` (new role row) | Users moved explicitly; the old `admin` role row is then left with no permissions and is never reused |
| — | `dist_admin` (display name "Admin") | New role row, assigned by the Super Admins to the distribution admins after cutover |
| `manager` | `manager` | Unchanged |
| `planner`, `fleet_coordinator` | `supervisor` | A user holding both gets one Supervisor role. This widens rights both ways (planners gain vehicle/crew data incl. phone and SIM; fleet staff gain plan building); accepted in APR-0008 with the audit controls above |
| `requester`, `approver` | none | Roles kept with no permissions (history) |
| `warehouse` | none | Warehouse handoff (FR-030..033) is not built yet; who operates it is decided with that module (OQ-12) |
| `auditor` | none | Audit log and KPI go to Super Admin and Manager. There is no independent audit role any more (OQ-12) |
| `driver` | `driver` | Field app |
| — | `helper` | Field app, new |

Cutover steps:
1. Before migrating, list every user whose roles change or disappear. Users left with no role are deactivated. The Manager and a Super Admin sign off the list (recorded in the deployment log).
2. Code and data deploy together. All API tokens and sessions are revoked at cutover, so nobody keeps old role rights in an open session.
3. Rollback: delete every `super_admin`, `dist_admin`, `supervisor` and `helper` grant made since cutover, restore only the snapshot of the previous user-role rows, and revoke all tokens and sessions again. A test proves that a user given `dist_admin` after cutover has no system rights after rollback.

The permission catalogue (seeder) and every role-based policy and test are rewritten to these roles in Sprint 3 (S7 security plan first). The seeder keeps its production guard and its demo accounts stay development-only; a test asserts that `dist_admin` holds no `admin:*` permission.

## 4. Requirement validation (requirement-validation skill)
| Check | Result |
|---|---|
| Complete — every meeting point has at least one requirement | 14/14 mapped (CR-01..CR-14) |
| Consistent with approved decisions | Conflicts with APR-0004 (dept approval, emergency path) resolved by D-1/D-2; supersession recorded in APR-0008. APR-0007 (tentative drafts) reused in CR-03. Asset_Tracker owns serials (Q8) kept in CR-14. |
| Testable — acceptance criteria | Gherkin given for CR-01, 02, 03, 08, 12, 14; CR-04/05/06/07/09/10/11/13 are list/field requirements testable by table checks; S8 adds per-task criteria |
| Feasible in zero-cost mode | Yes: PWA, mock ERP, open-source libraries only. No paid service needed. |
| Traceable | PRD v0.4 change log links here; S8 backlog tasks will cite CR item IDs |

## 5. Downstream impact (flagged for project-manager, pipeline §4)
| Stage | Artifact | Change needed | Owner |
|---|---|---|---|
| S3 | SYSTEM-FLOW.md | Actors = §3b roles; new intake flow (ERP pull + Admin entry, no dept approval); urgent; readiness gates; driver/helper day-of flow | system-architect |
| S4 | UI-UX.md (+ UX-REVIEW-0001) | SCR-01 rework, location master, vehicle detail, schedule board, filters, cylinder units, PWA screens, error/warning patterns, UX review | ui-ux-designer |
| S5 | ADR-0005 ERP pull adapter (schedule, idempotency key, mock), ADR-0006 PWA for driver/helper (service worker, install, extends ADR-0004); API-SPEC new endpoints + error catalogue | system-architect |
| S6 | DATABASE-SCHEMA v0.3 | `locations`, vehicle document fields, crew SIM/leave, readiness checks + check-ins, ERP sync log + source keys, `urgent_reason`, drop volume, migrate emergency → urgent and free-text stops → locations; rollback plan | database-engineer |
| S7 | SECURITY-PLAN | Role model §3b (four web roles + driver/helper field roles), new permission matrix and role migration; removed Requester/Approver intake; ERP credentials as secrets; PWA token storage; driver/helper data scoping | security-engineer |
| S8 | SPRINT-BACKLOG-S3 | Tasks for CR-01..14 and the §3b role model (role migration + rollback test, four-eyes role assignment, seeder rewrite, policy tests per role) | project-manager |
| Other | EBP portal OQ-D2 | DMS roles become Super Admin, Manager, Supervisor, Admin (+ driver/helper in the field app): the EBP role mapping must be revisited | product owner |

Sprint 2 leftovers (T-010 notifications, T-015 OpenAPI, T-016 / T-036 E2E) stay in place; T-016 (DR submit → approve → validate) must be rewritten for the new intake flow.

## 6. Open questions
| # | Question | Default if not answered | Owner |
|---|---|---|---|
| OQ-1 | Do ERP-pulled requests go straight to `in_review` (authorised already in ERP)? | Yes — applied in FR-006e | Product owner |
| OQ-2 | Do departments still log in (read-only) to follow their requests? | **No** (changed in v0.3 to fit the four roles of D-5; their accounts are deactivated at cutover, §3b): departments get status from Admin Distribusi. A read-only department role can be added later by a change entry | Product owner |
| OQ-3 | Items of the pre-trip vehicle checklist and which are critical | Draft list from the fleet team + HSE: tyres, brakes, lights, oil/coolant, APAR (fire extinguisher), cylinder rack and straps, P3K, documents on board (PO decision 2026-12-12: fire extinguisher and APAR are one critical item) | Fleet / HSE |
| OQ-4 | Warning window for expiring documents | 30 days | Fleet team |
| OQ-5 | Which items count as cylinders | UoM "tabung" or gas cargo classes | Warehouse |
| OQ-6 | Which screens management found confusing | UX review finds them; product owner adds specifics | Product owner |
| OQ-7 | ERP name and API (Q5) | Mock adapter until known | Company IT |
| OQ-8 | Point 8 was expanded into a pre-trip checklist and crew check-in in the app. Is that what management meant? | Yes, as written in CR-08 | Product owner |
| OQ-9 | Before warehouse handoff exists, may gas/hazardous trips start with only a loading check by a Supervisor who is not the plan's builder? | Yes (CR-10) | Product owner / HSE |
| OQ-10 | Are ERP document changes pushed back to ERP (status/POD)? | Not in this CR; stays FR-054 (Phase 5) | Product owner |
| OQ-11 | Are there at least two Manager and two Super Admin accounts? Plan approval and role changes need a second person | Yes; it is a go-live condition (§3b). Supervisors build plans, so a second Manager is needed only when a Manager builds one | Product owner |
| OQ-12 | Who covers the retired Warehouse and Auditor roles? | Warehouse: decided with the warehouse module (Phase 3). Auditor: Super Admin and Manager see the audit log and KPI | Product owner |

## 7. Independent review (S2)
Reviewers: system-architect (architecture + security lens) and qa-engineer, 2026-12-10. Both verdicts: APPROVE WITH CHANGES.

| Finding | Resolution in v0.2 |
|---|---|
| ERP idempotency key / revisions / cancelled docs / overlapping runs / partial failure (arch F-01, QA F-03, F-15) | FR-006a, FR-006c, FR-006e, scenarios |
| Vehicle eligibility vs global status; re-check after approval; expiry boundaries (arch F-02, QA F-01) | FR-025, FR-025b, boundary outline |
| Offline readiness and app events; server authoritative (arch F-03, QA F-06, F-13) | FR-025a, FR-046c, scenarios |
| Migration of in-flight requests, emergency, roles (arch F-04, F-16) | §3a, APR-0008 impact |
| PWA auth and device security; external crew (arch F-05) | FR-046b, FR-046d → ADR-0006 / S7 |
| ERP requests and SoD; RBAC matrix (QA F-04) | FR-003, FR-006e, intake outline |
| Urgent reason rules (QA F-02) | FR-004, outlines |
| Large cylinder quantities, keyboard path (QA F-05, arch F-13) | FR-016c, scenarios |
| Volume drop is destructive (arch F-06, QA F-11) | FR-014: deprecate, not drop |
| Evidence and urgent-abuse control (arch F-07) | FR-003a |
| Start of gas trips without warehouse handoff (arch F-08) | CR-10 loading check, OQ-9 |
| Downtime clearing (arch F-09) | FR-025a |
| ERP input untrusted, credentials, location duplicates (arch F-10) | FR-006c; duplicate check moved to S8 criteria |
| Stale PRD text (arch F-11) | PRD v0.4 fixed (G-01, US-12, order) |
| Point 8 extrapolation (arch F-14) | OQ-8 |
| Filters, locations, vehicle fields, error catalogue, shift overlap, UX review measures (QA F-07..F-12, F-14; arch F-12) | Become acceptance criteria of the S8 tasks; shift overlap defined in S3 |

### Review of v0.3 (role model)
Reviewer: security-engineer, 2026-12-10. Verdict: APPROVE WITH CHANGES. All 15 findings resolved in v0.3 before approval was requested.

| Finding | Resolution |
|---|---|
| F-01 (High) reusing code `admin` for Admin Distribusi; rollback could grant system rights | New code `dist_admin`; `admin` retired, not reused; explicit cutover and rollback steps, token revocation, rollback test (§3b) |
| F-02 (High) Super Admin could grant itself Manager | No self role change; four-eyes for Super Admin/Manager grants; role changes notified; two Super Admins at go-live |
| F-03, F-05 Super Admin readiness and validate rights contradicted the text | Removed from matrix; outline row `super_admin validate 403` |
| F-04 inconsistent "Sync now" list | One list: Admin and Manager; log visible to all |
| F-06 ERP draft completer could validate | `completed_by` / `submitted_by` included in SoD; scenario added |
| F-07 plan editor and change requester | SoD bullet matches `PlanLifecycle` (creator, editor, submitter) |
| F-08 one Supervisor builds plan and records hazardous loading check | Loading check by a Supervisor who is not the plan's builder; OQ-9 reworded |
| F-09 planner + fleet merge widens rights | Accepted in APR-0008; expiry edits audited and near-trip edits notify the Manager |
| F-10 retired-role users and audit independence | Cutover step 1 (list, deactivate, sign-off); Manager sees role-change audit; no independent auditor stated |
| F-11 single Manager | Go-live condition (OQ-11), no override |
| F-12 Admin row vs matrix | POD/reconciliation marked later phase; returned requests go to Admin |
| F-13 re-check warnings | FR-025b also warns the Manager |
| F-14 PRD stories and scenarios | PRD v0.5 US-04..07, FR-011 and FR-007/012/015 scenarios updated |
| F-15 seeder | S8 task: seeder rewrite, production guard kept, `dist_admin` has no `admin:*` test |

## 8. Change Log
| Version | Date | Author | Change |
|---|---|---|---|
| 0.1 | 2026-12-10 | product-analyst | Initial change request from management review (14 points) and owner decisions D-1..D-4 |
| 0.2 | 2026-12-10 | product-analyst | Applied S2 review findings (§7): ERP revisions and SoD, date-scoped eligibility and re-check, offline/app rules, migration table §3a, urgent reason limits, volume deprecated not dropped, large cylinder quantities, OQ-8..10 |
| 0.3 | 2026-12-10 | product-analyst | Owner decision D-5: four web roles (Super Admin, Manager, Supervisor, Admin) + driver/helper field roles; new §3b (responsibilities, capabilities, SoD, role migration); role names updated in CR-01..14; OQ-2 default changed to no department login; OQ-11, OQ-12; security review F-01..F-15 applied (Admin code `dist_admin`, four-eyes role changes, SoD for ERP drafts and hazardous loading checks, cutover/rollback) |
| 0.3.1 | 2026-12-10 | product-analyst | Clarification found in S3 (no scope change, within APR-0008): §3b loading-check SoD applies to every cargo class that CR-10 requires a loading check for (all except `general`/`fragile`), not only gas/hazardous |
