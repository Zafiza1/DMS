# Sprint Backlog: DMS — Sprint 3 (CR-0001: schema, identity and cutover, intake foundation) with overflow Sprints 4 and 5

| Field | Value |
|---|---|
| Stage | 8 — Implementation Planning (change request CR-0001) |
| Author | project-manager |
| Sprint dates | **Sprint 3: 2026-12-28 → 2027-01-22 (4 weeks, committed).** Overflow, same backlog: Sprint 4 2027-01-25 → 2027-02-19 (planned), Sprint 5 2027-02-22 → 2027-03-19 (tentative). Sprint 2 ends 2026-12-25; 2026-12-25 and 2027-01-01 are public holidays, so week 1 of Sprint 3 is short |
| Sprint goal (Sprint 3) | The CR-0001 database exists on PostgreSQL and SQLite in the approved order (010–019, 021, 022), the known token defect is fixed and proven on PostgreSQL, the six-role model, token lifetime, login hardening and four-eyes role administration work, the role cutover command and its rollback are proven on PostgreSQL and rehearsed, and the new intake foundation (locations, Admin Distribusi entry, urgent priority, weight only, error catalogue) is in the API. Nothing in Sprint 3 is released to users before the cutover rehearsal passes. |
| Sprint budget | Subscription mode, $0 paid services (`allow_paid_services: false`). Sprint 3: 26 tasks, 13,000k tokens (ceiling). Overflow: Sprint 4 15 tasks 11,400k, Sprint 5 17 tasks 10,150k. All Tier 2 except where APR-0010 D-S3-4 allows Tier 1 |
| Status | Draft — awaiting gate S8 approval (APR-0010) |
| Inputs | CR-0001 v0.3.1 and PRD-0001 v0.5 (APR-0008); APR-0009 baseline: SECURITY-PLAN v0.5, DATABASE-SCHEMA v0.4, API-SPEC 0.8-draft, ADR-0005, ADR-0006, ARCHITECTURE, SYSTEM-FLOW v0.5, UI-UX v0.2. PC-01..PC-10 and R-1..R-5 approved; Q-S7-1..Q-S7-7 and OQ-* use their defaults |

Abbreviations in traceability: **CR-nn** = CR-0001 change item (FR numbers are those of CR-0001 / PRD-0001 v0.5); **SP §** = SECURITY-PLAN v0.5; **SR/ST/SOD/AL** = ids defined in SP §9, §11, §5.3, §8.3; **DB §** = DATABASE-SCHEMA v0.4; **API §** = API-SPEC 0.8-draft; **UF/AD/SD** = SYSTEM-FLOW; **SCR** = UI-UX. Estimate = size S/M/L with the token ceiling from `config/orchestrator.yaml` `per_task_default` (S 150k, M 400k, L 1000k).

Out of scope for this change request (CR-0001 §3 and API §5.6): warehouse and Surat Jalan modules (FR-030..033), reconciliation and closure (FR-050..054), KPI dashboards (FR-061/062 beyond the KPI definitions read route), push to ERP (OQ-10), mandatory TOTP (Q-S7-1 default, see D-S3-5).

## 1. Why the work is split (rationale)
The CR touches every layer: about 30 new tables plus changed tables, a role model rewrite with a one-time cutover, two new subsystems (ERP pull, field PWA) and ten approved security controls. Planned size is about 34,550k tokens. Sprint 2 planned 8,200k tokens for 3 weeks (about 2,700k a week, and 17 of its 21 tasks were done by 2026-12-08; its final cost report is not in yet); Sprint 3 as planned needs about 3,250k a week, which is about 19 percent above that pace and relies on all four parallel workers. Therefore:

| Sprint | Theme | Why in this sprint | Tasks | Tokens |
|---|---|---|---|---|
| **3 (committed)** | Schema, token fix, identity, cutover, intake foundation | Everything else depends on it: tables (010–022), roles and policies (every later route is authorised against the new roles), token lifetime, cutover. These are also the highest-risk items (data migration, PostgreSQL-only behaviour), so they go first and get a rehearsal. | 26 | 13,000k |
| **4 (overflow, planned)** | Fleet, readiness, plan changes, ERP pull backend and mock, field app server side | Needs the Sprint 3 schema and roles. Backend contract for the PWA and the ERP adapter is built and security-tested before any client depends on it. | 15 | 11,400k |
| **5 (overflow, tentative)** | All new web screens, PWA client, alerts and retention, E2E rewrites, security and UX review, final RBAC sweep | Frontends and E2E are built against a stable, reviewed API; security review and ZAP need the complete system. Velocity measured in Sprint 3 and 4 decides whether this fits one sprint. | 17 | 10,150k |

Consequences the product owner should know: (1) the field PWA client and ERP screens arrive in Sprint 5, so no driver or helper can use the app and no ERP draft can be seen in the UI before about March 2027; the server side and mock ERP are ready in Sprint 4; (2) go-live (cutover) happens only after the S9 verification of Sprint 5; (3) if Sprint 3 velocity is lower than planned, Sprint 5 is the one that grows, not Sprint 3's migrations and security items.

## 2. Modules
| Module | Description | Source artifacts |
|---|---|---|
| M-DB | Migrations 010–019, 021, 022, token fix, DB roles and triggers | DB §13, SP §18, ARCHITECTURE risk S8 |
| M-IAM | Role model, RBAC catalogue, token lifetime, login hardening, role administration, cutover | CR §3b, SP §4, §5, SR-42..SR-67, API §5.9 |
| M-INTAKE | Locations, request intake (Admin Distribusi entry), urgent priority, weight only, error catalogue | CR-02, CR-05, CR-06, CR-09, CR-12, CR-13 |
| M-FLEET | Vehicle and crew master data, documents, leave, readiness, schedule board | CR-03, CR-07, CR-08, PC-03, PC-04 |
| M-PLAN | Plan audit and SoD, pool and filters, cylinder moves, weight-only capacity | CR-04, CR-13, CR-14, SR-76, R-2, R-5 |
| M-ERP | ERP pull adapter, mock ERP, connection security, sync endpoints | CR-01, ADR-0005, SR-30..SR-34, PC-07, PC-08 |
| M-FIELD | Field app server side: login, devices, events, uploads, assist, reviews | CR-10, ADR-0006, SR-41..SR-50, PC-09, PC-10 |
| M-PWA | Field PWA client | ADR-0006, SCR-20..26 |
| M-UI | Web screens for the new features | UI-UX v0.2 |
| M-SEC | Alerts, retention, audit coverage, hardening, security reviews | SP §8, §10, §13, PC-05, PC-06 |
| M-QA | Independent verification, PostgreSQL-only suite, E2E, traceability | SP §11, T-034 pattern |
| M-FOUND | Carry-over from Sprint 2 (T-010, T-015, T-016, T-036) | SPRINT-BACKLOG-S2 |

## 3. Tasks
Numbering continues from T-036 (last used, Sprint 2). Carry-over rows keep their Sprint 2 IDs. Each row lists the **independent reviewer(s)**: the first named is the primary reviewer who signs the verification evidence; none is the owner of the task. Status `todo` for all; the project-manager sets `done` only with QA, security and audit evidence. Tier `tier2*` = tier2 by default; APR-0010 D-S3-4 asks whether these may use tier1.

Migration file names follow `2026_12_xx_...`; migration **timestamps are assigned at merge in the order of the 010..022 numbers**, even when the tasks are built in parallel, so that the order of DB §13 holds. Migration 020 is a command (T-054), not a `migrate` file.

### 3.1 Sprint 3 (committed) — 2026-12-28 → 2027-01-22
| ID | Title | Module | Owner agent | Skill | Depends on | Files / area (lock scope) | Size | Model tier | Budget (tokens) | Independent reviewer(s) | Status |
|---|---|---|---|---|---|---|---|---|---|---|---|
| T-037 | PostgreSQL-only test harness in CI: `pgsql` test group that fails (not skips) on CI when the driver is not PostgreSQL 17; second DB connection for the `dms_app` role and one for the owner role; PG-only report in the CI summary; same runner script for local PostgreSQL | M-QA | devops-engineer | ci-cd-pipeline | — | `ci/`, `.github/workflows/`, `backend/phpunit.xml`, `backend/tests/Support/Pg*` | M | tier2 | 400k | qa-engineer, independent-auditor | done (PR #23) |
| **T-038 (P0)** | Fix the known S8 defect: `personal_access_tokens.tokenable_id` bigint vs UUID users. Migration 018a (`uuidMorphs` equivalent, `device_id`, `uq_pat_device`, CHECK, empty-table assertion), command `dms:revoke-all-tokens`, PostgreSQL CI test proving the bug and the fix | M-DB | database-engineer | database-migration | T-037 | `backend/database/migrations/*018a*`, `backend/app/Console/Commands/RevokeAllTokens*`, `backend/tests/Feature/Pg/Token*` | M | tier2 | 400k | security-engineer, qa-engineer | done (PR #24) |
| T-039 | Migration 010: `locations`, `data_migration_log`; models, factories | M-DB | database-engineer | database-migration | T-037 | `backend/database/migrations/*010*`, `backend/app/Domain/Locations/Models/**` | S | tier2 | 150k | backend-engineer, qa-engineer | done |
| T-040 | Migrations 011 and 012: vehicle details, `vehicle_blocks`, `vehicle_attachments`, crew columns, `crew_leaves`, `trip_readiness_warnings`, `shifts`, `app_settings`; data step (open block for vehicles in maintenance/downtime); crew role report | M-DB | database-engineer | database-migration | T-039 | `backend/database/migrations/*011*`, `*012*`, `backend/app/Domain/Fleet/Models/**` | M | tier2 | 400k | backend-engineer, qa-engineer | done |
| T-041 | Migration 013: free-text stops to locations (idempotent data migration, `data_migration_log`, rollback procedure) | M-DB | database-engineer | database-migration | T-039 | `backend/database/migrations/*013*`, `backend/app/Console/Commands/Migration013*` | M | tier2 | 400k | qa-engineer, security-engineer | done |
| T-042 | Migrations 014 and 015: request intake columns and ERP partial unique index; data migration submitted → in_review, emergency → urgent, urgent without reason; rollback by log | M-DB | database-engineer | database-migration | T-039, T-041 | `backend/database/migrations/*014*`, `*015*`, `backend/app/Domain/Requests/Models/**` (columns only) | L | tier2 | 1000k | qa-engineer, security-engineer | done |
| T-043 | Migrations 016 and 017: ERP tables (incl. `uq_erp_run_active`), readiness tables, checklist seed | M-DB | database-engineer | database-migration | T-040, T-042 | `backend/database/migrations/*016*`, `*017*`, `backend/app/Domain/{Integrations,Readiness}/Models/**` | M | tier2 | 400k | backend-engineer, qa-engineer | todo |
| T-044 | Migration 018b: `field_events`, `field_uploads`, `field_event_discards`, `field_devices`, `trip_assignment_history`, `field_event_reviews`, `field_assist_sessions` | M-DB | database-engineer | database-migration | T-038, T-040 | `backend/database/migrations/*018b*`, `backend/app/Domain/Field/Models/**` | M | tier2 | 400k | backend-engineer, security-engineer | todo |
| T-045 | Migration 019: role tables (`roles.channel/retired_at`, `user_role.granted_*`, `role_change_requests`, `role_migration_batches`, three snapshot tables) | M-DB | database-engineer | database-migration | T-037 | `backend/database/migrations/*019*`, `backend/app/Domain/Identity/Models/**` | M | tier2 | 400k | security-engineer, backend-engineer | done |
| T-046 | Migration 021: attribution FKs to RESTRICT, append-only and immutability triggers with TRUNCATE guard (PostgreSQL plpgsql and SQLite equivalents), `dms_owner` / `dms_app` roles and grants script | M-DB | database-engineer | database-security | T-039–T-045 | `backend/database/migrations/*021*`, `deploy/db/roles.sql`, `deploy/db/grants.sql` | L | tier2 | 1000k | security-engineer, qa-engineer | todo |
| T-047 | Migration 022: encrypt `license_no` / `id_number` (idempotent, chunked, ids only in log) and `dms:crew-pii --decrypt` (approved rollback) | M-DB | database-engineer | database-migration | T-040 | `backend/database/migrations/*022*`, `backend/app/Console/Commands/CrewPii*` | M | tier2 | 400k | security-engineer, qa-engineer | todo |
| T-048 | `dms:reencrypt` key rotation command and `ReencryptCoverageTest` (cast-derived column list, one row per column survives rotation, no `Crypt::encrypt` outside casts) | M-SEC | backend-engineer | secure-coding | T-043, T-047 | `backend/app/Console/Commands/Reencrypt*`, `backend/app/Support/Encryption/**`, `backend/tests/Feature/Reencrypt*` | S | tier2 | 150k | security-engineer, qa-engineer | todo |
| T-049 | RBAC catalogue rewrite: six active roles, permission catalogue of SP §5.1/§5.2/§5.2a, role constants, seeder, every Policy moved off retired roles, retired roles empty | M-IAM | backend-engineer | authentication-authorization | T-045 | `backend/app/Domain/Identity/**`, `backend/app/Domain/*/Policies/**`, `backend/database/seeders/` | L | tier2 | 1000k | security-engineer, qa-engineer | done |
| T-050 | RBAC matrix test over every route: harness that enumerates `Route::getRoutes()`, fails when a route has no matrix row, asserts documented status per role (403, 404 for field scope, 401 anonymous), plus the token ability matrix; rewrites `PlanningRbacMatrixTest` for the new roles | M-QA | qa-engineer | integration-testing | T-049 | `backend/tests/Feature/Rbac/**`, `backend/tests/Feature/Planning/PlanningRbacMatrixTest.php` | M | tier2 | 400k | security-engineer, independent-auditor | todo |
| T-051 | Token lifetime and idle limit (PC-02): `sanctum.expiration` null, every creation path sets `expires_at`, web token ability `web`, 10 h, idle check in `accessTokenAuthenticationCallback`, `AccessTokenIdleTest` on the real guard | M-IAM | backend-engineer | authentication-authorization | T-037, T-038 | `backend/app/Domain/Identity/Auth/**`, `backend/config/sanctum.php`, `backend/tests/Feature/Auth/AccessTokenIdleTest.php` | M | tier2 | 400k | security-engineer, qa-engineer | done |
| T-052 | Login hardening (PC-01, SR-49): 12-char rule with local denylist, lockout 10 failures/15 min keyed on username and IP, backoff, constant behaviour, never blocks a trip in progress, actor on login audit (SEC-10) | M-IAM | backend-engineer | authentication-authorization | T-037 | `backend/app/Domain/Identity/Auth/**`, `backend/app/Rules/**` | M | tier2 | 400k | security-engineer, qa-engineer | todo |
| T-053 | Role administration API (API §5.9): users, roles, `POST /admin/users/{id}/roles`, four-eyes confirm/reject/cancel, credential four-eyes, `LAST_PRIVILEGED_ROLE`, setup mode and `dms:close-setup-mode`, token revoke on role change, SOD-06/07/08/17 | M-IAM | backend-engineer | api-development | T-045, T-049, T-051 | `backend/app/Domain/Identity/Admin/**`, `backend/routes/api.php` (admin group) | L | tier2 | 1000k | security-engineer, qa-engineer | todo |
| T-054 | Role cutover command (migration 020): `dms:role-cutover --batch=…` and `--rollback`, seven steps in one transaction inside maintenance mode, preconditions and sign-offs, rollback of post-cutover users, report; PostgreSQL CI tests for failure at step 5 and rollback | M-IAM | backend-engineer | business-logic-design | T-038, T-045, T-046, T-049 | `backend/app/Console/Commands/RoleCutover*`, `backend/app/Domain/Identity/Cutover/**` | L | tier2 | 1000k | security-engineer, qa-engineer | todo |
| T-055 | Locations API (API §5.4a): list/typeahead, create (Supervisor, Super Admin), `POST /requests/{id}/locations` for Admin, duplicate check, no hard delete, `locations/migrate-from-requests` | M-INTAKE | backend-engineer | api-development | T-039, T-049 | `backend/app/Domain/Locations/**` | M | tier2 | 400k | qa-engineer, security-engineer | todo |
| T-056 | Request intake rewrite (API §5.1): Admin Distribusi entry, no department approval, statuses draft → in_review → validated, return for revision to Admin, urgent priority with reason, weight only, items from location master, SOD-01/SOD-02, `request_warnings` and `GET /requests/{id}/warnings`, attachments rules | M-INTAKE | backend-engineer | business-logic-design | T-042, T-049, T-055, T-058 | `backend/app/Domain/Requests/**` | L | tier2 | 1000k | qa-engineer, security-engineer | todo |
| T-057 | Request list filters (FR-009), provenance badge fields (`source`, `entered_by`), manager view of manual requests without evidence (FR-003a) | M-INTAKE | backend-engineer | api-development | T-056 | `backend/app/Domain/Requests/Http/**` (query only) | S | tier2 | 150k | qa-engineer | todo |
| T-058 | Error and warning catalogue (CR-09): stable codes and Indonesian messages from API §4a, one exception handler, `ErrorCatalogueTest` (every catalogue code is raised by a test and every raised code is in the catalogue) | M-INTAKE | backend-engineer | error-handling | T-037 | `backend/app/Support/Errors/**`, `backend/lang/id/errors.php`, `backend/tests/Feature/ErrorCatalogueTest.php` | S | tier2 | 150k | qa-engineer | todo |
| T-059 | Frontend: Users and roles SCR-17 and four-eyes confirmation SCR-18 (needed to assign roles after cutover), shared feedback components (inline errors, banners, loading/empty/error states) | M-UI | frontend-engineer | component-driven-development | T-053 | `frontend/src/pages/Admin*`, `frontend/src/components/feedback/**` | M | tier2 | 400k | qa-engineer, ui-ux-designer | todo |
| T-060 | Independent PostgreSQL-only verification suite: append-only triggers (UPDATE, DELETE, TRUNCATE), `dms_app` grants denied, owner-only retention delete, token create/read/authenticate on UUID, cutover rollback (incl. failure at step 5, maintenance-mode refusal, post-cutover user), migration up/down/up on PG17 and SQLite; report states what SQLite cannot prove | M-QA | qa-engineer | integration-testing | T-038, T-046, T-054 | `backend/tests/Feature/Pg/**` (independent files), `docs/testing/S3-PG-EVIDENCE.md` | M | tier2 | 400k | independent-auditor, security-engineer | todo |
| T-061 | Security review of Sprint 3: DB hardening and grants, token and idle, login, role administration, cutover and rollback (ST-01..04, 07, 60..64, 70..73 design, 49, 82); findings in `docs/security/` | M-SEC | security-engineer | owasp-security-review | T-046, T-051, T-052, T-053, T-054 | read-only + `docs/security/S3-SECURITY-REVIEW.md` | M | tier2* | 400k | independent-auditor | todo |
| T-062 | Cutover dry run on a copy of production-like data (ST-70..73): runbook, user list sign-off report, deactivation list, rollback rehearsal, idempotent re-run; needs two Managers and two Super Admins in the data | M-QA | devops-engineer | deployment-automation | T-041, T-042, T-047, T-054, T-060 | `docs/runbooks/cutover-cr-0001.md`, `deploy/**` (scripts only) | M | tier2 | 400k | qa-engineer, security-engineer | todo |

Sprint 3 totals: 26 tasks (4 S, 16 M, 6 L); 13,000k tokens. Tier mix: tier2 26 (1 of them, T-061, `tier2*`).

### 3.2 Sprint 4 (overflow, planned) — 2027-01-25 → 2027-02-19
| ID | Title | Module | Owner agent | Skill | Depends on | Files / area (lock scope) | Size | Model tier | Budget (tokens) | Independent reviewer(s) | Status |
|---|---|---|---|---|---|---|---|---|---|---|---|
| T-063 | Plan audit and SoD: every plan mutation writes a `plan.*` audit row in the same transaction, editor check by prefix match, R-5 (rejecting Manager cannot approve resubmission), trip assign and trip cancel routes with R-2 | M-PLAN | backend-engineer | business-logic-design | T-046, T-049 | `backend/app/Domain/Planning/**` (audit, policies, trips) | M | tier2 | 400k | security-engineer, qa-engineer | todo |
| T-064 | Vehicle backend (FR-020/020a): detail fields, documents with expiry, `vehicle_blocks`, attachments, downtime rules SOD-09, expiry-edit audit SOD-16, availability redaction (SEC-04), depot as location | M-FLEET | backend-engineer | api-development | T-040, T-049, T-055, T-058 | `backend/app/Domain/Fleet/Vehicles/**` | L | tier2 | 1000k | qa-engineer, security-engineer | todo |
| T-065 | Crew backend (FR-021): role driver/helper, SIM class and expiry, leave, masked KTP/SIM with audited reveal and 30/h limit (PC-03), no co-crew phone (PC-04), PII visibility table (ST-80..82) | M-FLEET | backend-engineer | api-development | T-040, T-047, T-048, T-049 | `backend/app/Domain/Fleet/Crew/**` | L | tier2 | 1000k | security-engineer, qa-engineer | todo |
| T-066 | Planning eligibility (FR-025: document expiry, leave, SIM class, blocks) in the constraint engine; daily re-check job and `trip_readiness_warnings` (FR-025b, UF-19) with Manager warning | M-FLEET | backend-engineer | business-logic-design | T-063, T-064, T-065 | `backend/app/Domain/Planning/Constraints/**`, `backend/app/Domain/Readiness/Jobs/**` | M | tier2 | 400k | qa-engineer, security-engineer | todo |
| T-067 | Day-of readiness (FR-025a): checklist template with critical-flag four-eyes (SOD-18), crew check-in, loading check by non-builder Supervisor (SOD-05, OQ-9), start-trip gate AD-03 | M-FLEET | backend-engineer | business-logic-design | T-043, T-063, T-064, T-065 | `backend/app/Domain/Readiness/**` | L | tier2 | 1000k | security-engineer, qa-engineer | todo |
| T-068 | Plan Builder API changes: `GET /plans/pool` filters (FR-012a), plan list filters (FR-012b), weight-only capacity (FR-014, deprecate volume), `POST /plans/{id}/allocations` cylinder unit moves (FR-016a/c, idempotent target form) | M-PLAN | backend-engineer | api-development | T-056, T-063, T-064 | `backend/app/Domain/Planning/Http/**`, `.../Constraints/Capacity*` | L | tier2 | 1000k | qa-engineer, security-engineer | todo |
| T-069 | Schedule board API (`GET /schedule-board`, FR-024..024b, SYSTEM-FLOW §7.1 clash severity, tentative draft plans) on `VehicleAvailability` | M-FLEET | backend-engineer | api-development | T-064, T-065, T-066 | `backend/app/Domain/Fleet/Schedule/**` | M | tier2 | 400k | qa-engineer | todo |
| T-070 | ERP pull adapter core and mock (ADR-0005 D1, D5–D8): interface, fixture-based mock driver, explicit mapper, idempotency key and revision rules, per-document isolation, `request_warnings`, run log, ERP draft to `in_review` (FR-006e) | M-ERP | backend-engineer | service-architecture | T-043, T-048, T-056 | `backend/app/Domain/Integrations/Erp/**` | L | tier2 | 1000k | security-engineer, qa-engineer | todo |
| T-071 | ERP connection security (ADR-0005 D9, SR-30..SR-32, SR-34): allow-list, HTTPS, IP pinning, no redirects, internal ranges refused, encrypted write-only secret, payload limits, mock refused in production | M-ERP | backend-engineer | secure-coding | T-070, T-048 | `backend/app/Domain/Integrations/Erp/Security/**`, `.../Http/Connection*` | L | tier2 | 1000k | security-engineer, qa-engineer | todo |
| T-072 | ERP endpoints and scheduler (API §5.8): Sync now (409, 6/min), runs, status banner, quarantine and retry, scheduler, lock and cursor, PC-07 anomaly thresholds, PC-08 (ERP cannot set urgent); concurrency tests on PostgreSQL | M-ERP | backend-engineer | api-development | T-070, T-071, T-049 | `backend/app/Domain/Integrations/Erp/Http/**`, `backend/routes/console.php` | M | tier2 | 400k | qa-engineer, security-engineer | todo |
| T-073 | Field auth (API §5.10, SR-42, SR-49): `POST /auth/field-login`, ability `field`, 24 h absolute, device binding middleware, `field_devices`, revoke endpoint, logout, PC-09 `426 CLIENT_TOO_OLD` | M-FIELD | backend-engineer | authentication-authorization | T-044, T-051, T-052, T-049 | `backend/app/Domain/Field/Auth/**` | L | tier2 | 1000k | security-engineer, qa-engineer | todo |
| T-074 | Field trips and events: `/field/trips`, `/field/session`, `POST /field/events/batch` (ordered, idempotent, trip row lock, plan_version check, start gate, on-behalf rules, clock skew), discards; concurrency tests on PostgreSQL | M-FIELD | backend-engineer | api-development | T-063, T-067, T-073 | `backend/app/Domain/Field/Events/**`, `.../Trips/**` | L | tier2 | 1000k | qa-engineer, security-engineer | todo |
| T-075 | Field uploads and evidence (SR-47): type by content, header size check, re-encode and EXIF strip, limits, private storage, `GET /trips/{id}/evidence/{uploadId}` with policy check and `nosniff` | M-FIELD | backend-engineer | secure-coding | T-044, T-073 | `backend/app/Domain/Field/Uploads/**` | M | tier2 | 400k | security-engineer, qa-engineer | todo |
| T-076 | Supervisor assist and reviews (PC-10, SR-45): `/auth/field-assist`, assist upload and wipe confirmation, `field_event_reviews`, driver confirm/dispute at next login, office events read (R-3), review decision route | M-FIELD | backend-engineer | authentication-authorization | T-074, T-075, T-063 | `backend/app/Domain/Field/Assist/**`, `.../Reviews/**` | L | tier2 | 1000k | security-engineer, qa-engineer | todo |
| T-010 | (carry) Notifications in-app (+ email only if SMTP confirmed): S1/S2 events plus CR-0001 events (role-change requests, readiness warnings, ERP sync failure banner feed, disputes) | M-FOUND | backend-engineer | api-development | T-053, T-072 | `backend/app/Domain/Notifications/**` | M | tier2 | 400k | qa-engineer | todo |

Sprint 4 totals: 15 tasks (0 S, 6 M, 9 L); 11,400k tokens.

### 3.3 Sprint 5 (overflow, tentative) — 2027-02-22 → 2027-03-19
| ID | Title | Module | Owner agent | Skill | Depends on | Files / area (lock scope) | Size | Model tier | Budget (tokens) | Independent reviewer(s) | Status |
|---|---|---|---|---|---|---|---|---|---|---|---|
| T-077 | Frontend: Location master SCR-10/11 and the location picker used by request stops | M-UI | frontend-engineer | component-driven-development | T-055 | `frontend/src/pages/Location*`, `frontend/src/components/LocationPicker*` | M | tier2 | 400k | qa-engineer, ui-ux-designer | todo |
| T-078 | Frontend: request form SCR-01 (Admin entry, urgent reason, weight only, ERP draft completion) and list/queue SCR-02/02a with URL filters, origin badge | M-UI | frontend-engineer | component-driven-development | T-056, T-057, T-058, T-077 | `frontend/src/pages/Request*`, `frontend/src/pages/Queue*` | L | tier2 | 1000k | qa-engineer, ui-ux-designer | todo |
| T-079 | Frontend: vehicle detail SCR-12, crew SCR-13 (masking, reveal), schedule board SCR-14, readiness SCR-16 | M-UI | frontend-engineer | component-driven-development | T-064, T-065, T-067, T-069 | `frontend/src/pages/Fleet*`, `frontend/src/pages/Schedule*`, `frontend/src/pages/Readiness*` | L | tier2 | 1000k | qa-engineer, ui-ux-designer | todo |
| T-080 | Frontend: Plan Builder SCR-03 rework (pool filters, per-cylinder cards, "pindahkan N", keyboard path), plan list SCR-09, plan detail additions SCR-27 | M-UI | frontend-engineer | component-driven-development | T-063, T-068 | `frontend/src/pages/Plan*`, `frontend/src/components/plan/**` | L | tier2 | 1000k | qa-engineer, ui-ux-designer | todo |
| T-081 | Frontend: ERP sync status banner, run log and quarantine SCR-15, connection settings SCR-19 ("data contoh" when mock) | M-UI | frontend-engineer | component-driven-development | T-072 | `frontend/src/pages/Erp*` | M | tier2 | 400k | qa-engineer, security-engineer | todo |
| T-082 | Field PWA shell (ADR-0006 D1–D6, D10): second Vite entry under `/app/`, service worker rules (never caches authenticated responses), manifest/install, IndexedDB `dms-field`, local PIN separate from password, ordered replay queue, logout wipe | M-PWA | frontend-engineer | react-architecture | T-073, T-074 | `frontend/src/field/**`, `frontend/vite.config.js` (second entry) | L | tier2 | 1000k | security-engineer, qa-engineer | todo |
| T-083 | Field PWA screens SCR-20..26: trips, trip detail, check-in, checklist, stop flow, photo and signature capture, conflict cards, discard or resend, review-at-login (PC-10), assist and wipe | M-PWA | frontend-engineer | component-driven-development | T-082, T-075, T-076 | `frontend/src/field/pages/**` | L | tier2 | 1000k | qa-engineer, ui-ux-designer | todo |
| T-084 | Alert engine and weekly access report (PC-06): AL-01..AL-14 scheduled job, de-duplication, `security_alerts` storage (needs the schema addendum of D-S3-3), weekly report to the Manager | M-SEC | backend-engineer | service-architecture | T-046, T-053, T-072, T-076, T-010 | `backend/app/Domain/Security/**` | L | tier2 | 1000k | security-engineer, qa-engineer | todo |
| T-085 | Retention and prune jobs (PC-05): `sanctum:prune-expired`, log rotation settings, owner-role retention delete past the horizon, crew PII and photo retention commands | M-SEC | backend-engineer | database-security | T-046, T-065, T-075 | `backend/app/Console/Commands/Retention*` | M | tier2 | 400k | security-engineer, qa-engineer | todo |
| T-086 | Audit coverage of SP §8.1 (SR-40, ST-40) and audit integrity alert AL-13; hardening bundle: `APP_DEBUG` boot check and headers (SR-75, SEC-07), throttles on mutation routes (SEC-05, ST-92), jsonb key allow-list (SEC-06), mass-assignment tests (ST-91) | M-SEC | backend-engineer | secure-coding | T-053, T-063, T-072, T-076 | `backend/app/Http/Middleware/**`, `backend/tests/Feature/Security/**` | M | tier2 | 400k | security-engineer, qa-engineer | todo |
| T-087 | PWA offline and storage E2E: offline recording, replay, conflicts, Cache Storage and IndexedDB empty after logout (ST-48), CSP of `/app/` equals ADR-0006 D1, lockout does not block a trip in progress (ST-85) | M-QA | qa-engineer | e2e-testing | T-083, T-086 | `frontend/e2e/field/**` | M | tier2 | 400k | independent-auditor, security-engineer | todo |
| T-088 | UX and accessibility review of all implemented screens (CR-11, FR-012): heuristic and WCAG review, findings list, error/warning pattern check (CR-09) | M-QA | ui-ux-designer | usability-review | T-078, T-079, T-080, T-081, T-083 | `docs/design/UX-REVIEW-0001.md` | M | tier2 | 400k | independent-auditor, qa-engineer | todo |
| T-089 | Security review of ERP and field app and ZAP authenticated baseline (ST-90, ST-30..34, 41..48, 91) | M-SEC | security-engineer | owasp-security-review | T-072, T-076, T-083, T-086 | read-only + `docs/security/S5-SECURITY-REVIEW.md` | M | tier2* | 400k | independent-auditor | todo |
| T-090 | RBAC matrix completion and CR-0001 traceability: every route in the matrix (no unlisted route), every Gherkin line and SP §11 test mapped to a test (T-034 pattern), gaps listed | M-QA | qa-engineer | test-coverage-analysis | T-050, T-072, T-076, T-086 | `backend/tests/Feature/Rbac/**`, `docs/testing/CR-0001-TRACEABILITY.md` | M | tier2 | 400k | independent-auditor, security-engineer | todo |
| T-015 | (carry) OpenAPI export of all implemented endpoints (`/v1`, S1 to S5) and Postman collection | M-FOUND | backend-engineer | api-development | T-072, T-076 | `docs/api/` | S | tier3 | 150k | qa-engineer | todo |
| T-016 | (carry, **rewritten**, APR-0008) E2E: Admin Distribusi enters a request (or completes an ERP draft) → Supervisor validates (SOD-01/02) → urgent reason, return for revision | M-FOUND | qa-engineer | e2e-testing | T-054, T-078 | `frontend/e2e/` | M | tier2 | 400k | independent-auditor | todo |
| T-036 | (carry, **rewritten**, APR-0008) E2E: validated requests → plan (split, consolidate, cylinder moves) → constraint and readiness block → submit → Manager approve → planned; plan change; run with `timezoneId: 'Asia/Jakarta'` and 409 stale-submit | M-FOUND | qa-engineer | e2e-testing | T-080, T-016 | `frontend/e2e/plans/` | M | tier2 | 400k | independent-auditor | todo |

Sprint 5 totals: 17 tasks (1 S, 10 M, 6 L; incl. 3 carry-over); 10,150k tokens. Tier mix: tier2 16, tier3 1.

Status values: `todo`, `queued`, `in_progress`, `in_review`, `done`, `needs_human`, `blocked`.
Grand total: 58 tasks (new 54, carry 4); 34,550k tokens; Sprint 3 holds 26 of them (13,000k).

## 4. Acceptance Criteria, tests and traceability
Every task also follows the common evidence rule: PHPUnit test names, CI job, migration up/rollback/up output (database tasks, on PostgreSQL 17 and SQLite), screenshots or Playwright specs (UI tasks). "PG-only" = runs in the `pgsql` group on PostgreSQL 17 CI and is excluded from the SQLite run (DB §13.5). Test names follow SP §5.3 and §11 where one is given; a task may add tests, never remove one.

### 4.1 Sprint 3

**T-037** — Trace: DB §13.5 last paragraph; SP §10 "DB-specific tests", ST-07, ST-31.
- Given CI runs with `CI_REQUIRE_PG=1`, When the driver is not `pgsql`, Then the `pgsql` group fails the job (it never skips). Test: `PgHarnessTest::fails_on_wrong_driver` (run with the env var against SQLite).
- Given the CI database, Then connections `pgsql_owner` and `pgsql_app` exist and `current_user` differs between them. Test: `PgHarnessTest::two_roles_available`.
- The CI summary prints counts of PG-only tests run and SQLite tests skipped by design. Evidence: CI job log.

**T-038 (P0)** — Trace: DB §8.5 and §13 (018, S7-04); SP SR-42; APR-0009 Impact (known S8 defect); ARCHITECTURE risks.
- Given PostgreSQL 17 and the stock Laravel `morphs('tokenable')` schema (created in a scratch schema by the test), When a token is created for a user with a UUID id, Then the insert fails (invalid input syntax for bigint). Test: `TokenUuidMorphTest::stock_morphs_schema_rejects_uuid_owner` (PG-only; it is the proof that the bug is real, and it fails if the bug is ever "fixed" in the scratch schema by accident).
- Given migration 018a applied, Then `tokenable_id` is `uuid` (`information_schema`), a token is created for a UUID user, read back, and authenticates a request with `Authorization: Bearer`. Tests: `TokenUuidMorphTest::token_create_read_authenticate_on_uuid_owner` (PG-only), `::web_login_works_on_postgres`.
- Given a non-empty `personal_access_tokens`, When 018a runs, Then it stops with a message and changes nothing. Test: `::migration_refuses_when_tokens_exist`. `down()` of the type change only when the table is empty: `::down_only_when_empty`.
- `dms:revoke-all-tokens` deletes all tokens and sessions, audits count (not values), and is idempotent. Test: `RevokeAllTokensTest`.
- `uq_pat_device` refuses a second token for the same user and device (PG and SQLite), and the CHECK `device_id IS NULL OR expires_at IS NOT NULL` refuses a device token without expiry (PG-only). Tests: `::one_token_per_user_device`, `::device_token_needs_expiry`.
- Deploy order documented in the migration docblock and the runbook: purge command, then 018a. Note: DB §13 lists this as part of "018"; it is delivered as two files, 018a (token) then 018b (T-044), see D-S3-2.

**T-039** — Trace: CR-05, FR-008; DB §4, §13 (010).
- Given the migration, Then `locations` has the unique `code`, unique `erp_partner_code` when set, `migration_key`, and `data_migration_log` has the unique `(migration, entity_type, entity_id, field)`. Tests: `LocationsSchemaTest` (both engines), migration up/down/up. `down()` fails with a message when locations are referenced (correct, run 013 rollback first): `::down_refuses_when_referenced`.

**T-040** — Trace: CR-03, CR-07, CR-08, FR-020, FR-021, FR-025b; DB §5, §6, §13 (011, 012).
- Given vehicles in `maintenance` or `downtime`, When 011 runs, Then each gets exactly one open `vehicle_blocks` row with `origin='migration'`; a re-run adds none. Tests: `VehicleBlockMigrationTest::{opens_block_once, rerun_is_noop}`.
- Partial index `WHERE cleared_at IS NULL` works on both engines; `crew_role_report` writes the list of `role='crew'` rows to the deployment log and changes no data. Tests: `::partial_index_enforced`, `CrewRoleReportTest`.
- Rollback drops the new tables and columns; blocks are identified by `origin='migration'`. Test: `::down_restores_schema`.

**T-041** — Trace: CR-05, FR-008a/b; DB §13.1.
- Given 3 requests with the same name and address in different spelling of case/whitespace, When 013 runs, Then one `locations` row (`source='migration'`, code `LOC-M-000001`, type `other`) is created and all stops point to it; a re-run changes nothing (`ON CONFLICT DO NOTHING` / `insertOrIgnore`). Tests: `LocationMigrationTest::{dedupes_by_key, rerun_is_noop, takes_contact_from_latest_stop, logs_each_stop}` (both engines).
- Rollback procedure: stops restored to `location_id = NULL` from the log; migrated locations referenced after migration are kept and listed. Tests: `::rollback_clears_unreferenced`, `::rollback_keeps_referenced_and_reports`.
- Added 2026-12-11 (T-039 QA F2): the rollback stamps `rolled_back_at` on every `data_migration_log` row it owns, including listed-and-skipped rows, otherwise migration 010 cannot roll back (DB §13.4).
- Added 2026-12-11 (T-041 QA review `docs/audits/T-041-QA-REVIEW.md`): open product question: stops with an empty name and address all merge into one migrated location with `name=''`, `address=''`; a placeholder name (e.g. "(tanpa nama)") needs an owner decision.

**T-042** — Trace: CR-02, CR-12, CR-13, FR-001..005 as modified, FR-006d, FR-014; DB §3, §13 (014, 015), §13.2.
- Given legacy data, When 015 runs, Then `submitted` becomes `in_review` (audit note), emergency becomes `urgent` with `urgent_reason` = trimmed reason (≥ 10 chars) or `'[migrasi] ' || original` cut to 500, urgent without reason gets `'[migrasi] urgent tanpa alasan'`, `requested_priority` is untouched, every changed row has a log row and one `request.migrated` audit row; a second run is a no-op. Tests: `RequestDataMigrationTest::{submitted_to_in_review, emergency_to_urgent_reason_rules, long_reason_cut_to_500_original_logged, legacy_urgent_gets_placeholder, closed_requests_untouched, rerun_is_noop, audit_row_per_change}`.
- Rollback restores only rows still `in_review`/unchanged; a request validated or planned since is listed and left alone. Tests: `::rollback_restores_unchanged_rows`, `::rollback_reports_moved_on_rows`.
- Added 2026-12-12 (T-042 QA F4): `closed_requests_untouched` covers rule 3 only; rule 2 (emergency) applies whatever the status per DB §13.2, tested by `RequestDataMigrationTest::emergency_flag_is_migrated_whatever_the_status`.
- 014: `requester_user_id` and `department_id` nullable; `down()` re-adds NOT NULL only when no NULL exists. PG-only: ERP partial unique `uq_dr_erp_key` refuses a duplicate `(system, doc_type, doc_no)`; SQLite runs the same index where supported. Tests: `IntakeColumnsMigrationTest::{down_stops_when_erp_rows_exist, erp_key_unique}` (built as `RequestIntakeSchemaTest::{down_stops_when_the_old_shape_cannot_be_restored, erp_key_is_unique_only_for_erp_rows}` and `Pg/RequestIntakePgTest::{down_refuses_with_erp_rows_and_changes_nothing, erp_key_partial_unique_index}`; T-042 QA F4).
- Added 2026-12-11 (T-039 QA F2): the rollback stamps `rolled_back_at` on every `data_migration_log` row it owns, including listed-and-skipped rows, otherwise migration 010 cannot roll back (DB §13.4).
- Added 2026-12-11 (T-041 QA F2, `docs/audits/T-041-QA-REVIEW.md`): 013 owns `request_locations.location_id` (nullable, FK RESTRICT, indexed). 014 must guard the add with `Schema::hasColumn` and must NOT drop the column in `down()`; 014 timestamp after 013; rollback order 015, 014, 013, 010 (DB §13, §13.4).

**T-043** — Trace: CR-01, CR-08; DB §7, §9, §13 (016, 017).
- `uq_erp_run_active` allows one queued/running run (PG-only duplicate-refusal test; SQLite where supported). Tests: `ErpSchemaTest::{one_active_run, cursor_owner_set_null}`.
- Readiness tables and the checklist seed exist; `vehicle_blocks.trip_checklist_id` FK works; seed removed with the table on `down()`. Tests: `ReadinessSchemaTest::{seed_items_present, critical_flags_set, down_removes_seed}`.
- Added 2026-12-11 (T-040 QA review, `docs/audits/T-040-QA-REVIEW.md`): migration 017 adds the FK `vehicle_blocks.trip_checklist_id` → `trip_checklists` with ON DELETE SET NULL (011 left it a plain uuid); decide and seed `checklist_critical_default` (value not documented yet, open owner question).

**T-044** — Trace: CR-10, ADR-0006 D4/D6/D12; DB §8, §13 (018).
- Unique `(user_id, client_event_id)` on `field_events` (idempotency per user, SP ST-41), `payload_hash` stored; `field_event_reviews` and `field_assist_sessions` exist; `field_events.assist_session_id` RESTRICT. Tests: `FieldSchemaTest::{event_id_unique_per_user, same_id_other_user_allowed, assist_fk_restrict}`; migration up/down/up on both engines.

**T-045** — Trace: CR §3b; DB §10, §13 (019); SP §4.5, SR-60..SR-67.
- Tables and CHECKs exist (`role_change_requests` change_type/payload, status forward-only columns, batch status values); the new role rows are not seeded here. Tests: `RoleTablesSchemaTest::{change_type_check, batch_status_check, snapshot_tables_exist}`; up/down/up.

**T-046** — Trace: SR-73, SEC-02; SP §8.2, §18.1, ST-07; DB §13 (021), §13.5, §18.1.
- Given any of `audit_logs`, `plan_versions`, `field_events`, `field_event_discards`, `erp_sync_run_items` and the snapshot tables, Then raw UPDATE, DELETE and TRUNCATE fail by trigger on PostgreSQL; on SQLite UPDATE and DELETE fail (no TRUNCATE statement exists; the report says so). Tests: `AppendOnlyTriggerTest::{update_denied, delete_denied, truncate_denied_pg}` per table (data provider); `ImmutableColumnsTest` for `role_change_requests` content, `field_event_reviews`, `field_assist_sessions` (only NULL→value for the listed columns), `field_uploads`, `role_migration_batches`.
- PG-only: connected as `dms_app`, UPDATE, DELETE, TRUNCATE, `ALTER TABLE`, `DISABLE TRIGGER` are refused and `dms_app` does not own the tables; as `dms_owner` the retention DELETE works only past the horizon. Tests: `DbGrantsTest::{app_role_cannot_modify_append_only, app_role_cannot_alter, app_role_not_owner, owner_retention_delete_past_horizon_only}`.
- Attribution FKs are RESTRICT: deleting a user referenced by `audit_logs` fails. Test: `AttributionFkTest`. `erp_sync_cursors.owner_run_id` is `SET NULL`. Migration down drops triggers and restores old FK actions (`::down_restores`).
- `deploy/db/roles.sql` and `grants.sql` are applied in CI before the migrations run and documented in the runbook.
- Added 2026-12-11 (T-040 QA review, `docs/audits/T-040-QA-REVIEW.md`): `trip_readiness_warnings.document` is always set (NOT NULL, needed by `uq_trw_open`); `resource_id` has no FK, so orphan warnings need retention handling.
- Added 2026-12-11 (T-045 security review, `docs/audits/T-045-SECURITY-REVIEW.md`) F7: retired roles are not yet protected — triggers must forbid clearing `roles.retired_at`, changing `roles.code`, deleting a role row, granting a retired role, `user_role.granted_by = user_id`, and changing `role_change_requests` content columns after confirm (only `status`, `decided_by`, `decided_at`, `updated_at` may change, status forward-only); check `user_role.role_change_request_id` points at an applied request for the same user. Snapshot tables are insert-only (all snapshot FKs are already RESTRICT).
- Added 2026-12-11 (T-041 security F7, `docs/audits/T-041-SECURITY-REVIEW.md`): `dms:migration-013-rollback` needs DELETE on `locations` and UPDATE on `data_migration_log`/`request_locations`; run it on the owner connection, not `dms_app`, and consider refusing when `current_user` is not the owner.

**T-047** — Trace: SR-72, S7-06; DB §13.4a, §14; SP §6.3, ST-82.
- Given plaintext rows, When 022 runs, Then raw SQL shows ciphertext only and the model returns the original; a value that already decrypts is skipped; `data_migration_log` holds row ids and field names, never values. Tests: `CrewPiiMigrationTest::{raw_sql_is_ciphertext, model_returns_original, rerun_skips_encrypted, log_has_no_values}`.
- `dms:crew-pii --decrypt` works only with the approved flag, writes an audit row, and plaintext never goes to the log. Tests: `::decrypt_requires_approval_flag`, `::decrypt_audited`.
- The two columns are excluded from `dms_readonly` and report views (grants test in T-046/T-060 extended).
- Added 2026-12-11 (T-040 QA review, `docs/audits/T-040-QA-REVIEW.md`): `crew_members.license_no` is still a plaintext varchar with no cast until migration 022 (`id_number` already has the `encrypted` cast).

**T-048** — Trace: SR-31, SR-72; SP §7, ST-31, ST-82.
- `dms:reencrypt` re-encrypts every cast-derived column with the new key; no row stays under the old key; the previous key still decrypts during the window. Tests: `ReencryptCoverageTest::{column_list_equals_expected_set, one_row_per_column_survives_rotation, no_row_left_under_old_key, no_crypt_encrypt_outside_casts}` (the last one scans the source). The expected set includes ERP `secret`, crew `license_no` and `id_number`; adding an encrypted cast without updating the expected set fails the test.

**T-049** — Trace: CR §3b; SP §5.1, §5.2, §5.2a, SR-65, SOD-10, ST-01, ST-02.
- Seeder permission set equals SP §5.1 for every role; Super Admin has no operational permission (list of §5.2a asserted absent); `dist_admin` has no `admin:*`; retired roles hold nothing; no Policy or seeder references a retired role constant. Tests: `RbacCatalogueTest::{seeder_equals_matrix, every_permission_is_classified, super_admin_has_no_operational_permission, operational_list_matches_section_5_2a, dist_admin_has_no_admin_permission, retired_roles_have_no_permissions, no_policy_references_retired_role}`.
- Per-record SoD is not per role combination (SOD-15): `MultiRoleSodTest` skeleton for users with `dist_admin`+`supervisor` and `supervisor`+`manager`, filled in by later tasks.
- Existing Sprint 2 policies keep their behaviour for the mapped roles: planner → `supervisor`, fleet_coordinator → `supervisor`; existing planning and fleet tests are rewritten by T-050, not deleted.
- Added 2026-12-11 (T-051 security review, `docs/audits/T-051-SECURITY-REVIEW.md`): replace `admin` with `super_admin` in `config/sanctum.php` `privileged_roles` once the role is renamed, and add a test that every configured privileged role code exists in `roles`.
- Added 2026-12-11 (T-045 security review, `docs/audits/T-045-SECURITY-REVIEW.md`): seed `roles.channel` (`driver`/`helper` = `field`, retired = `none`) and `retired_at` on the seven retired codes; `admin` is never reused; tests that retired roles are refused by the role-change API and never treated as privileged (F7, F11).

**T-050** — Trace: SR-65, ST-01, ST-03, ST-04; APR-0009 Impact "RBAC matrix over every route".
- Given the route list, Then a test fails when a registered route (method + URI) has no row in the matrix, so every later route task must add its rows. Test: `RouteMatrixCoverageTest::every_route_is_in_the_matrix`.
- Table-driven: each row × every role (6 active roles, a retired-role user, an inactive user, anonymous) returns the documented status. Tests: `RbacRouteMatrixTest` (data provider), `AnonymousAccessTest` (401 on every route except the public list).
- Ability matrix: `field` token on web routes 403; `web` token on `/field/*` 403; `*` token on both 403; `field-assist` only on its two routes. Test: `TokenAbilityMatrixTest` (rows for field routes marked pending until T-073/T-076; the coverage test lists them as `pending`, and T-090 closes them).
- Matrix rows also cover R-4 (`GET /reports/kpis/definitions` readable by the four web roles, 403 for field roles and anonymous 401), R-1 as a documented row for the later warehouse module (reconciliation and Surat Jalan routes must not be registered; the test asserts absence), and every route named in ST-01 (all `/trips*` routes, `PUT checklist-template`, `/plan-changes/{id}/cancel`, manual downtime creation) as `pending` until its task lands.
- Rewrites `PlanningRbacMatrixTest` for the six roles with no loss of the Sprint 2 cases (compare against `docs/testing/T-034-TRACEABILITY.md`).
- Added 2026-12-11 (T-049 reviews `docs/audits/T-049-SECURITY-REVIEW.md`, `docs/audits/T-049-QA-REVIEW.md`): `/request-types` is open to any token and `/auth/me` returns retired role codes (Sec F5); rename stale test actors (`$this->planner` as Manager in `FleetApiTest`, `test_warehouse_cannot_validate`, ...) (QA F7).

**T-051** — Trace: PC-02; SR-42, SR-64; SP §4.2, ST-64; DB §8.5.
- Given `config('sanctum.expiration')` is null, Then every token creation path sets `expires_at`; a token with `expires_at` NULL is refused; web token ability `web`, 10 h absolute. Tests: `TokenLifetimeTest::{expiration_config_is_null, every_creation_path_sets_expires_at, null_expiry_refused, web_token_10h}`.
- Idle (runs the real Sanctum guard, not a mock): `AccessTokenIdleTest::{idle_61_min_gives_401, idle_59_min_passes_and_refreshes, manager_and_super_admin_31_min_idle_gives_401, refused_request_does_not_refresh_last_used_at, callback_runs_before_last_used_at_written, field_token_idle_20h_still_works}`. The last one uses an ability-`field` token with `expires_at` 24 h (field routes are T-073; the token is created directly).
- Role removed: next request denied and tokens revoked (`RoleRemovedTokenTest`, ST-64).

**T-052** — Trace: PC-01; SR-49; SP §4.1, ST-49, ST-85; SEC-10.
- Password rule 12 characters plus denylist; lockout after 10 failures per username+IP for 15 min; a failure source on another IP does not lock the user; backoff; same message and timing class for unknown user and wrong password; no account enumeration through role errors before the password check. Tests: `LoginHardeningTest::{short_password_refused, denylist_refused, lock_after_10_failures, other_ip_does_not_lock, backoff_429, unknown_user_same_message, role_error_after_password_check}`.
- Lockout never blocks a trip in progress: a token already issued still works after 10 failed logins (`LockoutDoesNotBlockIssuedTokenTest`; the field-upload half of ST-85 is in T-087).
- Successful and failed login write an audit row with the actor (SEC-10): `LoginAuditTest`.

**T-053** — Trace: CR §3b; SP §4.5, §5.3, SR-60..SR-64, SR-77; API §5.9; SOD-06, 07, 08, 17.
- Own role, own password through admin and own active flag refused (`SOD_OWN_ROLE`); the confirmer is never the target. Tests: `RoleAdminTest::{own_role_refused, own_password_via_admin_refused, target_cannot_confirm}`.
- Grant or removal of `super_admin`/`manager`, and credential change or deactivation of such a target, returns 202 pending and applies only on a second Super Admin's confirmation; requester cannot confirm (`CONFIRMATION_SAME_USER`); stale or older than 24 h (`ROLE_CHANGE_STALE`); two Super Admins confirming at once apply once (PG-only race). Tests: `RoleAdminTest::{privileged_grant_pending_until_second_confirms, same_user_cannot_confirm, stale_change_rejected, credential_change_of_manager_needs_confirmation, concurrent_confirm_applies_once}`.
- Setup mode: `LAST_PRIVILEGED_ROLE` is a warning before `dms:close-setup-mode` and a hard 409 after; the command refuses below two of each, is audited, and no API route reopens setup mode. Tests: `RoleAdminTest::{cannot_remove_second_to_last_manager, cannot_deactivate_second_to_last_super_admin}`, `SetupModeTest::{warning_only_before_close, close_refused_below_two_each, close_is_audited, no_api_route_reopens, enforced_after_close}`.
- Confirm revokes the target's tokens, audits, notifies the Manager and all Super Admins: `RoleAdminTest::notifications_sent`. Routes have rows in the T-050 matrix.
- Added 2026-12-11 (T-051 security review, `docs/audits/T-051-SECURITY-REVIEW.md`): owns the `abilities:web` middleware on every office route (alias in `bootstrap/app.php`), with tests that `field` and `*` tokens get 403 there; T-050's route matrix asserts it. Also `RoleRemovedTokenTest` (deferred from T-051): removing a role revokes the user's tokens through `TokenRevoker::revokeAll`.
- Added 2026-12-11 (T-045 security review, `docs/audits/T-045-SECURITY-REVIEW.md`): `requires_confirmation` computed server-side only (test that a client-supplied `false` is ignored), confirmer must be an active `super_admin`, 24 h expiry with re-check under row lock (F4); treat past `expires_at` as expired on create/confirm plus an expiry job (F5); `payload` allow-list schema and size cap, never secrets (F6); fill `user_role.granted_at/granted_by/role_change_request_id`; `withPivot` on `User::roles()` (F8). Decision columns are not mass-assignable — set them explicitly.
- Added 2026-12-11 (T-049 reviews `docs/audits/T-049-SECURITY-REVIEW.md`, `docs/audits/T-049-QA-REVIEW.md`): role-change confirm re-reads the actor with `fresh()` (roles are memoised per `User` instance, Sec F7); owner decision on Manager read access to users/roles (the `‡` rows of SP §5.1, not granted by T-049: needs a read-only permission or an SP edit); `admin:field-devices` for Supervisor/Super Admin is API-SPEC only (`‡`), confirm.

**T-054** — Trace: CR §3b, §3a; SP SR-66, SR-67, ST-70..73; DB §13.3; UF-20.
- Preconditions: refuses without both sign-offs, without two active Managers and two active Super Admins, and when the app is not in maintenance mode. Tests: `RoleCutoverTest::{refuses_without_signoffs, refuses_below_two_managers_two_super_admins, refuses_outside_maintenance_mode}`.
- Steps 1–7 map users per CR §3b: `admin` → `super_admin` explicitly from the signed list, planner and fleet_coordinator → one `supervisor` row, manager and driver unchanged, retired roles removed, `dist_admin` not assigned, users without a role deactivated, every grant has `granted_at`, `granted_by` and an audit row; all tokens and sessions deleted; `admin` role row keeps zero permissions. Tests: `RoleCutoverTest::{maps_users_per_table, planner_and_fleet_get_one_supervisor_row, deactivates_roleless_users, admin_role_has_no_permissions, tokens_revoked, report_lists_multi_role_users}`.
- **PG-only, single transaction:** a failure injected at step 5 leaves `user_role`, `is_active`, `role_permission`, tokens and the batch row exactly as before. Test: `RoleCutoverPgTest::failure_at_step_5_rolls_everything_back`.
- Rollback: `--rollback` refuses unless the batch is `applied`; removes every `super_admin`/`dist_admin`/`supervisor`/`helper` grant made since, restores snapshots, tokens revoked again, pending role changes cancelled; a user created after cutover and given `dist_admin` has no role, no token and cannot log in; a failure mid-rollback changes nothing (PG-only). Tests: `RoleCutoverRollbackTest::{restores_snapshot, dist_admin_granted_after_cutover_has_no_rights, post_cutover_user_deactivated_and_listed, failure_mid_rollback_changes_nothing_pg}`.
- Idempotent re-run is refused or no-op with a clear message (`::second_run_refused`).
- Added 2026-12-11 (T-045 security review, `docs/audits/T-045-SECURITY-REVIEW.md`): set batch `status='applied'`, `applied_at` and both sign-offs in the same UPDATE (CHECK enforced); decide whether the two sign-offs must be different users; snapshots are insert-only, so the rollback must clear them deliberately before 019 `down()` can run; runbook: rollback = restore from backup plus 020 `--rollback` (F3, F10).
- Added 2026-12-11 (T-049 reviews `docs/audits/T-049-SECURITY-REVIEW.md`, `docs/audits/T-049-QA-REVIEW.md`): run `RbacSeeder` inside the cutover after the snapshot is written (seeding first leaves old users without rights, nobody with `super_admin`, and removes the old grants the snapshot and rollback need, Sec F6); on an old DB the legacy demo users stay active on retired roles with no permission until the cutover (QA F8).

**T-055** — Trace: CR-05, FR-008, FR-008a/b; API §5.4a; SP §5.1 (`locations:*`).
- Admin cannot call `POST /locations` (403 `LOCATION_CREATE_RESTRICTED`) but can create through `POST /requests/{id}/locations` on a `draft`/`revision` request; the server forces `is_active=true`, `source=request_form`; Admin cannot edit or deactivate. Duplicate name+address returns 422 `POSSIBLE_DUPLICATE` with matching ids unless `confirm_duplicate: true`. No DELETE route (405). Inactive location on a request: 422 `LOCATION_INACTIVE`. Tests: `LocationApiTest::{admin_uses_request_route, admin_cannot_post_locations, admin_cannot_patch, duplicate_needs_confirmation, no_delete_route, inactive_refused_on_request, typeahead_filters}`; matrix rows in T-050.
- `migrate-from-requests` is Super Admin only and idempotent: `::migrate_tool_idempotent`.
- Added 2026-12-11 (T-039 QA): validate latitude −90..90 and longitude −180..180 in the API; on SQLite the range CHECKs are PostgreSQL-only.
- Added 2026-12-11 (T-041 security F8, `docs/audits/T-041-SECURITY-REVIEW.md`): use a code prefix other than `LOC-M` (reserved for migration 013; the sequence is not reset by its rollback); stops keep their free-text name/address so a 013 rollback loses nothing; retention of contacts copied onto migrated locations follows Q-S7-3.

**T-056** — Trace: CR-02, CR-12, CR-13, CR-09; FR-001, 003, 004 (replaced), 005, 006e, 007, 014; API §5.1; UF-01, UF-01b, UF-03, UF-04; AD-01; SOD-01, SOD-02; SP ST-91.
- Gherkin: Given an Admin enters a request for a department with channel and evidence, When submitted, Then status `in_review` without any department approval, `entered_by` and `submitted_by` set server-side. Priority `urgent` requires `urgent_reason` of ≥ 10 characters (`URGENT_REASON_REQUIRED`); weights in kg only, volume not read or required. Tests: `RequestIntakeTest::{admin_submit_goes_to_in_review, no_department_approval_step, urgent_needs_reason, volume_ignored, weight_required_for_planning, stops_from_location_master}`.
- Separation of duties: a user cannot validate, return or reject a request they entered; nor one they completed or submitted, including ERP drafts they completed; another validator succeeds on an `entered_by = system` request. Tests: `RequestValidationSodTest::{enterer_cannot_validate, completer_of_erp_draft_cannot_validate, submitter_cannot_validate, other_validator_ok_on_system_request}`, `MultiRoleSodTest` extended for `dist_admin`+`supervisor`.
- Return for revision goes to Admin Distribusi, not a department. `GET /requests/{id}/warnings` lists soft warnings. Attachments: PDF/JPEG/PNG/WebP, 10 MB, 5 per request, images re-encoded. Strict types: `priority`, booleans and JSON keys validated (`MassAssignmentRequestTest`, ST-91).
- Every business error returns a catalogue code (uses T-058). Existing Sprint 1/2 request tests are rewritten for the new statuses and roles (list in the PR).
- Added 2026-12-11 (T-049 reviews `docs/audits/T-049-SECURITY-REVIEW.md`, `docs/audits/T-049-QA-REVIEW.md`): remove the transitional `DistributionRequestPolicy::decide` rule and cancel-by-enterer; the same Supervisor/Manager can currently both `decide` and `validate` a request (Sec F8).

**T-057** — Trace: CR-06, FR-009, FR-003a, FR-006d; API §5.1.
- `GET /requests` filters by status, source (ERP/Manual), type, department, priority, needed-by range, entered_by, free text; filters AND; the manager view lists manual requests lacking evidence. Tests: `RequestFilterTest::{each_filter, filters_combine_with_and, source_filter, manual_without_evidence_listed_for_manager, other_roles_403_on_manager_view}`.

**T-058** — Trace: CR-09, FR-008..011 (CR-09 numbering), NFR-009, NFR-011; API §4, §4a.
- One handler turns domain exceptions into the standard error format with stable `code`, Indonesian `message` and `details[]`; no raw SQL or class name in any response with `APP_DEBUG=false`. Tests: `ErrorFormatTest::{standard_shape, no_internal_leak, validation_issues_listed}`; `ErrorCatalogueTest::{every_catalogue_code_is_raised_by_a_test, every_raised_code_is_in_catalogue}` (the first is allowed to list codes owned by later tasks as `pending`; T-090 closes the list).
- Added 2026-12-11 (T-051 security review, `docs/audits/T-051-SECURITY-REVIEW.md`): the 401 for an expired, idle or revoked token uses the API §4 envelope with code `UNAUTHENTICATED` (today Laravel's default `{"message":"Unauthenticated."}`).

**T-059** — Trace: CR §3b, CR-09, CR-11; SCR-17, SCR-18; API §5.9; UF-20 (assign `dist_admin` after cutover).
- Super Admin lists users (filters role, active, q), creates and edits users, requests role changes with a reason; a privileged change shows "menunggu konfirmasi", a second Super Admin confirms or rejects on SCR-18; the requester sees no confirm button; Manager sees read-only. Loading, empty and error states on every list. Tests: Playwright `admin-users.spec` (roles × states, 202 pending, `CONFIRMATION_SAME_USER`, 409 stale) with screenshots; component tests where Vitest exists.

**T-060** — Trace: SP ST-07, ST-64, ST-70..73; DB §13.5; APR-0009 Impact "PostgreSQL CI tests".
- Independent re-implementation (different author from the builders T-038, T-046, T-054) of the PG-only checks: triggers on every listed table incl. TRUNCATE, `dms_app` grants denied, `dms_owner` retention delete past horizon only, token create/read/authenticate on UUID owner, cutover rollback with failure injection, maintenance-mode refusal, migration up/down/up on PG17. Output in `docs/testing/S3-PG-EVIDENCE.md`: which test ran on which engine, and what SQLite cannot prove (grants, TRUNCATE, token type, concurrency).
- Any difference to the builder's tests is raised as a finding to the owner, not fixed by QA.
- Added 2026-12-11 (T-041 security F7, `docs/audits/T-041-SECURITY-REVIEW.md`): assert `dms:migration-013-rollback` fails as `dms_app` and succeeds as the owner.

**T-061** — Trace: SP §3.3, §3.4, §4, §5, §8.2, §11; ASVS V2, V3, V4, V7.3.
- Reviews T-038..T-054 against SP v0.5 with black-box probes on a throwaway PG database; every High is fixed or has an accepted-risk entry before Sprint 3 closes; findings table with severity and test names; confirms the S7 checklist DB §15.2. Verdict PASS / PASS WITH CONDITIONS / FAIL recorded in the document. Independent-auditor reviews the review (sampling).

**T-062** — Trace: CR §3a, §3b; SP SR-66, SR-67, ST-70..73; UF-20; OQ-11.
- On a copy of production-like data (anonymised, supplied by the company, see D-S3-6; synthetic fallback labelled as such): the dry run prints the user mapping report for sign-off, runs 010–019, 021, 022 then the 020 command, then the post-checks (no pre-cutover token works, `admin` has zero permissions, ≥ 2 Super Admin and ≥ 2 Manager, demo accounts absent), then rollback, then a re-run. Tests/evidence: `docs/runbooks/cutover-cr-0001.md` with timings, outputs and the signed report template; ST-70..73 each ticked with the command output.
- Counts of migrated stops, locations, requests (by rule) match `data_migration_log`.
- Added 2026-12-11 (T-041 security F8, `docs/audits/T-041-SECURITY-REVIEW.md`): the runbook runs 013 and `dms:migration-013-rollback --force --reason=...` in maintenance mode (the command refuses otherwise), then `migrate:rollback` in the order 015, 014, 013.

### 4.2 Sprint 4 (overflow)

**T-063** — Trace: SR-76, SOD-03, SOD-04, R-2, R-5; API §5.2, §5.5; ST-65.
- Every plan-mutating route writes a `plan.*` audit row in the same transaction; forcing the audit insert to fail rolls the mutation back; the editor check counts any `plan.%` actor, including a newly added action; `loading_check.recorded` and `trip.dispatch_checked` do not count. Tests: `PlanAuditTest::{every_mutating_route_audits, audit_failure_rolls_back, new_plan_action_counts_as_editor, loading_check_not_editor}`.
- R-5: a Manager who rejected a plan cannot approve its resubmission, and Super Admin cannot approve; trip assign counts as editor. Tests: `PlanLifecycleTest::{rejecting_manager_cannot_approve_resubmission, super_admin_cannot_approve_plan, trip_assign_counts_as_editor}`.
- R-2: Supervisor cancels trips of draft/pending plans only; a trip of an `active` plan is Manager only; a started trip is 409; `super_admin` and `dist_admin` 403. Tests: `TripCancelTest::{supervisor_draft_ok, supervisor_active_403, manager_active_ok, started_409, super_admin_403}`. SOD-04 pair with `strict_plan_change_sod` off and on both run (`PlanChangeTest`, Q-S7-6 default off).
- Added 2026-12-11 (T-049 reviews `docs/audits/T-049-SECURITY-REVIEW.md`, `docs/audits/T-049-QA-REVIEW.md`): `PlanChangeService` still checks `hasRole(Role::MANAGER)` instead of a permission (QA F10); the `plan.%` editor trail is not in the Policies yet (Sec F8).

**T-064** — Trace: CR-07, CR-03, FR-020, FR-020a; DB §5.1–5.3; SOD-09, SOD-16; SEC-04; API §5.4.
- Vehicle fields (brand, model, year, chassis, engine, STNK/KIR with expiry, depot location) validated; document expiry edit is audited with old and new values and notifies the Manager when within 7 days of a trip using the vehicle. Tests: `VehicleApiTest::{create_with_documents, expiry_validation}`, `ExpiryEditAuditTest::{audited_with_old_and_new, notifies_manager_within_7_days, no_notification_when_far}`.
- Only a Supervisor creates (manual) or clears `downtime`; clearing needs a note ≥ 10 chars and notifies the Manager; Manager, Super Admin, Admin refused. Tests: `DowntimeClearTest::{supervisor_ok, manager_refused, super_admin_refused, note_required, manager_notified, audited}`, `DowntimeCreateTest::{supervisor_ok, super_admin_refused, manager_refused, audited}`.
- Availability redacts other plans' codes for roles that may not see them (SEC-04): `AvailabilityRedactionTest`. Attachments obey the upload rules; matrix rows added.
- Added 2026-12-11 (T-040 QA review, `docs/audits/T-040-QA-REVIEW.md`): validate in the API, and test on SQLite, the rules that are PostgreSQL-only CHECKs (year, odometer, contract dates, block `ends_at > starts_at`, clear note required); expiry-edit audit; delete attachment files with their rows; SEC-04 redaction.

**T-065** — Trace: CR-07, FR-021, PC-03, PC-04, Q-S7-4; SP §6.1, §6.2, SR-70..72; ST-80..82.
- Manager and Admin Distribusi never receive phone, KTP, SIM number or photos in any endpoint (list, detail, availability, readiness, audit payloads, exports); Supervisor and Super Admin get KTP/SIM masked by default; reveal is audited, limited to 30 per hour per user and alerts at > 20 (event for T-084); list endpoints carry no KTP/SIM; no co-crew phone, Supervisor contact instead; DB columns are ciphertext. Tests: `CrewPiiVisibilityTest` (endpoint × role provider), `PiiRevealTest::{masked_by_default, reveal_audited, limit_30_per_hour, list_has_no_ktp_sim}`, `CrewPiiAtRestTest`, `CoCrewPhoneTest`.
- Leave: overlapping leave refused; helper role without licence allowed, driver needs SIM class. Tests: `CrewLeaveTest`, `CrewRoleTest`.
- Added 2026-12-11 (T-040 QA review, `docs/audits/T-040-QA-REVIEW.md`): keep `id_number` and `license_no` out of audit before/after payloads; leave `reason` is sensitive. Validate `to_date >= from_date` in the API (PG-only CHECK).
- Added 2026-12-11 (T-049 reviews `docs/audits/T-049-SECURITY-REVIEW.md`, `docs/audits/T-049-QA-REVIEW.md`): `fleet:pii-view` is not used yet; crew PII is shown to every `fleet:manage` holder (Sec F9).

**T-066** — Trace: CR-08, FR-025, FR-025b; SYSTEM-FLOW §7.2; UF-19; API §4a B.
- Given a vehicle with expired STNK/KIR, a driver on leave or with the wrong SIM class, or an active block, When assigning, validate, submit or approve runs, Then errors with catalogue codes; expiring within 30 days (OQ-4) gives a warning. Tests: `EligibilityRulesTest` (matrix rows per code and severity), `EligibilityOnApproveTest` (re-check under lock).
- The daily job re-checks approved future plans, writes `trip_readiness_warnings` (de-duplicated per trip and cause) and notifies the Manager. Tests: `ReadinessRecheckJobTest::{writes_warning_once, clears_when_fixed, notifies_manager}`.

**T-067** — Trace: CR-08, CR-10, FR-025a, OQ-3, OQ-9; AD-03; SOD-05, SOD-11, SOD-18; API §5.2 loading-check.
- Start gate (AD-03): a `trip.start` event is accepted only when the checklist is submitted with no critical failure, all assigned crew checked in (external helper by the driver), the vehicle is not blocked, and for trips carrying any cargo class except general/fragile a loading check `ok` exists. Tests: `StartGateTest::{missing_checklist, critical_failure_blocks, non_critical_failure_warns, crew_not_checked_in, blocked_vehicle, loading_check_required_for_gas, helper_cannot_start}`.
- `PUT /plans/{id}/loading-check`: builder, editor and trip assigner refused (`SOD_LOADING_CHECK`), other Supervisor ok, Manager refused. Tests: `LoadingCheckSodTest::{builder_refused, trip_assigner_refused, other_supervisor_ok, manager_refused}`.
- Critical-flag change is proposed by a Supervisor and confirmed by another person who is a Manager; Super Admin and a lone Supervisor cannot weaken the gate; label edits are immediate. Tests: `ChecklistTemplateTest::{critical_change_pending, label_edit_immediate, manager_confirms, proposer_cannot_confirm, super_admin_refused, audited}`. Failed non-critical item creates a Supervisor-cleared `not_ready` flag.
- Added 2026-12-11 (T-049 reviews `docs/audits/T-049-SECURITY-REVIEW.md`, `docs/audits/T-049-QA-REVIEW.md`): driver/helper "template only" read of the checklist is not granted through `readiness:view`; serve it from the field routes or add its own code (Sec F9, QA F6).

**T-068** — Trace: CR-04, CR-13, CR-14; FR-012a/b, FR-014, FR-016a/b/c; API §5.2 (`pool`, `allocations`, list filters); UF-05; SYSTEM-FLOW §7.3.
- Pool filters AND together and return `meta {shown, total}`; `remainingQty` excludes quantities in draft, pending and active plans. Tests: `PlanPoolTest::{each_filter, filters_and, remaining_qty_excludes_live_plans, meta_counts}`; `PlanListFilterTest`.
- Capacity uses weight (kg) only; volume neither read nor required, existing volume columns are kept (deprecated, not dropped). Tests: `CapacityWeightOnlyTest::{over_weight_blocks, volume_ignored}`; rewrites the Sprint 2 capacity rows of T-034.
- Cylinder moves: whole numbers > 0; too many gives 422 `CYLINDER_MOVE_TOO_MANY`, non-integer `CYLINDER_MOVE_INVALID`, weight and compatibility rechecked per move; the idempotent `target_qty` form does not move twice on a double drop; items not cylinders use the normal document. Tests: `CylinderAllocationTest::{moves_n, too_many, non_integer, double_drop_idempotent, capacity_exceeded, incompatible_class, serial_optional}`.

**T-069** — Trace: CR-03, FR-024, FR-024a, FR-024b; SYSTEM-FLOW §7.1; API §5.2 `schedule-board`.
- Rows per vehicle and crew member; solid for submitted/approved plans and `tentative` for draft; a clash is `error` only when both entries are committed, else `warning`; blocks and leave appear as entries; filters and the 14-day maximum (`RANGE_TOO_LARGE`). Tests: `ScheduleBoardTest::{rows_and_entries, tentative_draft, clash_severity, blocks_and_leave_shown, filters, range_limit}`; board and validator agree (`::same_result_as_validator`). All four web roles read; field roles 403.

**T-070** — Trace: CR-01, FR-006, 006a..e; ADR-0005 D1, D5–D8; SP §3.1, SR-33; SD-03, UF-16.
- Mock driver serves fixture documents: SO and PO complete, one unknown location, one missing weight, one revision, one duplicate, one malformed. A complete document creates a request `in_review` with `source=erp`, `entered_by=system`; incomplete creates a draft with `request_warnings`; revisions follow the D5 table (human edits preserved); each document is isolated (one failure does not stop the run). Tests: `ErpSyncServiceTest::{creates_in_review, incomplete_becomes_draft_with_warnings, revision_rules, human_edit_preserved, rerun_is_idempotent, one_failure_does_not_stop_run}`, `ErpMapperTest` (explicit field map, unknown fields ignored).
- ERP never creates `urgent` (PC-08; tested in T-072 together with the default mapping): `ErpPriorityTest`. Run log keeps counts and per-item outcomes but no payload: `ErpRunLogTest`.
- Two workers on the same key create one request (PG-only unique index race): `ErpConcurrencyPgTest::two_workers_same_key`.

**T-071** — Trace: SR-30, SR-31, SR-32, SR-34; ADR-0005 D9; SP §3.1, ST-30..32, ST-34; A-02.
- SSRF: hosts resolving to 127.0.0.1, 169.254.169.254, `::1`, `fc00::/7`, IPv4-mapped IPv6; DNS rebinding (second resolve differs); redirect to an internal host; empty allow-list; port not allowed; `http://` in production are all refused. Tests: `ErpSsrfTest` (data provider per vector).
- Secret is encrypted, write-only, absent from API reads, logs, audit rows, sync log, exception messages and `toArray`; a host change requires a new secret and discards the old one (`SECRET_REQUIRED_FOR_NEW_HOST`). Tests: `ErpSecretTest::{absent_from_reads, absent_from_logs_and_audit, host_change_discards}`; extends `ReencryptCoverageTest` expectations for this column.
- Payload limits: 6 MB stream, decompression bomb, JSON depth 17, 501 lines, qty/weight bounds, control characters, `changedAt` more than 11 min ahead, out-of-order page; HTML in remarks rendered inert. Tests: `ErpPayloadLimitsTest`. Mock driver in production refused (`ERP_MOCK_IN_PRODUCTION`): `ErpMockGuardTest`.

**T-072** — Trace: CR-01, FR-006c; API §5.8; ADR-0005 D2, D3; PC-07, PC-08; SR-34; ST-33, ST-34; AL-09..AL-11.
- Sync now by `dist_admin` and `manager`; `supervisor` and `super_admin` 403; 409 `SYNC_IN_PROGRESS` when queued or running; 422 `ERP_NOT_CONFIGURED`; 6/min per user. Quarantine retry only `super_admin` and `manager`. Tests: `ErpEndpointsTest::{sync_now_roles, sync_in_progress_409, not_configured_422, rate_limit, quarantine_retry_roles, status_banner_shape}`.
- Scheduled run and Sync now never run together (cache lock, real lock test on PG): `ErpLockPgTest::scheduled_and_manual_do_not_overlap`. Three consecutive failures quarantine the document with a reason code; retry clears it.
- PC-07 anomaly thresholds (weight/qty, new partner, unknown location) create a warning and a provenance flag, not a block; Manager control view lists them. Tests: `ErpAnomalyTest`. `ErpPriorityTest::erp_cannot_set_urgent` (created as `normal`).

**T-073** — Trace: CR-10, FR-046d; ADR-0006 D4; SR-42, SR-49, SR-50; PC-09; API §5.10; ST-03, ST-42, ST-49, ST-50.
- Login returns a token with ability `field`, 24 h absolute, bound to `device_id`; a new login on the same device revokes the previous token in the same transaction; wrong header `X-Device-Id` gives 401 `SESSION_EXPIRED` and an `auth.device_mismatch` audit row; password checked before role (403 `ROLE_NOT_ALLOWED_ON_FIELD`, `ACCOUNT_INACTIVE`); throttle per IP and per username+IP. Tests: `FieldLoginTest::{token_ability_and_expiry, device_bound, relogin_revokes_old, wrong_device_401_audited, password_checked_first, role_not_allowed, throttle}`.
- Revoke endpoint by Supervisor and Super Admin; revoked device cannot get a new token until re-enabled; logout revokes. Tests: `FieldDeviceRevokeTest`. `426 CLIENT_TOO_OLD` when the minimum version is raised: `ClientVersionGateTest` (ST-50). T-050 ability matrix rows for field routes switched from `pending` to enforced.
- Added 2026-12-11 (T-051 security review, `docs/audits/T-051-SECURITY-REVIEW.md`): **merge blocker** — T-073 cannot merge before the `abilities:web` middleware from T-053 is on all office routes; field tokens must be issued only through `TokenIssuer::issueField` (a bare `createToken()` is refused).

**T-074** — Trace: CR-10, FR-046a/b/c; ADR-0006 D6, D8, D9; API §5.10; SR-41, SR-43, SR-44, SR-46; SOD-11, SOD-12; AD-03, SD-05; ST-41, ST-43, ST-44, ST-46.
- A user sees only own trips (other trip: 404 `TRIP_NOT_FOUND`); `?since=` returns changed trips and `removed[]`. Tests: `FieldTripScopeTest`.
- Batch replay: ordered, idempotent (duplicate returns the stored result and changes nothing; same id with a different payload gives `EVENT_ID_REUSED`), events of one trip after a rejection are `blocked` while other trips continue, `plan_version` checked per event, stale version rejected, `client_event_id` unique per user (another user's id treated as not found), foreign `upload_id` / `stop_id` answered as not found. Tests: `FieldEventBatchTest::{idempotent_replay, event_id_reused, blocked_after_rejection_same_trip_only, per_event_plan_version, foreign_ids_not_found, order_preserved}`.
- On-behalf only for a crew member without login on the same trip and never for start or finish; flagged for review: `FieldOnBehalfTest::{with_login_refused, other_trip_refused, start_refused, flagged_on_board}`. Only the driver starts or finishes: `FieldStartGateTest::{helper_cannot_start, helper_cannot_finish}`. Clock skew and `lateAfterTokenExpiry` flags: `FieldClockTest`. Discards require reason; an accepted event cannot be discarded; `trip.start` not discardable while valid: `FieldDiscardTest`.
- PG-only: two devices sending events for the same trip serialise under the trip row lock (`FieldConcurrencyPgTest::two_devices_same_trip`).

**T-075** — Trace: CR-10, FR-042; ADR-0006 D7; SR-47; SP §6.4; API §5.10 uploads and office evidence; ST-47.
- Oversize, wrong type, polyglot, header over 25 megapixels (refused before decoding), repeated `client_upload_id` (returns existing, 200), path traversal in name; EXIF absent in stored bytes; stored on the private disk under random names; serve route requires `web` token and role Supervisor/Manager/Super Admin (Admin 403), `X-Content-Type-Options: nosniff` and fixed content type. Tests: `FieldUploadTest::{oversize_413, wrong_type_415, polyglot_refused, megapixel_header_refused, idempotent_by_client_id, exif_stripped, traversal_name_safe, per_stop_limits}`, `EvidenceServeTest::{roles, nosniff, content_type_fixed, other_users_upload_404}`.

**T-076** — Trace: CR-10; ADR-0006 D9, D10; SP §4.6, SR-45; PC-10; API §5.10; SOD-13; R-3; ST-45; AL-07, AL-12.
- Assist conditions 1–7 of SP §4.6: ≤ 3 sessions per device per day (409 `ASSIST_LIMIT_REACHED`), the assisting Supervisor built, edited or submitted no plan in the queue (`SOD_ASSIST_OWN_PLAN`, re-checked at upload), token 15 min and device-scoped, only the two assist routes, an event with `client_at` after the token issue time refused (`CLIENT_AT_AFTER_ASSIST`), events stored under the original user with an assist session reference, wipe refused unless every queued id has a result. Tests: `FieldAssistTest::{plan_builder_refused, token_expires, other_device_refused, other_endpoint_refused, limit_3_per_day, client_at_after_issue_refused, wipe_requires_results, events_unchanged_review_row_created}`.
- Driver sees pending reviews at next login and confirms or disputes (dispute needs ≥ 10 characters, notifies Supervisors and Manager, audit `field.event_disputed`); a decided review answers 409 for a different decision; Supervisor review decision refused for the plan builder. Office events read by Supervisor, Manager and Super Admin; Admin 403 (R-3). Tests: `EventReviewTest`, `OfficeEventsReadTest` (role matrix).

**T-010** — Trace: Sprint 2 carry-over; CR §3b (SOD-17), UF-19, UF-16.
- In-app notifications for Sprint 1/2 events (request events, plan submitted/approved, change decided) and CR-0001 events: privileged role-change pending, role granted, readiness warning, ERP failure banner feed, driver dispute. A notification is delivered once per recipient and event. Tests: `NotificationEventsTest` (provider per event and recipient); e-mail only if SMTP is confirmed (D-S3-10).

### 4.3 Sprint 5

**T-077** — Trace: CR-05; SCR-10, SCR-11; API §5.4a. Given a Supervisor When creating a location with a possible duplicate Then the duplicate list is shown and "tetap simpan" sends `confirm_duplicate`; Admin sees only the picker and "tambah lokasi" on the request form (route `POST /requests/{id}/locations`), not the master screens. Evidence: Playwright `locations.spec` (roles), screenshots.

**T-078** — Trace: CR-02, CR-06, CR-12, CR-13, FR-009; SCR-01, SCR-02, SCR-02a; UF-01, UF-01b, UF-03. Given Admin When entering a request Then no department approval step, urgent shows a required reason field, weights in kg, stops from the picker; an ERP draft shows its warnings and what is missing; list filters live in the URL; origin badge visible; every list has loading, empty and error states. Evidence: Playwright `requests.spec` with screenshots at 390 px and 1280 px.

**T-079** — Trace: CR-03, CR-07, CR-08; SCR-12, SCR-13, SCR-14, SCR-16; PC-03. Vehicle detail groups Identity, Documents, Capacity; crew shows masked KTP/SIM and an audited reveal action only to Supervisor and Super Admin; schedule board shows clashes in red/amber with tentative drafts; readiness warnings and loading check form for Supervisors. Evidence: Playwright `fleet.spec`, `schedule.spec`, role matrix, screenshots.

**T-080** — Trace: CR-04, CR-13, CR-14; SCR-03, SCR-09, SCR-27; FR-012a/b, FR-016a/c; UF-05. Order pool filters with "shown/total" count; per-cylinder cards up to 50 per item, above that the item shows a quantity input; "pindahkan N" and a keyboard-only path; Submit disabled while errors exist; weight only. Evidence: Playwright `plan-builder.spec` (keyboard path, 60-cylinder item, 409 reload), screenshots.

**T-081** — Trace: CR-01; SCR-15, SCR-19; API §5.8. Banner for Admin and Manager when the latest run failed or the quarantine is non-empty; run log with outcomes; Super Admin connection form never shows the secret; "data contoh" badge when the mock driver is active; Sync now disabled while a run is active. Evidence: Playwright `erp.spec` (roles), screenshots.

**T-082** — Trace: CR-10, FR-046, 046c, 046d; ADR-0006 D1–D6, D10, D12; SR-48; SP §4.3, §4.4, ST-48. The app installs from `/app/`; the service worker caches only the static shell; authenticated responses are never cached (`no-store`); IndexedDB holds only the user's trips (72 h) and queue; PIN is separate from the password, never sent to the server; wrong PIN backoff; logout wipes the database after the queue is uploaded or explicitly discarded; CSP of `/app/` equals ADR-0006 D1. Tests: Vitest/Playwright `field-shell.spec` (offline load, install criteria, Cache Storage inspection), unit tests for the queue and replay ordering.

**T-083** — Trace: CR-10, FR-046a/b/c, FR-042; ADR-0006 D7–D9; SCR-20..26; UF-17, UF-10; PC-10. Driver and helper flows: today's trips, trip detail with ordered stops and cargo, check-in, checklist, stop arrive/complete/depart, photo and signature capture with compression, visible "belum terkirim" queue, conflict cards with discard or resend, pending reviews at login, assist and wipe; helper cannot start or finish; large touch targets at 360 px. Evidence: Playwright with offline emulation `field-flow.spec`, screenshots, accessibility check.

**T-084** — Trace: PC-06; SP §8.3, SR-74; ST-83; AL-01..AL-14. A scheduled job (every 5 min) evaluates the 14 rules, writes `security_alerts`, de-duplicates per rule per hour, notifies the listed recipients (in-app, plus log file); weekly access report to the Manager (Q-S7-2 default yes) lists privileged changes, reveals, discards, assist sessions, role anomalies. Tests: `AlertRulesTest` (one test per AL id: fires, de-duplicates, does not fire below threshold), `WeeklyAccessReportTest`. Blocked until the schema addendum of D-S3-3 exists.

**T-085** — Trace: PC-05; SP §6.5, DB §15; SR-73. Commands delete data only past the horizon (crew PII employment + 12 months, photos 12 months, signatures 24 months, logs 90/180 days); deletion of append-only rows only as `dms_owner`; `sanctum:prune-expired` scheduled; nothing is deleted before the policy values are set in `app_settings`. Tests: `RetentionTest::{past_horizon_deleted, inside_horizon_kept, app_role_cannot_delete_pg, unset_policy_deletes_nothing}`.

**T-086** — Trace: SR-40, SR-75; SEC-05, SEC-06, SEC-07, SEC-10; ST-40, ST-84, ST-91, ST-92; AL-13. Each SP §8.1 event is written once with the right actor (`AuditCoverageTest` provider); the app refuses to boot in production with `APP_DEBUG=true` or without HTTPS; security headers present; mutation routes throttled; `planned_qty` and `proposed_change` accept only allow-listed keys; strict-boolean and mass-assignment tests on every new endpoint. Tests: `BootGuardTest`, `SecurityHeadersTest`, `ThrottleCoverageTest`, `JsonKeyAllowListTest`, `MassAssignmentSweepTest`.

**T-087** — Trace: ST-48, ST-85, SR-48; ADR-0006 D3, D10. Given a field user records stop events offline, When connection returns Then events replay once, conflicts show; after logout Cache Storage and IndexedDB contain no API data; 10 failed web logins do not block an issued field token from uploading events and photos; CSP equals ADR-0006 D1. Evidence: Playwright offline spec output; independent reviewer re-runs it.

**T-088** — Trace: CR-11, FR-012; UI-UX UX review; CR-09. Heuristic review and WCAG 2.1 AA check of every implemented screen at 390 px and 1280 px, with a findings table (severity, screen, fix owner); High items fixed or accepted by the product owner; error and warning patterns match the catalogue. Evidence: `docs/design/UX-REVIEW-0001.md`.

**T-089** — Trace: SP §11 (ST-30..34, 41..48, 90, 91); ASVS L2. Review of ERP and field implementation with black-box probes; OWASP ZAP authenticated baseline against a staging copy with a web token and a field token has no High finding; open Medium items have owners and dates. Evidence: `docs/security/S5-SECURITY-REVIEW.md`, ZAP report.

**T-090** — Trace: SP §11 all tests; T-034 pattern; CR §4 requirement validation. Matrix covers every route (the coverage test shows zero `pending` rows); every Gherkin line of CR-0001 and every ST id has a mapped test or a listed gap; gaps are blocking or accepted by the product owner. Evidence: `docs/testing/CR-0001-TRACEABILITY.md`, `RouteMatrixCoverageTest` output.
- Added 2026-12-11 (T-049 reviews `docs/audits/T-049-SECURITY-REVIEW.md`, `docs/audits/T-049-QA-REVIEW.md`): list the two `markTestIncomplete` placeholders in `MultiRoleSodTest` (T-056, T-063, T-064, T-067) until they are filled.

**T-015** — Trace: carry-over. OpenAPI generated from the implemented routes matches API-SPEC (differences listed); Postman collection runs against a seeded local instance. Evidence: files in `docs/api/`, collection run output.

**T-016** — Trace: carry-over, rewritten per APR-0008; CR-02, CR-06, CR-12; SOD-01, SOD-02. Given Admin enters a request Then Supervisor validates it; the Admin who entered it cannot validate (even with the Supervisor role); an urgent request needs a reason; return for revision goes back to Admin. Evidence: Playwright spec in `Asia/Jakarta`.

**T-036** — Trace: carry-over, rewritten per APR-0008; CR-04, CR-14; Sprint 2 T-036 criteria plus the new gates. Given validated requests When planning with a split, a consolidation and a cylinder move Then the constraint and readiness panel blocks an expired-document vehicle, the Supervisor submits, the Manager approves (a Manager who built or rejected it cannot), requests become `planned`; plan change flow; stale submit gives 409 and reload. Evidence: Playwright spec with screenshots; Sprint 2 follow-ups (UTC vs WIB display, 409) covered.

## 5. Dependency Graph
```mermaid
flowchart LR
  T037 --> T038 & T039 & T045 & T051 & T052 & T058
  T038 --> T044 & T051 & T054 & T060
  T039 --> T040 & T041 & T042 & T055
  T040 --> T043 & T044 & T047
  T041 --> T042
  T042 --> T043 & T056
  T043 --> T046 & T048
  T044 --> T046
  T045 --> T046 & T049 & T053 & T054
  T046 --> T054 & T060 & T061
  T047 --> T048 & T062
  T049 --> T050 & T053 & T054 & T055 & T056
  T051 --> T053 & T061
  T052 --> T061
  T053 --> T059 & T061
  T054 --> T060 & T061 & T062
  T055 --> T056
  T058 --> T056
  T060 --> T062
  T049 & T046 --> T063
  T063 --> T066 & T067 & T068 & T074 & T076
  T064 --> T066 & T067 & T068 & T069
  T065 --> T066 & T067 & T069
  T066 --> T069
  T067 --> T074
  T070 --> T071 --> T072
  T073 --> T074 & T075
  T074 & T075 --> T076
  T053 & T072 --> T010
  T055 --> T077
  T056 & T057 & T077 --> T078
  T067 & T069 --> T079
  T068 --> T080
  T072 --> T081
  T074 --> T082
  T082 & T075 & T076 --> T083
  T083 & T086 --> T087
  T078 & T080 & T083 --> T088
  T054 & T078 --> T016
  T080 & T016 --> T036
  T072 & T076 --> T015
```
Critical path of Sprint 3: T-037 → T-038 → T-044 → T-046 → T-054 → T-060 → T-062.

## 6. Parallelization
Rules from `orchestrator.yaml`: at most 4 workers, file locking on. Migration files are authored in parallel but merged in the numeric order of DB §13 (timestamps assigned at merge); database tasks share the `backend/database/migrations/` directory only through distinct files.
- **Week 1 (12-28 → 01-01, short):** T-037 first (everything uses its harness); then in parallel T-038 (P0), T-039, T-045, T-058. T-038 is merged before any other task touches `personal_access_tokens`.
- **Week 2:** T-040, T-041, T-049, T-051, T-052 (disjoint scopes). T-042 after T-041.
- **Week 3:** T-043, T-044, T-047, T-050, T-053, T-055; T-046 as soon as 010–019 are merged.
- **Week 4:** T-048, T-054, T-056, T-057, T-059; then T-060, T-061, T-062. T-061 and T-062 only start when T-054 and T-060 have merged. Release of Sprint 3 = all of the above `done`.
- Lock conflicts to serialise: `backend/routes/api.php` (T-053, T-055, T-056 add route groups; one merges at a time, explicit path staging), `backend/app/Domain/Requests/**` (T-042 columns before T-056), `backend/app/Domain/Identity/**` (T-049 before T-051, T-052, T-053, T-054), `backend/database/seeders/` (T-049 owns it).
- Sprint 4: T-063, T-064, T-065, T-070, T-073 start in parallel (distinct domains); T-066, T-067, T-068, T-069 wait for T-063..T-065; T-071 after T-070; T-074 after T-067 and T-073; T-075 after T-073; T-076 last.
- Sprint 5: frontend tasks T-077..T-081 in parallel after their APIs; T-082 can start when T-073/T-074 contracts are merged; T-084..T-086 parallel (separate scopes); reviews T-088..T-090 and E2E T-016/T-036/T-087 last.
- Independence: the builder of a task never reviews it; T-060 is deliberately written by an agent who built none of T-038, T-046, T-054.

## 7. Risks & Blockers
| Item | Impact | Owner | Action |
|---|---|---|---|
| Velocity: Sprint 3 needs about 3,250k tokens/week against the 2,700k/week planned for Sprint 2 (actuals not yet reported) | High (Sprint 3 slips into Sprint 4) | PM | Descoping order if the 80 percent warning fires early: T-059, T-057, T-052 move to Sprint 4 (none is on the critical path); never T-038, T-046, T-054, T-060, T-061, T-062 |
| Token defect (S8) only shows on PostgreSQL; local SQLite tests pass | High (every login fails on PG) | database-engineer | T-038 is P0 and runs first; PG-only test must fail on the stock schema and pass after 018a |
| Cutover cannot be rehearsed without production-like data and two Managers and two Super Admins (OQ-11) | High | product owner / devops | D-S3-6: supply an anonymised copy or accept a labelled synthetic dataset; go-live blocked until the rehearsal passes on real-shaped data |
| Append-only triggers and the owner/app role split break existing code paths that UPDATE audit rows or run DDL at runtime | Med | database-engineer | T-046 runs the full existing suite with `dms_app`; fix callers, never loosen grants |
| PostgreSQL-only behaviour not provable on SQLite (locks, grants, TRUNCATE, token type) | High | qa-engineer | T-037 harness fails on skip; T-060 report lists exactly what SQLite cannot prove |
| 018 delivered as two files (018a token fix, 018b field tables), a small deviation from DB §13 numbering | Low | database-engineer | D-S3-2; the migration docblocks and runbook state the order: purge command → 018a → … → 018b |
| `security_alerts` (PC-06) has no table in DATABASE-SCHEMA v0.4 | Med (T-084 blocked) | database-engineer / product owner | D-S3-3: schema addendum (migration 023) approved before Sprint 5; fallback is `notifications` rows of type `security_alert` with a reduced report |
| Existing Sprint 1/2 tests (about 413) assume old roles and statuses; T-049, T-050, T-056 rewrite many | Med | qa-engineer | Rewrite, never delete: compare against `docs/testing/T-034-TRACEABILITY.md`; lost coverage is a finding |
| Real ERP API unknown (Q5/OQ-7, accepted risk A-02) | Med | company IT | Mock first (ADR-0005 D1); connector task is outside this backlog until a spec arrives |
| Field users and ERP screens have no UI until Sprint 5 | Med (visible delay for management) | PM | D-S3-1 asks the product owner to accept this order; a backend demo via the mock ERP and API can be shown after Sprint 4 |
| HSE cargo list and critical checklist items still provisional (APR-0004/APR-0006, OQ-3) | High (safety) | HSE / human | Keep rules in tables, label provisional in demos; T-067 uses the draft list from OQ-3 |
| SMTP unknown | Low | devops | In-app notifications only (D-S3-10) |
| Mandatory TOTP not scheduled (Q-S7-1 default) | Med (accepted risk A-01) | product owner | D-S3-5; if answered yes, add a task of about 400k–1000k to Sprint 4 |
| Tier-1 use limited by `max_tier1_tasks_per_day` and the subscription allowance | Low | PM | Only T-061 and T-089, only if D-S3-4 is approved |

## 8. Decisions needed from the product owner (all have defaults, see APR-0010)
| # | Decision | Default if not answered |
|---|---|---|
| D-S3-1 | Approve the split: Sprint 3 as committed, Sprint 4 overflow planned, Sprint 5 tentative; PWA client and new screens in Sprint 5 | Approve as proposed |
| D-S3-2 | Accept migration 018 delivered as 018a (token fix) and 018b (field tables) | Yes |
| D-S3-3 | Approve a schema addendum for `security_alerts` (migration 023, database-engineer) before Sprint 5 | Yes; else T-084 uses `notifications` rows |
| D-S3-4 | Allow Tier 1 (Opus) for the two security reviews T-061 and T-089 | No, tier2 |
| D-S3-5 | Q-S7-1 mandatory TOTP: schedule a task or keep accepted risk A-01 | Keep A-01, no task |
| D-S3-6 | Provide an anonymised copy of production data for the cutover rehearsal and name the sign-off persons (user list sign-off and cutover sign-off) | Synthetic dataset, labelled; go-live blocked until real-shaped data is used |
| D-S3-7 | Carry-over: T-010 to Sprint 4, T-015 and rewritten T-016/T-036 to Sprint 5 (Sprint 2 closes with them `carried`) | Yes |
| D-S3-8 | Descoping order under capacity pressure (section 7, first row) | As written |
| D-S3-9 | Go-live (cutover) only after Sprint 5 verification (S9), not after Sprint 3 | Yes |
| D-S3-10 | SMTP: e-mail notifications only if SMTP is confirmed | In-app only |

## 9. Carry-forward from Sprint 2
- **Unfinished Sprint 2 tasks** (status in SPRINT-BACKLOG-S2 at 2026-12-10): T-010, T-015, T-016, T-036 are `todo`; the other 17 are `done`. **No Sprint 3 task depends on them.** T-010 and T-015 are re-planned (T-010 Sprint 4, T-015 Sprint 5, after more endpoints exist); T-016 and T-036 are rewritten per APR-0008 and moved to Sprint 5 (the old scope no longer matches the intake flow). If any of them is finished before 2026-12-25 under the old scope, it is closed in Sprint 2 and removed here.
- **Sprint 2 follow-ups that this plan makes release conditions** (SECURITY-PLAN §11): SEC-02 append-only (T-046, T-060), SEC-04 availability redaction (T-064), SEC-05 throttles (T-086), SEC-06 jsonb allow-list (T-086), SEC-07 `APP_DEBUG` (T-086), SEC-10 actor on login (T-052, T-086). SEC-03 stays accepted (A-11); SEC-08 stays accepted (A-13) unless Q-S7-6 is answered yes (both variants of `PlanChangeTest` run in T-063).
- Sprint 2 QA follow-ups assigned: UTC/WIB display and 409 stale-submit in T-036; drag-drop (D-03) stays out; "Draft saved" notice and small touch targets are for the UX review (T-088).

## 10. Sprint Report (fill at close)
| Metric | Value |
|---|---|
| Tasks done / planned | — / 26 (Sprint 3) |
| Total cost (USD) | $0 (subscription mode) |
| Cost per completed task (tokens) | — |
| First-pass success rate | — |
| Tasks escalated to human | — |
| Measured velocity (tokens/week) vs plan 3,250k | — |

## 11. Progress Log
| Date | Update |
|---|---|
| 2026-12-10 | Draft created by project-manager from the APR-0008 and APR-0009 baseline; awaiting gate S8 approval (APR-0010). |
| 2026-12-11 | T-037 merged (PR #23, qa-engineer APPROVE WITH CHANGES applied). T-038 merged (PR #24): migration 018a + `dms:revoke-all-tokens`, security-engineer APPROVE WITH CHANGES (`docs/audits/T-038-SECURITY-REVIEW.md`); open: F3 token expiry → T-051, F6 `dms_app` DELETE on `personal_access_tokens`/`sessions` and INSERT on `audit_logs` → T-046 grants / T-060. Dependency security update merged (PR #25, laravel/framework 13.46.0, guzzle 8.7.0). |
| 2026-12-11 | T-039 done: migration 010 `locations` + `data_migration_log`, models, factories; qa-engineer APPROVE WITH CHANGES, F1–F6 applied (`docs/audits/T-039-QA-REVIEW.md`). SQLite 457 (438 + 19 PG-only skipped), PostgreSQL 17 457/457. Follow-ups recorded on T-041, T-042, T-055. |
| 2026-12-11 | T-040 done: migrations 011 (vehicle details, `vehicle_blocks`, attachments, crew columns, `crew_leaves`, `trip_readiness_warnings`, `shifts`, `app_settings`, open block per maintenance/downtime vehicle) and 012 (crew role report, ids only); qa-engineer APPROVE WITH CHANGES, F1 (SQLite FKs via raw ALTER), F2 (down() refuses on operational data — coordinator decision) and F6 applied (`docs/audits/T-040-QA-REVIEW.md`). SQLite 519 (488 + 31 PG-only skipped), PostgreSQL 17 519/519. Follow-ups on T-043, T-046, T-047, T-064, T-065. Open: `checklist_critical_default` value. |
| 2026-12-11 | T-045 done: migration 019 role tables with four-eyes CHECKs, cancel requester-only, applied batch needs both sign-offs, decision columns not mass-assignable; security-engineer APPROVE WITH CHANGES, F1–F3b and F9 applied (`docs/audits/T-045-SECURITY-REVIEW.md`). SQLite 513 (484 + 29 PG-only skipped), PostgreSQL 17 513/513. Follow-ups recorded on T-046, T-049, T-053, T-054. |
| 2026-12-11 | T-041 done: migration 013 free-text stops to `locations` (dedupe by normalised name+address, `LOC-M-*` codes, contact from latest stop, ids-only `data_migration_log`, idempotent, owns `request_locations.location_id`) and `dms:migration-013-rollback` (maintenance mode, `--reason`, audit with operator/host, conditional restore, deletes only logged unreferenced unedited locations, chunked); qa-engineer and security-engineer APPROVE WITH CHANGES, required findings applied (`docs/audits/T-041-QA-REVIEW.md`, `docs/audits/T-041-SECURITY-REVIEW.md`). SQLite 578 (540 + 38 PG-only skipped), PostgreSQL 17 578/578. Follow-ups on T-042, T-046, T-055, T-060, T-062; open: blank-stop placeholder name. |
| 2026-12-11 | T-049 done: RBAC catalogue (`PermissionCatalogue`, 53 permissions, six active roles SA 27 / MG 30 / SV 30 / DA 15 / DR 5 / HP 3), idempotent `RbacSeeder` (channels, seven retired codes with `retired_at` and no grants, grants of non-active roles emptied, stale Sprint 1-2 permissions removed), every Policy on permissions, roles count only when active and not retired, `privileged_roles` = super_admin, manager, downtime create/clear on their own permissions, request view without requester fallback, no department scoping (SP §5.1), demo users only outside production; security-engineer and qa-engineer APPROVE WITH CHANGES, required findings applied (`docs/audits/T-049-SECURITY-REVIEW.md`, `docs/audits/T-049-QA-REVIEW.md`). SQLite 590 (552 + 38 PG-only skipped + 2 incomplete placeholders), PostgreSQL 17 590/590. Demo emails changed (README). Follow-ups on T-050, T-053, T-054, T-056, T-063, T-065, T-067, T-090. |
| 2026-12-12 | T-042 done: migration 014 (intake and ERP columns, `requester_user_id`/`department_id` nullable, default status `draft`, partial unique `uq_dr_erp_key`, `request_attachments.purpose`, `request_warnings` with `uq_rw_open`, back-fill of `entered_by`/`submitted_by`, PG-only cross-column CHECKs incl. the `source` discriminator both ways) and 015 (data only: submitted → in_review, emergency → urgent with reason, legacy urgent without reason gets the `[migrasi]` placeholder, ids-only log written before each change, one `request.migrated` audit row per request plus a `migration.015.run` row, state-based idempotency, refuses outside local/testing unless in maintenance mode) and `dms:migration-015-rollback` (maintenance mode, `--reason` capped and without control characters, `OperatorIdentity`, advisory lock, conditional restore, skipped list in the run audit, per-request rows linked to the run); qa-engineer and security-engineer APPROVE WITH CHANGES, required and recommended findings applied (`docs/audits/T-042-QA-REVIEW.md`, `docs/audits/T-042-SECURITY-REVIEW.md`), DB §3.1/§3.2/§13/§13.2 updated. Minimal legacy changes: `DistributionRequestController::store()` sets `entered_by`/`submitted_by`, factory default `entered_by`. SQLite 669 (617 + 52 PG-only skipped), PostgreSQL 17 669/669. Follow-ups: **T-056** enforce in the API what SQLite does not (manual rows need `entered_by`, ERP key set, `erp_revision >= 0`, `urgent_reason` 10..500 and required when urgent), never fill trust columns from input (`source`, `entered_by`, `submitted_by`, `completed_by`, `erp_*` are in `$fillable`), SoD in `validate`/`decide`/`emergencyApprove` NULL-safe against `entered_by`, `completed_by`, `submitted_by` (DB §3.1, `SodValidateTest` cases); importer normalises `erp_doc_no` and filters `source='erp'`. **T-046** grants: `dms_app` no SELECT/UPDATE/DELETE on `data_migration_log`; `request_warnings` SELECT/INSERT/UPDATE only; 015 rollback runs on the owner connection. **T-043**: FK on `request_warnings.raised_by_run_id`. **T-062** runbook: `artisan down` before `migrate --force`, re-run 015 after the last old-code deploy (old `store()` writes `submitted`), read the rollback skipped list; `data_migration_log` keeps the original emergency text (out of exports/external backups, delete at one year). Follow-up: `Migration013Rollback` to use `OperatorIdentity`. Product owner to confirm before cutover: `[migrasi]` wording (OQ-S6-1) and closed emergency requests becoming urgent; reports must not count a `[migrasi]` reason as a justification; release notes: historic priority statistics shift. |
