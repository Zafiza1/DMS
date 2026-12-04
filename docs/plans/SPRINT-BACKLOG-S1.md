# Sprint Backlog: DMS — Sprint 1 (Foundation + Phase 1: Request/SPK Management)

| Field | Value |
|---|---|
| Stage | 8 — Implementation Planning |
| Author | project-manager |
| Sprint dates | TBD (2-week sprint proposed) |
| Sprint goal | Working foundation (scaffold, auth/RBAC, CI) + complete Distribution Request lifecycle: create → approve → track → revise/reject |
| Sprint budget | Subscription mode — token budgets per task below; $0 paid services |
| Status | Draft / Approved |
| Inputs | PRD-0001 v0.2, SRS-0001, DATABASE-SCHEMA v0.1, SECURITY-PLAN v0.1, API-SPEC v1.0.0-draft, UI-UX v0.1 |

## 1. Modules
| Module | Description | Source artifacts |
|---|---|---|
| M-FOUND | Repo scaffold, CI, auth/RBAC, audit, file storage | ARCHITECTURE, SECURITY-PLAN, ADR-0001 |
| M-REQ | Distribution Request intake, approval, tracking | PRD FR-001–006, UC-01/02, SCR-01/02, API §5.1 |

## 2. Tasks
| ID | Title | Module | Owner agent | Skill | Depends on | Files / area (lock scope) | Size | Model tier | Budget (tokens) | Verifiers | Status |
|---|---|---|---|---|---|---|---|---|---|---|---|
| T-001 | Scaffold repo: Laravel 13 + PG + Sanctum API; React 19 + Vite + Tailwind SPA; docker-compose dev | M-FOUND | backend-engineer | api-development | — | repo root, `backend/`, `frontend/` | M | tier2 | 400k | qa, auditor | todo |
| T-002 | CI pipeline: lint (pint/eslint/phpstan), tests, gitleaks, composer/npm audit | M-FOUND | devops-engineer | ci-cd-pipeline | T-001 | `.github/workflows/`, `ci/` | S | tier2 | 150k | auditor | todo |
| T-003 | DB migrations 001–002: users, departments, roles/permissions, request_types, distribution_requests + children (items, locations, attachments, approvals) | M-FOUND | database-engineer | database-migration | T-001 | `backend/database/migrations/` | M | tier2 | 400k | backend, security | todo |
| T-004 | Auth: Sanctum login/logout/me, token revocation on role change, password policy | M-FOUND | backend-engineer | api-development | T-003 | `backend/app/Domain/Identity/**` | M | tier2 | 400k | qa, security | todo |
| T-005 | RBAC policies + seeder (9 roles, permission catalog, dept scoping) | M-FOUND | backend-engineer | api-development | T-003, T-004 | `backend/app/Domain/Authorization/**` | M | tier2 | 400k | security, qa | todo |
| T-006 | Audit log: append-only audit_logs + observer/service hooks on writes | M-FOUND | backend-engineer | api-development | T-003 | `backend/app/Domain/Audit/**` | S | tier2 | 150k | security | todo |
| T-007 | File storage: private disk, upload endpoint w/ MIME+size whitelist, authorized serving | M-FOUND | backend-engineer | api-development | T-004 | `backend/app/Domain/Shared/**` | S | tier2 | 150k | security | todo |
| T-008 | API: POST/GET/PATCH requests, submit, approve/reject/revision, emergency-approve, cancel, history (API-SPEC §5.1) | M-REQ | backend-engineer | api-development, business-logic-design | T-003–T-006 | `backend/app/Domain/Requests/**` | L | tier2 | 1000k | qa, security | todo |
| T-009 | Request state machine + validation rules (mandatory fields per type, multi-stop, business ref) | M-REQ | backend-engineer | business-logic-design | T-008 | `backend/app/Domain/Requests/` | M | tier2 | 400k | qa | todo |
| T-010 | Notifications: in-app + email queue for submit/approve/reject events | M-REQ | backend-engineer | api-development | T-008 | `backend/app/Domain/Notifications/**` | S | tier2 | 150k | qa | todo |
| T-011 | Frontend shell: login, role-based nav, app layout (SCR-02 list shell) | M-FOUND | frontend-engineer | component-driven-development | T-001, API contract | `frontend/src/app/**` | M | tier2 | 400k | qa | todo |
| T-012 | Frontend: New Request form (SCR-01) multi-stop + attachments + draft autosave | M-REQ | frontend-engineer | component-driven-development | T-011, T-008 | `frontend/src/features/requests/**` | L | tier2 | 1000k | qa | todo |
| T-013 | Frontend: My Requests + request detail/timeline | M-REQ | frontend-engineer | component-driven-development | T-012 | `frontend/src/features/requests/**` | M | tier2 | 400k | qa | todo |
| T-014 | Frontend: Distribution Queue + approve/reject actions (approver view) | M-REQ | frontend-engineer | component-driven-development | T-013 | `frontend/src/features/queue/**` | M | tier2 | 400k | qa | todo |
| T-015 | Seed data + Postman/OpenAPI export of implemented endpoints | M-REQ | backend-engineer | api-development | T-008 | `backend/database/seeders/`, `docs/api/` | S | tier3 | 150k | qa | todo |
| T-017 | Migration 007 (APR-0004): requested_priority, emergency_reason, validated_by/at, cargo_class, location time windows | M-REQ | database-engineer | database-migration | T-003 | `backend/database/migrations/` | S | tier2 | 150k | backend, security | done |
| T-018 | API: Distribution validation `/requests/{id}/validate` + dept approval → `in_review`; emergency flag by requester w/ reason, manager-only approve; admin no self-approval | M-REQ | backend-engineer | business-logic-design | T-008, T-017 | `backend/app/Domain/Requests/**` | M | tier2 | 400k | qa, security | done |
| T-019 | Frontend: cargo class, time window, emergency reason on SCR-01; Validate action + operational priority on detail/queue | M-REQ | frontend-engineer | component-driven-development | T-018 | `frontend/src/pages/**` | M | tier2 | 400k | qa | done |
| T-016 | E2E test: requester submits DR → approver approves → requester sees status | M-REQ | qa-engineer | e2e-testing | T-012–T-014 | `frontend/e2e/`, `backend/tests/` | M | tier2 | 400k | auditor | todo |

Status values: `todo`, `queued`, `in_progress`, `in_review`, `done`, `needs_human`, `blocked`.

## 3. Acceptance Criteria (key tasks)
### T-008/T-009: Request lifecycle API
- Given valid payload When POST /requests Then 201 + `DR-000001` code, status `submitted`, audit row written
- Given dept-head token When POST /requests/{id}/approve for own dept Then status `validated`; other dept → 403
- Given planner token When request-revision Then status `revision`, requester notified
- Given emergency flag When emergency-approve by manager Then expedited trail recorded
- Evidence: PHPUnit feature tests per scenario + Postman collection

### T-012: Request form
- Given SCR-01 When user fills required fields and adds 2 stops + attachment Then submit succeeds; draft autosaves
- Evidence: Playwright spec + screenshots

## 4. Dependency Graph
```mermaid
flowchart LR
  T001 --> T002 & T003 & T011
  T003 --> T004 & T005 & T006 & T007 & T008
  T004 --> T005 & T007
  T005 --> T008
  T006 --> T008
  T007 --> T008
  T008 --> T009 & T010 & T012 & T015
  T011 --> T012 --> T013 --> T014
  T010 --> T016
  T009 --> T016
  T012 & T013 & T014 --> T016
```

## 5. Parallelization
- After T-003: T-004/T-005/T-006/T-007 parallel (disjoint module dirs)
- After T-008: T-009/T-010 backend-parallel with T-011→T-012 frontend chain
- T-016 last (needs all)

## 6. Risks & Blockers
| Item | Impact | Owner | Action |
|---|---|---|---|
| SMTP credentials for email notifications | Med | devops | Confirm internal SMTP; fallback in-app only for S1 |
| Figma access absent | Low | ui-ux | Markdown wireframes approved; convert later |
| ERP API spec unknown | Low (S1) | system-architect | Not blocking — integrations start S5-phase work |

## 7. Sprint Report (fill at close)
| Metric | Value |
|---|---|
| Tasks done / planned | 13/16 core done (2026-12-03) |
| Total cost (USD) | $0 (subscription mode) |
| First-pass success rate | — |
| Tasks escalated to human | — |

## 8. Progress Log
| Date | Update |
|---|---|
| 2026-12-03 | T-001 backend scaffold done (Laravel 13.11 + Sanctum); frontend scaffold done (React 19 + Vite + Tailwind 4 + React Query). **Dev DB = SQLite** (no local PostgreSQL/Docker on this machine); migrations kept portable, PG target unchanged for staging/prod. |
| 2026-12-03 | T-003 migrations done (identity, requests, audit/outbox, code_sequences; users.id → uuid). T-004 auth login/logout/me done. T-005 roles+permissions seeder done. T-006 audit log done. T-007 attachment storage via private disk done (dedicated upload endpoint + MIME whitelist still TODO). |
| 2026-12-03 | T-008/T-009 request lifecycle API + state machine done; 10 feature tests green (full suite 12/12). T-010 notifications NOT implemented (in-app/email deferred). T-011..T-014 frontend pages done (login, form, lists, detail+decide). T-015 partial (seeders done, OpenAPI export pending). T-016 E2E not done. T-002 CI pipeline not done. |
| 2026-12-04 | APR-0004 gap fixes vs. concept: T-017/T-018/T-019 done on branch `feat/dr-distribution-validation`. Backend 35/35 feature tests green; migration up/rollback/up verified on scratch SQLite; frontend lint/build clean; Playwright UI smoke 11/11 (create w/ cargo class + time window, field errors, dept approve → in_review, planner validation panel, edit & resubmit). Verification chain: QA, security, independent-auditor all PASS WITH CONDITIONS → conditions fixed (audit payload, transition allow-list, distinct emergency audit action, stale validation cleared, extra tests, edit route, field errors, API-SPEC drift). Also fixed pre-existing dead `/requests/:id/edit` route. |
