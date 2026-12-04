# Project Brief: Distribution Management System (DMS)

| Field | Value |
|---|---|
| Stage | 1 — Discovery & Brainstorming |
| Version | 0.1 |
| Author | product-analyst |
| Status | Draft |
| Approval | Pending — docs/approvals/ |
| Source | `Laporan_Konsep_Manajemen_Distribusi.docx` (diskusi 27 Nov 2026) |

## 1. Problem
Distribution work is requested ad-hoc across departments (sales delivery, supplier pickup, returns, internal movement, asset transfer, field service, documents, special requests). Today there is no single intake, no central planning authority, and no auditable link between a request, the fleet plan, shipments, trips, and proof of delivery. Requests are made informally, work is dispatched uncontrolled, and there is no reliable reconciliation of what was planned vs. what actually happened — for goods, assets, and pressurized cylinders.

## 2. Goals & Success Metrics
| Goal | Metric | Target | How measured |
|---|---|---|---|
| One-gate intake | % distribution jobs with a recorded Distribution Request | 100% (non-emergency) | Request registry vs. actual dispatch records |
| Centralized planning | % trips planned via Distribution Plan before dispatch | 100% | Plan coverage report |
| Traceability | Requests traceable Request → Plan → Shipment → Trip → POD | 100% of closed jobs | Audit sample |
| On-time execution | On-Time Delivery / On-Time Pickup | TBC (baseline first) | KPI dashboard |
| Fleet efficiency | Vehicle Utilization, Cost per Trip, Consolidation Rate | Baseline + improvement | KPI dashboard |
| Controlled closure | Jobs closed only after reconciliation | 100% | Closure checklist enforcement |

## 3. Target Users
| Persona | Needs | Current workaround |
|---|---|---|
| Requester dept. (Sales, Purchasing, Warehouse, etc.) | Submit, track, and close distribution jobs | Informal requests, phone/chat |
| Dispatch planner | Prioritize, schedule, split/merge loads, assign fleet & crew | Manual coordination |
| Fleet coordinator | Vehicle/driver readiness, maintenance liaison | Spreadsheets/WhatsApp |
| Distribution admin | Documents, Surat Jalan, POD, reconciliation | Paper/manual |
| Warehouse | Prepare goods, verify physical qty, issue shipping docs | Manual checking |
| Driver / crew | Simple mobile task list, capture proof | Phone calls |
| Distribution manager | KPIs, exceptions, cost reporting | Manual reports |

## 4. Proposed Solution (high level)
A Distribution Management System acting as the single control point for all transport/field work. Every department submits a Distribution Request (DR); Distribution converts approved requests into a Distribution Plan (DP) that splits loads into Shipments and consolidates work into Trips. Warehouse prepares goods and issues Surat Jalan per final shipment; drivers execute via a simple mobile interface and submit proof; everything is reconciled before closure. The DMS sits between requesters and the ERP/inventory system of record, which remains authoritative for stock and business transactions.

## 5. Scope
- **In scope (MVP):** Request intake & approval, planning & dispatch (manual/assisted), shipment/trip management, fleet & crew master data, warehouse handoff & Surat Jalan tracking, driver mobile interface, POD/exception capture, reconciliation & closure, basic KPI dashboard.
- **Out of scope:** GPS live tracking, route optimization engine, AI-assisted dispatch (Phase 7–8 per concept roadmap), accounting/payroll, customer-facing portal.
- **Later phases:** GPS & route optimization; AI-assisted dispatch; advanced cost allocation; deeper ERP/cylinder-asset integration.

## 6. Constraints
- Budget: zero-cost mode — no paid APIs/services without approval record (`allow_paid_services: false`).
- Timeline: phased per roadmap; process & core data first.
- Regulatory / data: Surat Jalan and cargo handling rules; hard safety constraints for pressurized cylinders and liquid gas (compatibility, securing, vehicle type are hard constraints, not efficiency factors).
- Existing systems to integrate: ERP chosen by company (candidate: Odoo — fit-gap pending), warehouse/inventory, asset/cylinder tracking.

## 7. Assumptions & Risks
| Item | Type | Impact | Validation / mitigation |
|---|---|---|---|
| DMS built as separate app integrated to ERP via API | assumption | Architecture & cost | Fit-gap analysis vs chosen ERP before S5 |
| Request categories DLV/PUP/RET/MOV/TRF/SRV/DOC/SPC are sufficient | assumption | Data model | Validate actual job list with company |
| Fleet = own vehicles + rental/vendor mix | assumption → **confirmed 2026-12-03** | Fleet model | Model armada: sendiri + rental/vendor |
| Job categories DLV/PUP/RET/MOV/TRF/SRV/DOC/SPC | assumption → **confirmed 2026-12-03** | Data model | Daftar kategori final untuk MVP |
| ERP = existing non-Odoo system (name TBD) | assumption → **confirmed 2026-12-03** | Architecture & cost | Nama & API capability ERP masih perlu diisi |
| Volume unknown (daily requests, fleet size, drivers, regions) | risk | Sizing & performance | Collect baseline metrics before Phase 2 |
| Safety rules for cylinders may be stricter than doc states | risk | Legal/safety | Validate with company HSE before coding constraints |

## 8. Options Explored During Brainstorming
| Option | Why chosen / rejected |
|---|---|
| DMS as ERP module | Rejected for MVP — faster to build focused app; revisit after fit-gap |
| DMS as standalone web app + API integration | Chosen — keeps transport logic independent, integrates to ERP as system of record |
| Auto-optimized dispatch | Rejected for MVP — start Manual/Assisted; needs historical data first |
| Surat Jalan as central object | Rejected — DR + DP are control objects; SJ is a per-shipment document |

## 9. Open Questions
- Confirm list of job categories and per-category requester roles.
- Fleet model: own / rental / vendor mix; vehicle capacity data.
- Who is accountable for dispatch authorization (role, not name)?
- Surat Jalan cardinality rule (per shipment / customer / vehicle) and legal format.
- Emergency request procedure and who may approve it.
- Daily request volume, fleet size, driver count, service regions (for sizing).
- Cost allocation method per trip/shipment/request.
