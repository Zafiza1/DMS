# Architecture Document: Distribution Management System (DMS)

| Field | Value |
|---|---|
| Stage | 5 — System Architecture |
| Version | 0.1 |
| Author | system-architect |
| Reviewers | security-engineer, devops-engineer, backend-engineer, frontend-engineer |
| Status | Approved |
| Approval | Pending — architecture area requires approval record (see docs/approvals/) |
| Inputs | PRD-0001 v0.2, SRS-0001 v0.1, SYSTEM-FLOW v0.1, UI-UX v0.1 |

## 1. Quality Attribute Goals
| Attribute | Target | Source requirement |
|---|---|---|
| Performance | p95 < 300 ms API; queue pages < 3 s | SRS-N-001 |
| Availability | ≥ 99% during ops hours | SRS-N-002 |
| Security | Server-side RBAC, audit log on all writes | SRS-N-003, FR-055 |
| Scalability | 20–100 DR/day, 10–30 vehicles (confirmed) — modest; single instance suffices initially | PRD Q6 |
| Usability | Driver task completion on mid-range phone, low bandwidth | NFR-001, FR-044 |

## 2. Technology Stack
| Layer | Choice | ADR | Cost impact |
|---|---|---|---|
| Frontend | React 19 + Vite + Tailwind CSS 4 + react-router | ADR-0001 | $0 (open source) |
| Backend | Laravel 13 (PHP 8.3) + Sanctum | ADR-0001 | $0 |
| Database | PostgreSQL 16 | ADR-0001 | $0 self-hosted |
| Queue/Cache | Laravel queue (database driver) + Redis optional | — | $0 |
| File storage | Local/S3-compatible (MinIO self-hosted if needed) | — | $0 |
| Hosting | Company internal server / existing infra | ADR-0001 | existing |
| Third-party services | None paid; maps/routing API deferred to Phase 7 (needs approval if paid) | — | $0 for MVP |
| Integrations | Internal/custom ERP (API TBD), Asset_Tracker (existing) | ADR-0003 | $0 |

**Rationale for matching Asset_Tracker stack**: same Laravel+React+PostgreSQL+Sanctum stack already proven in `company_project/Asset_Tracker`, enabling code/skill reuse and simpler integration.

## 3. System Context (C4 level 1)
```mermaid
flowchart LR
  subgraph Users
    Req[Requesters] & Plan[Planners/Admin] & WH[Warehouse] & Mgr[Manager] & Drv[Drivers]
  end
  DMS[DMS Web + API]
  ERP[(Internal/Custom ERP<br/>SO·PO·Inventory·Business)]
  AT[(Asset_Tracker<br/>serial/asset master)]
  Users --> DMS
  DMS <-->|REST/JSON| ERP
  DMS <-->|REST/JSON| AT
```

## 4. Containers (C4 level 2)
```
┌─────────────────────────────────────────────────┐
│ React SPA (web + /driver mobile routes)         │
│  - requester/planner/warehouse/admin/manager UI  │
│  - driver task UI (offline queue via IndexedDB)  │
└──────────────────┬──────────────────────────────┘
                   │ HTTPS / JSON / Sanctum token
┌──────────────────▼──────────────────────────────┐
│ Laravel API (modular monolith)                  │
│  Modules: Requests, Planning, Fleet, Warehouse, │
│  Trips, Reconciliation, Reporting, Integrations │
│  - Domain services own state machines           │
│  - Policies own RBAC                            │
│  - Jobs: notifications, ERP/AT sync, KPIs       │
└──┬───────────┬────────────┬─────────────────────┘
   │           │            │
┌──▼──┐   ┌────▼────┐  ┌────▼─────┐
│ PG  │   │ Storage │  │ Queue    │
│ DB  │   │ (files) │  │ (jobs)   │
└─────┘   └─────────┘  └──────────┘
```
Single deployable app; modules separated by namespace (`app/Domain/<Module>`), following the Asset_Tracker convention.

## 5. Frontend Architecture
- React SPA, Vite build, react-router v8; Tailwind 4; react-hook-form for forms.
- Route groups: `(app)` authenticated shell with role-based nav; `(driver)` minimal mobile shell.
- State: React Query (server state) + Zustand or Context (UI state); no global store for domain data.
- API client: typed fetch wrapper generated/validated against OpenAPI contract (`docs/api/openapi.yaml`).
- Offline: driver routes use IndexedDB outbox queue; sync on reconnect with server-timestamp conflict detection.
- i18n: Bahasa Indonesia primary, English secondary (UI strings externalized).

## 6. Backend Architecture
- **Modular monolith** — one Laravel app, domain modules:
  - `Requests` — DR intake, items, approvals, status machine
  - `Planning` — DP, shipment split, trip build, constraint engine (capacity, cargo compatibility, safety rules)
  - `Fleet` — vehicles, drivers/crew, availability
  - `Warehouse` — pick/verify tasks, Surat Jalan issuance
  - `Trips` — trip execution, stops, driver events, POD/evidence
  - `Reconciliation` — variances, returns, closure checklist, ERP emission
  - `Reporting` — KPI definitions (versioned), dashboard queries
  - `Integrations` — anti-corruption adapters for ERP & Asset_Tracker (ADR-0003)
  - `Identity`/`Audit` — users, roles, permissions, audit log
- Layering per module: `Http/` (controllers, form requests) → `Services/` (application) → `Models/` + `Policies/` → DB.
- State machines implemented as explicit transition classes/enum guards — illegal transitions rejected server-side.
- Background jobs (queue): notifications, ERP/AT outbound sync, KPI aggregation, file scan hooks.

## 7. API Communication
- REST/JSON, `camelCase`, ISO-8601 UTC, UUIDv7 IDs (time-ordered), cursor pagination.
- Auth: Sanctum token auth; RBAC via policies; `Idempotency-Key` on POST creates.
- Errors: standard envelope per API-SPEC §4.
- Contract: `docs/api/API-SPEC.md` — freeze target at end of S5 after review.
- Versioning: `/v1` prefix; breaking changes → `/v2`.

## 8. Integrations
| System | Purpose | Protocol | Auth | Failure handling |
|---|---|---|---|---|
| Internal/Custom ERP | Source of SO/PO refs; receive job status + POD refs; trigger stock docs | REST (spec TBD) | API key/token TBD | Outbox pattern: retry queue, dead-letter, manual replay; DMS never blocks on ERP outage |
| Asset_Tracker | Serial/asset master for cylinders & reusable assets; asset movement events | REST (existing API) | Sanctum/token | Same outbox; DMS stores only asset refs + movement records |
| Email | Notifications (approval requests, exceptions) | SMTP internal | — | Queue + retry |
| Maps/Routing | Phase 7 only | — | — | Deferred; no dependency in MVP |

## 9. Deployment View
- Single VPS/internal server: nginx + PHP-FPM + PostgreSQL + queue worker; or containerized (Docker Compose) matching Asset_Tracker infra conventions.
- Environments: `dev` (local), `staging`, `prod` — config via `.env`, secrets never committed.
- CI: `scripts/validate_workspace.py` for workspace; product repo CI = lint + tests + security scans (`templates/ci/security-pipeline.yml`).
- Backups: daily pg_dump to separate storage; attachments backed up with file storage.

## 10. Cross-Cutting Concerns
- **Logging**: structured JSON logs + correlation ID per request; audit_log table for business events.
- **Monitoring**: Laravel log + simple health endpoint; Sentry optional (self-hosted or approved SaaS — needs approval if paid).
- **Secrets**: `.env` + server env; gitleaks in CI.
- **i18n**: id-ID primary.
- **Time**: store UTC; display Asia/Jakarta (WIB) — confirm company timezone.
- **Numbering**: human-readable IDs (`DR-000123`) via per-type sequences, not raw UUIDs, for ops usability; UUID remains internal PK.

## 11. Risks & Open Decisions
| Risk | Mitigation | Owner |
|---|---|---|
| ERP API spec unknown | Integration adapter + contract tests; DMS works standalone until ERP contract confirmed | system-architect |
| Asset_Tracker API coverage for asset movements | Verify endpoints in Stage 6/8; fallback = manual serial list import | backend-engineer |
| Offline sync conflicts | Server timestamp wins + audit; rare by design | backend-engineer |
| Scale growth beyond 100 DR/day | Modular monolith scales vertically first; revisit at >500/day | system-architect |
| Surat Jalan legal format unknown | Template placeholder; block SJ issuance config until format approved | product-analyst |

## 12. ADR Index
| ADR | Decision | Status |
|---|---|---|
| ADR-0001 | Tech stack: Laravel 13 + React 19 + PostgreSQL + Sanctum | Accepted |
| ADR-0002 | Modular monolith (single deployable, domain modules) | Accepted |
| ADR-0003 | Integration strategy: anti-corruption adapters + outbox | Accepted |
| ADR-0004 | Driver offline: IndexedDB outbox + timestamp conflict resolution | Accepted |
