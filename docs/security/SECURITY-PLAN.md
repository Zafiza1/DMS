# Security Plan: Distribution Management System (DMS)

| Field | Value |
|---|---|
| Stage | 7 — Security Planning (re-run for CR-0001) |
| Version | 0.6.1 (CR-0001 series; APR-0011; change log at the end) |
| Author | security-engineer |
| Target ASVS level | L2 (OWASP ASVS 4.0.3 numbering; internal business system with PII and safety-relevant data) |
| Uses AI agents / LLMs? | no |
| Status | Draft. Architect review fixes F1 to F15 applied; for the S7 gate of CR-0001 |
| Approval | Pending. Approval record required for the security area: accepted risks (§12), proposed new controls (§13, APR-0009), decisions and questions (§14) |
| Inputs | CR-0001 v0.3.1 (APR-0008, §3a, §3b), PRD v0.5, SYSTEM-FLOW v0.5, UI-UX v0.2, ADR-0005, ADR-0006 (being amended: separate PIN, assist conditions), ARCHITECTURE v0.2, API-SPEC v0.8 (being corrected to the matrix of §5.1), DATABASE-SCHEMA v0.4 (being revised with the shared decisions of §15.1), T-035 review, backend policies and `DmsSeeder` as of this branch |
| Schema note | The S7 review of DATABASE-SCHEMA v0.4 is complete. Its outcome is the set of shared decisions in §15.1, which the database-engineer (DATABASE-SCHEMA), the system-architect (API-SPEC, ADR-0006) and this plan apply identically. §15.2 is the checklist for the re-review of the revised schema. |

Scope of this version: everything CR-0001 adds or changes (ERP pull adapter, field PWA and devices, six-role model and role administration, migration cutover). Unchanged controls of the earlier plan (T-01..T-12, SR-01..SR-12) stay valid unless restated here. **The permission matrix in §5.1 is authoritative.** Where API-SPEC v0.8 differs, the API is corrected to the matrix (list in §5.1a). Controls that CR-0001 does not require are collected in §13 and need product-owner approval; they are tagged PC-nn where they appear.

## 1. Assets & Data Classification
| Asset / data | Classification | Where stored | Owner |
|---|---|---|---|
| Requests, plans, trips, business refs (SO/PO) | Internal / Confidential (commercial) | DB | Distribution Manager |
| Customer, supplier, location names, addresses, contacts | Confidential | DB (`locations`, request stops) | Supervisor |
| **ERP connection secret** (API key / bearer) | Restricted | DB `erp_connections.secret` (Laravel `encrypted`), key in env | Super Admin / devops |
| ERP documents (sanitized snapshot, hash) | Confidential (commercial) | DB on the request; not in sync log | Distribution Manager |
| Crew phone, ID number (KTP), SIM number/class | **Restricted (PII)** | DB `crew_members` (KTP and SIM number app-encrypted, §6) | Supervisor |
| Crew ID photo, SIM photo, profile photo (if kept) | **Restricted (PII)** | Private disk | Supervisor |
| Crew leave reason (cuti/sakit) | Restricted (health-adjacent) | DB | Supervisor |
| Requester / recipient contact (name, phone) on stops | Confidential (PII) | DB | Admin Distribusi |
| Evidence photos, recipient signatures | Restricted (PII, biometric-adjacent) | Private disk, re-encoded | Supervisor |
| Field device data: token, trip cache, outbox, blobs | Restricted | Phone IndexedDB (`dms-field`) | Driver / helper (custodian) |
| Web and field API tokens, local PIN hash | Restricted | DB (hashed) / device | Super Admin |
| Role assignments and role-change records | Restricted (integrity-critical) | DB `user_roles`, role-change table | Super Admin |
| Audit log, field event log, sync log | Internal, integrity-critical | DB (append-only, §8) | Security |
| Vehicle documents (STNK, KIR, insurance numbers and scans) | Confidential | DB / private disk | Supervisor |

## 2. Trust Boundaries
```mermaid
flowchart LR
  subgraph Internet_LAN[Users and devices]
    W[Web users: Super Admin, Manager, Supervisor, Admin]
    F[Field phones: driver, helper - PWA /app/]
  end
  subgraph DMZ
    NX[Nginx: TLS, CSP, rate limit, /app/ and /api]
  end
  subgraph Private
    API[Laravel API: abilities web / field / field-assist]
    WRK[Queue workers: erp, default]
    DB[(PostgreSQL)]
    FS[(Private file storage)]
  end
  subgraph External
    ERP[ERP: untrusted payloads]
    AT[Asset_Tracker]
  end
  W -->|HTTPS, ability web| NX
  F -->|HTTPS, ability field + X-Device-Id| NX
  NX --> API --> DB
  API --> FS
  WRK --> DB
  WRK -->|HTTPS pinned IP, allow-listed host, no redirects| ERP
  AT -.->|service token| API
```
Boundary rules: (1) a token never crosses its ability boundary (`web`, `field`, `field-assist`, service); (2) anything coming from the ERP or a phone is untrusted input and validated server-side; (3) the phone is an untrusted, possibly lost or shared, device; the server is authoritative; (4) outbound ERP calls leave only from the worker, never from a request thread, and only to allow-listed hosts.

## 3. Threat Model (STRIDE)
Previous threats T-01..T-12 remain (see §3.6 for the ones CR-0001 changes). New threats below; likelihood (L) and impact (I) are L/M/H. "Residual" shows what remains after the mitigation.

### 3.1 ERP pull adapter (ADR-0005)
| ID | Threat | STRIDE | L | I | Mitigation | Residual / Req |
|---|---|---|---|---|---|---|
| T-30 | SSRF through the configurable `base_url` (cloud metadata, loopback, internal services, DNS rebinding, redirect to internal host) | S/I | M | H | Allow-list `ERP_ALLOWED_HOSTS` set by devops (empty denies all); HTTPS; port allow-list; IP pinned after one resolve; loopback, link-local, metadata, IPv6 internal ranges always refused; no redirects; no `verify=false` anywhere | Low. SR-30 |
| T-31 | ERP secret disclosure (DB dump, logs, API response, audit row, exception text) | I | M | H | `encrypted` cast; write-only API (`hasSecret`); never in logs, audit, sync log, `toArray`; HTTP debug off; host change discards the secret; backups hold ciphertext only, key kept apart (§7) | Low. SR-31 |
| T-32 | Malicious or buggy ERP payload (oversize, gzip bomb, deep JSON, injection, HTML/JS in remarks, negative qty) reaches DB or UI | T/D/I | M | H | Stream-size and decompressed-size 5 MB cap, depth 16, per-field limits, explicit mapper (no mass assignment), control chars stripped, React escaping, closed-list `error_message` | Low. SR-32 |
| T-33 | Compromised or spoofed ERP injects plausible requests that are then rubber-stamped (`entered_by = system`, no human authorised content in DMS, FR-006e) | S/T | L | H | Provenance badge (ERP) and origin filter; validators see the sanitized ERP snapshot and diff; anomaly warning (weight or quantity above configurable threshold, new partner, location not in master; PC-07); ERP-created requests are always `normal` priority (ERP cannot set `urgent`; PC-08); validator is a different human from any completer (SOD-02); manager control view lists ERP requests validated in the last 7 days | Medium (validator diligence). SR-33 |
| T-34 | Cursor manipulation or poisoning hides real documents (future `changedAt`, out-of-order pages, clock skew) | T/R | L | M | `changedAt` ≤ now + 10 min, ascending-order check, run caps, cursor never moves backwards or past last contiguous success, fencing by run id | Low. SR-32 |
| T-35 | Revision race or downgrade: lower revision overwrites newer data, or ERP update clobbers human edits | T | M | M | Revision must increase; row lock; human-edited requests keep edits and raise `ERP_REVISION_AVAILABLE`; `validated` or later never changes | Low. SR-33 |
| T-36 | Mock driver active in production (fake data enters real workflow) | S/T | L | H | Boot refusal unless `ERP_ALLOW_MOCK_IN_PRODUCTION=true`; health field `erpDriver`; banner "ERP: data contoh (mock)" | Low. SR-34 |
| T-37 | Abuse of "Sync now" or quarantine retry (DoS on ERP or DMS, replaying poison documents) | D | L | M | Atomic lock + 409, 6/min per user, retry only `super_admin`/`manager`, audited, 5-failure quarantine | Low. SR-34 |
| T-38 | Repudiation: nobody can tell whether a request was created by ERP, by whom a connection was changed or who triggered a run | R | M | M | `source`, `entered_by = system`, run row has `trigger` and `triggered_by`; connection changes audited (never values) | Low. SR-40 |

### 3.2 Field PWA and devices (ADR-0006)
| ID | Threat | STRIDE | L | I | Mitigation | Residual / Req |
|---|---|---|---|---|---|---|
| T-40 | Lost or stolen unlocked phone exposes cached trips, contacts, session | I | H | M | Local PIN lock after 8 h idle (§4.4), 72 h cache retention, 24 h absolute token, device revoke by Supervisor/Super Admin, completed-trip purge, no photos of other trips | Medium: rooted device or physical extraction. Accepted (A-05) |
| T-41 | Shared phone: user B logs in over user A's queue or reads A's data | I/T | M | M | Different user refused while queue non-empty; per-user ids; wipe only through audited assist flow | Low. SR-41 |
| T-42 | XSS steals the bearer token from IndexedDB | S/I | L | H | Strict CSP (`script-src 'self'`, `object-src 'none'`, `base-uri 'none'`), no third-party scripts, React escaping, `field` ability only, 24 h life, device binding (`X-Device-Id`), `Cache-Control: no-store` | Medium: XSS is the residual threat. Accepted (A-04) |
| T-43 | Token copied to another browser | S | L | M | Device binding mismatch gives 401 `SESSION_EXPIRED` and an audit event `auth.device_mismatch`; alert AL-04 on repeats | **Medium.** `device_id` is not a secret: the app generates it, sends it in a header and stores it in the same IndexedDB as the token, so anything that reads the token (XSS, extraction) reads the id too. Binding detects casual copying (token pasted elsewhere), not a capable attacker. Accepted (A-04). SR-42 |
| T-44 | Forged, edited or replayed events (queue edited in devtools, quantities invented, same UUID with other payload, another user's UUID) | T/R | M | M | Server authoritative; per-user unique `(user_id, client_event_id)`; `payload_hash` (`EVENT_ID_REUSED`); ids of others answer "not found"; gate rules re-evaluated; evidence photos and Supervisor review of quantities | Medium: a driver can still lie about quantities on a valid trip; detective control is Supervisor review and photos. Accepted (A-06) |
| T-45 | Clock manipulation to backdate events or keep working on an expired token | T/R | M | M | `received_at` is server time; `client_at` shown as reported; `clock_skew_ms` > 5 min flagged; `late_after_token_expiry` flagged; server never orders by `client_at` | Low. SR-43 |
| T-46 | Driver discards a rejected event to hide a failure (failed checklist item, refused gate) | R | M | M | Discard needs reason code and confirmation; sent to server as discard notice; visible to Supervisor on trip board; audited; `trip.start` not discardable while the trip is valid; accepted events cannot be discarded | Low. SR-44 |
| T-47 | Assist flow abused: Supervisor uploads events as the driver, or wipes a queue to destroy evidence | S/R/T | L | H | §4.6 (events keep the driver as actor and carry the assist marker, need driver confirmation (PC-10), assist token 15 min and device-scoped, assist uploader not the plan builder, wipe only after server ack, audited) | Low. SR-45 |
| T-48 | `on_behalf_of` used to check in a colleague who is absent | S/R | M | M | Only for crew without login on the same trip, flagged and shown on trip board, never for start/finish | Low. SR-46 |
| T-49 | Malicious upload (polyglot, decompression bomb, EXIF with GPS, huge dimensions) | T/D/I | M | M | Magic-byte plus decode check, re-encode (strips EXIF and payloads), 25 MP header check before decode, 5 MB, 6 photos per stop, signature ≤ 200 KB, random names, private disk, `nosniff`, fixed content type, authorised serving | Low. SR-47 |
| T-50 | Service worker or cache leaks authenticated data to the next user | I | L | H | `/api/*` and any request with `Authorization` is `NetworkOnly`; `no-store` header; logout deletes IndexedDB and `caches`; test inspects Cache Storage | Low. SR-48 |
| T-51 | Enumeration of trips, stops or uploads by id | I | M | M | Non-assigned access is 404 never 403; ids are UUIDv7/random; per-user scoping on uploads | Low. SR-02 |
| T-52 | Account enumeration and brute force on login | S/I | M | M | Password check first with dummy hash, same message, throttle per username and IP, progressive backoff, 15 min lock after 10 failures (PC-01; keyed on username and IP, never blocks a trip in progress, §4.1) | Low. SR-49 |
| T-53 | Fake push or banner content (notification spoofing) | S | L | L | MVP polls the authenticated API only; no push payloads | Low |
| T-54 | PWA stays on an old, vulnerable build | T | M | M | Prompted update applied when outbox idle; minimum client version header, server answers 426 `CLIENT_TOO_OLD` for security-critical releases (new requirement SR-50, PC-09) | Low |

### 3.3 Role administration (§3b)
| ID | Threat | STRIDE | L | I | Mitigation | Residual / Req |
|---|---|---|---|---|---|---|
| T-60 | Self-escalation: user adds a role to their own account, or confirms a change that targets them | E | M | H | `SOD_OWN_ROLE` on request and on confirm (confirmer = target is refused); check by acting user id, never by role | Low. SR-60 |
| T-61 | One Super Admin grants themselves or an accomplice `manager`/`super_admin` | E | M | H | Four-eyes: a different Super Admin or a Manager confirms (APR-0011; `CONFIRMATION_SAME_USER`), request expires after 24 h, stale check, notification to Manager and all Super Admins | Low. SR-61 |
| T-62 | Bypass of four-eyes through credentials: reset password or change e-mail of a Manager or Super Admin, then log in as them | E/S | M | H | Same four-eyes (confirmer: another Super Admin or a Manager, APR-0011) for credential change, e-mail change and deactivation of such targets (S5 H2); tokens revoked and `mustChangePassword` on confirm | Low. SR-62 |
| T-63 | Sock-puppet accounts: one Super Admin creates extra `supervisor` and `dist_admin` accounts to run both sides of SoD (SoD is per user) | E/R | L | H | Every user creation and every role grant of any web role notifies the Manager (not only privileged roles); weekly access report to Manager (PC-06) (new users, role changes, users with two or more roles); `dist_admin` + `supervisor` on one user raises an access-review warning | Medium: collusion by two people remains possible. Accepted (A-07) |
| T-64 | Privileged-role lockout or single point of failure (last Super Admin or Manager removed or deactivated) | D | L | H | `LAST_PRIVILEGED_ROLE` (min 2 each, go-live condition OQ-11); deactivation of the second-to-last is refused | Low. SR-63 |
| T-65 | Stale permissions: role removed but session or token keeps the old rights | E | M | M | Roles are read from the DB on every request (not copied into the token); role change, deactivation and cutover revoke tokens; web tokens carry only ability `web` | Low. SR-64 |
| T-66 | Retired roles (`admin`, `planner`, ...) regain rights through a reused role row or seeder run | E | L | H | `admin` row kept with zero permissions and never reused; seeder `sync` of retired roles to empty; test asserts no retired role holds a permission; `dist_admin` holds no `admin:*` | Low. SR-65 |
| T-67 | Merged Supervisor role widens rights (plan building plus fleet data plus own expiry edits plus downtime clearing) so one person bypasses FR-025 or cargo safety | E/T | M | H | Detective controls: expiry-edit audit and Manager notification within 7 days of use (§8), downtime clear needs note and notifies Manager, loading check by a different Supervisor, weekly report | Medium. Accepted (A-03, from APR-0008) |
| T-68 | Super Admin acts operationally (validates, plans, clears downtime) | E | L | M | No such permission in catalogue (test) | Low. SR-65 |

### 3.4 Migration cutover (§3a, §3b)
| ID | Threat | STRIDE | L | I | Mitigation | Residual / Req |
|---|---|---|---|---|---|---|
| T-70 | Users keep old rights after cutover (open tokens, `planner`/`fleet_coordinator` mapped wrongly, `admin` mapped to `dist_admin` by mistake) | E | M | H | Maintenance mode during migration; revoke all tokens and sessions in the same transaction; explicit signed user list (Manager + Super Admin); post-migration verification query set (§11, ST-70) | Low. SR-66 |
| T-71 | Users left with no role stay active, or demo accounts survive into production | E | M | H | Users without a role deactivated by the migration; seeder demo block guarded by `production`; test; credential sweep of `*@dms.local` | Low. SR-66 |
| T-72 | Rollback leaves rights behind (a `dist_admin` granted after cutover remains a super user after rollback) | E | L | H | Rollback deletes every grant of `super_admin`, `dist_admin`, `supervisor`, `helper` made since cutover, restores only the pre-cutover snapshot, revokes tokens again; tested | Low. SR-67 |
| T-73 | Data loss or tampering in migration (emergency to urgent, `submitted` to `in_review`, historic approvals) | T/R | L | M | Pre-migration backup (restore tested), audit note per migrated row, historic approvals read-only, idempotent location migration, dry run on a copy | Low |
| T-74 | Migration of two and three role users creates a user with unintended combination (planner + fleet + manager) | E | M | M | Migration report lists every user with two or more resulting roles for sign-off | Low |
| T-75 | Service gap: new permissions deployed but old policies still active (mixed state) | E | L | H | Code and data deploy together; policies and seeder replaced in one release; CI test fails if any policy references a retired role constant | Low. SR-65 |

### 3.5 Crew PII and evidence
| ID | Threat | STRIDE | L | I | Mitigation | Residual / Req |
|---|---|---|---|---|---|---|
| T-80 | Crew phone, KTP, SIM number or photos seen by roles that do not need them (UQ-3) | I | M | H | Least privilege (§6.2): only Supervisor and Super Admin; KTP/SIM number masked by default and unmasking audited (PC-03) | Low. SR-70 |
| T-81 | Bulk export or scraping of crew PII by a legitimate account | I | L | H | No bulk export of PII fields in MVP; list endpoint returns masked values; unmask is per record, rate limited (30/h) and alerts above 20 (PC-03, PC-06) | Low. SR-71 |
| T-82 | Evidence photos reveal location (EXIF), faces or personal data and live too long | I | M | M | EXIF removed by re-encode, retention rule (§6.4), access only via authorised route | Medium: retention not yet decided (Q-S7-3) |

### 3.6 Earlier threats changed by CR-0001
| ID | Change |
|---|---|
| T-01 token theft | Web tokens now carry ability `web`, absolute lifetime 10 h and idle limit (§4.2); field tokens 24 h with device binding |
| T-02 privilege escalation | Matrix in §5 replaces the old one; field users get object-scope "assigned trip" |
| T-04 offline replay | Now per user `(user_id, client_event_id)` with `payload_hash` (T-44) |
| T-06 integrations | ERP is pull (T-30..T-38); the inbound `/integrations/erp/business-references` and `/integrations/events` service-token endpoints stay and keep SR-06 |
| T-07 audit tampering | Raised priority: SoD rules read the audit trail, SEC-02 (append-only triggers) becomes a release condition, SR-07 |
| T-12 insider | Replaced by §5.3 (SoD per user and record) |

## 4. Authentication
### 4.1 Method and accounts
- Sanctum personal access tokens (bearer), no change of mechanism. Company SSO/LDAP remains open (§14, Q-S7-5); local accounts meet ASVS L2 with the rules below.
- Password: minimum 8 characters (APR-0019, 2026-12-21; was 12), no composition rules, no expiry on a schedule; refused when on a **local** denylist file (top passwords, shipped in the repo; no call to an external breach API, zero-cost and no data leaves the network) or containing the username/e-mail. Hash Argon2id (`PASSWORD_ARGON2ID`) or bcrypt cost ≥ 12 (Laravel default is acceptable). Super Admin reset of a password forces `mustChangePassword`. (These password rules are PC-01.)
- **Web login** (`POST /auth/login`) refuses field-only users (`FIELD_ONLY_ACCOUNT`) after a correct password. **Field login** (`POST /auth/field-login`) accepts only active users with `driver` or `helper` and a linked active crew record.
- Login hardening for both: password verified first (dummy hash for unknown users), identical message and comparable time, throttle per username and per IP together, progressive delay 1, 2, 4, 8 s after 3 failures, existing per-IP limit (10/min). **Lockout (PC-01, proposed):** 15 min lock after 10 failures, keyed on username **and** IP, never on username alone, so an attacker elsewhere cannot lock a driver out of their own phone. Failures and locks are audited (`auth.login_failed`, `auth.locked`), successes too (`auth.login`, with user id: fixes SEC-10 "no actor").
- **A lockout never blocks a trip in progress.** It applies only to new password logins (`POST /auth/login`, `POST /auth/field-login`). It does not revoke or suspend a valid token, so `/field/*` calls, event upload and photo upload keep working; recording offline and the local PIN unlock do not involve the server at all. A token that expires during a lock is not needed to record: the queue is sent when the lock ends (at most 15 min) or at once through the assist flow (§4.6), which authenticates the Supervisor, not the locked account. If PC-01 is not approved there is no lockout and the question does not arise. Test ST-85.
- MFA: TOTP (free, RFC 6238) is **recommended mandatory for `super_admin` and `manager`** before production go-live (ASVS V4.3.1 / V2.8). This was an accepted risk in plan v0.1; with role administration now in the system the recommendation is stronger (open question Q-S7-1). Until decided it stays an accepted risk (A-01).

### 4.2 Web token
- Abilities `['web']`, never `['*']`. Middleware `abilities:web` on all office and `/integrations/*` routes rejects `field`, `field-assist` and `*` tokens.
- Lifetime: absolute **10 hours** (PC-02), set **per token** as `expires_at` at creation. The Sanctum global `expiration` is **not** used as a backstop: it applies to every token type, and any value below 1440 min would end the 24 h field token early (12 h would cut a field token at half its life). `config('sanctum.expiration')` stays `null`, asserted by a test. Tokens are created only through one factory that always sets `expires_at`; a token with `expires_at = null` is treated as invalid (fail closed).
- Idle timeout **60 min** (30 min for users holding `super_admin` or `manager`, PC-02), enforced in `Sanctum::$accessTokenAuthenticationCallback` registered in a service provider. Sanctum runs this callback after it has validated the token and **before** it writes `last_used_at`, so the callback still sees the time of the previous request. A middleware placed after authentication would always see a `last_used_at` that this very request just refreshed, and would never fire. The callback: (1) returns false when `expires_at` is null or past; (2) for tokens with ability `web` only, returns false when `now - coalesce(last_used_at, created_at)` exceeds the idle limit of the user's current roles (read from the DB); (3) never writes to the token; (4) leaves `field` (24 h) and `field-assist` (15 min) tokens to their absolute expiry. Test `AccessTokenIdleTest` in ST-64: 61 min idle gives 401, 59 min passes and moves `last_used_at`, 31 min idle gives 401 for a Manager, a field token idle for 20 h still works, a token without `expires_at` gives 401, and a second request after a 401 stays 401 (the failed call must not refresh `last_used_at`). The earlier "12 h sliding" is replaced because Sanctum has no sliding refresh and sliding invites unbounded sessions.
- Revocation: logout, deactivation, password change, any role change of that user, role-change confirmation, device-revoke and cutover revoke all tokens of the user. One concurrent web token per user and client label is not required.
- No tokens in URLs or query strings; no `localStorage` token for the office SPA is a gap to check in S8 (SR-64, ASVS V3.5).

### 4.3 Field token (ADR-0006 D4, confirmed)
- Ability `['field']`, absolute 24 h (per-token `expires_at`, see §4.2: no global expiration), one per user and device name (a new login revokes the old one of that device), bound to `device_id` (UUIDv4 generated by the app, stored in the token row) and checked against `X-Device-Id` on every `/field/*` call (mismatch: 401 `SESSION_EXPIRED` plus audit `auth.device_mismatch`).
- Field routes accept only ability `field`; `*` tokens are refused. A `field-assist` token reaches only the two routes `POST /field/assist/upload-queue` and `POST /field/assist/wipe-confirmation`. The assist flow has **three routes** in all: the issue route `POST /auth/field-assist` (takes the Supervisor's credentials with a fresh password check, throttled, needs no token) and those two. A field token reaches only `/auth/logout`, `/auth/me`, `/field/*`.
- The token is needed only to send; recording offline continues after expiry; events whose `client_at` is later than the token's expiry are accepted and flagged `late_after_token_expiry`.
- Field-user account actions (create, password reset, deactivate, link crew) are `super_admin`; deactivation revokes the token and the next call is 401 (queue kept, shown read-only).

### 4.4 Local PIN (open S5 question: idle 8 h, retention 72 h)
- A **separate 6-digit PIN**, chosen at first field login and **independent of the account password**. Reusing the password as the PIN is refused as a design: the phone would then hold a verifier derived from the account password, giving anyone who extracts IndexedDB an offline cracking target for a credential that also opens the web login. The PIN is never derived from the password, never sent to the server and never checked against it. The app refuses repeated or sequential PINs (000000, 123456) and a PIN equal to the password just typed. Stored only as PBKDF2-HMAC-SHA256 with random salt and **at least 310,000 iterations** in IndexedDB. A forgotten PIN is reset by an online password login followed by a new PIN (the old verifier is deleted). ADR-0006 is being amended to say this.
- Lock after **8 h without use**: accepted for MVP (covers a shift; lower values make drivers write the PIN down or disable it). Added: an explicit "Kunci sekarang" button, and the app also locks on every cold start after more than 15 min in the background. (Decision D-S7-5.)
- 5 wrong tries lock the app until an online password login (queue kept). This is a local lock and is unrelated to the server lockout of §4.1. The PIN guards a lost, unlocked, non-rooted phone. It does not stop someone who extracts IndexedDB (6 digits can be brute forced offline, which is exactly why it must not be related to the password); that is stated as accepted risk A-05, not hidden.
- **72 h cache retention: accepted**, with two tightenings: (1) the trip cache of a trip is deleted 24 h after its `trip.finish` is acknowledged; (2) at app start, entries older than 72 h since the last successful sync are deleted, but trips that still hold unsent events are kept until sent or wiped through §4.6. The 72 h warning for old unsent items stays. Unsent items are never auto-deleted. (Decision D-S7-6.)

### 4.5 Four-eyes (role and credential changes)
- Requests: `POST /admin/users/{id}/roles`; for targets that hold, or would receive, `super_admin` or `manager` (**any** role added or removed, APR-0012), and for any password, e-mail, 2FA reset, deactivation or **reactivation** of a target who holds one of them (`POST/PATCH /admin/users`), the change is `202 pending_confirmation`. The pending new e-mail and password hash are kept in `pending_credentials`, never in the request payload, and deleted when the request is decided or expires (APR-0012).
- Confirmation **(APR-0011)**: a different active `super_admin` **or an active `manager`** (permission `admin:role-confirm`; `CONFIRMATION_SAME_USER` for the requester), who is **not the target** (`SOD_OWN_ROLE`), within 24 h (`ROLE_CHANGE_STALE`); the server re-validates the change on confirm (state may have changed) under a row lock; the requester may cancel.
- Effects on confirm: apply, revoke target's tokens, `must_change_password` set when someone else chose the password (enforced by login response and a middleware, APR-0012), audit, notify Manager and all Super Admins. Minimum two active Super Admins and two Managers (`LAST_PRIVILEGED_ROLE`).
- **Setup mode before go-live (SOD-08).** Two Super Admins and two Managers cannot exist on the first day. Until go-live the `LAST_PRIVILEGED_ROLE` check is a **warning only** (returned in the response, shown in the UI, audited as `role.setup_warning`). Setup mode is closed by a **one-time command** `dms:close-setup-mode`, run by devops with Manager and Super Admin sign-off. The command refuses unless at least two active Super Admins and two Managers exist, writes the audit event `system.setup_closed` (who, when, counts) and inserts the single row of the insert-only table `setup_mode_closures` (in the same transaction as the audit event; not an audit row, so audit retention cannot reopen it; an unreadable flag counts as closed) that only the command can set and that no API route can clear; from then on the check is a hard 409. Reopening needs a migration run as the owner role and is itself audited.
- `SOD_OWN_ROLE` also covers: changing own credentials through the admin route (own password change uses the self-service route that requires the current password), deactivating oneself.
- Other role changes (targets who hold neither privileged role and receive neither: `supervisor`, `dist_admin`, `driver`, `helper`) apply immediately, are audited, and notify Manager and Super Admins (new: also on **user creation**, T-63).

### 4.6 Supervisor-assisted shared-phone flow (open S5 question: events stored under the original user)
**Verdict: acceptable for audit, with conditions** (Decision D-S7-4). Storing the events under the original user is the correct choice because the action (arrival, quantity, photo) was the driver's; attributing it to the Supervisor would be false. The risk is that the Supervisor, who holds the stored records, could alter or invent events in the driver's name. Conditions that make it acceptable:
1. **Dual attribution, always visible.** The row keeps `user_id` = original user and adds `assist_session_id` (FK to `field_assist_sessions`, which names the Supervisor; the API shows it as `uploadedByAssist`), `received_at` = upload time. Trip board, audit log and exports show "dicatat oleh <driver>, diunggah via bantuan <Supervisor>". `late_after_token_expiry` is set **at insert**, and `needs_review` is set on the `field_event_reviews` row created in the same transaction; event rows are immutable (§8.2), so the later outcome (reviewed, confirmed or disputed by the driver) is written to the separate mutable table `field_event_reviews`, never to the event row.
2. **Verbatim upload, no editing.** The assist screen is read-only for the content; the client uploads the stored records unchanged. Each record carries the client-computed `payload_hash` and `seq`; the server rejects a record whose hash does not match the payload and a hole or reorder in `seq` per user and device. (A malicious Supervisor with devtools can still forge a record and its hash; this is detective, not preventive, hence 3 and 4.)
3. **Driver confirmation (PC-10, proposed).** At the driver's next login the app shows "Data Anda diunggah oleh <Supervisor> (n kejadian)" with a confirm or dispute action, stored as a `field_event_reviews` row per event; a dispute raises alert AL-12 to the Manager. Unconfirmed after 7 days stays flagged in the trip board. This is the non-repudiation control. If PC-10 is not approved, assist uploads stay flagged `needs_review` and the Supervisor or Manager review closes them in `field_event_reviews`; A-08 then grows (no driver counter-check).
4. **SoD for the assistant.** The assist uploader must not be creator, editor or submitter of the plan of any trip in the uploaded queue (`SOD_ASSIST_OWN_PLAN`, same rule as the loading check). Otherwise another Supervisor or the Manager assists.
5. **Scope limits.** The assist token (ability `field-assist`, 15 min, bound to one `device_id` and one target queue) is issued only after a **fresh** password check of the Supervisor; reaches only `upload-queue` and `wipe-confirmation`; at most 3 sessions per device per day; records with `client_at` later than the token's issue time are refused; the gate rules still apply (the assist bypasses only token expiry, never plan version, readiness or loading-check rules).
6. **Wipe.** Only after the server acknowledged every record or a discard notice with reason; refused when offline; audited `field.queue_wiped_by_assist` (device, previous user, count, types, Supervisor); Manager notified when the wiped queue contained any rejected, discarded or `trip.start`/`trip.finish` item.
7. **Review.** Assist sessions appear in the weekly report; a Supervisor with more than 5 assist sessions in a week raises alert AL-12 (shared phone as a practice is a process problem).
Residual risk: a Supervisor acting alone can forge records for a driver before the driver notices; conditions 3 and 4 (3 only if PC-10 is approved) make that visible and attributable. Accepted (A-08).

## 5. Authorization (RBAC)
Enforcement rule (SR-02): permission **and** object-level scope are checked server-side in a Policy for every read and write; the UI hides what the user cannot do but is never the control. Roles are loaded from the DB per request. A user can hold several roles; every SoD rule in §5.3 is evaluated per user and per record, never per role. Unknown or retired roles contribute no permissions. Super Admin has read access to everything but **no operational permission**.

### 5.1 Permission catalogue and RBAC matrix
The matrix is **authoritative (F5)**: when API-SPEC v0.8 says something else, the API is corrected (list in §5.1a). Legend: **Y** allowed; **—** denied (403); **own** only own records / assigned trip (others 404); **SoD** allowed unless a rule in §5.3 applies; **v** read only; **‡** API-derived: the permission is in API-SPEC but has no basis in CR-0001, kept because an endpoint or screen needs it, and open to product-owner veto. `SA` super_admin, `MG` manager, `SV` supervisor, `DA` dist_admin, `DR` driver, `HP` helper. Endpoint names are from API-SPEC v0.8; "Policy" shows the class that enforces it (existing in the code base, or **new** to be created in S8; today the existing policies test `hasRole(...)` with the old roles and all are rewritten).

| Permission code | Meaning | SA | MG | SV | DA | DR | HP | Endpoints | Policy / object rule |
|---|---|---|---|---|---|---|---|---|---|
| `request:view` | List, read, history, schedule board, filters | Y | Y | Y | Y | — | — | `GET /requests`, `/requests/{id}`, `/schedule-board`, `/plans` (read) | `DistributionRequestPolicy::view`; no department scoping any more |
| `request:enter` | Create, edit draft or revision, submit, complete ERP draft, cancel own draft, add location from request form | — | — | — | Y | — | — | `POST /requests`, `PATCH /requests/{id}`, `/submit`, `POST /requests/{id}/locations`, `/cancel` (own draft) | `DistributionRequestPolicy::{create,update,submit}`; editable only in `draft`/`revision`; records `entered_by`, `completed_by`, `submitted_by` |
| `request:needs-approval` | Own submissions wait for validation; without it a submitted request is validated at once (never applies to Super Admin) | — | Y | Y | Y | — | — | `POST /requests/{id}/submit` | `User::needsRequestApproval`, `RequestService::approveOnSubmit`; a restriction, not a grant: clearing it waives SOD-01/02 for that user's own requests, on submit and when deciding one already in review (owner decision 2026-12-23), recorded in `request_approvals` and the audit log |
| `request:validate` | Validate, return for revision, reject, set operational priority | — | SoD | SoD | — | — | — | `POST /requests/{id}/validate` | `DistributionRequestPolicy::validate` (rewrite); SOD-01, SOD-02 |
| `request:cancel` | Cancel a request in any non-terminal state | — | Y | Y | own draft only (`request:enter`) | — | — | `POST /requests/{id}/cancel` | `DistributionRequestPolicy::cancel` |
| `request:warnings` | View ERP and readiness warnings, including the cross-request feed | v | Y | Y | Y | — | — | `GET /requests/{id}/warnings`, `GET /requests/warnings` | `RequestWarningPolicy::view` (**new**); read for all four web roles |
| `request:warnings-dismiss` | Acknowledge (dismiss) a warning | — | Y | Y | Y | — | — | `POST /requests/{id}/warnings/{code}/dismiss` | `RequestWarningPolicy::dismiss`; audited; never SA |
| `request:control-view` | Manual-intake control view (FR-003a) | Y | Y | — | — | — | — | `GET /requests/control-view` | `DistributionRequestPolicy::controlView` (**new**) |
| `plan:view` | Read plans, versions, changes, pool | Y | Y | Y | v (plans, schedule) | — | — | `GET /plans`, `/plans/{id}`, `/versions`, `/changes`, `/plans/pool` (pool: SV, MG only) | `DistributionPlanPolicy::view` |
| `plan:build` | Create, edit draft, allocate, validate, submit, cancel draft plan; raise plan change | — | Y | Y | — | — | — | `POST /plans`, `PATCH`, `/allocations`, `/validate`, `/submit`, `POST /plans/{id}/changes`, `/cancel` (draft/pending) | `DistributionPlanPolicy::{create,update,submit}`; every write recorded for the editor trail (feeds SOD-03) |
| `plan:approve` | Approve or reject plan; cancel an `active` plan | — | SoD | — | — | — | — | `POST /plans/{id}/approve`, `/reject`, `/cancel` (active) | `DistributionPlanPolicy::approve` (exists, re-keyed to MG only); SOD-03 |
| `plan_change:approve` | Decide plan change | — | SoD | — | — | — | — | `POST /plan-changes/{id}/approve`, `/reject` | `PlanChangeRequestPolicy::decide`; SOD-04 |
| `plan:loading-check` | Record the loading check | — | — | SoD | — | — | — | `PUT /plans/{id}/loading-check` | `DistributionPlanPolicy::loadingCheck` (**new**); SOD-05 |
| `plan_change:cancel` | Withdraw own plan change request | — | own | own | — | — | — | `POST /plan-changes/{id}/cancel` | `PlanChangeRequestPolicy::cancel`; requester only; cancelling a plan also cancels its pending changes |
| `trip_costs:manage` | Edit crew allowance per region and fuel prices | Y | Y | — | — | — | — | `PUT /plans/cost-rates` | `DistributionPlanPolicy::manageCosts` |
| `cargo_rules:view` | Read cargo rules | Y | Y | Y | Y | — | — | `GET /cargo-rules` ‡ (API listed other roles; all four web roles read) | `CargoCompatibilityRulePolicy::view` |
| `cargo_rules:manage` | Edit rules (never add or delete; HSE reference gate) | — | Y | — | — | — | — | `PATCH /cargo-rules/{id}` | `CargoCompatibilityRulePolicy::update`; HSE-01 (a gate, §5.3, not a SoD rule) |
| `fleet:view` | Vehicles, availability, documents status, crew list (masked PII) | Y | v | Y | v | — | — | `GET /vehicles`, `/vehicles/{id}`, `/availability`, `/crew`, `/crew/{id}`, `GET /readiness/trips/{id}` | `FleetPolicy::view`; SEC-04 redaction applies |
| `fleet:manage` | Create/edit vehicles, crew, documents, leave; status `maintenance`, `retired`, `available` (never `downtime`) | Y | — | Y | — | — | — | `POST/PATCH /vehicles`, `/documents`, `/status` (not `downtime`), `POST/PATCH /crew`, `/leaves` | `FleetPolicy::manage`; expiry edits audited (§8) |
| `fleet:clear-downtime` | Clear a `downtime` block (note ≥ 10 chars) | — | — | Y | — | — | — | `POST /vehicles/{id}/downtime/clear` | `FleetPolicy::clearDowntime` (**new**); SOD-09 |
| `fleet:downtime-create` | Create a `downtime` block by hand | — | — | Y | — | — | — | `POST /vehicles/{id}/status` with `status = downtime` | `FleetPolicy::createDowntime` (**new**); SA gets 403; audited `vehicle.downtime_created`; SOD-09 |
| `fleet:pii-view` | See crew phone, KTP and SIM number, ID/SIM photos (masked by default; reveal audited) | Y | — | Y | — | — | — | `GET /crew/{id}` with `reveal=` field; photo route | `FleetPolicy::viewPii` (**new**); §6.2 |
| `location:view` | Read locations | Y | Y | Y | Y | — | — | `GET /locations`, `/locations/{id}` | `LocationPolicy::view` (**new**) |
| `location:manage` | Add, edit, deactivate locations | Y | — | Y | add via request form only (`request:enter`) | — | — | `POST/PATCH /locations`; `POST /locations/migrate-from-requests` SA only | `LocationPolicy::manage`; (T-055 review) `migrate-from-requests` is guarded by the `super_admin` role in addition to `location:manage` (no separate permission); **no hard delete: there is no `DELETE /locations` route for any role** (the API-SPEC allowance for SA to delete an unused location is withdrawn); deactivate only |
| `customer:view` | Read the customer master | Y | Y | Y | Y | — | — | `GET /customers`, `/customers/{id}` | `CustomerPolicy::view` |
| `customer:manage` | Add, edit, deactivate customers | Y | — | Y | — | — | — | `POST/PATCH /customers` | `CustomerPolicy::create/update` |
| `employee:view` | Read the employee master (incl. phone and e-mail) | Y | Y | Y | Y | — | — | `GET /employees`, `/employees/{id}` | `EmployeePolicy::view` |
| `employee:manage` | Add, edit, deactivate employees | Y | — | Y | — | — | — | `POST/PATCH /employees` | `EmployeePolicy::create/update` |
| `readiness:view` | Readiness status, warnings, checklist template | Y | Y | Y | v (status) | template only | template only | `GET /readiness/trips/{id}`, `/readiness/warnings` (SV, MG), `/checklist-template` | `ReadinessPolicy` (**new**) |
| `readiness:needs-approval` | Trips of own submitted plans need the loading check before they start; without it the check is skipped (never applies to Super Admin) | — | Y | Y | Y | — | — | `PUT /plans/{id}/loading-check`, `trip.start` | `User::needsReadinessApproval`, `TripCargo::requiresLoadingCheck`; a restriction, not a grant: clearing it waives SOD-05 for the plans that user submits (owner decision 2026-12-23) |
| `readiness:record-on-behalf` | Web check-in on behalf of crew without device | — | — | Y | — | — | — | `POST /readiness/trips/{id}/check-in` (web) | `ReadinessPolicy::recordOnBehalf`; flagged `on_behalf` |
| `readiness:checklist-edit` | Edit checklist template items and labels; propose a change of a `critical` flag | — | — | Y | — | — | — | `PUT /readiness/checklist-template` | `ReadinessPolicy::editTemplate` (**new**); non-critical and label edits apply at once; a critical-flag change returns 202 and waits for Manager confirmation (SOD-18); SA gets 403 |
| `readiness:checklist-confirm` | Confirm a critical-flag change of the template | — | SoD | — | — | — | — | `POST /readiness/checklist-template/changes/{changeId}/confirm` | `ReadinessPolicy::confirmTemplate` (**new**); SOD-18; audited |
| `erp:sync` | "Sync now" | — | Y | — | Y | — | — | `POST /integrations/erp/sync` | `ErpSyncPolicy::trigger` (**new**); 6/min |
| `erp:log-view` | Sync runs, status, quarantine list | Y | Y | Y | Y | — | — | `GET /integrations/erp/sync-runs`, `/status`, `/quarantine` | `ErpSyncPolicy::view`; no payloads |
| `erp:quarantine-retry` | Retry quarantined document | Y | Y | — | — | — | — | `POST /integrations/erp/quarantine/{id}/retry` | `ErpSyncPolicy::retry`; audited |
| `erp:connection` | Read (secret write-only), change, test connection | Y | — | — | — | — | — | `GET/PUT /integrations/erp/connection`, `/connection/test`, `POST/DELETE /integrations/erp/status-key` (key of the ERP for the read-only `GET /erp/delivery-status`: SHA-256 hash stored, shown once, no user, opens nothing else), `GET/POST /integrations/erp/warehouses`, `GET/POST /integrations/erp/customers` | `ErpConnectionPolicy` (**new**); audited |
| `admin:users-view` | Read users, roles and role changes (APR-0011: the Manager needs them to confirm) | Y | Y | — | — | — | — | `GET /admin/users`, `GET /admin/users/{id}`, `GET /admin/roles`, `GET /admin/role-changes` | `UserAdminPolicy::viewAny`, `RoleChangePolicy::viewAny` |
| `admin:users` | Create, update, deactivate users, reset password, link crew | Y | — | — | — | — | — | `POST/PATCH /admin/users` | `UserAdminPolicy` (**new**); SOD-06, SOD-07 |
| `admin:roles` | Request role change | Y | — | — | — | — | — | `POST /admin/users/{id}/roles` | `UserAdminPolicy::changeRoles` |
| `admin:role-confirm` | Confirm, reject role or credential change (APR-0011: Manager added) | Y (other than requester and target) | Y (other than requester and target) | — | — | — | — | `POST /admin/role-changes/{id}/confirm`, `/reject`; cancel = requester | SOD-07 |
| `admin:field-devices` | Revoke a field device ‡ (API-SPEC only; no CR basis) | Y | — | Y | — | — | — | `POST /admin/field-devices/{id}/revoke` | `FieldDevicePolicy` (**new**) |
| `field:assist` | Assist shared phone | — | — | Y | — | — | — | `POST /auth/field-assist` (issue), then `field-assist` token on `upload-queue` and `wipe-confirmation` (three routes, §4.3) | `FieldAssistPolicy` (**new**); SOD-13 |
| `admin:settings` | Change request types and other settings | Y | — | — | — | — | — | `PUT /settings/request-types` and other settings | `SettingsPolicy` (**new**; was `admin`); Manager has **no** settings access (no CR basis) |
| `settings:request-types-read` | Read the request type list (settings screen; the request-form lookup `GET /request-types` also accepts `request:view`, §5.1a) | Y | — | — | Y | — | — | `GET /settings/request-types` | `SettingsPolicy::viewRequestTypes`; read only |
| `integration:outbox` | Outbox list and replay | Y | — | — | — | — | — | `GET /integrations/outbox`, `POST .../replay` | `OutboxPolicy` (**new**; spec said `admin`, now `super_admin`; API-SPEC to be corrected) |
| `audit:view` | Audit log (incl. role changes, expiry edits, downtime clears, discards, assist wipes) | Y | Y | — | — | — | — | `GET /audit-logs` | `AuditPolicy::view`; no write route exists |
| `kpi:view` | KPI and reports | Y | Y | — | — | — | — | `GET /reports/kpis`, `/reports/trips`, `/reports/cost` | `ReportPolicy` (**new**); drivers/helpers never |
| `kpi:definitions` | Read versioned KPI formulas | Y | Y | Y | Y | — | — | `GET /reports/kpis/definitions` ‡ | `ReportPolicy::definitions` (**new**); formulas carry no data; API-SPEC said "all", now the four web roles |
| `recon:manage` | Reconciliation and POD | — | Y | — | Y | — | — | later phase | Routes are **not registered** until the module is built (deny by absence); Warehouse endpoints (`/shipments`, `/surat-jalan`) likewise |
| `trip:view` | Trip board, trip detail | Y | Y | Y | Y | — | — | `GET /trips`, `GET /trips/{id}` | `TripPolicy::view` (**new**); field users use `/field/trips` and get 403 on these |
| `trip:events` | Supervisor review read: accepted and rejected events with codes, discard notices, flags (`onBehalf`, `lateAfterTokenExpiry`, `uploadedByAssist`), review status | Y | Y | Y | — | — | — | `GET /trips/{id}/events` | `TripPolicy::events` (**new**); API-SPEC said "the web roles", corrected: DA does not review field events |
| `trip:evidence-view` | View evidence photos and signatures | Y | Y | Y | — | — | — | `GET /trips/{id}/evidence/{uploadId}` | `TripEvidencePolicy::view` (**new**); checked on every request, signed URL is additional only; DA only later with POD (`recon:manage`); API-SPEC listed `dist_admin`, corrected |
| `trip:loading` | Record warehouse stock and loaded quantities of a trip; buy a shortage from a supplier | — | — | — | Y | — | — | `PUT /readiness/trips/{id}/loading`, `GET /readiness/trips/{id}/loading/stock`, `POST /readiness/trips/{id}/loading/purchase` | `ReadinessPolicy::recordLoading`; buying also needs `request:enter` (owner decision 2026-12-24) |
| `trip:assign` | Assign vehicle, crew, schedule, stop order to a trip | — | Y | Y | — | — | — | `POST /trips/{id}/assign` | `TripPolicy::assign` (**new**); ‡ (CR-0001 silent, API-SPEC §5.5 says SV, MG); refused once the trip started; writes `plan.trip_assigned` in the same transaction, so it counts as plan editing for SOD-03 and SOD-05 |
| `trip:dispatch-check` | Verify loading and documents, set trip `Ready` | — | Y | Y | — | — | — | `POST /trips/{id}/dispatch-check` | `TripPolicy::dispatchCheck` (**new**); ‡; audited `trip.dispatch_checked` (deliberately not `plan.*`: a check is not an edit); does not replace the loading check (SOD-05) |
| `trip:cancel` | Cancel a trip that has not started | — | Y | Y (trip of a draft or pending plan) | — | — | — | `POST /trips/{id}/cancel` | `TripPolicy::cancel` (**new**); ‡; a trip of an `active` plan: Manager only (as `plan:approve` cancel); started trips 409; writes `plan.trip_cancelled`; SA and DA 403 |
| `trip:field-read` | Own trips and detail | — | — | — | — | own | own | `GET /field/trips`, `/field/trips/{id}`, `/field/session` | `FieldTripPolicy::view`: assigned via `trips.driver_id` or `trip_crew`; else 404 |
| `field:checkin` | Check in on own trip (and for a login-less helper on same trip: driver only) | — | — | — | — | own (+ on-behalf) | own | event `checkin` | server rules D12, SOD-12 |
| `field:checklist` | Pre-trip checklist | — | — | — | — | own | — | event `checklist.submit` | driver only |
| `field:trip-start-finish` | Start, finish trip | — | — | — | — | own | — | events `trip.start`, `trip.finish` | helper gets `ONLY_DRIVER_CAN_START`; SOD-11 |
| `field:stop-events` | Arrival, completion, departure, evidence | — | — | — | — | own | own | events `stop.*`, `evidence.attach`, `POST /field/uploads`, `/field/events/discards` | per-user ids; `uploadId`/`stop_id` ownership check |

Notes: (1) Dashboard "view of the audit log" for Manager and Super Admin is intentional after `auditor` was retired; both are operational or technical roles, so the audit log's integrity controls (§8) matter more. (2) `/auth/login`, `/auth/field-login`, `/health` (minimal) are public and throttled. (3) Service-token routes (`/integrations/erp/business-references`, `/integrations/events`) accept only ability-less service tokens issued out of band, never user tokens. (4) The permission set in the seeder must equal this table; test ST-01 generates the check from the table. (5) A `‡` row is the first thing the product owner may strike; striking it removes the route, not only the role.

### 5.1a Corrections API-SPEC must take over (the matrix wins)
- Request warnings: read for SA, MG, SV, DA (also `GET /requests/warnings`); dismiss for MG, SV, DA only.
- Locations: no hard delete for anyone; the "SA may delete an unused location" sentence goes.
- Evidence (`GET /trips/{id}/evidence/{uploadId}`): SV, MG, SA only; DA is removed until POD exists. `GET /trips/{id}/events`: SV, MG, SA (not "the web roles").
- Settings: `PUT /settings/request-types` SA only. The settings screen read `GET /settings/request-types` (not yet implemented) is SA and DA, Manager none (`settings:request-types-read`). The request-form lookup `GET /request-types` (active types: `id`, `code`, `name`, `requires_business_ref`) is a separate route used by the request form, list/queue/report filters and the order pool; it needs `request:view` OR `settings:request-types-read`, so all four web roles by default, and it is refused when both are revoked (G-02, PR #100, review `docs/audits/PR-100-SECURITY-REVIEW.md`). `integration:outbox` SA only.
- `POST /vehicles/{id}/status`: `downtime` is SV only; other statuses SV and SA.
- `GET /reports/kpis/definitions`: the four web roles (not "all"). `GET /cargo-rules`: the four web roles.
- Assist: three routes (§4.3); assist session limit, device scope, issue-time cut-off and driver confirmation as in §4.6.
- Plan mutation routes (`/plans`, `/allocations`, `/changes`, `/trips/{id}/assign`, `/trips/{id}/cancel`) write a `plan.*` audit row in the same transaction (§8.2).

### 5.2 Role to permission summary
- `super_admin`: `request:view`, `request:warnings` (view), `request:control-view`, `plan:view`, `cargo_rules:view`, `fleet:view`, `fleet:manage`, `fleet:pii-view`, `location:*`, `customer:*`, `employee:*`, `trip_costs:manage`, `readiness:view`, `trip:view`, `trip:events`, `trip:evidence-view`, `erp:log-view`, `erp:quarantine-retry`, `erp:connection`, `admin:*`, `field-devices`, `settings:request-types-read`, `admin:settings`, `integration:outbox`, `audit:view`, `kpi:view`, `kpi:definitions`. Lacks every operational permission of §5.2a.
- `manager`: view family, `request:needs-approval`, `readiness:needs-approval`, `trip:view`, `trip:events`, `trip:evidence-view`, `request:validate`, `request:cancel`, `request:warnings-dismiss`, `plan:build`, `plan:approve`, `plan_change:approve`, `plan_change:cancel`, `cargo_rules:manage`, `trip_costs:manage`, `erp:sync`, `erp:quarantine-retry`, `request:control-view`, `readiness:checklist-confirm`, `trip:assign`, `trip:dispatch-check`, `trip:cancel`, `audit:view`, `kpi:view`, `kpi:definitions`, `recon:manage` (later); **(APR-0011)** `admin:users-view` (read users, roles, role-changes) and `admin:role-confirm` (confirm or reject a privileged change; never as requester or target). Lacks PII view, fleet manage, downtime create or clear, loading check, `admin:users` and `admin:roles` (no create, no request), settings of any kind.
- `supervisor`: `request:needs-approval`, `readiness:needs-approval`, `request:validate`, `request:cancel`, `request:warnings-dismiss`, `plan:build`, `plan_change:cancel`, `plan:loading-check`, `fleet:manage`, `fleet:downtime-create`, `fleet:clear-downtime`, `fleet:pii-view`, `location:manage`, `customer:manage`, `employee:manage`, `readiness:record-on-behalf`, `readiness:checklist-edit`, `trip:view`, `trip:events`, `trip:evidence-view`, `trip:assign`, `trip:dispatch-check`, `trip:cancel` (draft or pending plan), `field:assist`, `admin:field-devices`. Lacks plan approve, ERP sync, audit, admin, KPI.
- `dist_admin`: `request:enter`, `trip:loading`, `request:needs-approval`, `readiness:needs-approval`, `request:warnings`, `request:warnings-dismiss`, `erp:sync`, view family, `trip:view`, `settings:request-types-read`, `kpi:definitions`, `recon:manage` (later). Lacks `admin:*` (test ST-02), validate, plan write, evidence and field-event review.
- `driver`, `helper`: field permissions only; no web ability; no office endpoint.

### 5.2a Operational permissions (the list the Super Admin test asserts absent)
Super Admin has read access to everything and **no operational permission**. "Operational" is defined by this explicit list, kept as two constant lists in the test support code (`OPERATIONAL_PERMISSIONS`, `NON_OPERATIONAL_PERMISSIONS`):
- **Operational (SA must hold none):** `request:enter`, `request:needs-approval`, `readiness:needs-approval`, `request:validate`, `request:cancel`, `request:warnings-dismiss`, `plan:build`, `plan:approve`, `plan_change:approve`, `plan_change:cancel`, `plan:loading-check`, `cargo_rules:manage`, `fleet:downtime-create`, `fleet:clear-downtime`, `readiness:record-on-behalf`, `readiness:checklist-edit`, `readiness:checklist-confirm`, `trip:loading`, `trip:assign`, `trip:dispatch-check`, `trip:cancel`, `erp:sync`, `recon:manage`, and every `field:*` and `trip:field-read` permission.
- **Non-operational (SA may hold):** the view permissions, `fleet:manage` (master data), `fleet:pii-view`, `location:manage`, `customer:manage`, `employee:manage`, `trip_costs:manage`, `erp:log-view`, `erp:quarantine-retry`, `erp:connection`, `admin:users-view`, `admin:users`, `admin:roles`, `admin:role-confirm`, `admin:field-devices`, `admin:settings`, `settings:request-types-read`, `integration:outbox`, `audit:view`, `kpi:view`, `kpi:definitions`, `trip:events`, `trip:evidence-view`.
- Test `RbacCatalogueTest::every_permission_is_classified`: each code in the seeder appears in exactly one list, so a new permission cannot slip in unclassified (build fails until someone decides). `::super_admin_has_no_operational_permission` asserts the intersection with the role's permissions is empty. `::operational_list_matches_section_5_2a` compares the constant with the table in this document.

### 5.3 Separation-of-duties rules and the test that proves each
All checks use the acting user's id against the record trail, are re-read under the row lock, and return a stable code. **Plan editor** means any user with an audit row whose action starts with `plan.` for that plan (prefix match, not a closed list of actions); every plan mutation writes such a row in the same transaction (§8.2), so a new plan action is covered automatically and an action that forgets to audit rolls back. Tests are named for S8/S9; "existing" means a test already in `backend/tests/Feature`.

| ID | Rule | Code | Test that proves it |
|---|---|---|---|
| SOD-01 | A user cannot validate, return or reject a request they entered | `SOD_OWN_ENTRY` | `RequestValidationSodTest::enterer_cannot_validate` (Admin+Supervisor user) |
| SOD-02 | A user cannot validate a request they completed or submitted, including ERP drafts they completed | `SOD_OWN_COMPLETION` | `...::completer_of_erp_draft_cannot_validate`; `...::submitter_cannot_validate`; any other validator succeeds on an `entered_by = system` request |
| SOD-03 | Plan approve/reject: not the creator, submitter or any editor (prefix match on `plan.%`, which includes earlier approve, reject or change actions by that user, so a Manager who rejected a plan cannot approve its resubmission; the second Manager required by SOD-08 does); exact version reviewed. **(owner decision 2026-12-29)** A Super Admin is exempt: their submit approves the plan in the same transaction, with every other check kept and both steps audited (`User::needsPlanApproval`) | existing codes | `PlanLifecycleTest`, `PlanningRbacMatrixTest` (existing, rewritten for new roles); add `super_admin_without_the_permission_cannot_approve_plan`, `trip_assign_counts_as_editor`, `new_plan_action_counts_as_editor` |
| SOD-04 | Plan change decided by a Manager other than its requester (the CR rule). **(owner decision 2026-12-29)** A change requested by a Super Admin is applied at once. Plan approval is separate and stricter (SOD-03). The stricter variant, decider also not the plan's creator or submitter (SEC-08), is **not** in force: it is open question Q-S7-6, default = CR rule only | existing | `PlanChangeTest` (existing): `requester_cannot_decide`, `other_manager_can_decide`, `supervisor_and_super_admin_cannot_decide`. Conditional pair, driven by setting `strict_plan_change_sod` (default off): off, `plan_builder_can_decide_change` passes; on, `plan_builder_cannot_decide_change` passes. Both run, so the test is valid whichever way Q-S7-6 is answered |
| SOD-05 | Loading check by a Supervisor who did not create, edit (prefix match `plan.%`) or submit the plan | `SOD_LOADING_CHECK` | `LoadingCheckSodTest::builder_refused`, `::trip_assigner_refused`, `::other_supervisor_ok`, `::manager_refused` |
| SOD-06 | Nobody changes their own roles, credentials, active flag; confirmer cannot be the target | `SOD_OWN_ROLE` | `RoleAdminTest::own_role_refused`, `::own_password_via_admin_refused`, `::target_cannot_confirm` |
| SOD-07 | Four-eyes: grant/remove `super_admin`/`manager` and credential change of such a target need a second person, another Super Admin or a Manager (APR-0011); requester and target cannot confirm; 24 h expiry; re-validated on confirm | `CONFIRMATION_SAME_USER`, `ROLE_CHANGE_STALE` | `RoleAdminTest::privileged_grant_pending_until_second_confirms`, `::same_user_cannot_confirm`, `::stale_change_rejected`, `::credential_change_of_manager_needs_confirmation`, `::manager_can_confirm`, `::manager_cannot_confirm_own_change` |
| SOD-08 | At least two active Super Admins and two Managers; before go-live a warning only (setup mode), hard 409 after `dms:close-setup-mode` (§4.5) | `LAST_PRIVILEGED_ROLE` | `RoleAdminTest::cannot_remove_second_to_last_manager`, `::cannot_deactivate_second_to_last_super_admin`; `SetupModeTest::{warning_only_before_close, close_refused_below_two_each, close_is_audited, no_api_route_reopens, enforced_after_close}` |
| SOD-09 | Only Supervisor creates (by hand) or clears `downtime`; clearing needs a note of at least 10 chars and notifies the Manager; Super Admin, Manager, Admin refused | `NOTE_REQUIRED`, 403 | `DowntimeClearTest::{supervisor_ok, manager_refused, super_admin_refused, note_required, manager_notified, audited}`, `DowntimeCreateTest::{supervisor_ok, super_admin_refused, manager_refused, audited}` |
| SOD-10 | Super Admin holds no operational permission (list in §5.2a); `dist_admin` holds no `admin:*`; retired roles hold nothing | — | `RbacCatalogueTest::{every_permission_is_classified, super_admin_has_no_operational_permission, operational_list_matches_section_5_2a, dist_admin_has_no_admin_permission, retired_roles_have_no_permissions}` (ST-01, ST-02) |
| SOD-11 | Only the driver starts or finishes a trip | `ONLY_DRIVER_CAN_START` | `FieldStartGateTest::helper_cannot_start`, `::helper_cannot_finish` |
| SOD-12 | `on_behalf_of` only for a crew member without login, assigned to the same trip, never for start/finish | `ON_BEHALF_NOT_ALLOWED` | `FieldOnBehalfTest::{with_login_refused, other_trip_refused, start_refused, flagged_on_board}` |
| SOD-13 | Assist uploader is not creator/editor/submitter of any plan in the queue; assist token scoped to one device and 15 min | `SOD_ASSIST_OWN_PLAN` | `FieldAssistTest::{plan_builder_refused, token_expires, other_device_refused, other_endpoint_refused}` |
| SOD-14 | (retired id, moved to HSE-01 below: it is a gate, not a separation of duties) | — | — |
| SOD-15 | Multi-role users are checked per record, not per role | — | `MultiRoleSodTest` (user with `dist_admin`+`supervisor`, `supervisor`+`manager` against all rows above) |
| SOD-16 (detective) | Expiry edits to vehicle or crew documents are audited; an edit within 7 days of a trip using the vehicle or driver notifies the Manager | — | `ExpiryEditAuditTest::{audited_with_old_and_new, notifies_manager_within_7_days, no_notification_when_far}` |
| SOD-17 (detective) | Creation of any web-role user and every role change notifies Manager and Super Admins | — | `RoleAdminTest::notifications_sent` |
| SOD-18 | A change of a `critical` flag in the checklist template is proposed by a Supervisor and confirmed by a Manager who is not the proposer; Super Admin and a lone Supervisor cannot weaken the gate | `CRITICAL_CHANGE_NEEDS_MANAGER`, 403 | `ChecklistTemplateTest::{critical_change_pending, label_edit_immediate, manager_confirms, proposer_cannot_confirm, super_admin_refused, audited}` |

**Gate rules (not SoD).** HSE-01: cargo rule relaxation and HSE sign-off need an HSE reference; an unknown pair or unknown weight is denied (fail closed). Test: `CargoRuleHseGateTest` (existing, covers SEC-01 strict booleans). SEC-03 (reference is self-asserted) stays accepted as A-11.

### 5.4 Object-level rules
- Field: `trips.driver_id` or `trip_crew` membership for the caller; any other trip, stop or upload answers 404 `TRIP_NOT_FOUND` / not found, except `TRIP_NOT_ASSIGNED` to a user who had the assignment earlier and sends their own events.
- Requests: no department scoping any more (departments have no login, OQ-2); all four web roles read all requests. Requests of type ERP carry a provenance badge in every view.
- Crew PII (§6.2) and vehicle availability redaction (SEC-04): the `other_trip` redaction applies to any role that is not a plan builder, and the availability endpoint is brought in line (decision D-S7-9, closes SEC-04).

## 6. Data Protection
### 6.1 PII inventory
| Data | Subject | Collected by | Purpose | Who may see (full) | Shown to others | Retention (proposal, PC-05) |
|---|---|---|---|---|---|---|
| Name, role (driver/helper), active, hasLogin | Crew | Supervisor | Planning | all four web roles | — | While employed + 12 months |
| Phone | Crew | Supervisor | Contact for trip | SA, SV | MG, DA: hidden; driver/helper: own phone only | While employed + 12 months |
| KTP number (and photo) | Crew | Supervisor | Identity for the crew record | SA, SV (masked `**** **** **** 1234`, unmask audited) | Nobody else | Employment + 12 months; photo deleted on deactivation + 12 months |
| SIM number, class | Crew (driver) | Supervisor | Licence validity | SA, SV (number masked, unmask audited) | MG, DA, planning views: expiry chip only | Same as above |
| SIM photo, profile photo | Crew | Supervisor | Verification | SA, SV | Nobody else | Same as above |
| Leave periods and reason | Crew | Supervisor | Availability | SA, SV (reason); MG, DA see "tidak tersedia" and dates | — | 24 months |
| Linked login | Crew | SA | Field access | SA, SV (state) | all web roles see `hasLogin` | While account exists |
| Requester / recipient contact (name, phone) on stops | Third parties | Admin | Delivery contact | web: all four roles (operational need); field: the assigned crew of that trip only | — | With the request (record retention) |
| Evidence photos, signatures | Recipients, crew | Field app | Proof of delivery | SV, MG, SA (read), DA later with POD; assigned crew sees their own uploads while the trip is cached | — | See §6.4 |
| Device id, last token use, IP | Crew | System | Security | SA, SV (device revoke), MG (audit) | — | 180 days |

### 6.2 Who sees crew PII: UQ-3 remainder (Decision D-S7-1; masking and unmask audit are PC-03, the co-crew phone rule is PC-04)
**Recommendation: least privilege.** Manager and Admin (`dist_admin`) do **not** see crew phone, KTP number or SIM number, nor any crew photo. Reasons: Manager approves and does not operate fleet data; Admin has no fleet duty (view only); every extra viewer widens the exposure of ID numbers, which are the sensitive identifiers (identity-theft grade). They keep what they need: name, role, availability, SIM **expiry chip**, linked-login state. A Manager who needs a driver's number asks the Supervisor or uses a Supervisor-visible contact; if the product owner wants the Manager to call crew directly, only **phone** may be released to `manager` (Q-S7-4), never KTP or SIM number.
Further controls:
- Supervisor and Super Admin see phone in clear (operational), KTP and SIM numbers **masked by default** (last 4 characters); "Tampilkan" unmasks one field of one record and writes `crew.pii_revealed` (user, crew, field). Rate limit 30 reveals per hour; an alert fires above 20 (T-81).
- List endpoints never return KTP or SIM number (not even masked); only the detail endpoint with explicit `reveal`.
- Co-crew view in the field app (PC-04): name and role only (no co-crew phone), because phones of colleagues are not needed for the trip; the app shows a Supervisor contact configured in settings.
- Field users see only their own profile; no endpoint returns another user's crew record.
- UI-UX §3.7 table text (*) already matches (Telepon, KTP, SIM only for SA and SV). UI-UX line 388 can be closed with this decision; add masking behaviour to SCR for crew detail (note for ui-ux-designer).

### 6.3 Encryption and storage
- In transit: TLS 1.2+ (1.3 preferred) everywhere including worker to ERP; HSTS on web; PWA requires HTTPS except `localhost`.
- At rest: DB on an encrypted volume where infra allows (devops); application-level `encrypted` cast on `erp_connections.secret`, `crew_members.id_number` (KTP) and `sim_number`. Phone is not encrypted (searched and displayed to operational roles) but is hidden from the roles above. Searching by KTP or SIM number is not offered (state this to ui-ux-designer).
- Files (evidence, ID photos, vehicle scans): private disk, random names, never web-served directly; served by authorised routes with `nosniff`, fixed content type, short-lived signed URLs bound to the user and still checked by policy.
- Backups: encrypted `pg_dump`; backups contain ciphertext for encrypted columns; the key lives in a different place from the backups (§7); restore test quarterly.
- Browser: office SPA stores no PII beyond the session in memory; `Cache-Control: no-store` on every `/api/v1` response; field app per ADR-0006 D5.

### 6.4 Evidence photos and EXIF
- Client resizes (long edge 1600 px, JPEG 0.75), which already drops EXIF; the **server re-encodes every image** regardless (magic bytes + decode + re-encode) so EXIF/GPS and embedded payloads are removed server-side; capture time comes from the event (`client_at` / `received_at`), not from EXIF. A test inspects stored bytes for EXIF markers (ST-47).
- Retention (PC-05): proposal **photos 12 months after trip closure, signatures 24 months** (commercial dispute window), then deleted by a scheduled job with audit counts; legal hold flag may suspend deletion. Needs company policy (Q-S7-3); the default stays "not deleted" until approved, so no evidence is lost by assumption.
- Access: only through the authorised route; each access by a web user is not individually audited (volume) but bulk download is not offered; anomalies (more than 100 evidence reads per user per hour) alert.
- Field device: blobs deleted after server acknowledgement (ADR-0006 D5); quota 50 MB warn, 150 MB stop.

### 6.5 Data minimisation and privacy
- ERP sync log stores reasons and document keys, never payloads. Audit payloads for crew and users store field names and old/new **non-sensitive** values; sensitive fields (KTP, SIM number, passwords, secrets, PIN) are recorded as "changed" only (fixes the SEC-10 "free-text notes may carry PII" concern by also stripping notes from export views for non-SV/SA).
- Logging rules (SR-09): never log passwords, tokens, secrets, KTP, SIM number, full phone numbers, request bodies of login, upload binaries. Redaction filter on the log pipeline; `APP_DEBUG=false` enforced by a boot check in production (closes SEC-07; `.env.example` ships `APP_DEBUG=false`).
- Indonesian personal data protection law (UU PDP) obligations (purpose, retention, subject access, breach notice) are noted for the company's legal owner; this plan provides the technical hooks (inventory above, retention jobs, access audit). Legal advice is out of scope.

## 7. Secrets and key management
| Secret | Where | Protection | Rotation | Who can change |
|---|---|---|---|---|
| `APP_KEY` (encrypts DB secrets and PII columns) | Server env file, mode 600, outside the repo and backups | Never logged; `gitleaks` in CI; separate from DB backups | Annual, or at once on suspicion or when someone with host access leaves (procedure below) | devops, with Manager + Super Admin sign-off |
| ERP credential | `erp_connections.secret` (`encrypted`) | Write-only API, never in logs/audit/sync log, discarded when `base_url` host changes, HTTP debug off | At least yearly, when the ERP admin changes it, or when a Super Admin leaves; "Test connection" after change | `super_admin` only; audited as "secret changed" |
| DB credentials, queue, mail | Env | Two DB roles: a separate **owner/migration role** owns the tables and runs migrations and retention jobs; the **application role does not own tables** and has no `UPDATE`, `DELETE` or `TRUNCATE` on the append-only tables of §8.2 (SEC-02) | Per policy | devops |
| Service tokens (ERP/AT inbound) | Hashed in DB | Shown once; scope to one route group | 180 days | `super_admin` |
| Sanctum tokens, PIN hashes | DB (SHA-256 token hash); device (PBKDF2) | Revocation paths in §4 | Natural expiry | system |
| Dev/CI ERP secret | `.env` with mock driver only | Not valid in production (boot check) | — | — |

**`APP_KEY` rotation procedure (Laravel 11+ `APP_PREVIOUS_KEYS`):** (1) take a backup; (2) set the new `APP_KEY`, move the old key to `APP_PREVIOUS_KEYS`; (3) run the maintenance command `dms:reencrypt` (T-048; reads every encrypted column, writes it back under the new key, idempotent and chunked; one transaction; `dms:reencrypt --check` is the read-only verification and exits 1 while any value is not under the current key). **The column list is not hard-coded**: the command discovers it by reflecting over the casts of every Eloquent model (`encrypted`, `encrypted:array`, `encrypted:object`, `encrypted:collection`, `AsEncrypted*`) while the app is in maintenance mode; (4) verify "Test connection" and a sample of crew detail unmasks; (5) after one backup cycle (35 days) remove the old key. Rotation invalidates signed URLs, which is acceptable. Sanctum tokens are hashed with SHA-256 and are **not** affected. Test `ReencryptCoverageTest` (ST-31): (a) the discovered set of model and column pairs equals the expected set written in the test, so adding an encrypted cast without a conscious test change fails the build; (b) one row per discovered column is written under the old key, the command runs, and every row decrypts with the new key alone; (c) a static check (phpstan rule or grep in CI) fails on `Crypt::encrypt` or `encrypt()` used outside casts, because such a column would be invisible to the discovery.
Never in the repository: any real key, ERP credentials, or the production seeder demo accounts. Demo users stay behind the `production` guard (existing).

## 8. Logging, Audit and Alerting
### 8.1 Audit events (append-only `audit_logs`; stable code, actor, subject, time, IP, before/after of non-sensitive fields)
| Area | Events |
|---|---|
| Authentication | `auth.login`, `auth.login_failed`, `auth.locked`, `auth.logout`, `auth.device_mismatch`, `auth.token_revoked` (reason), `auth.field_login`, `auth.password_changed` |
| Role administration | `role.change_requested`, `.confirmed`, `.rejected`, `.cancelled`, `.applied`, `.expired`; `user.created`, `user.deactivated`, `user.credentials_changed` (field names only), `user.link_crew`, `role.setup_warning`, `system.setup_closed` |
| ERP | `erp.connection_changed` (secret: "changed"), `erp.connection_tested`, `erp.sync_triggered`, `erp.quarantine_retry`, per-run summary (the run table is the detail) |
| Requests/plans | existing events; plus `request.validated` with `entered_by`/`completed_by` snapshot, `request.erp_revision_applied`, `plan.created`, `plan.updated`, `plan.allocated`, `plan.submitted`, `plan.approved`, `plan.rejected`, `plan.cancelled`, `plan.changed`, `plan.change_requested`, `plan.trip_assigned`, `plan.trip_cancelled` (every plan mutation is a `plan.*` row, §8.2); `loading_check.recorded` and `trip.dispatch_checked` (deliberately outside `plan.*`: a check is not an edit, so the checker is not treated as plan editor) |
| Fleet | `vehicle.document_expiry_edited` and `crew.document_expiry_edited` (old, new, actor, nearest trip date), `vehicle.downtime_created`, `vehicle.downtime_cleared` (note), `readiness.template_changed`, `readiness.template_critical_confirmed`, `vehicle.status_changed`, `crew.pii_revealed`, `crew.created/updated` |
| Locations (T-055 review) | `location.created`, `location.created_via_request`, `location.updated`, `location.deactivated`, `location.reactivated`, `location.migrated_from_requests` (counts and created codes, capped); contact name and phone and `access_notes` are never logged, only `contact_changed` and `access_notes_changed` flags |
| Field | `field.event_rejected`, `field.event_discarded` (reason, count), `field.event_resent`, `field.on_behalf`, `field.assist_session`, `field.assist_upload`, `field.queue_wiped_by_assist`, `field.driver_confirmed_assist`, `field.driver_disputed_assist`, `field.device_revoked`, `field.event_review_set` (review, driver confirm or dispute written to `field_event_reviews`) |
| Cutover | `migration.role_mapped` (per user old to new), `migration.tokens_revoked`, `migration.users_deactivated`, `migration.rollback` |

Refused actions: authorisation refusals (403/SoD) are logged as security events (`security.denied`, code, actor, route), not as business audit (closes SEC-10 "refused actions not audited"); rate limited to avoid log flooding.

### 8.2 Integrity of the trail (SR-07, closes SEC-02 as a release condition)
- **Append-only tables.** `audit_logs`, `plan_versions`, `field_events`, `field_event_discards`, `erp_sync_run_items` and the role snapshot tables (pre-cutover and post-change role snapshots) carry a `BEFORE UPDATE OR DELETE` trigger that raises an exception, plus a `BEFORE TRUNCATE` guard (statement-level trigger). `role_change_requests` is not append-only, but its **content** (target, requester, added and removed roles, reason, base state, `expires_at`) is immutable by trigger; only the status and decision columns (`status`, `confirmed_by`, `decided_at`, `decision_note`) may change, and only forward (`pending` to a final status, never back).
- **Event rows never change.** An accepted or rejected field event, a discard notice and a sync run item cannot be edited after the write. Everything that evolves afterwards (supervisor review, driver confirm or dispute, resolution of `needs_review`) lives in the separate mutable table `field_event_reviews` (one row per event and review action, with actor, time, decision), itself audited (`field.event_review_set`). Facts known at insert (`late_after_token_expiry`, `assist_session_id`, `on_behalf_of`) are written with the row; `needs_review` lives on the `field_event_reviews` row created in the same transaction (DATABASE-SCHEMA §8.3a).
- **Roles and grants.** A separate owner/migration DB role owns the tables and runs migrations and retention jobs. The application role does not own tables, so it cannot disable triggers or alter grants, and it has no UPDATE, DELETE or TRUNCATE on the append-only tables. Retention deletion of `erp_sync_run_items` older than the retention horizon runs only as the owner role in an audited maintenance command; the DELETE trigger lets a row go only when it is older than the horizon and the session user is the owner role. `AuditLog` and event models also guard update and delete in code.
- **Tests.** Grant tests (the app role gets "permission denied" for UPDATE, DELETE, TRUNCATE, ALTER, `DISABLE TRIGGER`) run **only on PostgreSQL CI**. SQLite, used for the fast suite, gets equivalent triggers where SQLite can express them (UPDATE and DELETE guards; no TRUNCATE and no grants) so the logic is exercised everywhere, and the test report states that grants are proven on PostgreSQL only (ST-07).
- **Plan edits are audited in the same transaction.** Every plan mutation (create, update, allocate, submit, approve, reject, cancel, change request and decision, trip assign, trip cancel) writes an audit row with a `plan.*` action inside the transaction that makes the change; if the audit insert fails the mutation rolls back. SoD reads the editor trail by **prefix match** on `plan.` (§5.3), so the SoD check does not depend on a closed list and does not need a separate editor column. Test ST-65 enumerates every plan-mutating route and asserts the audit row, its action prefix and the rollback behaviour.
- Optional later: per-day hash chain; not required for L2.

### 8.3 Alerting (alert engine, `security_alerts` and weekly report are PC-06; the CR-mandated notifications of AL-01, AL-05 and AL-06 stay in any case) (zero cost: in-app notifications to Manager and all Super Admins plus the application log file; e-mail only if SMTP exists)
A scheduled job (every 5 min) evaluates these thresholds and writes `security_alerts` notifications (de-duplicated per rule per hour):
| Alert (AL-xx; accepted risks keep A-xx) | Condition | To |
|---|---|---|
| AL-01 Privileged role change | any pending or applied `super_admin`/`manager` change | Manager, all SA |
| AL-02 Credential change of privileged user | applied | Manager, all SA |
| AL-03 Brute force | ≥ 10 failed logins for one user or ≥ 30 per IP in 10 min | all SA |
| AL-04 Device mismatch | ≥ 3 `auth.device_mismatch` per user per day | SV, SA |
| AL-05 Expiry edit near trip | edit within 7 days of a trip using the vehicle/driver | Manager |
| AL-06 Downtime cleared | each clear | Manager |
| AL-07 Discards | any discard of a rejected event or any wipe by assist with rejected/discarded items | SV (trip board), Manager if hazardous cargo |
| AL-08 PII reveals | > 20 per user per hour | SA, Manager |
| AL-09 ERP failures | latest run `failed`/`partial`, or quarantine non-empty, or no successful run for 2 h while ERP active | Admin, Manager (banner) |
| AL-10 ERP anomaly | `ERP_ORDER_VIOLATION`, `CHANGED_AT_IN_FUTURE`, `ERP_AUTH_FAILED`, host refused | SA, devops |
| AL-11 Mock in production | `ERP_DRIVER=mock` with `APP_ENV=production` | SA, devops |
| AL-12 Assist abuse | > 5 assist sessions per Supervisor per week, or driver disputes assist data | Manager |
| AL-13 Audit integrity | trigger violation or missing sequence | SA, devops |
| AL-14 Role anomalies | user with `dist_admin`+`supervisor`, new user with web role, user without role but active | Manager (weekly report and on event) |

Logs: application and web server logs rotate with 90 days retention (180 for security events), readable by devops and Super Admin; no PII per §6.5.

## 9. Security Requirements (new and changed)
Earlier SR-01..SR-12 stay. ASVS references use 4.0.3 numbering at L2.
| ID | Requirement | ASVS ref | Verified by |
|---|---|---|---|
| SR-30 | ERP `base_url` allow-list, HTTPS, IP pinning, no redirects, internal ranges refused, empty list denies | V5.2.6, V12.6.1, V9.1.1 | `ErpSsrfTest` (ST-30) |
| SR-31 | ERP secret encrypted, write-only, absent from logs, audit, responses, sync log; discarded on host change | V6.1.1, V6.4.1, V7.1.1 | ST-31 |
| SR-32 | ERP payload limits (stream and decompressed size, depth, fields, lines), explicit mapper, cursor guards | V5.1.3, V5.1.4, V5.3.4, V13.2.6, V12.1.1 | ST-32 |
| SR-33 | ERP revision and idempotency rules; provenance badge; ERP cannot set urgent; validator diligence aids | V11.1.2, V11.1.4, V4.2.1 | ST-33 |
| SR-34 | Production guard for mock; sync trigger rate limit, lock, quarantine retry roles | V14.1.3, V11.1.4 | ST-34 |
| SR-40 | Audit coverage of §8.1 incl. connection changes and run triggers | V7.2.1, V7.2.2 | ST-40 |
| SR-41 | Shared phone isolation; other user's queue blocks login; per-user ids | V4.2.1, V3.3.1 | ST-41 |
| SR-42 | Field token: ability `field`, 24 h absolute, device binding, revoke endpoint, per-token `expires_at`, no global Sanctum expiration | V3.5.1, V3.5.2, V4.1.1 | ST-42 |
| SR-43 | Server time authoritative; skew and late-after-expiry flags | V11.1.6 | ST-43 |
| SR-44 | Discards require reason and notice; accepted events not discardable | V7.2.1, V11.1.2 | ST-44 |
| SR-45 | Assist flow conditions 1 to 7 of §4.6 | V4.1.1, V4.1.3, V7.2.1 | ST-45 |
| SR-46 | On-behalf rules | V4.2.1, V11.1.2 | ST-46 |
| SR-47 | Upload hardening: type by content, re-encode, EXIF stripped, 25 MP, limits, private storage, `nosniff` | V12.1.1, V12.2.1, V12.3.1, V12.4.1, V12.5.1 | ST-47 |
| SR-48 | Service worker never caches authenticated responses; `no-store`; logout wipe | V8.2.1, V8.2.2, V3.3.1 | ST-48 |
| SR-49 | Login hardening: constant behaviour, throttle, backoff, lock; local denylist | V2.1.1, V2.1.7, V2.2.1, V2.2.3 | ST-49 |
| SR-50 | Minimum client version gate (PC-09) for security releases (`426 CLIENT_TOO_OLD`) | V14.2.1 | ST-50 |
| SR-60 | `SOD_OWN_ROLE` for roles and credentials; confirmer ≠ target | V4.1.3, V4.2.2 | ST-60 |
| SR-61 | Four-eyes for privileged grants, expiry 24 h, notification | V4.1.5, V1.4.1 | ST-61 |
| SR-62 | Four-eyes for credential changes of privileged users | V2.5.1, V4.1.3 | ST-62 |
| SR-63 | Minimum two Super Admins and two Managers | V1.4.2 | ST-63 |
| SR-64 | Roles evaluated per request; tokens revoked on role change; web token ability `web`, 10 h absolute via `expires_at`, idle limit in `accessTokenAuthenticationCallback` | V3.3.2, V3.3.4, V3.5.1, V4.1.5 | ST-64 |
| SR-65 | Catalogue integrity: retired roles empty, SA no operational permission, `dist_admin` no `admin:*`, no policy references retired roles | V4.1.3, V1.4.4 | ST-01, ST-02 |
| SR-66 | Cutover: revoke, user list sign-off, deactivation of role-less users, post-checks | V1.14.1, V14.1.1 | ST-70 to ST-72 |
| SR-67 | Rollback leaves no post-cutover grant | V1.14.2 | ST-73 |
| SR-70 | Crew PII visibility per §6.2, masking and audited reveal (PC-03) | V8.3.4, V4.2.1, V8.1.6 | ST-80 |
| SR-71 | No bulk PII export; reveal rate limit and alert | V8.1.1, V13.2.1 | ST-81 |
| SR-72 | PII columns (KTP, SIM number) encrypted at rest; key rotation procedure (`dms:reencrypt`) with cast-derived column list | V6.1.1, V6.2.1, V6.4.1 | ST-31, ST-82 |
| SR-73 | Audit trail and event tables immutable: append-only triggers incl. TRUNCATE guard, role-change content immutable, owner role separate from the app role, review state in `field_event_reviews` | V7.3.3, V7.3.4 | ST-07 |
| SR-74 | Alert rules of §8.3 implemented and tested (PC-06) | V7.1.3, V7.2.1 | ST-83 |
| SR-75 | Boot check: `APP_DEBUG=false` in production (fatal). HTTPS in production: generated URLs forced to https, an http `APP_URL` is logged to the security channel (not fatal: the deploy sets the URL after the first rollout), HSTS over https; verified by a post-deploy header check (T-086) | V14.3.2, V14.1.3 | ST-84 |
| SR-76 | Every plan mutation writes a `plan.*` audit row in the same transaction; SoD editor check by prefix match | V7.1.1, V4.1.3 | ST-65 |
| SR-77 | Setup mode closed by a one-time audited command; checklist critical-flag change needs a second person | V1.4.2, V4.1.5 | ST-63, ST-66 |

### 9.1 Known ASVS deviations
- V8.2.2 (no sensitive data in client storage): the field app keeps the user's own trip data and a bearer token in IndexedDB by design (offline). Compensations: ADR-0006 controls, 72 h retention, PIN, short life, device binding. Accepted A-04, A-05.
- V6.4.1 (L2 key vault): secrets live in env and encrypted DB columns, no vault (zero-cost). Accepted A-09; revisit if the company provides one.
- V2.8 / V4.3.1 (MFA for administrative interfaces): not in MVP unless Q-S7-1 is approved; A-01.

## 10. Automated Tooling (zero cost)
| Need | Tool | Stage in CI | Blocking? |
|---|---|---|---|
| SAST (PHP) | `phpstan`/larastan level max, PHPCS security rules | PR | Critical/High |
| SAST (JS) | ESLint with `eslint-plugin-security` and `no-unsanitized` | PR | High |
| SCA | `composer audit`, `npm audit`, Trivy fs | PR, weekly | High |
| Secrets | Gitleaks (PR + push); custom rule for `*@dms.local` and `ERP_` secrets | PR + push | Always |
| DAST | OWASP ZAP baseline against staging (web and `/app/`), authenticated with web and field tokens | staging, scheduled | High |
| Headers/CSP | ZAP + a test asserting CSP of `/app/` equals ADR-0006 D1 | PR | High |
| DB-specific tests | PHPUnit on PostgreSQL (locks, triggers, partial index) | PR | Always |
| Offline/PWA | Playwright (offline emulation, Cache Storage inspection) | PR nightly | High |
| Dependency review | Dependabot | weekly | Medium |
| Image safety | Optional ClamAV (self-hosted); absence documented (A-10) | — | No |

## 11. Security Test List for S8/S9
S8 = tests written with the feature (backend/frontend engineers); S9 = independent verification (qa-engineer, security-engineer sampling). Priority: P1 blocks release.
| ID | Test | Stage | Pri |
|---|---|---|---|
| ST-01 | `RbacCatalogueTest`: seeder permission set equals §5.1 for every role; table-driven matrix over every route and role (including all `/trips*` routes, `PUT checklist-template`, `/plan-changes/{id}/cancel`, `/reports/kpis/definitions`, manual downtime creation) returns the documented status (403 for denied, 404 for field scope) | S8 | P1 |
| ST-02 | `dist_admin` has no `admin:*`; SA has no operational permission; retired roles empty; no policy or seeder references a retired role constant | S8 | P1 |
| ST-03 | Ability matrix: `field` token on every web route 403; `web` token on `/field/*` 403; `*` token on both 403; `field-assist` only on its 2 token routes (`upload-queue`, `wipe-confirmation`); the issue route `POST /auth/field-assist` accepts credentials and no token | S8 | P1 |
| ST-04 | Unauthenticated access to every route except the public list gives 401 | S8 | P1 |
| ST-07 | Append-only and immutability: raw UPDATE, DELETE and TRUNCATE on `audit_logs`, `plan_versions`, `field_events`, `field_event_discards`, `erp_sync_run_items` and the role snapshot tables fail by trigger; `role_change_requests` content columns cannot change, status moves only forward; model guards throw. PostgreSQL CI only: the app role is denied UPDATE, DELETE, TRUNCATE, `ALTER TABLE`, `DISABLE TRIGGER` and does not own the tables; retention DELETE works only as the owner role and only past the horizon. SQLite runs the equivalent triggers (no grants, no TRUNCATE) and the report says so | S8 | P1 |
| ST-30 | SSRF: hosts resolving to 127.0.0.1, 169.254.169.254, `::1`, `fc00::/7`, IPv4-mapped IPv6, DNS rebinding (second resolve differs), redirect to internal host, empty allow-list, port not allowed, `http://` in production | S8 | P1 |
| ST-31 | ERP secret absent from API reads, logs, audit rows, sync log, exception messages, `toArray`; host change clears it; `dms:reencrypt` leaves no row under old key; previous key decrypts; `ReencryptCoverageTest` (cast-derived column list equals the expected set, one row per column survives rotation, no `Crypt::encrypt` outside casts) | S8 | P1 |
| ST-32 | Payload limits: 6 MB stream, decompressed bomb, JSON depth 17, 501 lines, qty/weight bounds, control characters, `changedAt` +11 min, out-of-order page, run cap, HTML in remarks rendered inert | S8 | P1 |
| ST-33 | Revision table and race (two workers, unique index); ERP never creates `urgent`; human edits preserved; provenance badge present in API | S8 | P2 |
| ST-34 | Mock in production refuses; Sync now 409 and 6/min; quarantine retry only SA/MG | S8 | P1 |
| ST-40 | Each §8.1 event is written once with the right actor (parametrised) | S8 | P1 |
| ST-41 | Shared phone and per-user ids (UUID collision, foreign `uploadId`, foreign `on_behalf_of`) | S8/S9 | P1 |
| ST-42 | Device binding: wrong `X-Device-Id` 401 + audit; revoke endpoint; token 24 h absolute; new login revokes old token of same device | S8 | P1 |
| ST-43 | Clock skew and `late_after_token_expiry` flags | S8 | P2 |
| ST-44 | Discard flow audit and visibility; accepted event cannot be discarded; `trip.start` not discardable while valid | S8 | P1 |
| ST-45 | Assist flow: conditions 1 to 7 of §4.6 incl. SoD, 15 min token, other device, wipe refused offline, driver confirm/dispute alert | S8/S9 | P1 |
| ST-46 | On-behalf rules (SOD-12) | S8 | P2 |
| ST-47 | Upload: oversize, wrong type, polyglot, 30 MP header refusal, EXIF absent in stored bytes, repeated `client_upload_id`, path traversal in name, `nosniff` and content type on serve | S8 | P1 |
| ST-48 | Cache Storage and IndexedDB contain no API data after logout; `no-store` on all `/api/v1`; CSP of `/app/` | S9 | P1 |
| ST-49 | Login timing and message equality, throttle, backoff, lock, denylist; no account enumeration via role error before password check | S8 | P1 |
| ST-50 | Old client version refused when minimum raised (PC-09) | S8 | P3 |
| ST-60 to ST-63 | Role administration: SOD-06, SOD-07, SOD-08 test cases of §5.3 (incl. setup mode and `dms:close-setup-mode`); race: two Super Admins confirming at once applies once | S8 | P1 |
| ST-64 | Role removed: next request denied, tokens revoked. Token lifetime: `config('sanctum.expiration')` is null; every token creation path sets `expires_at`; a token with `expires_at` null is refused; web token 10 h absolute. Idle (`AccessTokenIdleTest`, runs the real Sanctum guard, not a mock): callback runs before `last_used_at` is written, 61 min idle gives 401, 59 min passes and refreshes, Manager/SA 31 min idle gives 401, a refused request does not refresh `last_used_at`, a 24 h field token idle for 20 h still works | S8 | P1 |
| ST-65 | Plan audit: every plan-mutating route (plan create/update/allocate/submit/approve/reject/cancel, change request and decision, trip assign, trip cancel) writes a `plan.*` row in the same transaction; forcing the audit insert to fail rolls the mutation back; SoD editor check counts any `plan.%` actor, incl. a newly added action; `loading_check.recorded` and `trip.dispatch_checked` do not count as editing | S8 | P1 |
| ST-66 | SOD-18 checklist critical-flag flow and `PUT checklist-template` matrix rows | S8 | P1 |
| ST-70 | Cutover dry run on a copy: every user mapped per §3b; `admin` users to `super_admin` explicitly; planner+fleet to one `supervisor`; users without role deactivated; report lists multi-role users | S9 | P1 |
| ST-71 | After cutover: no token created before cutover works; `admin` role row has zero permissions; counts: ≥ 2 SA, ≥ 2 MG | S9 | P1 |
| ST-72 | Migration idempotency (re-run) and demo accounts absent in production | S9 | P1 |
| ST-73 | Rollback: a user given `dist_admin` after cutover has no rights after rollback; tokens revoked again | S9 | P1 |
| ST-80 | PII visibility table: MG and DA never receive phone, KTP, SIM number or photos in any endpoint (list, detail, availability, readiness, audit payloads, exports); SV/SA get masked KTP/SIM by default, reveal audited | S8 | P1 |
| ST-81 | Reveal rate limit and alert; list endpoints carry no KTP/SIM | S8 | P2 |
| ST-82 | KTP and SIM columns are ciphertext in the DB | S8 | P2 |
| ST-83 | Alert rules AL-01 to AL-14 fire and de-duplicate (PC-06) | S8 | P2 |
| ST-84 | Production boot refuses `APP_DEBUG=true`; security headers present (`HardeningTest`); post-deploy: https redirect and HSTS on the public URL | S8 | P2 |
| ST-85 | Lockout does not block a trip in progress (PC-01): after 10 failed logins a token already issued still uploads events and photos; the lock is keyed on username and IP (a failure source on another IP does not lock the driver); offline recording and PIN unlock unaffected; assist upload still possible | S8 | P2 |
| ST-90 | ZAP authenticated baseline (web and field) with no High findings | S9 | P1 |
| ST-91 | Mass assignment and type tests on new endpoints (strict booleans like SEC-01, arbitrary JSON keys like SEC-06) | S8 | P1 |
| ST-92 | Mutation endpoints throttled (SEC-05) | S8 | P2 |

Open items from the T-035 review that this plan makes release conditions: SEC-02 (triggers), SEC-07 (`APP_DEBUG`), SEC-04 (availability redaction), SEC-05 (throttles), SEC-06 (jsonb key allow-list), SEC-10 (actor on login, denied-action logging). SEC-03 (HSE reference self-asserted) stays accepted (A-11). SEC-08 (plan-change decider may be the plan builder) stays open and is accepted as A-13 unless Q-S7-6 is answered yes.

## 12. Accepted Risks
| ID | Risk | Reason | Owner | Expiry | Approval |
|---|---|---|---|---|---|
| A-01 | No MFA for `super_admin`/`manager` at go-live (if Q-S7-1 is declined) | Cost and complexity vs internal network; compensated by four-eyes, 10 h tokens, alerts AL-01..AL-03 | security-engineer | Phase 2 or 6 months after go-live | Pending |
| A-02 | ERP auth spec unknown; adapter assumes API key/bearer | Q5/OQ-7 | system-architect | ERP spec received | — |
| A-03 | Merged Supervisor role widens rights (APR-0008) | Product decision | product owner | Review after first quarter | APR-0008 (controls in §8) |
| A-04 | Bearer token and device id readable by XSS from IndexedDB (device binding detects only casual copying, T-43) | ADR-0006 decision, closed after S5 | system-architect | Revisit if native app | S5 |
| A-05 | Local data on a rooted or extracted phone (PIN brute force, 72 h cache) | Offline requirement; no server key can protect it | security-engineer | — | Pending |
| A-06 | A valid driver can enter false quantities | Inherent; detective via photos and review | Supervisor | — | Pending |
| A-07 | Collusion of two privileged persons | SoD cannot stop collusion; alerts and weekly report | Manager | — | Pending |
| A-08 | Supervisor alone can forge assist-upload records before driver confirms | §4.6 conditions make it visible | Manager | Review after 3 months of use | Pending |
| A-09 | No secrets vault; `APP_KEY` in env | Zero-cost | devops | Company vault available | Pending |
| A-10 | No malware scanner (ClamAV) installed | Re-encoding removes executable content; scanner optional | devops | — | Pending |
| A-11 | HSE reference self-asserted (SEC-03) | APR-0006 | Manager | HSE register exists | APR-0006 |
| A-12 | No independent audit role | Auditor retired in APR-0008; audit log integrity (§8.2) compensates | product owner | — | APR-0008 |
| A-13 | Plan-change decider may be the plan's own creator or submitter (SEC-08) when Q-S7-6 is declined | Not in CR-0001; decider is never the requester (SOD-04) | Manager | Review after first quarter | Pending |
| A-14 | No web idle timeout and a 12 h web token if PC-02 is declined | Product choice; compensated by four-eyes and audit | security-engineer | — | Pending (only if PC-02 declined) |

## 13. Proposed controls requiring product-owner approval (APR-0009)
CR-0001 does not ask for the controls below. They come from the threat model (§3) and ASVS L2, are kept in this plan and tagged PC-nn where they appear. Each can be approved or struck on its own; if a row is not approved, the default in the last column applies and the residual risk named there is accepted.
| ID | Control (where) | Why, in one line | Default if not approved |
|---|---|---|---|
| PC-01 | Password rules (8 chars per APR-0019, local denylist, not the username) and 15 min lockout after 10 failures, keyed on username and IP, never blocking a trip in progress (§4.1) | Online guessing is the main attack on local accounts (ASVS V2.1, V2.2) | Laravel default password rule (min 8) and the existing per-IP throttle of 10/min; no lockout |
| PC-02 | Web token 10 h absolute, idle timeout 60 min (30 min for Super Admin and Manager) (§4.2) | An unattended office PC is the likeliest session theft | 12 h web token, no idle timeout; accepted risk A-14 |
| PC-03 | KTP and SIM numbers masked by default, audited unmask, 30 unmasks/h limit (§6.2) | ID numbers are identity-theft grade; audit deters browsing | Numbers shown in full to Supervisor and Super Admin, no unmask audit or limit (columns stay encrypted at rest) |
| PC-04 | No co-crew phone in the field app; a configured Supervisor contact instead (§6.2) | Colleagues' phones are not needed for the trip and sit on every phone | Crew of the same trip see each other's phone |
| PC-05 | Retention periods (crew PII employment + 12 months, leave 24 months, photos 12 months, signatures 24 months, device data 180 days, logs 90/180 days) (§6.1, §6.4) | UU PDP expects defined retention; less data kept, less exposed | Nothing is deleted until the company sets a policy (Q-S7-3) |
| PC-06 | Weekly access report, scheduled alert engine (AL-01 to AL-14) and `security_alerts` table (§8.3) | Detective controls for collusion and abuse (A-07, A-08) need someone to be told | Only the notifications CR-0001 itself requires (privileged role change and user creation, downtime cleared, expiry edit near a trip); no scheduled engine, the audit log is read on demand; T-63 stays Medium without the report |
| PC-07 | ERP anomaly thresholds (weight or quantity, new partner, unknown location) (T-33) | ERP requests carry no human-authored content, so a bad document needs a visible hint | Provenance badge, sanitized snapshot and Manager control view only |
| PC-08 | ERP cannot set `urgent`; ERP requests are created as `normal` (T-33) | A bad or hostile ERP must not jump the queue; `urgent` needs a human reason | Priority mapped as ADR-0005 defines; the validator still sets the operational priority (FR-007) |
| PC-09 | `426 CLIENT_TOO_OLD` gate for security-critical PWA releases (T-54, SR-50) | Forces old, vulnerable clients to update | PWA update prompt only; an old client may keep running |
| PC-10 | Driver confirms or disputes assist uploads at next login (§4.6 condition 3) | Counter-check against a Supervisor forging events in a driver's name | Assist uploads stay flagged `needs_review`; Supervisor or Manager review closes them in `field_event_reviews`; A-08 rises |

## 14. Decisions and Open Security Questions
Decisions taken in this version (security-engineer; require the S7 approval record):
| ID | Decision |
|---|---|
| D-S7-1 | UQ-3: Manager and Admin do not see crew phone, KTP, SIM number or photos; Supervisor and Super Admin do, with KTP and SIM number masked by default and audited reveal (masking: PC-03) |
| D-S7-2 | Web token 10 h absolute (PC-02), 60 min idle (30 for SA/MG), abilities `web`; field token 24 h (unchanged) |
| D-S7-3 | Local denylist instead of an external breach API |
| D-S7-4 | Assist flow stores events under the original user: acceptable with the seven conditions of §4.6 |
| D-S7-5 | PIN idle 8 h accepted, plus lock after 15 min in background on cold start and a manual lock button; PBKDF2 ≥ 310,000 |
| D-S7-6 | 72 h cache retention accepted; completed trips purged 24 h after finish ack; unsent items never auto-deleted |
| D-S7-7 | Every user creation and web-role change notifies Manager and Super Admins; weekly access report (PC-06) |
| D-S7-8 | Audit and event tables become immutable through DB triggers (incl. TRUNCATE guard) and grants with a separate owner role; review state lives in `field_event_reviews` (release condition) |
| D-S7-9 | `availability` endpoint follows the `other_trip` redaction (SEC-04) |
| D-S7-10 | `integration:outbox` and settings move to `super_admin` (spec said retired `admin`) |
| D-S7-11 | The field PIN is separate from the account password; no password reuse (F3) |
| D-S7-12 | Role minimums (two Super Admins, two Managers) run in setup mode until the audited one-time command `dms:close-setup-mode` (audit `system.setup_mode_closed`) |
| D-S7-13 | Every plan mutation writes a `plan.*` audit row in the same transaction; SoD editor checks use a prefix match; read-only checks use other namespaces |
| D-S7-14 | No global Sanctum `expiration`; lifetimes are per-token `expires_at`; idle timeout in `accessTokenAuthenticationCallback` |

Open for the product owner:
| ID | Question | Default if not answered |
|---|---|---|
| Q-S7-1 | Mandatory TOTP for Super Admin and Manager at go-live? | Recommended yes; if no answer, accepted risk A-01 |
| Q-S7-2 | Weekly access report to the Manager acceptable (who reads it)? | Yes |
| Q-S7-3 | Retention of evidence photos (12 months proposed) and signatures (24 months), crew PII after leaving | Not deleted until decided |
| Q-S7-4 | May the Manager see crew **phone** (not KTP/SIM number) to call crew directly? | No |
| Q-S7-5 | Is company SSO/LDAP available? | Local accounts |
| Q-S7-6 | Should the plan-change decider also be barred from being the plan's creator or submitter (SEC-08, stricter than the CR rule)? | **No: CR rule only** (decider is not the requester). Setting `strict_plan_change_sod` exists, default off; A-13 records the residual |
| Q-S7-7 | Who is the Supervisor-contact shown to field users and who is the second Supervisor for assist (a single Supervisor cannot assist a queue of a trip they planned)? | At least two Supervisors |

## 15. Schema review: outcome and checklist
### 15.1 Outcome of the S7 review of DATABASE-SCHEMA v0.4 (shared decisions)
The review is complete. The security-relevant decisions below are shared word for word by DATABASE-SCHEMA (database-engineer), API-SPEC and ADR-0006 (system-architect) and this plan:
1. Event rows (`field_events`, `field_event_discards`, `erp_sync_run_items`) cannot be changed after they are written. Review, confirm and dispute status live in a separate mutable table `field_event_reviews`.
2. Append-only triggers (`BEFORE UPDATE OR DELETE` plus a TRUNCATE guard) on `audit_logs`, `plan_versions`, `field_events`, `field_event_discards` and the role snapshot tables. `role_change_requests` may change only its status and decision columns; its content is immutable by trigger.
3. A separate owner/migration DB role; the application role does not own the tables. Grant tests run only on PostgreSQL CI; SQLite gets equivalent triggers where possible.
4. The field PIN is separate from the account password (no reuse); ADR-0006 is amended.
5. Every plan mutation writes an audit row with a `plan.*` action in the same transaction; the SoD editor check uses a prefix match.

### 15.2 Checklist for the re-review of the revised schema
Required, or the re-review returns findings: `personal_access_tokens`: `device_id`, `expires_at` non-null for all new tokens, abilities not `*`. `field_events`: unique `(user_id, client_event_id)`, `payload_hash`, `recorded_by`, `on_behalf_of`, `assist_session_id` (RESTRICT), `late_after_token_expiry`, `received_at`, `clock_skew_ms`, status and code, with no column meant to change later; `field_event_reviews` (event, reviewer or driver, action, time, note); `field_uploads`: unique `(user_id, client_upload_id)`, owner, trip, stop; `field_event_discards`; assist session table with device, supervisor, expiry, issue time and per-device daily count; role-change table (target, requester, add/remove, reason, status, expires_at, confirmed_by) with CHECK confirmer not equal requester where feasible and content immutability trigger; role snapshot tables; `erp_connections.secret` encrypted type and not selectable by default; `crew_members.id_number`, `sim_number` sized for ciphertext; no unique or index on ciphertext; triggers of §8.2 present on every listed table including the TRUNCATE guard; owner role distinct from application role and no UPDATE, DELETE, TRUNCATE grant on the append-only tables; no plan-editor column needed (audit `plan.*` rows are the trail, indexed on plan subject and action); `security_alerts` table only if PC-06 is approved; partial unique index on ERP key; retired role rows with no permissions; no PII in `erp_sync_run_items`, `request_warnings` messages from ERP text; FK `ON DELETE RESTRICT` for audit subjects; retention columns and jobs for evidence and run tables (only if PC-05 is approved); no PII default values in migration seed data; a setup-mode flag settable only by the console command.

## Change Log
| Version | Date | Change | By |
|---|---|---|---|
| 0.6.1 | 2026-12-14 | T-048 security review F3: the rotation command is `dms:reencrypt` (was named `dms:reencrypt-secrets` in 6.3 step 3); SR-72 and ST-31 name it. | backend-engineer |
| 0.6 | 2026-12-12 | APR-0011 (product owner): Manager confirms privileged role and credential changes in addition to a second Super Admin; new permission `admin:users-view` (read), `admin:users`/`admin:roles` stay Super Admin only, `admin:role-confirm` also to Manager; §4.5, §5.1, §5.2, §5.2a, §5.3 SOD-07, T-61, T-62; closes the `v ‡` question of T-049 | backend-engineer (T-053) |
| 0.5 | 2026-12-10 | Architect review fixes F1 to F15: per-token `expires_at`, no global Sanctum expiration (§4.2); idle timeout in `accessTokenAuthenticationCallback` with test (§4.2, ST-64); separate field PIN (§4.4); matrix rows for `/trips*`, evidence, checklist template, plan-change cancel, KPI definitions, manual downtime and corrections list (§5.1, §5.1a); `‡` API-derived marks, Manager gets no settings, DA reads request types (§5.1); explicit operational permission list (§5.2a); SOD-14 relabelled HSE-01 (§5.3); SOD-08 setup mode (§4.5); assist route count and conditions (§4.3, §4.6); event immutability, `field_event_reviews`, append-only grants, owner role, `plan.*` audit and prefix match (§8.2); device binding residual Medium (T-43); cast-derived re-encrypt list (§7); alerts renamed AL-xx (§8.3); SOD-04 reduced to the CR rule, Q-S7-6 default no, conditional test fixed (§5.3); new controls collected in §13 as APR-0009 with defaults; lockout never blocks a trip in progress (§4.1); §15 schema review outcome; this log and header cleaned | security-engineer |
| 0.4 (CR-0001 draft) | 2026-12-10 | Draft submitted for the architect review (header was mislabelled 0.2): S7 re-run for CR-0001/APR-0008: STRIDE for ERP adapter, field PWA, role administration, cutover, crew PII; RBAC matrix by permission code for six roles replacing §5; SoD rules with proving tests; web vs field token rules, PIN, four-eyes, assist flow decision; PII inventory and UQ-3 decision; secrets and key rotation; audit events and alerts; ASVS L2 mapping; S8/S9 security test list; schema checklist | security-engineer |
| pre-CR 0.4 | 2026-12-04 | APR-0006: cargo rule governance (HSE reference for hazard pairs and sign-off), unknown weight blocks | security-engineer |
| pre-CR 0.3 | 2026-12-04 | T-023: RBAC rows for plans, plan changes, cargo rules and fleet master data; SoD for plan approval and change decisions; admin excluded from manager-only decisions | security-engineer |
| pre-CR 0.2 | 2026-12-04 | APR-0004: RBAC rows for Distribution validation and emergency flag; admin may not approve/validate own request | security-engineer |
| pre-CR 0.1 | 2026-12-03 | Initial plan | security-engineer |
