# ADR-0006: Driver and Helper Field App as a PWA (extends ADR-0004)

| Field | Value |
|---|---|
| Status | Proposed (needs approval record with the S5 re-approval; extends ADR-0004, does not supersede it) |
| Date | 2026-12-10 |
| Deciders | system-architect (pending human approval) |
| Related | CR-0001 CR-10 (FR-046, FR-046a..d), CR-08 (FR-025a), D-3; SYSTEM-FLOW v0.5 UF-17, AD-03, SD-05, Q-4; ADR-0004, ADR-0001; SECURITY-PLAN (S7 to review) |

## Context
CR-0001 D-3 chooses an installable PWA for drivers (supir) and helpers (kernet), offline-capable per ADR-0004, at zero cost. A native APK may follow later. Field roles have no web access; web roles do not use the field app.

Facts about the current code base: the web app is a React 19 + Vite + Tailwind SPA (ADR-0001, `frontend/src/*.jsx`); the field app is written in React with `vite-plugin-pwa` (Workbox) and the free `idb` wrapper around IndexedDB. The API is Laravel 13 with Sanctum personal access tokens, no token expiry configured (`config/sanctum.php` `expiration = null`), and routes already served under `/api/v1`. No `/driver/*` route exists yet.

Forces:
- Server is authoritative for readiness gates (FR-025a, AD-03); client time is kept as `client_at`, server time as `received_at`.
- Replay must be idempotent and ordered; a rejected event is shown, never silently dropped (FR-046c).
- Shared or lost phones: tokens and cached trip data are a risk (FR-046d).
- Mid-range Android phones and low bandwidth (NFR-001); iOS Safari 16.4 or newer for installed PWAs.
- Zero cost: no paid push service, no paid device management.

## Options Considered
### Option 1: PWA as a second Vite entry in the existing frontend package, service worker scope `/app/` (chosen)
- Pros: shares API client, labels and formatting code; one repo and one build; the service worker is scoped so it cannot touch the office web app; the field bundle stays small (no planning screens); installable.
- Cons: two entries to build and test; shared code must stay free of web-only dependencies.

### Option 2: Field screens as routes inside the existing SPA, one service worker for everything
- Pros: simplest build.
- Cons: the service worker controls the whole origin, including authenticated office pages (cache-leak risk, update coupling); larger bundle for phones; field users load code for roles they cannot use.

### Option 3: Separate frontend project and repo for the field app
- Pros: full isolation.
- Cons: duplicated API client and labels, a second pipeline to maintain for a small team.

### Option 4: Native Android APK now (React Native, Capacitor or similar)
- Pros: better background sync and push.
- Cons: contradicts D-3 (PWA first); store or sideload distribution, signing and build effort; the offline design is the same anyway. Remains a later option, and this design keeps the server contract reusable by it.

### Token options
- A: Sanctum bearer token with ability `field`, stored in IndexedDB. B: Sanctum SPA cookie session (httpOnly) with CSRF. C: short access token plus refresh token.
- B keeps the token away from JavaScript but needs CSRF handling and gives 419/401 surprises offline; C adds a refresh-token store and rotation logic for a small team. A reuses what exists (`createToken`), with limited abilities, short lifetime and a strict Content-Security-Policy as compensation. Decision below is A with device binding and a stricter CSP (confirmed by the coordinator after the S5 review; closed).

## Decision
**Option 1 with token option A.** Details:

### D1. Structure and serving
- Second Vite entry `field.html` (source `frontend/src/field/`) served under `/app/` (the route base used by UI-UX v0.2 SCR-20..26, for example `/app/trips`, `/app/queue`; the server API for the field app stays under `/api/v1/field/*`); own `manifest.webmanifest` (`name` "DMS Lapangan", `start_url` `/app/trips`, `scope` `/app/`, `display` standalone, icons 192 and 512 plus a maskable icon, theme colour); service worker file `/app/sw.js` with scope `/app/`. Web server falls back `/app/*` to `field.html`. Screens: SCR-20 trips, SCR-21 trip detail, SCR-22 check-in, SCR-23 checklist, SCR-24 start/finish, SCR-25 stop events, SCR-26 offline queue and conflicts. HTTPS is required in every environment except `localhost`.
- Build tooling: `vite-plugin-pwa` (MIT, Workbox, `injectManifest` strategy) and `idb` (ISC) for IndexedDB. Both free and open source.
- Shared modules (api client, labels, format) are imported, never copied. The field entry imports nothing from `pages/` of the office app.
- Content-Security-Policy for `/app/`: `default-src 'self'; script-src 'self'; object-src 'none'; base-uri 'none'; form-action 'self'; img-src 'self' blob: data:; connect-src 'self'; frame-ancestors 'none'`, no third-party scripts or fonts. Set by the web server (devops).
- Browser support: Android Chrome 100 or newer, iOS Safari 16.4 or newer (installed). Other browsers work online with reduced offline guarantees.

### D2. Install
Custom "Pasang aplikasi" button on the `beforeinstallprompt` event (Android); on iOS an instruction card for "Tambah ke Layar Utama". Installing is recommended, not required. On first run the app calls `navigator.storage.persist()` and shows a warning if persistence is denied or storage is low (iOS may evict data of uninstalled web apps; this is why the unsent count is always visible).

### D3. Service worker rules
1. Precache only the hashed build assets of the field entry and the app shell (Workbox precache manifest).
2. `/api/*` and every request carrying an `Authorization` header: `NetworkOnly`, never stored. The worker has no runtime cache for authenticated responses, uploads, photos or trip data. Navigation requests fall back to the cached shell, never to a cached API response.
3. The backend sends `Cache-Control: no-store` on every `/api/v1` response (middleware), as a second guard for browser and proxy caches.
4. Updates: `registerType: 'prompt'`. A new version is shown as "Versi baru tersedia, muat ulang"; it is applied only when the outbox has no item in `sending` state, so a replay is never interrupted. Old caches are deleted on activate.
5. No Background Sync dependency (Chromium only): replay is triggered by the app itself on start, on the `online` event, on foreground return and by a timer (30 s while unsent items exist). Background Sync may be added later as an enhancement.
6. Trip data for offline use lives in IndexedDB, not in Cache Storage (D5).

### D4. Authentication, token and lifetime
- Field login: `POST /auth/field-login` (rate limit 10 per minute per IP and per username). Accepts only users with the `driver` or `helper` role and an active linked crew record; others get 403 `ROLE_NOT_ALLOWED_ON_FIELD`. The existing web login rejects field-only users with `FIELD_ONLY_ACCOUNT` (field roles have no web access).
- Token: Sanctum personal access token, ability `field`, `expires_at` 24 hours from issue (absolute, not sliding), **set per token** at creation (S7 review). The global `sanctum.expiration` stays `null` or **1440 minutes or more**; a lower global value would cut field tokens short. The web idle timeout is enforced in `Sanctum::$accessTokenAuthenticationCallback` (not part of the field token rules, which have no idle timeout, only the 24 h absolute limit). Field routes require ability `field`; web routes reject tokens that only have `field`, so a stolen field token cannot call office endpoints. One active field token per user and device name; a new login revokes the previous token of the same device.
- Why 24 hours: a shift is at most about 12 hours, a late return fits, and a lost phone is exposed for at most a day. Multi-day trips re-authenticate when online.
- Offline expiry rule: the token is needed only to **send**. Recording events, viewing cached trips and saving photos work offline even after the token has expired. When the server answers 401 on replay, the app enters `needs-auth` (D9).
- Revocation: logout, deactivation, role change and cutover revocation (UF-20 step 4) invalidate tokens server-side; the device learns it on the next call.
- Token storage (decided by the coordinator after the S5 review): Sanctum bearer token in IndexedDB store `session` (not localStorage, not Cache Storage), together with `userId`, `deviceId`, `expiresAt`. Accepted residual risk: JavaScript on the page could read it, so XSS is the threat; compensating controls are the stricter CSP above (`object-src 'none'`, `base-uri 'none'`, `form-action 'self'`), no third-party scripts, React output escaping, the narrow ability, the 24-hour life and **device binding**.
- Device binding (S5 review): the app generates a random `device_id` (UUIDv4, stored in IndexedDB, never reused after a wipe) and sends it at `field-login`; the server stores it on the token record (`personal_access_tokens.device_id`, S6) and on every `/field/*` request compares the `X-Device-Id` header with the token's value; a mismatch is 401 `SESSION_EXPIRED` and is audited as a possible stolen token. A token copied off a device therefore fails from another browser unless the attacker also copies the device id, which raises the bar but does not remove the XSS risk (documented).
- Ability handling (S5 review L3): web tokens are issued with abilities `['web']` and a lifetime (set by S7), never `['*']`; field tokens with `['field']`. Middleware `abilities:field` on `/field/*` and `abilities:web` on office routes rejects `*` tokens too, so a legacy wildcard token cannot reach field routes. The same middleware protects `/integrations/*`. Cutover revokes all existing wildcard tokens (UF-20 step 4). This is new work (today `createToken` is called without abilities).
- Local unlock (S5 review M3, S7 review): at first field login the driver sets a local PIN (6 digits). The PIN is **separate from the account password** (the "reuse the password" option is removed: the password never leaves the login form and is never stored or derived on the device, and the app refuses a PIN equal to the username or an obvious sequence); its PBKDF2 hash (at least 310,000 iterations, random salt) is kept in IndexedDB. The PIN is never sent to the server. After 8 hours without use (app in background or closed) the app asks for it before showing cached trips or accepting new input; 5 wrong tries lock the app until an online password login (the queue is kept). This protects a lost unlocked phone, not a rooted one.
- Token expiry flag (S5 review M3): the server flags (`late_after_token_expiry = true`) accepted events whose `client_at` is later than the expiry of the token that recorded them, so the Supervisor can see events recorded while the app was running on an expired session; they are accepted but marked.
- Retention (S5 review M3): the trip cache is kept at most 72 hours after the last successful sync (was 7 days); unsent outbox items are never deleted automatically, but items older than 72 hours show a persistent warning "Data lama belum terkirim, kirim sekarang atau hubungi Supervisor".
- Login hardening (S5 review M6): `field-login` and the web login check the password first, with a dummy hash comparison for unknown usernames so timing and message do not reveal whether the account exists, and only afterwards report role or account problems (`ROLE_NOT_ALLOWED_ON_FIELD`, `ACCOUNT_INACTIVE`) to a caller who proved the password. Throttle per username and IP together with progressive backoff (1, 2, 4, 8 s delay after 3 failures, lock 15 min after 10), on top of the per-IP limit.

### D5. Local storage layout (IndexedDB database `dms-field`)
| Store | Content | Retention |
|---|---|---|
| `session` | token, userId, deviceId, expiresAt | until logout or wipe |
| `trips` | the user's own trips (today and next 7 days): stops, cargo, contacts, plan version, map link | refreshed on sync; entries older than 72 hours since last sync are deleted at app start; never contains other users' trips |
| `outbox` | events (below) | until acked, discarded or wiped |
| `blobs` | photo and signature binaries, keyed by upload UUID | deleted after server ack of the upload, or with the event |
| `meta` | schema version, last sync time, unsent counter cache | until wipe |

Outbox record: `seq` (auto-increment per device, defines order), `clientEventId` (UUIDv4 from `crypto.randomUUID()`), `userId`, `tripId`, `planVersion` (as last seen), `type`, `payload`, `clientAt` (ISO with offset), `status` (`pending`, `sending`, `acked`, `rejected`, `blocked`, `discarded`), `attempts`, `lastError {code, message}`, `serverResult`.

Event types: `checkin`, `checklist.submit`, `trip.start`, `stop.arrive`, `stop.complete`, `stop.depart`, `evidence.attach`, `trip.finish`. Photos and signatures are never inside a state event: they are separate upload objects (D7) referenced by an `evidence.attach` event.

### D6. Ordered, idempotent replay
1. Order is `seq` ascending, per trip strictly in order; events of different trips may be interleaved.
2. The app sends batches of up to 20 events (`POST /field/events/batch`), `Idempotency-Key` header not needed because each event has its own UUID.
3. The server processes the events of a batch sequentially inside a transaction per trip with a row lock on the trip (`lockForUpdate`; proven only on PostgreSQL, so the concurrency test runs there in CI, not on SQLite), so two devices or a double send cannot interleave. Uniqueness is **per user**: unique index on `(user_id, client_event_id)` (S5 review M1), so one user cannot probe or collide with another user's ids; a lookup of someone else's id behaves as "not found". An event whose UUID is already stored for this user returns the **stored** result (accepted or rejected) with `status: duplicate`, changing nothing. Each stored event keeps `payload_hash` (SHA-256 of the canonical payload); the same UUID with a different hash is rejected with `EVENT_ID_REUSED` for that event (F8).
   - Batch ordering across trips (F8): events are processed in the order they appear in the batch (which is `seq` order); each trip has its own sequence, and a rejection affects only later events of the **same** trip. Events of other trips in the same batch continue.
   - Every event is checked against the **current** plan version of its own trip (`plan_version` per event, not per batch); a stale version is `PLAN_CHANGED` for that event only. Different trips may carry different versions in one batch.
   - Referenced objects are verified (S5 review M1): `uploadId` must belong to the caller, the same trip and the same stop; `on_behalf_of` must be a crew member of that trip (D12); `stop_id` must belong to the trip. Any other user's or trip's id answers as not found (`TRIP_NOT_FOUND` or `rejected` with `NOT_FOUND`), never as forbidden, so ids do not leak.
4. Each event gets its own result: `accepted`, `duplicate`, `rejected` (with `code`, `message` in Indonesian) or `blocked`. The batch call itself returns 200 whenever it could be processed; 401, 403, 413, 422 and 429 are for the whole batch.
5. Server rules are those of AD-03: sender must be the assigned driver for `trip.start` and `trip.finish` (helper gets `ONLY_DRIVER_CAN_START`), plan version and plan state, downtime, eligibility, checklist, check-ins, loading check. Stop events need the trip `in_transit`. The server stores `client_at`, `received_at`, `clock_skew_ms` (from the batch `sentAt` header), `recorded_by`, `on_behalf_of`.
6. A `rejected` event is stored (status, code, payload) so the Supervisor can see it on the trip board (UF-11) and a duplicate send returns the same rejection.
7. The client stops sending later events of that **trip** after a rejection and marks them `blocked` locally (events of other trips continue). The server also answers `blocked` (`DEPENDS_ON_REJECTED_EVENT`) if such events arrive anyway.
8. Network errors and 5xx: retry with exponential backoff (5 s, 15 s, 45 s, then every 2 minutes) while the app is open; the unsent counter ("belum terkirim") stays visible.

### D7. Photo and signature upload
- Separate endpoint `POST /field/uploads` (multipart) with `client_upload_id` (UUID) so it is idempotent: the same id **for the same user** returns the existing upload (unique `(user_id, client_upload_id)`, S5 review M1). Then an `evidence.attach` event (`stopId`, `kind` `photo|signature`, `uploadId`) is replayed in order. A failed upload keeps its `evidence.attach` event queued with backoff and does not hold back state events (they carry no binaries); it does block later events only if they depend on it (none do).
- Client: photos resized so the long edge is at most 1600 px, JPEG quality 0.75 (typically 200 to 500 KB); signature canvas exported as PNG at most 600 x 300 px.
- Server limits: photo JPEG, PNG or WebP, at most 5 MB, 6 photos per stop; signature PNG, at most 200 KB, 1 per stop. Type is checked by magic bytes and by decoding the image (the content is re-encoded so embedded payloads and EXIF location data are stripped; capture time is kept from the event). The server reads the image header and refuses an image above about 25 megapixels (width x height > 25,000,000) **before** decoding, so a small file that decompresses to a huge bitmap cannot exhaust memory (S5 review M11). Files are stored on the private disk under random names, served only through authenticated, authorised routes (the URL never replaces the authentication: a signed URL is short-lived, bound to the user, and still checked by policy), with `X-Content-Type-Options: nosniff`, a fixed `Content-Type` taken from the re-encoded type (never from the client), and `Content-Disposition: attachment` for anything that is not an image. A malware scan hook runs if a scanner (for example self-hosted ClamAV) is installed; absence of a scanner is a documented risk, not a blocker.
- Local quota: warning at 50 MB of queued blobs, new photos refused at 150 MB with a "kirim dulu" message.

### D8. Server-authoritative conflicts (extends ADR-0004)
ADR-0004's `tripVersion` becomes the plan `version` carried as `planVersion` in each event. The server never trusts the client's view: a stale or invalid event is `rejected` with one of `PLAN_CHANGED`, `VEHICLE_DOWNTIME`, `VEHICLE_DOCUMENT_EXPIRED`, `CREW_DOCUMENT_EXPIRED`, `CHECKLIST_INCOMPLETE`, `CREW_NOT_CHECKED_IN`, `LOADING_CHECK_MISSING`, `TRIP_NOT_ASSIGNED`, `TRIP_NOT_FOUND`, `TRIP_ALREADY_STARTED`, `STOP_ALREADY_COMPLETED` and so on (catalogue in API-SPEC §4a). Late evidence is accepted when it refers to a stop the user legitimately recorded; a trip cancelled by the Supervisor while the driver was offline rejects new state events with `TRIP_CANCELLED`, but evidence for work already done is kept and attached with `late = true`.

### D9. Rejected and blocked events: discard or resend (resolves SYSTEM-FLOW Q-4)
A rejected or blocked event is never deleted automatically. The driver sees a conflict card with the Indonesian message and the available actions:
- **Coba lagi (resend)**, offered when the cause may have been fixed (for example after the Supervisor cleared downtime or changed the plan): the app first refreshes the trip, then re-queues the event as a **new** record with a new `clientEventId`, keeping `originalClientAt` and a link to the rejected one. The re-queued event and the blocked events after it are put back in their original relative order and sent again. The old rejected record stays for audit.
- **Buang (discard)**, offered always, but only after a confirmation dialog and a reason (`SALAH_INPUT`, `TIDAK_JADI`, `SUDAH_DITANGANI_SUPERVISOR`, `LAINNYA` with text). Discarding a rejected event also discards the blocked events that depend on it, and the dialog lists how many. The app sends a **discard notice** (`POST /field/events/discards`, idempotent by `clientEventId`) containing event ids, types, `client_at`, reason and a short summary, so the Supervisor sees on the trip board what was thrown away and why. Local copies and blobs are deleted only after the notice is acknowledged by the server (offline: kept and marked `discard pending`).
- A discard of a `trip.start` is allowed only when the trip is cancelled or the plan version changed; while the trip is still valid for the driver the start is retried, not discarded, because dropping it would leave stop data without a trip.
- Every discard and every resend is audited with user, time and reason. A driver cannot discard an `accepted` event.
- A trip whose assignment was removed (`TRIP_NOT_ASSIGNED`) offers only "Buang dengan alasan" and notifies the Supervisor.

### D10. Logout, wipe and re-authentication
- Logout (user action): if the outbox holds unsent, rejected or blocked items, the app asks first: "Ada N data belum terkirim". Choices: kirim sekarang (when online), batal, or "Hapus semua dan keluar" which requires typing a confirmation word and sends a discard notice for the lost items when online (otherwise records `wiped_with_unsent` locally for the next login and tells the Supervisor on the next contact). Then: `POST /auth/logout` (revokes the token; if offline the token is dropped locally and expires within 24 hours), delete the IndexedDB database, `caches.delete` for all caches, unregister nothing else (the shell cache holds no user data), reload to the login screen.
- Token expiry or server revocation is **not** a logout: the queue and trip cache stay. The app shows "Sesi berakhir, masuk lagi untuk mengirim data" and blocks nothing else.
- Re-authentication: the user enters the password; `POST /auth/field-login` returns a new token. The app checks that the returned `userId` equals the `userId` stored with the queue; if it differs it refuses ("Antrean ini milik <nama>") and keeps the queue untouched. Replay then resumes from the oldest unsent event.
- A different user on the same device cannot log in while another user's queue is non-empty; they get the "Antrean milik orang lain" message. **Supervisor-assisted shared-phone flow (coordinator decision, S5 review M4)**, so nothing is lost silently: (1) the Supervisor opens the device screen "Bantuan Supervisor" (a Supervisor logs in on the phone with their own web credentials through a dedicated `POST /auth/field-assist` that issues an assist token with ability `field-assist`, **scoped to this device id** and valid for **15 minutes**); (2) the app uploads the first user's queue **as that user's events but marked** with `assist_session_id` (the `field_assist_sessions` row names the Supervisor; shown in the API as `uploadedByAssist`) through `POST /field/assist/upload-queue` with the stored (still-valid-or-expired) event records; the server accepts events by the original user id only if the queued records match the user id they were created for, and flags them for review (they bypass the expired token, never the gate rules); (3) a discard notice is sent for anything the server rejects or the Supervisor chooses to drop, with reason; (4) only after the server acknowledges everything, the Supervisor confirms an **audited wipe** (`field.queue_wiped_by_assist`: device, previous user, count, Supervisor) through `POST /field/assist/wipe-confirmation` and the next user can log in. If the phone is offline, the wipe is refused (no silent loss). The assist token cannot read other data or call any other endpoint: the assist flow has **three routes** in total (the issue route `POST /auth/field-assist`, `upload-queue` and `wipe-confirmation`).
  - **Conditions (S7 review).** (a) At most **3 assist sessions per day per device** (further issue requests are refused, 409 `ASSIST_LIMIT_REACHED`). (b) The assisting Supervisor must **not have created, edited or submitted any plan of a trip in the uploaded queue** (`SOD_ASSIST_OWN_PLAN`, the same rule as the loading check); otherwise another Supervisor or the Manager assists. (c) Events whose `client_at` is **later than the issue time of the assist token** are refused, so nothing can be added to the queue after the Supervisor took the phone. (d) The previous user **confirms or disputes** every assisted upload at **next login**: the app fetches `GET /field/event-reviews?status=pending` and shows the list before anything else; an unconfirmed upload stays visibly `pending` for the Supervisor and a dispute is reported to the Supervisors and the Manager.
  - **Events are immutable.** Assisted events are stored once and never changed afterwards. The confirm or dispute decision is written to a separate `field_event_reviews` row (`kind = assist_upload`, `status = pending|confirmed|disputed`), which the API returns next to the event as a read-only `review` object (API-SPEC §5.10). The same table holds the Supervisor review of `on_behalf` events (D12), so the event row itself never needs an update.
- Deactivated account or removed role: server returns 401/403; queue is kept and shown read-only with "Akun tidak aktif, hubungi Supervisor"; no events from that user are accepted afterwards.
- Idle policy: no auto-logout while the outbox is non-empty; with an empty outbox the app wipes trip cache and session after 24 hours without use (checked at app start).

### D11. Notifications and push (deferred)
No paid push service is used. MVP: the app polls `GET /field/trips?since=` every 60 seconds while in the foreground and on `online`/`visibilitychange`, and shows a banner for plan changes, downtime notices and a changed trip. Web Push with VAPID keys (free, standard protocol; library `minishlink/web-push`, MIT) is a possible later enhancement; it needs its own ADR because of iOS limits, subscription storage and payload privacy (payloads would carry no cargo or customer data). Deferred, no cost approval needed.

### D12. Other rules
- External helper without a login (S5 review M2): the driver records check-in and stop events with `on_behalf_of = helperCrewId`; the server stores `recorded_by` (driver) and `on_behalf_of`. The server accepts `on_behalf_of` **only** for a crew member who has **no linked login** and who is assigned to **that same trip**; a crew member with a login must check in themselves (`ON_BEHALF_NOT_ALLOWED`). Every such event is flagged `on_behalf = true` and shown to the Supervisor on the trip board for review (a driver cannot check in a colleague who is not there without it being visible). `on_behalf_of` cannot be used for `trip.start` or `trip.finish`.
- Check-in and the pre-trip checklist are queued like any event and evaluated by the server; the app shows the readiness gate state it can compute locally (checklist done, who checked in) but the server decides.
- Clock: `client_at` is shown to the Supervisor as reported; `clock_skew_ms` above 5 minutes is flagged. The server never orders by `client_at`.
- Data scoping: field endpoints return only trips where the user is assigned (driver by `trips.driver_id`, helper and driver by `trip_crew`); anything else is `404 TRIP_NOT_FOUND` ("Perjalanan tidak ditemukan"), never 403, so ids do not leak. Refinement (S5 review M5): a user who **had** an assignment on that trip in the past (removed by a plan change) still gets `TRIP_NOT_ASSIGNED` for their own events, so a driver whose queued events arrive after reassignment sees a clear conflict; every other user gets `TRIP_NOT_FOUND`. Trip, stop and upload ids exposed to the field app are UUIDv7 or random UUIDs, never sequential integers, so they cannot be enumerated.
- Device and session control (S5 review, missing endpoints): `GET /field/session` returns the caller's device and token state; a Supervisor or Super Admin can revoke a field device with `POST /admin/field-devices/{deviceId}/revoke` (lost phone), after which the next call answers 401 `SESSION_EXPIRED` and the queue stays on the device until it is uploaded through the assist flow.

## Consequences
### Positive
- Works offline with no data loss and no duplicate events; every conflict is visible and traceable.
- The service worker cannot expose authenticated data; the field token cannot reach office endpoints.
- Zero cost; the same server contract can serve a later native app.
- The office app and field app release independently.

### Negative / Trade-offs
- Two build entries and one more test suite (offline, install, wipe).
- A bearer token in IndexedDB is exposed to XSS; accepted with compensating controls (strict CSP, device binding, ability scope, 24 h life); decision closed.
- No push in MVP: drivers learn of plan changes when the app is open or polls.
- iOS storage eviction and Safari quirks remain a risk; mitigated by install, `persist()` and the visible unsent counter.
- Unencrypted local copies of the driver's own trip data (contacts, quantities) exist on the phone until logout or 72 hours after the last successful sync (S7 review: the earlier 7 days is withdrawn; 72 hours is the single value, as in D4 and D5 and in the database schema); WebCrypto would not help because the key would sit on the same device. Device screen lock is a procedural control.

### Follow-up Actions
- [ ] security-engineer (S7): review D3, D4, D7, D10 (token storage is decided: bearer in IndexedDB with device binding); add field-device threats (lost phone, shared phone)
- [ ] database-engineer (S6): `field_events` (unique `client_event_id`, status, code, `client_at`, `received_at`, `clock_skew_ms`, `recorded_by`, `on_behalf_of`, payload hash), `field_uploads`, `field_event_discards`, token `expires_at` usage, trip `version`
- [ ] backend-engineer: field endpoints, start-gate service (AD-03), `no-store` middleware, ability middleware, image re-encoding
- [ ] frontend-engineer: field entry, service worker, outbox, conflict UI, wipe and re-auth flows
- [ ] ui-ux-designer: conflict card, unsent counter, install prompt, re-auth modal, discard dialog texts (Indonesian)
- [ ] qa-engineer: Playwright offline scenarios and the tests below
- [ ] database-engineer (review): `personal_access_tokens.device_id`, unique `(user_id, client_event_id)` and `(user_id, client_upload_id)`, `payload_hash`, flags `on_behalf`, `late_after_token_expiry`, `assist_session_id` (S7-07, replaces `uploaded_by_assist`), past-assignment history
- [ ] backend-engineer (review F3, F8, F9, F10): `abilities` middleware for `/field/*`, `/integrations/*` and office routes with tests in both directions (field token on web route and web token on field route are refused; `*` tokens refused on field routes); ability and role work is new and large (S8)
- [ ] database-engineer (S7 review): `field_events` rows are insert-only (no UPDATE, enforced by a trigger or policy); review, confirm and dispute state in `field_event_reviews`; assist session counter per device and day
- [ ] backend-engineer (S7 review): `SOD_ASSIST_OWN_PLAN` check by `plan.*` audit prefix match; assist token device scope, 15 min, 3 per day per device; refuse `client_at` after the assist issue time; per-token `expires_at`
- [ ] Update ADR-0004 status line to "Extended by ADR-0006" (outside this task's file scope; coordinator)

## Compliance / Verification
- Playwright offline emulation: record arrival, quantity and photo offline, reconnect, send twice; server stores each event once and the app shows 0 unsent (CR-10 scenario "Offline events replay exactly once").
- Test that after a full session Cache Storage contains no URL under `/api/` and no response with trip data; test that `/api/v1` responses carry `Cache-Control: no-store`.
- Logout test: IndexedDB database and all caches are gone; with unsent items the dialog appears first.
- Re-auth test: token expired, queue kept, same user resumes, different user refused.
- Start-gate matrix tests per AD-03 branch; helper start returns 403 `ONLY_DRIVER_CAN_START`; other driver's trip returns 404.
- Discard and resend tests per D9, including that a discard notice is recorded and visible to Supervisors.
- Upload tests: oversize, wrong type (renamed file), EXIF stripped, repeated `client_upload_id` returns the same upload.
- Ability test: a `field` token calling an office endpoint gets 403, a `web` token calling `/field/*` gets 403, a `*` token on `/field/*` gets 403.
- Device binding test: a valid token with a different `X-Device-Id` gets 401.
- ID isolation tests: user B sending user A's `client_event_id`, `uploadId` or a foreign `on_behalf_of` gets not-found or rejection with no data; same `client_event_id` from two users does not collide.
- Login tests: unknown user and wrong password take comparable time and give the same message; role error appears only after a correct password; progressive backoff and lock.
- Shared-phone test: another user's non-empty queue blocks login; assist flow uploads, notices and wipes with audit; wipe refused while offline. S7 additions: fourth assist session of a device in a day refused; plan-builder Supervisor refused (`SOD_ASSIST_OWN_PLAN`); event with `client_at` after the assist issue time refused; token of another device or after 15 min refused; driver confirm and dispute at next login write `field_event_reviews` rows and leave the event row unchanged.
- PIN test: the PIN is not derived from or equal to the password, and no network call carries it.
- Retention test: items older than 72 h show the warning and are never deleted automatically.
- Image test: a 30 MP image (small file) is refused before decode.

## Change Log
| Date | Change |
|---|---|
| 2026-12-10 | **S7 review alignment** (security and schema reviews): field PIN is separate from the password, "reuse the password" removed (D4); per-token `expires_at`, global Sanctum expiration null or at least 1440 (D4); assist flow conditions: driver confirms or disputes at next login, 3 sessions per day per device, `SOD_ASSIST_OWN_PLAN`, `client_at` after issue refused, device-scoped 15 min token, route count fixed to three (D10); events immutable, review state in `field_event_reviews` (D10, D12); trip-cache retention settled at 72 hours, the 7 days in Consequences removed |

## Review Fixes (S5 review, security-engineer and backend-engineer, 2026-12-10)
Token stays a bearer in IndexedDB with device binding and stricter CSP (D1, D4); M1 per-user unique ids and ownership checks (D6); M2 on-behalf rules (D12); M3 local unlock, retention 72 h, late-after-expiry flag (D4); M4 Supervisor-assisted shared-phone flow (D10); M5 past-assignment rule and non-sequential ids (D12); M6 login hardening (D4); M11 25 MP limit, nosniff, fixed content type (D7); L3 abilities and wildcard rejection (D4); F8 payload hash, per-trip blocking, batch order, per-event plan version (D6); device revoke endpoint (D12).
