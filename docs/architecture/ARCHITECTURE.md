# Architecture Document: Distribution Management System (DMS)

| Field | Value |
|---|---|
| Stage | 5 — System Architecture |
| Version | 0.2 |
| Author | system-architect |
| Reviewers | security-engineer, devops-engineer, backend-engineer, frontend-engineer |
| Status | v0.1 approved; v0.2 (CR-0001) Draft / In review |
| Approval | v0.2 pending: changes to architecture need a new approval record (pipeline §4); CR-0001 itself is approved (APR-0008) |
| Inputs | PRD-0001 v0.5, SRS-0001 v0.1, SYSTEM-FLOW v0.5, CR-0001 v0.3.1 (APR-0008), UI-UX v0.1 |

Sections changed in v0.2 are marked **(CR-0001)**. See §13 for the change log.

## 1. Quality Attribute Goals
| Attribute | Target | Source requirement |
|---|---|---|
| Performance | p95 < 300 ms API; queue pages < 3 s | SRS-N-001 |
| Availability | ≥ 99% during ops hours | SRS-N-002 |
| Security | Server-side RBAC, audit log on all writes | SRS-N-003, FR-055 |
| Scalability | 20–100 DR/day, 10–30 vehicles (confirmed) — modest; single instance suffices initially | PRD Q6 |
| Usability | Driver task completion on mid-range phone, low bandwidth | NFR-001, FR-044 |
| Feedback and error handling **(CR-0001)** | Every API error has a stable code and an Indonesian message; every list has loading, empty and error states; soft conditions are warnings, not silent | NFR-008..011; catalogue in API-SPEC §4a |
| Integrity under retries **(CR-0001)** | ERP pull and field-app replay are idempotent; zero duplicates after any number of repeats | FR-006a, FR-046c; ADR-0005, ADR-0006 |
| Resilience **(CR-0001)** | ERP outage never blocks manual intake or planning; offline field work loses no event | ADR-0003, ADR-0004, ADR-0005, ADR-0006 |
| Security of the field device **(CR-0001)** | Service worker never caches authenticated API data; token ability-scoped, 24 h; wipe on logout | FR-046d; ADR-0006 |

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
| Integrations | Internal/custom ERP (pull adapter, mock first), Asset_Tracker (existing) | ADR-0003, ADR-0005 | $0 |
| Scheduler and queue **(CR-0001)** | Laravel scheduler (cron `schedule:run`) + database queue worker: ERP sync, daily readiness re-check, nightly prune | ADR-0005 | $0 |
| Field app **(CR-0001)** | PWA, second Vite entry under `/app/`, `vite-plugin-pwa` (MIT), `idb` (ISC), IndexedDB outbox | ADR-0006 | $0 |
| Push notifications **(CR-0001)** | Deferred; polling in MVP; free Web Push/VAPID possible later (own ADR) | ADR-0006 D11 | $0 |

**Rationale for matching Asset_Tracker stack**: same Laravel+React+PostgreSQL+Sanctum stack already proven in `company_project/Asset_Tracker`, enabling code/skill reuse and simpler integration.

## 3. System Context (C4 level 1) **(CR-0001)**
```mermaid
flowchart LR
  subgraph Web users
    SA[Super Admin] & Mgr[Manager] & Sup[Supervisor] & Adm[Admin Distribusi]
  end
  subgraph Field users
    Drv[Driver / supir] & Hlp[Helper / kernet]
  end
  DMS[DMS Web + API]
  FIELD[DMS Field app PWA<br/>/app/]
  ERP[(Internal/Custom ERP<br/>SO, PO)]
  AT[(Asset_Tracker<br/>serial/asset master)]
  SA & Mgr & Sup & Adm --> DMS
  Drv & Hlp --> FIELD
  FIELD -->|HTTPS, field token| DMS
  DMS -->|pull: scheduled + Sync now| ERP
  DMS <-->|REST/JSON| AT
```
Departments do not log in (OQ-2 default); Admin Distribusi enters their requests. ERP is pull-only in this CR; push-back stays FR-054 (Phase 5) on the ADR-0003 outbox.

## 4. Containers (C4 level 2) **(CR-0001)**
```
┌──────────────────────────────┐  ┌───────────────────────────────┐
│ React SPA, office web app    │  │ Field app PWA (/app/)         │
│ Super Admin, Manager,        │  │ Driver, Helper                │
│ Supervisor, Admin            │  │ service worker (shell only),  │
│ role-based nav               │  │ IndexedDB outbox + trip cache │
└──────────────┬───────────────┘  └───────────────┬───────────────┘
               │ HTTPS / JSON / Sanctum token (ability web)   │ token ability field, 24 h
┌──────────────▼──────────────────────────────────────────────▼───┐
│ Laravel API (modular monolith), /api/v1                         │
│  Modules: Requests, Locations, Planning, Fleet, Readiness,      │
│  Field, Warehouse (later), Trips, Reconciliation (later),       │
│  Reporting, Integrations (ERP, Asset_Tracker), Identity, Audit  │
│  - Domain services own state machines                           │
│  - Policies own RBAC                                            │
│  - Scheduler + jobs: ERP sync, daily readiness re-check,        │
│    notifications, KPIs, nightly prune                           │
└──┬───────────┬────────────┬─────────────────────┬───────────────┘
   │           │            │                     │ pull (HTTP, 30 s)
┌──▼──┐   ┌────▼────┐  ┌────▼─────┐         ┌─────▼──────────────┐
│ PG  │   │ Storage │  │ Queue    │         │ ERP (mock → real)  │
│ DB  │   │ (files) │  │ (jobs)   │         └────────────────────┘
└─────┘   └─────────┘  └──────────┘
```
Single deployable app; modules separated by namespace (`app/Domain/<Module>`), following the Asset_Tracker convention. The field app is a second front-end entry of the same package, not a second back end.

## 5. Frontend Architecture
- React SPA, Vite build, react-router v8; Tailwind 4; react-hook-form for forms.
- Route groups: `(app)` authenticated shell with role-based nav (four web roles); the field app is a separate Vite entry `field.html` under `/app/` (SCR-20..26) **(CR-0001, ADR-0006)**.
- State: React Query (server state) + Zustand or Context (UI state); no global store for domain data.
- API client: typed fetch wrapper generated/validated against OpenAPI contract (`docs/api/openapi.yaml`). Today's `frontend/src/api/client.js` already calls `/api/v1`. **(CR-0001)** One shared error mapper turns every error envelope into the Indonesian message of the catalogue (API-SPEC §4a) and routes 401, 403, 404, 409, 422, 429, 5xx as in NFR-009; a global error boundary offers reload (NFR-010).
- Field app **(CR-0001, ADR-0006)**: PWA, service worker caches only the static shell and never authenticated API responses; IndexedDB outbox with client UUIDs, ordered idempotent replay, server-authoritative conflicts, conflict card with resend or discard, wipe on logout, re-authentication without losing the queue.
- Office web app additions **(CR-0001)**: location master, vehicle detail, schedule board, request and plan filters kept in the URL, cylinder unit moves, ERP sync banner and log, user and role administration.
- i18n: Bahasa Indonesia primary, English secondary (UI strings externalized).

## 6. Backend Architecture
- **Modular monolith** — one Laravel app, domain modules:
  - `Requests` — DR intake by Admin (manual) and ERP, `draft` status, items (weight kg only), urgent reason, validation with separation of duties (`entered_by`, `completed_by`, `submitted_by`), status machine (no department approval, no emergency path) **(CR-0001)**
  - `Locations` — location master: unique code, type, region, contact, time window, active flag, ERP partner code; request stops reference it; inline add from the request form **(CR-0001, FR-008)**
  - `Planning` — DP, shipment split, trip build, constraint engine (weight capacity only, cargo compatibility, readiness, double booking), cylinder unit moves as quantity allocations, schedule board query, plan and order filters **(CR-0001)**
  - `Fleet` — vehicles (full detail, documents, ownership, depot), drivers/helpers (SIM, leave, linked login), availability
  - `Readiness` — eligibility service (`FR-025`: documents valid per trip date, leave, blocks), daily re-check job (`FR-025b`), day-of check-in, pre-trip checklist, `downtime` block records and clearing with note, loading check **(CR-0001, new)**
  - `Field` — field-app API: own-trips query, event batch intake (idempotent by client UUID), start gate (AD-03), uploads, discard notices, field login and token abilities **(CR-0001, new; ADR-0006)**
  - `Warehouse` — pick/verify tasks, Surat Jalan issuance (later phase, not in Sprint 3)
  - `Trips` — trip execution, stops, events, POD/evidence (trip status as far as the field app needs it, M4 pulled forward)
  - `Reconciliation` — variances, returns, closure checklist, ERP emission (later phase)
  - `Reporting` — KPI definitions (versioned), dashboard queries, manual-intake control view (FR-003a)
  - `Integrations` — anti-corruption adapters for ERP & Asset_Tracker (ADR-0003). **ERP integration (CR-0001, ADR-0005)**: `ErpSourceAdapter` interface, `MockErpAdapter` and later `HttpErpAdapter`, sync engine (lock, cursor, per-document transaction, idempotent upsert), run log, connection settings with encrypted secret
  - `Identity`/`Audit` — users, roles, permissions, audit log; **(CR-0001)** role model of §6a, four-eyes role assignment, token abilities `web` and `field`
- Layering per module: `Http/` (controllers, form requests) → `Services/` (application) → `Models/` + `Policies/` → DB.
- State machines implemented as explicit transition classes/enum guards — illegal transitions rejected server-side.
- Background jobs (queue): notifications, ERP/AT outbound sync, KPI aggregation, file scan hooks. **(CR-0001)** Scheduled: ERP pull every 15 min (`RunErpSync`), daily readiness re-check at 01:00 (UF-19, Q-6), nightly prune of sync logs. One cron line (`schedule:run` each minute) and one queue worker are the whole runtime; no paid service.
- Shared services **(CR-0001)**: `VehicleAvailability` (one service for the schedule board and the validator, SYSTEM-FLOW §7.1), `ReadinessEligibility` (§7.2, used on assign, validate, submit, approve, daily re-check and start gate), `SeparationOfDuties` (request validation, plan approval, loading check, role changes).

## 6a. Role Model **(CR-0001, CR-0001 §3b)**
Four web roles and two field roles replace the nine roles of v0.1. The authoritative capability table is CR-0001 §3b; this section records the architectural consequences.

| Role | Code | Surface | Token ability |
|---|---|---|---|
| Super Admin | `super_admin` | web | `web` |
| Manager | `manager` | web | `web` |
| Supervisor | `supervisor` | web | `web` |
| Admin (Admin Distribusi) | `dist_admin` | web | `web` |
| Driver (supir) | `driver` | field app only | `field` |
| Helper (kernet) | `helper` | field app only | `field` |

- The old code `admin` is retired, never reused; `dist_admin` holds no `admin:*` permission (a test asserts it). `planner` and `fleet_coordinator` map to `supervisor`; `requester`, `approver`, `warehouse`, `auditor` remain as role rows without permissions.
- A user may hold several roles; separation of duties is evaluated per user and per record by `SeparationOfDuties` on the server: request validation (not `entered_by`, `completed_by`, `submitted_by`), plan approval (not creator, editor or submitter), plan change decision (not requester), loading check (a Supervisor who did not create, edit or submit the plan), role assignment (no self change; granting or removing `super_admin` or `manager` needs confirmation by a second Super Admin, four-eyes).
- Token abilities are the technical boundary between surfaces: a `field` token is refused on office endpoints; web login refuses field-only accounts (`FIELD_ONLY_ACCOUNT`).
- Privileged-account protection (S5 review H2): changing the credentials or email of a `manager` or `super_admin` account needs the same four-eyes confirmation as a role grant, sends a notification to the Manager and all Super Admins and forces a password change at next login. The confirmer must be neither the requester nor the target (`SOD_OWN_ROLE`).
- Downtime (S5 review H3): `POST /vehicles/{id}/status` refuses `available` while a downtime block exists (409, "use downtime/clear"); only a Supervisor clears downtime; `super_admin` gets 403 on every downtime action.
- Checklist template (S5 review M10): a Supervisor edits it; any change to a `critical` flag needs Manager confirmation; Super Admin cannot change it, so nobody can weaken the day-of gate alone.
- Cutover: all tokens and sessions are revoked, roles mapped, users without role deactivated (SYSTEM-FLOW UF-20); rollback restores the snapshot and revokes tokens again. The permission seeder and every policy and test are rewritten in Sprint 3 after the S7 security plan.

## 7. API Communication
- REST/JSON, `camelCase`, ISO-8601 UTC, UUIDv7 IDs (time-ordered), cursor pagination.
- Auth: Sanctum token auth; RBAC via policies; `Idempotency-Key` on POST creates.
- Errors: standard envelope per API-SPEC §4 with stable codes from the catalogue in API-SPEC §4a **(CR-0001, NFR-009, NFR-011)**; a test asserts that every code raised in code appears in the catalogue and vice versa.
- Contract: `docs/api/API-SPEC.md` — freeze target at end of S5 after review. The CR-0001 additions are a new minor revision (document v0.8-draft) of `/api/v1`.
- Versioning: `/v1` prefix; breaking changes → `/v2`. Routes are already served under `/api/v1` (`apiPrefix` in `backend/bootstrap/app.php`, T-020). CR-0001 changes to existing endpoints are additive within v1 except the removal of the emergency and department-approval endpoints, which are retired with `410 ENDPOINT_RETIRED` for one release (the SPA is the only consumer and deploys together with the API).
- `/api/v1` responses carry `Cache-Control: no-store` **(CR-0001, ADR-0006)**.
- **Existing versus new work (S5 review F1..F4, F9, F10).** Existing today: routes under `/api/v1`, Sanctum tokens created without abilities and without expiry, validation errors as Laravel `{message, errors}`, `ConstraintRefusal` as `{message, validation: {...}}` (plan endpoints), Laravel `cursorPaginate` lists with `meta.next_cursor` and `links.next`. New work (S8, sized as large): (a) the `{error: {code, message, details, correlationId}}` envelope with an exception renderer and a correlation-id middleware; `validation` stays as an additive key on 422 `BUSINESS_RULE_VIOLATION`, and the legacy `message` and `errors` keys stay for one release; existing tests assert the old shapes and are updated in the same PR; the 429 body comes from this renderer; (b) the role model, token abilities (`web`, `field`; wildcard tokens refused on field and integration routes) and all policies, with tests that a field token is refused on web routes and the reverse; (c) the error-code renames in one PR: backend constants, the 17 test assertions, new keys in `labels.js` and `planModel.js`, old keys kept one release as frontend fallback; the backend never emits both names. Pagination is documented as it exists (API-SPEC §2), not wrapped.

## 8. Integrations
| System | Purpose | Protocol | Auth | Failure handling |
|---|---|---|---|---|
| Internal/Custom ERP **(CR-0001, ADR-0005)** | Inbound: pull SO (`DLV`) and PO (`PUP`) documents every 15 min and on "Sync now"; one request per document, idempotent by (system, doc type, doc no) with revision. Outbound (status, POD) stays FR-054, Phase 5 | REST pull (spec TBD; `MockErpAdapter` until OQ-7) | API key or bearer, encrypted secret set by Super Admin | Pull: 30 s timeout, 3 retries with backoff, per-document isolation, run log and banner; DMS never blocks on ERP outage. Outbound: outbox pattern (ADR-0003) |
| Asset_Tracker | Serial/asset master for cylinders & reusable assets; asset movement events | REST (existing API) | Sanctum/token | Same outbox; DMS stores only asset refs + movement records |
| Email | Notifications (approval requests, exceptions) | SMTP internal | — | Queue + retry |
| Maps/Routing | Phase 7 only | — | — | Deferred; no dependency in MVP |

## 9. Deployment View
- Single VPS/internal server: nginx + PHP-FPM + PostgreSQL + queue worker; or containerized (Docker Compose) matching Asset_Tracker infra conventions.
- Request attachments (T-056): PHP-FPM needs `upload_max_filesize` and `post_max_size` of at least 12M (10 MB file plus form overhead), nginx `client_max_body_size 12m` on `/api/`, and `memory_limit` of at least 256M: images are decoded with GD (4 bytes per pixel, budget 16 megapixels, about 100 MB with the encoder copy). The service refuses an image whose header does not fit the remaining `memory_limit` with 422 `ATTACHMENT_TOO_LARGE` instead of a PHP fatal error.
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
| Offline sync conflicts | Server authoritative, idempotent client UUIDs, ordered replay, conflict card with resend or audited discard (ADR-0006) | backend-engineer |
| ERP API still unknown **(CR-0001)** | Mock adapter + shared contract test; real connector is a separate task (ADR-0005 D10) | system-architect |
| Field token in IndexedDB exposed to XSS **(CR-0001)** | Strict CSP (`object-src 'none'`, `base-uri 'none'`, `form-action 'self'`), no third-party scripts, ability `field`, device binding (`X-Device-Id` checked against the token), 24 h life, local unlock; decided after S5 review | security-engineer |
| iOS may evict PWA storage **(CR-0001)** | Install prompt, `storage.persist()`, visible unsent counter | frontend-engineer |
| Supervisor merges planner and fleet duties **(CR-0001)** | Audit of expiry edits, Manager notified near trips, loading check by a second Supervisor (CR-0001 §3b) | security-engineer |
| Role cutover revokes all sessions and can lock people out **(CR-0001)** | Sign-off list, two Managers and two Super Admins before go-live, rehearsed rollback (UF-20) | devops-engineer |
| Single Super Admin or Manager cannot approve or confirm **(CR-0001)** | Go-live condition OQ-11; no override | product owner |
| **Known defect for S8 (S7 review):** `personal_access_tokens` uses bigint morphs (`morphs('tokenable')`) while `users.id` is a UUID, so token creation fails on PostgreSQL (the SQLite test database hides it) | Migration 018 changes the table to `uuidMorphs('tokenable')`, run **after** the cutover token purge (the table is empty then, so no data conversion); add a PostgreSQL test that creates and uses a token for a UUID user; the web idle timeout, per-token `expires_at` and global `expiration` (null or at least 1440) are configured in the same change | backend-engineer, database-engineer |
| Scale growth beyond 100 DR/day | Modular monolith scales vertically first; revisit at >500/day | system-architect |
| Surat Jalan legal format unknown | Template placeholder; block SJ issuance config until format approved | product-analyst |

## 12. ADR Index
| ADR | Decision | Status |
|---|---|---|
| ADR-0001 | Tech stack: Laravel 13 + React 19 + PostgreSQL + Sanctum | Accepted |
| ADR-0002 | Modular monolith (single deployable, domain modules) | Accepted |
| ADR-0003 | Integration strategy: anti-corruption adapters + outbox | Accepted |
| ADR-0004 | Driver offline: IndexedDB outbox + timestamp conflict resolution (extended by ADR-0006; its `tripVersion` is the plan `version`, "timestamp wins" is replaced by server-authoritative rules) | Accepted |
| ADR-0005 | ERP pull adapter: scheduler, idempotency key, lock and cursor, mock ERP first **(CR-0001)** | Proposed |
| ADR-0006 | Driver and helper PWA: separate entry, service worker rules, token, outbox replay, discard/resend, wipe **(CR-0001)** | Proposed |

## 13. Change Log
| Version | Date | Change |
|---|---|---|
| 0.2 (S7 review alignment) | 2026-12-10 | S7 review alignment: new risk row for the S8 defect (bigint token morphs versus UUID `users.id`, fix `uuidMorphs` in migration 018 after the cutover token purge); no other architecture change (roles, token lifetime, events immutability and `field_event_reviews` are specified in API-SPEC and ADR-0006) |
| 0.2 (S5 review fixes) | 2026-12-10 | S5 review fixes (security-engineer, backend-engineer): token decision closed (bearer in IndexedDB, device binding, stricter CSP); privileged-account four-eyes, downtime and checklist-template rules in §6a; existing-versus-new work statement in §7 (error envelope, abilities, renames, pagination); ADR-0005 and ADR-0006 hardened (cursor guards, SSRF, production mock guard, per-user ids, assist flow) |
| 0.2 | 2026-12-10 | CR-0001 / APR-0008: context and container views updated (four web roles, field app PWA, ERP pull); new modules Locations, Readiness, Field and ERP integration in `Integrations`; role model §6a (`dist_admin`, token abilities, separation of duties service); scheduler and queue in stack; error catalogue and `no-store` in §7; ERP row in §8; new risks; ADR-0005 and ADR-0006 added; ADR-0004 relationship noted. Stack stays React 19 + Vite + Tailwind (field app included) |
| 0.1 | 2026-12-03 | Initial architecture |
