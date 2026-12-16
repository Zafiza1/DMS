# Change Request CR-0002: Cargo dimensions and three-dimension capacity check

| Field | Value |
|---|---|
| Document ID | CR-0002 |
| Version | 0.1 |
| Status | Approved 2026-12-15 (APR-0014) |
| Author | product-analyst |
| Date | 2026-12-15 |
| Source | Meeting between the product owner (Zafiza1) and management on 2026-12-14; answers given in session on 2026-12-15 (quoted below) |
| Changes | PRD-0001 FR-014 (and its use in FR-001, FR-020); CR-0001 CR-13 / FR-014 "weight only, deprecate volume" superseded; T-068 capacity acceptance text superseded; new task T-091 |
| Approval | [APR-0014](../approvals/APR-0014.md) |

## 1. Why
CR-0001 CR-13 made the capacity check weight-only. Management met on 2026-12-14 and decided that weight alone does not decide whether cargo fits a vehicle: bulky light cargo fills a deck before it reaches the weight limit. The capacity check must therefore use weight, volume and floor area. This reverses a decision approved in APR-0008 (CR-13), so it needs its own change entry and approval (pipeline §4). No code is written for this change until APR-0014 is approved (it is, 2026-12-15).

## 2. Decisions (product owner, 2026-12-15)
| # | Question | Decision |
|---|---|---|
| D-1 | Who enters the cargo dimensions, and when? | **Admin Distribusi, manually, at intake** (manual requests and ERP-sourced requests). The ERP never sets them. Quote: "Keduanya / Admin Distribusi saat input". |
| D-2 | Is the capacity check advisory or blocking? | **Blocking** on all three dimensions. Quote: "Cek kapasitas memblokir". |
| D-3 | E-mail notifications? | **Not now.** Core DMS first; T-010 stays in-app only and is scheduled last. Quote: "Sementara ndak perlu dulu yang penting core dms nya dulu". |

## 3. Change items

### CD-01 — Cargo dimensions on every request
| ID | Requirement | Priority |
|---|---|---|
| FR-001 (modified) | Every distribution request carries three cargo values: **weight (kg)**, **volume (m³)** and **surface area (m², floor footprint)**. They are request-level totals for the whole request, entered by Admin Distribusi on the request form (manual request, or completing an ERP-sourced request). |
| FR-001a **new** | The ERP pull (FR-006) never sets or overwrites the three values; an ERP-sourced request arrives without them and Admin Distribusi fills them in. A higher ERP revision (FR-006a) leaves values already entered untouched. |
| FR-001b **new** | A **draft** may be saved with any of the three empty or zero. **Validation** (`in_review` → `validated`) requires all three > 0; otherwise it is refused with `CARGO_DIMENSIONS_REQUIRED`, whose `details[]` list each missing field. Values must be numeric, > 0 and within column limits (see §5.1). |
| FR-001c **new** | The Supervisor may correct the three values during validation. Every change writes an audit row with the before and after value per field (same transaction as the validation). Admin Distribusi may edit them only while the request is `draft` or returned for revision; after `validated` they are read-only except through the plan-change flow. |
| FR-006b (modified) | The "needs completion" warning for an incomplete ERP document also lists the three cargo values while they are missing. |

Item-level `weight_kg` / `volume_m3` on request items (FR-001, CR-0001) stay as optional informational detail. The **request-level values are the only source for the capacity check** (see open question OQ-1).

```gherkin
Scenario: ERP request waits for cargo dimensions
  Given ERP sales order SO-1001 is pulled
  Then the request exists with status "draft" and cargo weight, volume and area empty
  And the warning lists "Berat, volume dan luas belum diisi"

Scenario: Validation needs all three values
  Given request DR-040 in_review with weight 500 kg, volume 2.5 m3 and area 0
  When the Supervisor validates DR-040
  Then validation is refused with CARGO_DIMENSIONS_REQUIRED naming "area"

Scenario: Supervisor corrects a value during validation
  Given request DR-041 in_review with weight 500 kg, volume 2.5 m3, area 4 m2
  When the Supervisor sets area to 6 and validates
  Then the request is validated with area 6
  And an audit row records area before 4 and after 6
```

### CD-02 — Vehicle capacity in three dimensions
| ID | Requirement | Priority |
|---|---|---|
| FR-020 (modified) | Vehicle master data carries **max load (kg)** (exists), **cargo volume (m³)** (exists, no longer deprecated) and **deck area (m²)** (new). All three are maintained with the existing vehicle edit permission (`fleet:manage`); no new permission. Changes are audited like other vehicle edits. |
| FR-020b **new** | A vehicle with any of the three capacity values missing or 0 is **not usable in a plan** (see FR-014). It may still be saved as a record, so existing vehicles keep working as data until Supervisor fills them in. The vehicle list and detail show "Kapasitas belum lengkap" for it. |

### CD-03 — Blocking capacity check on three dimensions (supersedes CR-13)
| ID | Requirement | Priority |
|---|---|---|
| FR-014 (modified) | The system shall check vehicle capacity on **weight (kg), volume (m³) and floor area (m²)**. For each trip, the sum of the cargo values allocated to it must not exceed the vehicle capacity in **any** dimension (equal is allowed). A trip that exceeds one is **refused** (blocking, same level as other constraint errors; Submit stays disabled). The error `CAPACITY_EXCEEDED` names the dimension (`details[].dimension` = `weight`, `volume` or `area`, with load and capacity); when several are exceeded, one detail per dimension. | Must |
| FR-014a **new** | A trip whose vehicle lacks a capacity value (FR-020b) is refused with `VEHICLE_CAPACITY_MISSING`, naming the missing dimension. A request in the trip without the three values cannot be validated (FR-001b), so it cannot reach a plan. |
| FR-014b **new** | Split requests: when a request is split across trips (or cylinder units are moved, FR-016a), each trip carries the request's values pro rata to the allocated quantity share of that request (same share rule as today's weight and volume). Area is shared the same way. The shares of one request sum to the full value (rounding remainder goes to the last allocation). |

This **supersedes** CR-0001 CR-13 "Weight only, no volume" (FR-014 text and its Gherkin "Weight-only capacity"), and the T-068 acceptance line "Capacity uses weight (kg) only; volume neither read nor required".

```gherkin
Scenario Outline: Three-dimension capacity (vehicle 4000 kg, 12 m3, 8 m2)
  When the trip load is <kg> kg, <m3> m3, <m2> m2
  Then validation gives <result>
  Examples:
    | kg   | m3   | m2   | result                                         |
    | 4000 | 12.0 | 8.0  | no capacity error                              |
    | 4001 | 12.0 | 8.0  | CAPACITY_EXCEEDED, dimension weight            |
    | 3000 | 12.1 | 8.0  | CAPACITY_EXCEEDED, dimension volume            |
    | 3000 | 10.0 | 8.1  | CAPACITY_EXCEEDED, dimension area              |
    | 4500 | 13.0 | 9.0  | CAPACITY_EXCEEDED with three details           |

Scenario: Vehicle without deck area cannot be used
  Given vehicle B 1234 XY with 4000 kg, 12 m3 and no deck area
  When the Supervisor assigns a request to a trip of that vehicle
  Then the trip is refused with VEHICLE_CAPACITY_MISSING naming "area"
  And after the deck area is filled in the same assignment is accepted

Scenario: Split request carries its share
  Given validated DR-050 of 1000 kg, 6 m3, 4 m2 with 10 tabung
  When 7 tabung go to trip T1 and 3 to trip T2
  Then T1 carries 700 kg, 4.2 m3, 2.8 m2 and T2 carries 300 kg, 1.8 m3, 1.2 m2
```

### CD-04 — Notifications (non-change)
E-mail notifications are not required now (D-3). T-010 remains in-app only, is scheduled last in Sprint 4, and D-S3-10 stays at its default (in-app only). No requirement text changes.

## 3a. Data migration
| Existing data | After CR-0002 | Rollback |
|---|---|---|
| Requests in `draft` / `in_review` | New columns null; Admin Distribusi fills them; a `in_review` request without them cannot be validated until filled | Columns left, ignored |
| Requests already `validated` or later | Left as is (values null, no check re-run). A plan built on them keeps its prior validation; re-validating such a plan after change shows `CARGO_DIMENSIONS_REQUIRED` for those requests, and Distribution fills the values (OQ-2) | — |
| Vehicles | `capacity_volume_m3` kept (no longer deprecated); `capacity_deck_area_m2` new, null. Vehicles with a null in any dimension become unusable in plans until filled (FR-014a); a go-live checklist item lists them | Column ignored |
| Item-level weight/volume | Kept, informational | — |

Additive only (APR-0004 rule): nothing dropped.

## 4. Requirement validation (requirement-validation skill)
| Check | Result |
|---|---|
| Testable | Each item has a Gherkin scenario; error codes and the boundary (equal allowed) are fixed |
| Consistent | Supersedes CR-0001 CR-13 and the T-068 line explicitly; FR-001, FR-006b, FR-014, FR-020 modified; no other FR changes |
| Traceable | Meeting 2026-12-14 → D-1..D-3 → CD-01..CD-04 → FR → T-091 / T-068 / T-078 / T-079 / T-080 |
| Feasible | Zero cost; additive columns; reuses the existing constraint checker (it already compares weight and volume) |
| Separation of duties | No new role or permission. The Supervisor who corrects values is the validator (existing SOD-01/02 apply; the audited before/after is the control) |

## 5. Downstream impact (flagged for project-manager, system-architect, pipeline §4)

### 5.1 Schema (for database-engineer; additive, no drops)
- `distribution_requests`: `cargo_weight_kg numeric(12,2) null`, `cargo_volume_m3 numeric(12,3) null`, `cargo_area_m2 numeric(12,2) null`, each with a check `> 0` when not null.
- `vehicles`: `capacity_deck_area_m2 numeric(10,2) null`, check `> 0` when not null.
- Allocation share is computed, not stored (same as today); the plan constraint result stores load and capacity per dimension in its `details`.
- DATABASE-SCHEMA gets an addendum (next migration number after the current last one); the exact names are the architect's and database-engineer's decision.

### 5.2 API (for API-SPEC, owned by system-architect)
- Request create/update/validate: accept and return `cargoWeightKg`, `cargoVolumeM3`, `cargoAreaM2`; only Admin (draft/returned) and Supervisor (at validation) may write them; the ERP mapper ignores them.
- Vehicle create/update/detail: `capacityDeckAreaM2`; `capacityVolumeM3` documented again as active. `VehicleRequest` rules: `gt:0`, same pattern as the existing capacity fields.
- Errors (T-058 `ErrorCatalogue`, `lang/id/errors.php`): `CARGO_DIMENSIONS_REQUIRED` (422), `CAPACITY_EXCEEDED` (extended with `details[].dimension`), `VEHICLE_CAPACITY_MISSING` (422). `WEIGHT_MISSING` on plan validate stays as a safeguard for older rows.
- No new route, so no new RBAC matrix row; existing rows for request update/validate and vehicle update are re-tested.

### 5.3 Screens (for ui-ux-designer)
- SCR-01 request form: three required-at-validation fields with units and a hint that all three are needed to validate; draft saves without them.
- Validation view (Supervisor): fields editable, change visible in the audit trail.
- SCR-12 vehicle detail and form: deck area field next to kg and m³; "Kapasitas belum lengkap" badge.
- SCR-03 Plan Builder: capacity meter per trip shows kg, m³ and m²; the exceeding dimension is named in the error.

### 5.4 Tasks (SPRINT-BACKLOG-S3, §3/§4 only)
- **T-091** new (backend-engineer, Sprint 4; deps T-056, T-064; reviewers qa-engineer, security-engineer): columns, request and vehicle API fields, validation rule, audit, three-dimension checker, error codes.
- **T-068** amended: capacity moves to T-091; keeps pool filters, list filters, allocations.
- **T-078**, **T-079**, **T-080**: UI fields and displays as in §5.3.
- Tests to rewrite: `CapacityWeightOnlyTest` (T-068) is replaced by T-091's tests; T-034 capacity rows; T-036 E2E gets an over-area case; T-016 E2E gets the dimensions at entry.
- T-088 (UX review) and T-090 (traceability) include CR-0002 scenarios.

## 6. Open questions
| # | Question | Default used |
|---|---|---|
| OQ-1 | Are the three values per request (total), or per request item? The meeting said "every request". | Per request; item-level weight/volume stay informational. Split requests use pro rata shares (FR-014b). Confirm with management; per-item values would be a further change |
| OQ-2 | What happens to requests already validated before this change? | Left alone; Distribution fills values only if their plan is re-validated |
| OQ-3 | Is "surface area" the floor footprint of the cargo as loaded (stacked cargo counts once)? | Yes, floor footprint as stated by the product owner; stacking rules are not modelled |
| OQ-4 | Is a small tolerance (rounding) allowed on the limit? | Equal allowed, same 0.0005 numeric tolerance as the current checker; no business tolerance |

## 7. Risks
| Risk | Impact | Mitigation |
|---|---|---|
| Manual entry of three numbers slows intake and invites estimates | Medium: wrong values pass the check | Supervisor corrects at validation with audited before/after; hint text; consider default units from item master later (not in scope) |
| Existing vehicles lack volume or area, so planning stops at go-live | High at cutover | FR-020b list of incomplete vehicles in the go-live checklist; fill before cutover |
| Reversal of CR-13 invalidates Sprint 3 and 4 artefacts (T-068 text, API-SPEC note "ignores volume", UI weight-only text) | Medium: inconsistent docs | §5 lists them; project-manager tracks edits; reviewers check the superseded wording is gone |
| Pro rata share on split cylinders is only an approximation of real footprint | Low to Medium | Accepted by default (OQ-1); revisit if management wants per-item values |
| Blocking check with a wrong capacity master blocks valid plans | Medium | Vehicle capacity edits audited; Supervisor can correct master data immediately (existing permission) |

## 8. Change Log
| Version | Date | Change | By |
|---|---|---|---|
| 0.1 | 2026-12-15 | First version; approved by APR-0014 | product-analyst |
