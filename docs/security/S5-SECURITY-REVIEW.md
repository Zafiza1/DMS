# S5 Security Review (T-089): ERP pull integration and field app (driver/helper PWA)

- Date: 2026-12-19
- Reviewer: security-engineer (independent; did not write the code)
- Reviewed: `main` at `d75fb58`
- Requirements: SECURITY-PLAN SR-30..SR-34, SR-41..SR-48, ST-30..34, ST-41..48, ST-90, ST-91 (`docs/security/SECURITY-PLAN.md`); ADR-0005 (`docs/adr/ADR-0005-erp-pull-adapter.md`); ADR-0006 (`docs/adr/ADR-0006-driver-helper-pwa.md`)

## Method

Read (targeted, not whole-repo):

- ERP: `config/erp.php`; `Integrations/Erp/Security/*` (`ErpUrlPolicy`, `ErpIpGuard`, `ErpTargetGuard`, `HostResolver`, `PinnedTarget`, `GuardedErpHttp`, `BoundedPayload`, `ErpMockGuard`, `ErpConnectionSettings`, `ErpConnectionProblem`); `Http/*Controller`, resources, policies; `Sync/ErpRunRegistry`, `ErpDocumentProcessor`, `ErpStatusReport`; `Mapping/ErpPayloadMapper`; `Models/ErpConnection`; `ErpAdapterResolver`; `Console/RunErpSync`.
- Field backend: `Field/Auth/*` (controller, `FieldDeviceService`, `EnforceDeviceBinding`, `ClientVersionGate`, `FieldAuthenticate`), `Events/*` (controller and `FieldEventProcessor`), `Uploads/*` (service, `PolyglotScanner`, evidence controller, policy), `Assist/*`, `Reviews/*` controllers and policy; `TokenIssuer`; `config/sanctum.php`, `config/session.php`.
- Field frontend: `frontend/src/field/sw.js`, `register.js`, `session.js`, `pin.js`, `fieldApi.js`, `constants.js`, `field.html`, login/PIN/assist inputs; `frontend/src/api/client.js`.
- Deploy: `deploy/gcp/nginx.conf`, `Dockerfile` (env), `php.ini`, `deploy/README.md`.

Ran (isolated worktree):

| Command | Result |
|---|---|
| `phpunit --filter 'Erp(Ssrf\|PayloadLimits\|MockGuard\|Secret\|ConnectionSecret\|Endpoints)Test'` | 103 tests, 373 assertions, passed |
| `phpunit tests/Feature/Field` | 117 tests, 1065 assertions, passed |
| `vitest run` on `sw`, `session`, `pin` field tests (and the ERP screen tests) | 26 tests passed |
| Boot script issuing synthetic requests through the HTTP kernel (not committed) to capture response headers, CORS and error bodies | see "ZAP-equivalent manual checks" |

Not run: the full backend suite, e2e/Playwright, any dynamic scan.

## ST-90: ZAP authenticated baseline was NOT run

OWASP ZAP and Docker are not installed on this machine (`which zap.sh zap-baseline.py docker` finds nothing) and there is no staging URL reachable from here. ST-90 therefore stays OPEN. Nothing in this report may be read as a ZAP result.

Recommended run (needs Docker and a staging URL with seeded users; run once as the web Supervisor and once as a Driver):

```
# 1. get tokens
WEB=$(curl -s -X POST $BASE/api/v1/auth/login -H 'Content-Type: application/json' -d '{"username":"<sup>","password":"<pw>"}' | jq -r .token)
FIELD=$(curl -s -X POST $BASE/api/v1/auth/field-login -H 'Content-Type: application/json' -d '{"username":"<drv>","password":"<pw>","device_id":"<uuid>"}' | jq -r .token)

# 2. baseline with the token injected on every request and a rule config
docker run --rm -v "$PWD/zap:/zap/wrk:rw" -t ghcr.io/zaproxy/zaproxy:stable \
  zap-baseline.py -t $BASE/ -c zap-baseline.conf -J zap-web.json -r zap-web.html -m 5 \
  -z "-config replacer.full_list(0).description=auth -config replacer.full_list(0).enabled=true \
      -config replacer.full_list(0).matchtype=REQ_HEADER -config replacer.full_list(0).matchstr=Authorization \
      -config replacer.full_list(0).regex=false -config replacer.full_list(0).replacement='Bearer '$WEB"
# repeat with -t $BASE/app/ , -r zap-field.html and the field token plus an X-Device-Id replacer rule
```

`zap-baseline.conf`: `FAIL` for rules 10038 (CSP header not set), 10020, 10021, 10035, 10098 (cross-domain misconfiguration); `WARN` for the rest. For the API surface also run `zap-api-scan.py` once an OpenAPI export of `docs/api/API-SPEC.md` exists (none exists today). Pass criterion for ST-90: no High; with the CSP finding S5-01 fixed, rule 10038 must be clean for `/` and `/app/`.

## ZAP-equivalent manual checks (static plus synthetic requests)

| Check | Observed | Evidence |
|---|---|---|
| Security headers on the shell and API | nginx sets `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy`, HSTS (no `includeSubDomains`), `Permissions-Policy` for every location (server-level `add_header`, no location-level override). No `Content-Security-Policy` anywhere (S5-01). | `deploy/gcp/nginx.conf:26-30` |
| Cache headers | Office API and error responses: `Cache-Control: no-cache, private` (not `no-store`). Field success responses and field 401: `no-store`. Evidence images: `private, no-store`. (S5-02) | Header capture; `EnforceDeviceBinding`; `TripEvidenceController.php:35` |
| CORS | `Access-Control-Allow-Origin: *` on every API response; preflight answered 204 for any origin with `authorization` allowed. Credentials are off. (S5-04) | Header capture; `config('cors')` is the framework default (no `config/cors.php`) |
| Cookies | The API sets none (no `Set-Cookie` in any captured response); auth is a bearer token. Session config for production: `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, `http_only=true`, `same_site=lax`. | `Dockerfile:44`; `config/session.php:172-202` |
| Error bodies | 401, 404 and a 500 return only the envelope `{error:{code,message,details,correlationId}}`; no class, path or SQL. `APP_DEBUG=false` in the image, and the app refuses to boot with debug on in production. `expose_php=Off`, `server_tokens off`. | Header capture; `Dockerfile:42`; `deploy/README.md:23,45`; `php.ini:1`; `nginx.conf:15` |
| Service worker scope | Only `/app/` shell and hashed assets are precached; `/api/*`, non-GET, cross-origin and any request with `Authorization` are not intercepted. | `frontend/src/field/sw.js:28-47` |
| `dangerouslySetInnerHTML`, `innerHTML`, `eval` in `frontend/src` | none | grep |

## Requirement status (summary)

| Test | Status | Basis |
|---|---|---|
| ST-30 SSRF | Pass at unit/real-handler level | 17 tests in `ErpSsrfTest`, plus `ErpRealHandlerTest` (pin used, redirect not followed, oversize cut off). But no adapter calls `GuardedErpHttp` yet (S5-11). |
| ST-31 secret | Pass | Hidden/encrypted cast, no secret in API, audit whitelist, discarded on host change; 103 ERP tests pass. |
| ST-32 payload limits | Pass | 6 MB wire cap during receive, gzip inflated in 4 KB slices with the same cap, depth 16, 500 lines, field maps. |
| ST-33 revisions | Pass (read) | `ErpDocumentProcessor` decision table, unique key, stored plus parked revision. |
| ST-34 mock in production, rate limit, retry roles | Pass | `ErpMockGuard` fail-closed; `erp-sync` 6/min; retry needs `erp:quarantine-retry` (SA, Manager). |
| ST-41..46 field auth, replay, discards, assist, on-behalf | Pass | 117 field tests; code read below. |
| ST-47 uploads | Pass | Type from bytes, header-first pixel cap, polyglot scan, GD re-encode (drops EXIF), private disk, random names, `nosniff`, fixed type, sandbox CSP on serve. |
| ST-48 caches, `no-store`, CSP | **Fail** | S5-01, S5-02. SW and logout wipe pass. |
| ST-90 ZAP | **Not executed** | See above. |
| ST-91 mass assignment / arbitrary JSON keys | **Partial** | S5-03. |

## Findings

| ID | Severity | Area | Finding | Evidence | Recommendation |
|---|---|---|---|---|---|
| S5-01 | High | Field app / headers (ST-48, T-42) | No Content-Security-Policy is sent for `/app/` or for the office SPA. ADR-0006 D1 mandates `default-src 'self'; script-src 'self'; object-src 'none'; base-uri 'none'; form-action 'self'; img-src 'self' blob: data:; connect-src 'self'; frame-ancestors 'none'` "set by the web server (devops)" and ADR-0006 accepts the bearer token in IndexedDB only because of this compensating control. The shipped nginx config has no CSP at all, so an XSS in the field app exposes the 24 h token and the stored trip/queue data, and ST-48 and T-42 are unmet. `field.html` has no inline script, and the build emits external module scripts, so the policy is deployable as written. | `deploy/gcp/nginx.conf:25-30,48`; ADR-0006:50 and 150; SECURITY-PLAN T-42 (line 86), ST-48 (line 483) | Add the ADR header at `location /app/` (repeat the other `add_header` lines there: a location-level `add_header` drops the server-level ones) and an office CSP (script-src 'self'). Add a test that fetches `/app/` and asserts the header equals ADR-0006 D1 (SECURITY-PLAN line 455). Treat as a release blocker for the field PWA. |
| S5-02 | Medium | API caching (ST-48, ADR-0006 D3.3) | ADR-0006 D3 rule 3 and ST-48 require `Cache-Control: no-store` on every `/api/v1` response "(middleware)". No such middleware exists: office responses and all error responses carry `no-cache, private`. On field routes `no-store` is added by `EnforceDeviceBinding` only for responses that return normally, so errors rendered by the exception handler (422, 403, 409, 429) lack it unless the thrower passes the header itself (inferred from the code path; only the 401 on a field route was captured, and it does carry `no-store`). Office JSON (requests, crew, plans) can therefore sit in the browser disk cache of a shared PC; the SW is not involved (it never touches `/api/`). | Header capture (401/404/500: `no-cache, private`); `EnforceDeviceBinding.php` (`$response->headers->set` after `$next`); no `no-store` in `bootstrap/app.php` or `ErrorRenderer` | Append a small middleware to the `api` group (and set the header in `ErrorRenderer`) that sets `Cache-Control: no-store` unless a route already set a stricter value. Add the ST-48 assertion over the route list. |
| S5-03 | Medium | Field events (ST-91, SEC-06) | `validatedPayload()` validates the keys it knows but returns the raw `$payload`, and `store()` persists `$ctx['payload']`. Unknown keys, and any payload at all for `checkin`, `trip.start`, `trip.finish` (rules `[]`), are stored as sent (up to the 1 MiB body cap per request, 60 requests/min per user) and returned verbatim to Supervisors/Managers by `GET /trips/{trip}/events`. This is the "arbitrary JSON keys" case ST-91 asks to refuse: storage bloat, and attacker-chosen content shown in the review screen (React escapes it, but any other consumer will not). | `FieldEventProcessor.php:317-348` (`return $payload`), `:352-365`, `:118`; `TripEventController.php:39` | Return `$validator->validated()` from `validatedPayload()` and store that (empty array for types with no payload); hash the validated form. Add a test that an extra key is dropped. |
| S5-04 | Low | CORS | Default framework CORS config: `Access-Control-Allow-Origin: *` for `api/*`, all methods and headers, for any origin including `/auth/login` and `/auth/field-login`. Credentials are off and auth is a bearer token, so a hostile site cannot ride a session, but it can drive the login endpoints from visitors' browsers (lockout is per username+IP) and read any response if it holds a token. The API is same-origin behind nginx, so CORS is not needed. | `config('cors')` dump; no `config/cors.php` | Publish `config/cors.php` with `paths => []` (same-origin only) or the explicit app origin. |
| S5-05 | Low | Field events (SR-43) | `client_at` has no lower bound and the skew warning compares `sentAt` (client-supplied) with the server clock, so a modified client can send `sentAt = now` with a back-dated `client_at` and no `CLOCK_SKEW` warning. `client_at` becomes `actual_depart_at`, `arrived_at`, check-in time and so on (future values are clamped, past values are not). `received_at` is stored, so it is detectable after the fact. | `FieldEventController.php:33`; `FieldEventProcessor.php:75,116,181` | Flag (or reject) `client_at < received_at - TRIP_RETENTION (72 h)` and report the delta (`received_at - client_at`) in the Supervisor review view. |
| S5-06 | Low | Uploads | (a) Upload does not check trip/plan status: a cancelled or closed trip still accepts photos. (b) The per-stop limit (6 photos, 1 signature) is shared by all crew and there is no delete, so one crew member can exhaust it. (c) A 25 MP PNG/WebP decodes to roughly 100 MB or more in GD; with `memory_limit=256M` the pre-check passes a few concurrent decodes, at 120 uploads/min per user an authenticated crew member can create CPU and memory pressure. | `FieldUploadService.php:57-96,174,220`; `deploy/gcp/php.ini:2`; `routes/api.php:70` | Refuse uploads for terminal trips; lower the pixel cap to about 12 MP (client resizes to 1600 px anyway) and the route throttle to about 30/min; let the owner replace an unattached upload. |
| S5-07 | Low | Assist | `auth.device_mismatch` is written on every mismatching request with an assist token, with no dedupe (the field middleware dedupes to one row per token per 5 minutes). | `EnforceAssistToken.php:36` | Reuse the `Cache::add` dedupe from `EnforceDeviceBinding`. |
| S5-08 | Low | ERP audit | A manual "Sync now" writes no audit row; the only trace is `erp_sync_runs.triggered_by`. Connection save, test and quarantine retry are audited. | `SyncController.php:35-57` | Add `AuditLogger::record('erp.sync.triggered', $run, ...)` with the run id. |
| S5-09 | Low | ERP quarantine retry | Retry rewinds the single cursor to the failure's `cursor_before`, so one retry can cause the next run to re-read the whole window (bounded by `max_documents` 2000, idempotent by revision). Retry is limited to 30/min and to SA/Manager, so it is a load nuisance, not a bypass. | `SyncController.php:119-134`, `ErpRunRegistry::rewind` | Optionally batch retries and rewind once to the minimum `cursor_before`; no security change needed. |
| S5-10 | Low | Field app, shared phone | The field login field uses `autoComplete="current-password"`, so a browser or the OS may offer to store a driver's password on a phone that ADR-0006 treats as shared. The assist form correctly uses `autoComplete="off"`. | `frontend/src/field/pages/LoginPage.jsx:59,63`; `AssistPage.jsx:54-57` | Use `autoComplete="off"` (password) on the field login too. |
| S5-11 | Info | ERP SSRF scope | Only the mock adapter exists; `GuardedErpHttp`, `ErpTargetGuard` and the IP guard are fully tested but not yet called by any adapter. The controls (allow-list incl. empty-denies-all, canonical URL parse refusing user info/query/odd IPv4 forms, request-time single DNS resolve with every A/AAAA record checked, `CURLOPT_RESOLVE` pinning, `allow_redirects=false`, 3xx treated as failure, TLS verify forced on, `proxy=''`, 6 MB wire cap during transfer, gzip slice-wise cap, JSON depth 16, no ERP text in exceptions) read correct. RFC 1918 is allowed by design. | `ErpAdapterResolver.php:10,20`; `GuardedErpHttp.php:95-106`; `ErpIpGuard.php:140-146` | Re-review when the real connector lands (OQ-7); require that it can only reach HTTP through `GuardedErpHttp` (add an architecture test that bans `Http::` and `curl_*` under `Integrations/Erp` outside `Security/`). |
| S5-12 | Info | ERP deployment | `ERP_ALLOWED_HOSTS`, `ERP_DRIVER` and `ERP_ALLOW_MOCK_IN_PRODUCTION` are not in `deploy/README.md` or the Dockerfile env. Behaviour is fail-closed (empty list denies all; mock refused in production, `403 ERP_MOCK_IN_PRODUCTION`, scheduled command exits with a critical log), but the operator has no checklist entry. HTTP is allowed only when `app()->environment('local')`. | `config/erp.php:14,18`; `ErpMockGuard.php`; `deploy/README.md` | Add the three variables to the production env table and to the go-live checklist. |
| S5-13 | Info | Field device binding | `X-Device-Id` is a client-chosen UUID returned by `/field/session` and stored in IndexedDB beside the token, so binding stops token replay from a different browser only if the attacker lacks the id; it is not a cryptographic proof of device possession. This matches ADR-0006 D4 (accepted), listed here for the record. | `EnforceDeviceBinding.php`; `FieldDeviceService::issue` | None; consider WebAuthn/DPoP only if the threat model changes. |
| S5-14 | Info | Field PIN | The PIN lock is a UI gate: the PBKDF2 hash (310,000 iterations), the failure counter and the bearer token all live in the same IndexedDB, so anyone with storage access can read the token directly or edit the counter. Server-side controls (24 h token, device revoke) are what bound the damage. As ADR-0006 D4 states. | `pin.js:34-58`; `session.js:49` | None. |
| S5-15 | Info | Logout offline | Offline logout deletes local data but cannot revoke the token; it stays valid server-side until its 24 h expiry. | `session.js:67` | Queue a best-effort `/auth/logout` for the next online moment before wiping, or accept as documented. |
| S5-16 | Info | Assist trust | `wipe-confirmation` checks that the server holds a result for each id the client lists, but the list is supplied by the Supervisor's client: a modified client could omit queue items. Mitigations in the design: events uploaded under assist are `needs_review`, the driver confirms or disputes at next login, managers are notified for risky wipes. | `FieldAssistController.php:104-122`; `FieldAssistService::confirmWipe` | None beyond the design; keep the review notification mandatory. |
| S5-17 | Info | ERP secret trimming (unverified) | The global request trimming applies to string inputs; if `secret` is not exempt, edge whitespace of an ERP key is silently removed. Not run. | `bootstrap/app.php` (no `trimStrings(except: ...)`) | Exempt `secret` or document. |

Counts: High 1, Medium 2, Low 7, Info 7.

## Area notes (verified, no finding)

- Field auth: one failure text for unknown user and wrong password, dummy-hash check, lockout and backoff per username+IP in scope `field`, separate limiter `field-login`, role and active-crew check, revoked device refused before a token is issued, one token per user+device (unique index), 24 h absolute expiry set per token, no global Sanctum expiry. Token ability is exactly `field`; `abilities:field` refuses `web` and `*` (matrix tests). Device mismatch is 401 `SESSION_EXPIRED` and audited (deduped), does not revoke the real session. Revoked device or user no longer driver/helper deletes the token. Password change keeps the current token and deletes the others.
- Event batch: max 20 events per request and 1 MiB; one transaction per event under the trip row lock; replay by `(user_id, client_event_id)` with payload hash (`EVENT_ID_REUSED` on a changed payload); an event for a trip the caller is not on is `TRIP_NOT_FOUND` and stores nothing; later events of a trip after a rejection are `blocked`; per-type permission, plan version match, trip state, on-behalf only for no-login crew on the driver's own trip and never start/finish/checklist; discards cannot touch accepted events and a still valid `trip.start` cannot be discarded; `GET /field/events/{id}` is scoped to the caller.
- Supervisor assist: needs the Supervisor's own password (same lockout), `field:assist`, no forced password change, driver must be a known user on that device, 3 sessions per device per day, SoD against plans the supervisor created, submitted or edited (re-checked at upload), 15 minute token with exactly `field-assist`, session, device and revoke checks on each call, token deleted on wipe confirmation, `client_at` after issue refused.
- Evidence read: policy `trip:evidence-view` is checked before any lookup, fixed stored content type, `nosniff`, `private, no-store`, sandbox CSP, never served by nginx directly.
- Service worker: no runtime caching, precache of shell and hashed assets only, old caches deleted on activate, update applied only on request. Logout and user switch wipe IndexedDB and every Cache Storage entry.

## Verdict

APPROVE WITH CHANGES. The ERP controls and most of the field-app server logic match SECURITY-PLAN and ADR-0005/0006 and are well tested. Before the field PWA goes to real devices: fix S5-01 (CSP, release blocker) and S5-02/S5-03; ST-90 must still be run on staging. Low and Info items can follow.
