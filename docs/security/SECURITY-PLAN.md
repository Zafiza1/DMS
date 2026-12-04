# Security Plan: Distribution Management System (DMS)

| Field | Value |
|---|---|
| Stage | 7 — Security Planning |
| Version | 0.1 |
| Author | security-engineer |
| Target ASVS level | L2 (internal business system handling operational + PII-adjacent data) |
| Uses AI agents / LLMs? | no |
| Status | Approved |
| Approval | Pending — security area requires approval record at S7 gate |
| Inputs | ARCHITECTURE v0.1, API-SPEC 0.2-draft, DATABASE-SCHEMA v0.2, APR-0004 |

## 1. Assets & Data Classification
| Asset / data | Classification | Where stored | Owner |
|---|---|---|---|
| Customer/supplier names, addresses, contacts | Confidential | DB + request_locations | Distribution admin |
| Driver/crew personal data (phone, license) | Confidential | DB crew_members/users | HR/Distribution |
| Recipient signatures, POD photos | Restricted (PII) | private storage | Distribution admin |
| Surat Jalan documents | Internal (legal docs) | DB + storage | Warehouse |
| Business refs (SO/PO numbers) | Internal | DB | — |
| Credentials/tokens | Restricted | env/secrets | DevOps |
| Audit logs | Internal | DB (append-only) | Security |

## 2. Trust Boundaries
```mermaid
flowchart LR
  subgraph Internet/LAN
    U[Users: requesters, planners, drivers]
  end
  subgraph DMZ
    WEB[Nginx + React SPA static]
  end
  subgraph Private
    API[Laravel API] --> DB[(PostgreSQL)]
    API --> FS[(Private file storage)]
    WRK[Queue workers] --> DB
    WRK --> EXT[ERP / Asset_Tracker outbound]
  end
  U -->|HTTPS| WEB -->|HTTPS /api| API
  EXT -.->|inbound webhooks/service token| API
```

## 3. Threat Model (STRIDE)
| ID | Component | Threat | STRIDE | Likelihood | Impact | Mitigation | Requirement |
|---|---|---|---|---|---|---|---|
| T-01 | API auth | Token theft/replay | S | M | H | Short-lived tokens, HTTPS only, token revocation on role change | SR-01 |
| T-02 | RBAC | Privilege escalation (driver accessing others' trips, requester editing others' DRs) | E | M | H | Server-side policies + object-level scope checks on every query | SR-02 |
| T-03 | State machines | Illegal transitions (close without POD, dispatch without SJ) | T | M | H | Transition guards in domain layer; DB check constraints where possible | SR-03 |
| T-04 | Driver offline sync | Replay/forged stop events | T/R | M | M | `client_event_id` idempotency + `tripVersion` check + driver-scoped auth | SR-04 |
| T-05 | File uploads | Malicious file upload (signature/photo endpoints) | T | M | M | MIME+size whitelist, scan hook, store outside webroot, serve via authorized endpoint | SR-05 |
| T-06 | Integrations | ERP/AT spoofing or MITM | S/I | L | H | Mutual auth/service tokens, payload signature or IP allowlist, contract validation | SR-06 |
| T-07 | Audit | Log tampering to hide unauthorized changes | R | L | H | Append-only audit_logs (no UPDATE/DELETE grant), hash-chain optional later | SR-07 |
| T-08 | Outbox | Event loss or duplication to ERP | R | M | M | At-least-once + idempotency keys downstream; dead-letter + replay | SR-08 |
| T-09 | Data exposure | PII in logs/errors | I | M | M | Log redaction, generic error envelope, no stack traces in prod | SR-09 |
| T-10 | DoS | Queue/report abuse | D | L | M | Rate limiting on auth + write endpoints; pagination caps | SR-10 |
| T-11 | SQLi/XSS | Injection via request fields | T | L | H | Eloquent parameterization, React escaping, CSP headers | SR-11 |
| T-12 | Insider | Planner self-approving override | E | M | M | Separation of duties: requester≠approver for own dept override; manager-only dispatch approval; audit | SR-12 |

## 4. Authentication
- Method: Sanctum API tokens (SPA) — evaluate company SSO/LDAP OIDC at Stage 8 if available (decision pending; fallback = local accounts with strong password policy).
- Password policy: min 12 chars, breach-list check; MFA: TOTP optional phase 2 (recommend for admin/manager roles — decision at S8).
- Session/token lifetime: SPA token 12h sliding; driver token 24h (field use).
- Logout: token revocation; role/permission change revokes all user tokens.
- Recovery: admin reset flow with audit event; no self-service email reset until SMTP confirmed.

## 5. Authorization (RBAC)
| Resource / action | requester | approver | planner | warehouse | driver | manager | admin | auditor |
|---|---|---|---|---|---|---|---|---|
| Create/edit own DR | C | C | — | — | — | — | — | R |
| Approve own-dept DR (never own request) | — | A/R | — | — | — | — | C (override, never own request) | R |
| Validate DR & set operational priority | — | — | A/R | — | — | A/R | R (never own request) | R |
| Flag DR as emergency (reason required) | C | C | C | — | — | C | C | R |
| Emergency approve | — | — | — | — | — | A/R | — | R |
| Build/submit DP (draft only; view: + fleet_coord, warehouse) | — | — | A/R | — | — | A/R | R (view) | R |
| Approve/reject DP, decide plan change (never own plan/request — APR-0005 D-04) | — | — | — | — | — | A/R | — | R |
| Cargo compatibility rules (edit only; rows never added/deleted — D-05) | — | — | R | — | — | A/R | R | R |
| Confirm qty, issue SJ | — | — | C | A/R | — | — | R | R |
| Dispatch check / depart | — | — | C | C | R (depart) | A | R | R |
| Execute own trip stops | — | — | — | — | A/R (own only) | — | — | R |
| Reconcile / close | — | — | C | C | — | A | R | R |
| Fleet master data (no hard delete; retire/deactivate) | — | — | R | — | — | R | A/R (+ fleet_coord role A/R) | R |
| KPI dashboard | — | — | R | — | — | A/R | R | R |
| Users/roles/settings/audit | — | — | — | — | — | — | A/R | R |

Separation of duties (APR-0004): no user — admin included — may approve or validate a request they submitted.
Cargo safety governance (APR-0006, T-025): the constraint engine is deny-by-default (missing pair, unknown class or unknown cargo weight → error). Relaxing a gas/hazardous pair and HSE sign-off (`is_provisional=false`) require an HSE reference `HSE-YYYY-NNN`; a changed decision without one returns to provisional. Every rule change is audited with previous values.

PII minimisation (T-024): crew `phone`, `license_no` and the login link are returned only to fleet_coordinator/admin; planning roles and auditors see name, role, active state and `hasLogin`. A crew record may be linked only to an active user holding the driver role (prevents granting driver visibility to other roles in Phase 4).

Separation of duties on approval (T-027): re-checked on the locked plan row — the approving manager must not be the creator, the submitter or anyone who edited the plan (from the audit trail), and must approve the exact version reviewed (`expected_updated_at`).

Separation of duties (APR-0005 D-04, T-023): the manager approving a plan is neither its creator nor its submitter; a plan change is decided by a manager other than its requester. Admin holds no manager-only decision (`plan:approve`, `plan_change:approve`, `cargo_rules:manage`).

Object-level rules: `distribution_requests.requester_user_id = auth.id` for requester scope; `trips.driver_id = auth.id` for driver scope; department scoping for approvers (approve only own dept) — enforced in Policies, covered by feature tests.

## 6. Data Protection
- In transit: HTTPS everywhere (TLS 1.2+); HSTS.
- At rest: DB on encrypted volume if infra supports; signatures/photos on private disk, not web-accessible.
- PII minimization: driver app shows only task data (FR-044); recipient phone optional.
- Logging rules: never log passwords, tokens, full PII; redact in error reports.
- Backups: encrypted pg_dump, retention per company policy, restore tested quarterly.
- Key management: app key + DB creds in env/secrets manager; rotation procedure documented.

## 7. Security Requirements
| ID | Requirement | ASVS ref | Verified by |
|---|---|---|---|
| SR-01 | Token auth on all endpoints; no unauthenticated data access | V3.5 | Feature tests |
| SR-02 | Policy check on every read/write; object-level scoping | V4.1 | Authorization test matrix |
| SR-03 | Illegal state transitions rejected server-side | V11.1 | Domain tests |
| SR-04 | Idempotent + version-checked driver event sync | V11.1 | Offline sync tests |
| SR-05 | Upload whitelist + private storage + authorized serving | V12.1 | Upload tests |
| SR-06 | Service-token auth + payload validation on integration endpoints | V3.5/V4 | Integration tests |
| SR-07 | Append-only audit log; all writes audited | V16.3 | Audit tests |
| SR-08 | Outbox at-least-once + idempotent consumers | V11 | Chaos/retry tests |
| SR-09 | Error envelope w/o internals; log redaction | V16.2 | Log review |
| SR-10 | Rate limits on auth & write endpoints | V11.1 | Load test |
| SR-11 | Parameterized queries; output encoding; security headers (CSP, X-Frame-Options) | V1/V5 | ZAP scan |
| SR-12 | Separation of duties enforced (no self-approval of own-dept dispatch override) | V4 | Policy tests |

## 8. Automated Tooling
| Need | Tool | Stage in CI | Blocking? |
|---|---|---|---|
| SAST | SonarQube (or `phpstan`/larastan level max + eslint) | PR | Critical/High |
| SCA | Composer/npm audit + Trivy | PR | High |
| Secrets | Gitleaks | PR + push | Always |
| DAST | OWASP ZAP baseline | staging | High |
| Dependency review | GitHub dependabot | weekly | Medium |

## 9. Accepted Risks
| Risk | Reason | Owner | Expiry | Approval |
|---|---|---|---|---|
| MFA not in MVP | Cost/complexity vs internal network; compensate w/ strong passwords + audit | security-engineer | Phase 2 review | Pending human approval |
| Internal/custom ERP auth spec unknown | Adapter assumes token auth; revise when spec arrives | system-architect | ERP spec received | — |

## 10. Open Security Questions
- Company SSO/LDAP availability → auth method finalization (Stage 8).
- Surat Jalan PDF generation: server-side render (no external service) — confirm format template.
- Retention period for POD photos (PII) — needs company policy input.

## Change Log
| Version | Date | Change | By |
|---|---|---|---|
| 0.4 | 2026-12-04 | APR-0006: cargo rule governance (HSE reference for hazard pairs and sign-off), unknown weight blocks | security-engineer |
| 0.3 | 2026-12-04 | T-023: RBAC rows for plans, plan changes, cargo rules and fleet master data; SoD for plan approval and change decisions; admin excluded from manager-only decisions | security-engineer |
| 0.2 | 2026-12-04 | APR-0004: RBAC rows for Distribution validation and emergency flag; admin may not approve/validate own request | security-engineer |
| 0.1 | 2026-12-03 | Initial plan | security-engineer |
