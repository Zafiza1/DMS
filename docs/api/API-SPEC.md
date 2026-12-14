# API Specification: DMS Internal API

| Field | Value |
|---|---|
| API version | v1.0.0-draft (`/api/v1`) |
| Document version | 0.8-draft, S7 review alignment (see §8) |
| Status | Frozen direction (approved via APR-0002); v0.8 adds CR-0001 / APR-0008 changes and is Draft / In review until the S5 re-approval; openapi.yaml to be generated at Stage 8/9 |
| Base URL | `/api/v1` (same host as SPA) |
| Owner | backend-engineer |
| OpenAPI file | ./openapi.yaml (to be generated at Stage 8/9) |

## 1. Overview
REST API for the DMS office SPA (Super Admin, Manager, Supervisor, Admin) and the driver/helper field app (PWA, ADR-0006). DMS pulls ERP documents itself (ADR-0005); external systems (Asset_Tracker, later ERP push-back) use `/api/v1/integrations/*` and the outbox (ADR-0003).

**Roles in this document (CR-0001 §3b).** Permission columns written in the v0.7 tables below use the retired roles (`requester`, `approver`, `planner`, `fleet_coordinator`, `warehouse`, `auditor`, `admin`). Read them through this mapping until S8 rewrites the policies: `planner` and `fleet_coordinator` = `supervisor` (plus `manager` where listed); `admin` (system administrator) = `super_admin`; `requester`/`approver` = no role (endpoints retired, see §5.1); `auditor` = `super_admin` and `manager`; `warehouse` = none until the warehouse module. Rows marked **(CR-0001)** use the new roles directly and win over this mapping. **(S7 review alignment)** The live rows of §5.2a, §5.3, §5.4 (vehicle and crew), §5.5 to §5.9 were rewritten to the §3b roles (DA = `dist_admin`, SV = `supervisor`, MG = `manager`, SA = `super_admin`); no live row names the retired `admin` role any more. Where this document and the permission matrix of SECURITY-PLAN §5.1 differ, the matrix is authoritative.

**Migration to `/api/v1` (state of the code).** The routes are already served under `/api/v1` (`apiPrefix: 'api/v1'` in `backend/bootstrap/app.php`; the SPA client calls `/api/v1${path}`; T-020). No path migration is needed, and the paths in the tables below are relative to that prefix. CR-0001 changes stay inside v1: new endpoints and new optional fields are additive; the endpoints removed by CR-0001 (`POST /requests/{id}/decide`, `POST /requests/{id}/emergency-approve`, the `is_emergency` and `emergency_reason` request fields) answer `410 ENDPOINT_RETIRED` / are ignored for one release, then are deleted. The SPA and API deploy together, so no external consumer is broken. The existing validation envelope (Laravel `{message, errors}`) is kept next to the new `error` envelope for one release (see §4).

## 2. Conventions
- JSON, UTF-8. **Responses** use `camelCase` fields; **request bodies** use `snake_case` (Laravel validation keys), e.g. `emergency_reason`, `items[].cargo_class`, `locations[].time_window_start`
- Routes are served under `/api/v1` (T-020, APR-0005 D-09)
- Timestamps ISO 8601 UTC; display TZ Asia/Jakarta
- IDs: UUIDv7 internally; human numbers (`DR-000123`) exposed as `code`
- Pagination: cursor-based `?cursor=&limit=`. **As implemented today** (Laravel `cursorPaginate`, S5 review F2): the response is `{data: [...], links: {first, last, prev, next}, meta: {path, per_page, next_cursor, prev_cursor}}`; clients read `meta.next_cursor` (snake_case, as in the request-list row of §5.1) or follow `links.next`. The `meta.nextCursor` spelling of v0.1 is not used. New list endpoints of CR-0001 use the same shape; no wrapper is introduced. Lists that are small and bounded (checklist template, roles) return `{data: [...]}` only.
- `Idempotency-Key` header required on POST creates
- Filtering: `?status=`, `?type=`, `?departmentId=`, `?priority=`, `?dueBefore=` etc. per resource
- **(CR-0001)** Filters are query parameters, comma lists mean OR within a filter and AND across filters; unknown filter values answer 422 `VALIDATION_FAILED` with the field named.
- **(CR-0001)** Weight is in kg. Any `volume`, `volume_m3` or `capacity_volume_m3` field in a request body is **ignored** (not validated, not stored, not echoed); responses no longer contain volume fields (FR-014, CR-13). The database columns stay, deprecated.
- **(CR-0001)** Client UUIDs (field app events, uploads) are UUIDv4 strings generated on the device and are the idempotency key of that object.

## 3. Authentication & Authorization
- Sanctum bearer token. **(CR-0001)** Roles: web `super_admin`, `manager`, `supervisor`, `dist_admin` (shown as Admin); field-only `driver`, `helper`. Retired and kept without permissions: `admin`, `planner`, `fleet_coordinator`, `requester`, `approver`, `warehouse`, `auditor`.
- **(CR-0001)** Token abilities: `web` (office endpoints) and `field` (only `/auth/logout`, `/auth/me` and `/field/*`); a `field` token on an office endpoint answers 403 `FORBIDDEN`. `POST /auth/login` refuses field-only users (403 `FIELD_ONLY_ACCOUNT`); `POST /auth/field-login` accepts only users with `driver` or `helper` (403 `ROLE_NOT_ALLOWED_ON_FIELD`). Field tokens expire after 24 hours; web tokens are issued with abilities `['web']`, never `['*']`, and an absolute lifetime of 10 hours (SECURITY-PLAN §4.2). Middleware `abilities:field` on `/field/*` and `abilities:web` on office and `/integrations/*` routes reject wildcard tokens too (S5 review L3, F10). **New work:** today `createToken` has no abilities and `sanctum.expiration` is null; roles, abilities and policies in this document are new (S8, large), with tests that a field token is refused on web routes and a web token on field routes (F3).
- **Device binding (S5 review):** `field-login` sends a random `device_id`; the server stores it with the token and every `/field/*` request must send the same value in header `X-Device-Id`; a mismatch is 401 `SESSION_EXPIRED` and audited.
- **Login hardening (S5 review M6):** both login endpoints compare the password (dummy hash for unknown users) before reporting any role or account problem, and throttle per username + IP with progressive backoff on top of the per-IP limit.
- Permissions enforced server-side via policies; **(CR-0001)** drivers and helpers only access trips they are assigned to; other trips answer 404 `TRIP_NOT_FOUND`.
- Separation of duties is enforced server-side per user and record (CR-0001 §3b): a request cannot be validated by its enterer, completer or submitter (403 `SOD_OWN_ENTRY`, `SOD_OWN_COMPLETION`); a plan cannot be approved by its creator, editor or submitter; a loading check cannot be recorded by the plan's builder (`SOD_LOADING_CHECK`); nobody changes their own roles (`SOD_OWN_ROLE`).
- **Token lifetime (S7 review).** Expiry is set **per token**: `expires_at` is written when the token is created (web 10 h, field 24 h, assist 15 min). The global `config/sanctum.php` `expiration` stays `null` or is set to **1440 minutes or more** (never below, because it would cut field tokens short); it is only a backstop. The idle timeout (web: 60 min, 30 min for users holding `super_admin` or `manager`) is enforced in `Sanctum::$accessTokenAuthenticationCallback`, which compares `last_used_at` and answers 401 `UNAUTHENTICATED`; it is not a separate middleware and not a sliding refresh.
- **Plan audit rule (S7 review).** Every plan mutation (create, patch, allocations, submit, approve, reject, cancel, change decisions, loading check) writes an audit row with an action starting `plan.` (for example `plan.created`, `plan.updated`, `plan.submitted`) **in the same database transaction** as the change. The separation-of-duties "editor" check (approve, loading check, assist) is a **prefix match on `plan.%`** over the audit log, so a mutation without its audit row would escape the check; a test asserts that no plan write route commits without one.
- **Setup mode (SOD-08, S7 review).** The "at least two active Super Admins and two Managers" rule (409 `LAST_PRIVILEGED_ROLE`) is enforced only after go-live. Before go-live a **setup mode** applies: the same change succeeds and the response carries a warning `LAST_PRIVILEGED_ROLE` (`warnings[]`, severity `warning`) instead of the 409. Setup mode is closed by a one-time, audited command (`php artisan dms:close-setup-mode`, audit `system.setup_mode_closed`, refuses to run while fewer than two active Super Admins or two Managers exist) and cannot be reopened through the API.
- Every write endpoint lists required permission below

## 4. Standard Error Format
```json
{ "error": { "code": "VALIDATION_FAILED", "message": "...", "details": [{"field":"qty","issue":"required"}], "correlationId": "..." } }
```
| HTTP | code | When |
|---|---|---|
| 400 | BAD_REQUEST | Malformed JSON or unreadable body **(CR-0001)** |
| 401 | UNAUTHENTICATED | Bad/missing/expired token |
| 403 | FORBIDDEN | Lacks permission / not your trip |
| 404 | NOT_FOUND | Missing or not visible |
| 409 | CONFLICT | Illegal state transition / duplicate / stale `expected_updated_at` or plan version |
| 422 | VALIDATION_FAILED | Input invalid; `details[]` lists fields **(CR-0001: was 400 in v0.7, but the code already answers 422, and NFR-009 says 422 = field errors)** |
| 422 | BUSINESS_RULE_VIOLATION | Hard constraint fail (capacity, cargo compat, readiness); `violations[]` as in §5.2a |
| 429 | RATE_LIMITED | Too many requests; `Retry-After` header and `details[0].retryAfterSeconds` |
| 500 | INTERNAL_ERROR | Unexpected; never includes exception text |

**(CR-0001, NFR-009)** Every error carries a stable `code` from §4a and an Indonesian `message` suitable for display; the UI never shows raw exceptions or HTTP status text. A specific code from §4a replaces the generic code of the same HTTP status (for example 403 `SOD_OWN_ENTRY` instead of 403 `FORBIDDEN`); the generic codes above remain for cases without a specific code. Field errors use `details: [{ "field": "urgent_reason", "issue": "URGENT_REASON_TOO_LONG", "message": "..." }]`. For one release the 422 body also keeps Laravel's `message` and `errors` keys beside `error`, so the current SPA keeps working until its error mapper is switched (ARCHITECTURE §5).

**Existing versus new (S5 review F1).** The `{error: {code, message, details, correlationId}}` envelope is **new work**: an exception renderer and a correlation-id middleware (`X-Correlation-Id` request and response header). Today validation returns Laravel's `{message, errors}` and `ConstraintRefusal` returns `{message, validation: {errors, warnings, violations[]}}`. In the new envelope, 422 `BUSINESS_RULE_VIOLATION` keeps `validation` as an **additive key** beside `error`, so plan clients keep working; existing tests assert the old shapes and are updated in the same change. The 429 body (`RATE_LIMITED`, `Retry-After`, `details[0].retryAfterSeconds`) is produced by the same renderer (F9). Error codes that already exist in code (§4a B) are renamed in one change (F4): backend constants, the 17 test assertions, new keys in `labels.js` and `planModel.js`, with the old keys kept for one release as a frontend fallback; the backend never emits both names.

### 4a. Error and warning code catalogue (NFR-009, NFR-011)
Messages are the default Indonesian texts; `{x}` marks values filled by the server. The catalogue is enforced by a test: every code the code base can emit appears here and every code here has a test (NFR-011). **Warnings** are never HTTP errors: they appear in `warnings[]` / `violations[]` with `severity: warning`, in `request_warnings`, or as notifications. Severity "error" in a plan `violations[]` makes validate/submit/approve answer 422 `BUSINESS_RULE_VIOLATION`.

**A. Request, intake and ERP**
| HTTP | Code | Message (id) | Notes |
|---|---|---|---|
| 422 | URGENT_REASON_REQUIRED | Alasan urgent wajib diisi (min. 10 karakter) | priority `urgent` without reason (entry, validation, change of priority); reason is trimmed first |
| 422 | URGENT_REASON_TOO_LONG | Alasan urgent maksimal 500 karakter | |
| 422 | EVIDENCE_REQUIRED | Lampirkan memo sebagai bukti (or "email") | submit with channel memo or email and no attachment |
| 422 | REQUEST_INCOMPLETE | Data request belum lengkap: {fields} | submit of an ERP draft still incomplete (FR-006b); `details` lists fields |
| 403 | SOD_OWN_ENTRY | Anda tidak dapat memvalidasi request yang Anda entry sendiri | validate by `entered_by` |
| 403 | SOD_OWN_COMPLETION | Anda tidak dapat memvalidasi request yang Anda lengkapi sendiri | validate by `completed_by` or `submitted_by` |
| 409 | REQUEST_STATE_INVALID | Status request tidak mengizinkan aksi ini ({status}) | illegal transition |
| 422 | ATTACHMENT_TYPE_NOT_ALLOWED, ATTACHMENT_TOO_LARGE, ATTACHMENT_LIMIT_REACHED | Jenis berkas tidak diizinkan (hanya PDF, JPEG, PNG, WebP); Berkas terlalu besar (maks. {n} MB); Jumlah lampiran sudah penuh (maks. {n} per request) | **addition (T-056)**: `details[].issue` under `VALIDATION_FAILED`, request intake attachments; a PDF that is also markup, an image over 16 megapixels or beyond the PHP memory budget are refused with these issues too |
| 422 | LOCATION_INACTIVE | Lokasi {code} tidak aktif | stop uses an inactive location |
| removed | LOCATION_IN_USE | (no longer emitted) | S7 review: locations have no hard delete; `DELETE /locations/{id}` answers 405, so the code is not needed |
| 422 | LOCATION_CODE_TAKEN | Kode lokasi sudah dipakai | |
| 409 | SYNC_IN_PROGRESS | Sinkronisasi sedang berjalan | ERP sync lock held |
| 422 | ERP_NOT_CONFIGURED | Koneksi ERP belum diatur | Sync now without active connection |
| 502 | ERP_UNREACHABLE | ERP tidak dapat dihubungi | recorded on the run (not returned to the Sync now caller, which gets 202) |
| 504 | ERP_TIMEOUT | ERP tidak merespons (30 detik) | recorded on the run |
| 502 | ERP_AUTH_FAILED | Autentikasi ke ERP ditolak | recorded on the run |
| 410 | ENDPOINT_RETIRED | Fitur ini sudah dihapus (persetujuan kepala departemen dan jalur darurat) | `/decide`, `/emergency-approve` for one release |
| warning | ERP_NEEDS_COMPLETION | Perlu dilengkapi: {fields}, e.g. "Lokasi pemasok belum ada di master lokasi" | draft from ERP |
| warning | ERP_REVISION_AVAILABLE | Revisi ERP baru tersedia | to Admin, Admin edits kept |
| warning | ERP_REVISION_AFTER_VALIDATION | Dokumen ERP direvisi setelah divalidasi | to Supervisors and Manager |
| warning | ERP_DOCUMENT_CANCELLED | Dokumen ERP dibatalkan di ERP, putuskan batalkan atau pertahankan request | |
| warning | ERP_SYNC_FAILED | Sinkronisasi ERP gagal: {reason} | banner for Admin and Manager |
| warning | WEIGHT_MISSING_ENTRY | Berat belum diisi, wajib sebelum perencanaan | on request entry (warning) |
| run item | UNMAPPED_DOC_TYPE, STALE_REVISION, CANCELLED_BEFORE_IMPORT, REQUEST_TERMINAL, PAYLOAD_INVALID, RUN_ABANDONED, CHANGED_AT_IN_FUTURE, ERP_ORDER_VIOLATION, RUN_CAP_REACHED, QUARANTINED | sync-run item and run reasons (ADR-0005); `error_message` holds only a code plus fixed text | |
| 404 | QUARANTINE_NOT_FOUND | Dokumen karantina tidak ditemukan | retry of unknown id |
| 403 | ERP_MOCK_IN_PRODUCTION | Mode contoh (mock) tidak diizinkan di produksi | production guard (ADR-0005 D9) |

**B. Plan, capacity, readiness (constraint engine, `violations[]` and 422)**
Existing v0.7 codes are kept except the renames in the last row of this table.
| Severity | Code | Message (id) | Notes |
|---|---|---|---|
| error | CAPACITY_EXCEEDED | Muatan {kg} kg melebihi kapasitas {kg} kg | weight only (FR-014); 4000 kg ok, 4001 error. Replaces `CAPACITY_WEIGHT` |
| error | WEIGHT_MISSING | Berat item {item} belum diisi | plan validate; replaces `WEIGHT_UNKNOWN` |
| error | QTY_MISMATCH | Jumlah {item} di semua trip ({n}) tidak sama dengan permintaan ({m}) | |
| error | CARGO_NOT_ELIGIBLE, CARGO_INCOMPATIBLE | Kendaraan tidak boleh membawa {class}; Muatan {a} dan {b} tidak boleh digabung | existing |
| error | VEHICLE_DOCUMENT_EXPIRED | {doc} {plate} habis {dd-mm-yyyy} | STNK, KIR, insurance, or rental contract not covering the trip date; valid through expiry date inclusive; multi-day trips check the last date |
| error | CREW_DOCUMENT_EXPIRED | SIM {name} habis {dd-mm-yyyy} | also wrong SIM class: `details.issue = SIM_CLASS_MISMATCH` |
| error | VEHICLE_BLOCKED | Kendaraan {plate} tidak tersedia ({reason}) pada {date} | maintenance, downtime, retired (replaces `VEHICLE_UNAVAILABLE`) |
| error | CREW_ON_LEAVE | {name} sedang cuti pada {date} | |
| error | CREW_INACTIVE | existing | |
| error | VEHICLE_DOUBLE_BOOKED, CREW_DOUBLE_BOOKED | {resource} sudah dipakai {plan} pada waktu yang sama | other plan submitted or active; both named; red on the board |
| warning | VEHICLE_TENTATIVELY_BOOKED, CREW_TENTATIVELY_BOOKED | {resource} juga dipakai draft {plan} | amber |
| warning | DOCUMENT_EXPIRING | {doc} {name/plate} habis dalam {n} hari | within the warning window (default 30 days) |
| warning | TIME_WINDOW_MISSED, DEADLINE_MISSED | existing | |
| warning | DEADLINE_AT_RISK | Batas waktu terancam | NFR-010 |
| error | TRIP_NO_VEHICLE, TRIP_NO_DRIVER, TRIP_MULTIPLE_DRIVERS, TRIP_NO_SCHEDULE, TRIP_NO_JOBS, SHIPMENT_NOT_ON_TRIP, SHIPMENT_ON_MULTIPLE_TRIPS, INVALID_SHIPMENT_LINE | existing codes and messages | |
| 422 | CYLINDER_MOVE_TOO_MANY | Sisa hanya {n} tabung | move larger than remaining |
| 422 | CYLINDER_MOVE_INVALID | Jumlah harus bilangan bulat lebih dari 0 | |
| removed | CAPACITY_VOLUME, VOLUME_UNKNOWN | no longer emitted (FR-014) | |
| renamed | CAPACITY_WEIGHT → CAPACITY_EXCEEDED, WEIGHT_UNKNOWN → WEIGHT_MISSING, VEHICLE_UNAVAILABLE → VEHICLE_BLOCKED | the old names are accepted by the SPA mapper for one release | |
| warning (notification) | VEHICLE_DOCUMENT_EXPIRED, CREW_DOCUMENT_EXPIRED | daily re-check (FR-025b) of approved trips, once per trip and cause, to Supervisors and Manager | same codes with `severity: warning` |

**B2. Plan lifecycle conflicts and separation of duties (T-058, implemented; texts for product confirmation)**
The plan services used generic 409/403 HTTP exceptions with English texts that said what happened; these codes keep that meaning, so "Data sudah diubah orang lain, muat ulang" stays reserved for genuinely stale data (`CONFLICT`).
| HTTP | Code | Message (id) | Notes |
|---|---|---|---|
| 409 | PLAN_STATE_INVALID | Status rencana tidak mengizinkan aksi ini ({status}) | plan edited, submitted, approved, cancelled or changed in a status that does not allow it (race with another user) |
| 409 | PLAN_CHANGE_STALE | Rencana sudah berubah sejak permintaan perubahan ini diajukan. Tolak permintaan ini dan minta permintaan baru | `base_version` of the change no longer matches, or the change no longer applies |
| 409 | PLAN_CHANGE_LIMIT_REACHED | Rencana ini sudah punya {n} permintaan perubahan yang menunggu. Putuskan atau tarik sebagian dulu | pending changes per plan are capped |
| 409 | PLAN_CHANGE_ALREADY_DECIDED | Permintaan perubahan ini sudah diputuskan ({status}) | race on a change that was approved, rejected or withdrawn meanwhile |
| 409 | PLAN_TRIPS_UNDER_WAY | Rencana ini punya perjalanan yang sudah berjalan ({trips}). Gunakan perubahan terkontrol | cancel of an active plan with started trips |
| 409 | REQUESTS_CHANGED | Request berubah sejak perencanaan. Periksa ulang rencana ini | a request of the plan was cancelled, changed or taken by another plan before submit/approve |
| 403 | PLAN_CHANGE_ONLY_REQUESTER | Hanya pengaju yang dapat menarik permintaan perubahan ini | withdraw by someone else |
| 403 | SOD_OWN_CHANGE_REQUEST | Anda tidak dapat memutuskan permintaan perubahan yang Anda ajukan sendiri. Minta Manager lain | requester decides own change |
| 403 | SOD_OWN_PLAN | Anda ikut menyusun, mengubah, atau mengajukan rencana ini. Persetujuan harus dari Manager lain | approver built, edited or submitted the plan |

**Texts written by the builder, for product confirmation (T-058).** The spec gives no Indonesian text for these, so the agent wrote generic ones that need a product-owner sign-off: BAD_REQUEST "Permintaan tidak dapat dibaca"; METHOD_NOT_ALLOWED "Metode permintaan tidak diizinkan"; VALIDATION_FAILED "Data yang dikirim belum valid, periksa isian Anda"; BUSINESS_RULE_VIOLATION "Aturan bisnis tidak terpenuhi, periksa pelanggaran yang tercantum"; INTERNAL_ERROR "Terjadi gangguan, coba lagi" (the spec's 5xx text); LOCATION_NOT_FOUND "Lokasi tidak ditemukan"; and every code of B2 above. `{status}` in `PLAN_STATE_INVALID` and `PLAN_CHANGE_ALREADY_DECIDED` is filled with the English enum value ("active", "cancelled") inside the Indonesian sentence (T-058 N3): product decides whether it needs a localized label. Codes beyond the spec text (LOCATION_NOT_FOUND, ERP_PARTNER_CODE_TAKEN, POSSIBLE_DUPLICATE, METHOD_NOT_ALLOWED, BUSINESS_RULE_VIOLATION) are marked as additions in `ErrorCatalogue`.

**HTTP exceptions without a catalogue code.** An `HttpException` keeps the status it carries and gets the generic code of its class: 401/403/404/405/409/422/429 as listed in §4, any other 4xx (410, 413, 415, 418 ...) answers `BAD_REQUEST` with that status, any 5xx answers `INTERNAL_ERROR` with that status. The message is always the catalogue's text, never the exception's. A task that wants a dedicated code throws an `ApiProblem` (pinned by `ErrorFormatTest::test_unmapped_http_statuses_keep_their_status_with_a_generic_code`).

**UI text effects of the single renderer (T-058 QA F4; open for T-078, T-080, T-052, T-056).** The UI builds `err.message` from `error.message`; the frontend was not changed in T-058. There is no §11 in this spec yet, so the list lives here.
1. Plan and plan-change refusals now carry specific Indonesian texts (B2) instead of the former English sentences; T-078/T-080 decide the wording per screen and read `error.code`.
2. 403 from the plan services read per code (SOD_OWN_*, PLAN_CHANGE_ONLY_REQUESTER); generic `FORBIDDEN` stays "Anda tidak punya akses".
3. `ConstraintRefusal` (`BUSINESS_RULE_VIOLATION`) keeps its former legacy shape: the engine's own sentence in the top-level `message`, plus `validation`; no `errors` map (that legacy map is for `VALIDATION_FAILED` only). `error.message` is the generic catalogue text, and `PlanDetail.jsx`, `PlanBuilder.jsx` and `PlanChangeForm.jsx` build `err.message` from `error.message` first, so they now show "Aturan bisnis tidak terpenuhi, periksa pelanggaran yang tercantum" above the violation list instead of the engine sentence (which survives only in the top-level `message` the UI ignores). No duplicate bullet list appears. T-078/T-080 should switch to `error.code` and `violations` and decide the wording. `frontend/src/api/client.js` (`fieldErrors`) ignores the violation array in `error.details` so no "[object Object]" bullets appear (T-058 N1, narrow frontend exception approved by the product owner).
4. `PlanChangeForm.jsx:188` appends the English "Reload the plan and try again." to the Indonesian text (mixed language in an English UI): T-080.
5. `LocationProblem` 403 lost its top-level `message` (no UI page reads locations before T-077); the malformed-JSON 400 has no UI reader.
6. `REQUESTS_CHANGED` no longer names which requests changed (the former English message listed them); the text is generic and `details[]` is empty (T-058 N2). T-080/T-056 add the list as `details[]` if the planner needs it.
7. Laravel's own validation messages (`details[].message` of rules, app locale `en`) and the login failure "Invalid credentials." are still English (NFR-009 gap): T-052 (login text), T-056 (intake rules: `lang/id/validation.php` or a validator message map), T-078 (display).

**C. Field app and day of trip (AD-03)**
| HTTP / result | Code | Message (id) | Notes |
|---|---|---|---|
| event rejected | PLAN_CHANGED | Rencana berubah, perjalanan ini sudah diperbarui | plan version no longer current |
| event rejected | VEHICLE_DOWNTIME | Kendaraan sedang downtime | |
| event rejected | VEHICLE_DOCUMENT_EXPIRED, CREW_DOCUMENT_EXPIRED | as in B | start gate |
| event rejected | CHECKLIST_INCOMPLETE | Checklist kendaraan belum selesai atau ada item kritis gagal | |
| event rejected | CREW_NOT_CHECKED_IN | {Kernet/Supir} {name} belum check-in | names the person |
| event rejected | LOADING_CHECK_MISSING | Pemeriksaan muat belum dicatat | cargo class other than `general`, `fragile` |
| event rejected / 403 | ONLY_DRIVER_CAN_START | Hanya supir yang dapat memulai perjalanan | also finish |
| event rejected | CHECKIN_TOO_EARLY | Check-in dibuka {n} jam sebelum berangkat | window default 3 h; a repeat check-in is a no-op, not an error |
| event rejected | TRIP_ALREADY_STARTED, STOP_ALREADY_COMPLETED, TRIP_NOT_STARTED | Perjalanan sudah dimulai / Titik sudah selesai / Perjalanan belum dimulai | state conflicts |
| event rejected | TRIP_CANCELLED, TRIP_NOT_ASSIGNED | Perjalanan dibatalkan / Anda tidak lagi ditugaskan | |
| event blocked | DEPENDS_ON_REJECTED_EVENT | Menunggu kejadian sebelumnya yang ditolak | |
| 404 | TRIP_NOT_FOUND | Perjalanan tidak ditemukan | not assigned or not existing |
| 409 | EVENT_ID_REUSED | ID kejadian sudah dipakai dengan isi berbeda | same UUID, different payload hash |
| 413 | UPLOAD_TOO_LARGE | Berkas terlalu besar (maks. {n} MB) | |
| 415 / 422 | UPLOAD_TYPE_NOT_ALLOWED | Jenis berkas tidak diizinkan | magic-byte check |
| 422 | UPLOAD_LIMIT_REACHED | Jumlah foto untuk titik ini sudah penuh | 6 photos, 1 signature per stop |
| 403 | FIELD_ONLY_ACCOUNT | Akun ini hanya untuk aplikasi lapangan | web login |
| 403 | ROLE_NOT_ALLOWED_ON_FIELD | Akun ini tidak dapat memakai aplikasi lapangan | field login |
| 401 | SESSION_EXPIRED | Sesi berakhir, masuk lagi | field token expired or revoked; queue kept on device |
| 403 | ACCOUNT_INACTIVE | Akun tidak aktif, hubungi Supervisor | |
| warning | EVENTS_UNSYNCED | {n} data belum terkirim | app only |
| warning | CLOCK_SKEW | Jam perangkat berbeda lebih dari 5 menit | server flag |

**D. Readiness, master data, roles**
| HTTP | Code | Message (id) | Notes |
|---|---|---|---|
| 403 | SOD_LOADING_CHECK | Anda ikut menyusun rencana ini. Pemeriksaan muat harus dicatat Supervisor lain. | |
| 422 | NOTE_REQUIRED | Catatan wajib diisi | clearing downtime, role change reason |
| 409 | NOT_IN_DOWNTIME | Kendaraan tidak sedang downtime | |
| 409 | DOWNTIME_ACTIVE | Kendaraan sedang downtime, gunakan "Hapus downtime" dengan catatan | `POST /vehicles/{id}/status` to `available` while a downtime block exists |
| 409 | CRITICAL_CHANGE_NEEDS_MANAGER | Perubahan item kritis perlu konfirmasi Manager | checklist template |
| 409 | ACCOUNT_CHANGE_CONFIRMATION_REQUIRED | Perubahan kredensial atau email akun ini perlu konfirmasi Super Admin kedua | Manager or Super Admin target |
| 403 | ON_BEHALF_NOT_ALLOWED | Anggota kru ini harus check-in sendiri | on-behalf only for crew without login on the same trip |
| 403 | LOCATION_CREATE_RESTRICTED | Anda hanya dapat menambah lokasi dari formulir request | server-enforced Admin rule |
| 409 | CHECKLIST_ALREADY_SUBMITTED | Checklist sudah dikirim | |
| 403 | SOD_OWN_ROLE | Anda tidak dapat mengubah peran Anda sendiri | |
| 403 | SOD_ASSIST_OWN_PLAN | Anda ikut menyusun rencana untuk perjalanan di antrean ini. Minta Supervisor lain membantu. | assist upload by a Supervisor who created, edited or submitted a plan of any trip in the queue (S7 review, §5.10) |
| 409 | ASSIST_LIMIT_REACHED | Batas bantuan 3 kali per hari untuk perangkat ini sudah tercapai | more than 3 assist sessions per day per device (S7 review) |
| event rejected | CLIENT_AT_AFTER_ASSIST | Waktu kejadian lebih baru dari waktu bantuan dikeluarkan | assist upload event whose `client_at` is later than the assist token issue time (S7 review) |
| 409 | CONFIRMATION_REQUIRED | Perubahan peran Super Admin atau Manager perlu konfirmasi Super Admin kedua | returned as `pending` change |
| 403 | CONFIRMATION_SAME_USER | Konfirmasi harus dari Super Admin lain | |
| 409 | LAST_PRIVILEGED_ROLE | Minimal dua Super Admin dan dua Manager aktif harus tersisa | go-live condition OQ-11; **before go-live (setup mode) this is a warning `LAST_PRIVILEGED_ROLE`, not a 409** (§3) |
| 409 | ROLE_CHANGE_STALE | Perubahan peran sudah kedaluwarsa atau diubah orang lain | |
| 409 | CONFLICT | Data sudah diubah orang lain, muat ulang | stale `expected_updated_at`; NFR-009 text |
| warning | EXPIRY_EDIT_NEAR_TRIP | Masa berlaku dokumen diubah dalam 7 hari sebelum perjalanan | notification to Manager |

**E. Generic (HTTP status to UI behaviour, NFR-009)**
| HTTP | Code | UI message (id) |
|---|---|---|
| 401 | UNAUTHENTICATED | Sesi berakhir, silakan masuk lagi (back to login) |
| 403 | FORBIDDEN | Anda tidak punya akses |
| 404 | NOT_FOUND | Data tidak ditemukan (not-found state) |
| 409 | CONFLICT | Data sudah diubah orang lain, muat ulang |
| 422 | VALIDATION_FAILED | field errors inline; `BUSINESS_RULE_VIOLATION` shows violations |
| 429 | RATE_LIMITED | Terlalu banyak percobaan, coba lagi dalam {n} detik |
| 5xx / network | INTERNAL_ERROR, NETWORK_ERROR (client only) | Terjadi gangguan, coba lagi (retry banner) |

## 5. Endpoints

### 5.1 Requests (`/requests`)
**(CR-0001) Changed and new rows come first; rows that remain from v0.7 follow.** Request statuses: `draft`, `in_review`, `revision`, `rejected`, `cancelled`, `validated`, `planned`, then execution and closure statuses (SYSTEM-FLOW AD-01). `submitted` is no longer produced.

| Method & path | Permission | Purpose |
|---|---|---|
| `POST /requests` | `dist_admin` | **(CR-0001, FR-001, FR-003, FR-004)** Create a manual request as `draft`. Body adds `department_id`, `requester_name`, `requester_contact`, `channel` (`memo|email|whatsapp|phone|other`), `channel_ref`, `priority` (`low|normal|high|urgent`), `urgent_reason` (required when `urgent`, trimmed 10-500 chars), `attachment_ids[]` (uploaded via the existing attachment route), `locations[] {location_id, role, time_window_start?, time_window_end?}` (free-text stops are no longer accepted after the S6 migration; a transitional `name`+`address` pair creates or reuses a location), `items[] {description, qty, uom, weight_kg, cargo_class}`. `is_emergency`, `emergency_reason`, `volume*` are ignored. Roles other than `dist_admin` get 403 (`super_admin`, `supervisor`, `manager` included). Response 201 with `status: draft`, `enteredBy`, `source: manual`. `Idempotency-Key` required **Implemented with three deviations (T-056):** `Idempotency-Key` is NOT implemented (a double submit creates two drafts; needs storage, decision in DATABASE-SCHEMA 13); `attachment_ids[]` is NOT accepted (upload with `POST /requests/{id}/attachments` after the draft exists); the transitional `name`+`address` stop is NOT accepted (`location_id` only, snapshot of name, address and coordinates copied from the master) |
| `PATCH /requests/{id}` | `dist_admin` while `draft` or `revision`; for an ERP draft any `dist_admin` | **(CR-0001)** Edit; records `completedBy` and sets `lastHumanEditAt` for ERP drafts. `expected_updated_at` required (stale 409 `CONFLICT`) |
| `POST /requests/{id}/submit` | `dist_admin` | **(CR-0001)** `draft` or `revision` to `in_review`; records `submittedBy`. 422 `EVIDENCE_REQUIRED` (memo/email without attachment), `URGENT_REASON_REQUIRED`, `REQUEST_INCOMPLETE` (lists missing fields). Weight missing is a warning here (`WEIGHT_MISSING_ENTRY`), an error at plan validate |
| `POST /requests/{id}/validate` | `supervisor`, `manager` (never `dist_admin`, `super_admin`) | **(CR-0001, FR-007)** `{decision: validate|reject|revision, priority, urgent_reason?, note}`. `priority` is the operational priority; the Admin's value stays in `requestedPriority`. Priority `urgent` needs `urgent_reason` here too. SoD: 403 `SOD_OWN_ENTRY` / `SOD_OWN_COMPLETION` if the caller is `entered_by`, `completed_by` or `submitted_by`. `revision` returns the request to Admin Distribusi (FR-005), note required |
| `POST /requests/{id}/attachments` | `dist_admin` (the one who entered it; any `dist_admin` for an ERP draft) | **(T-056)** Multipart `file` + `purpose` (`evidence` default, `other`) on a `draft` or `revision` request. PDF, JPEG, PNG or WebP decided by content (magic bytes), 10 MB, 5 per request; images are decoded and re-encoded (metadata and appended payloads dropped). 422 `VALIDATION_FAILED` with `details[].issue` `ATTACHMENT_TYPE_NOT_ALLOWED`, `ATTACHMENT_TOO_LARGE`, `ATTACHMENT_LIMIT_REACHED` (additions to section 4a, not the field-app `UPLOAD_*` codes). Replaces the `attachment_ids[]` body key: a stored file needs its request first, so the Admin creates the draft, then uploads |
| `POST /requests/{id}/cancel` | `dist_admin` (own draft), `supervisor`, `manager` | **(CR-0001)** Cancel with reason; not allowed for `planned` (cancel the plan first, 409 `REQUEST_STATE_INVALID`). Also how Distribution answers `ERP_DOCUMENT_CANCELLED` |
| `GET /requests/{id}/warnings` | `dist_admin`, `supervisor`, `manager`, `super_admin` (read only for `super_admin`) | **(CR-0001, S5 review, S7 review)** Open and acknowledged warnings of one request: `{code, message, severity, raisedAt, acknowledgedBy?, acknowledgedAt?, data}` (e.g. `ERP_NEEDS_COMPLETION`, `ERP_REVISION_AVAILABLE`, `ERP_DOCUMENT_CANCELLED`) |
| `GET /requests/warnings?code=&status=open` | `dist_admin`, `supervisor`, `manager`, `super_admin` (read) | **(S5 review, S7 review: `super_admin` may read, matrix `request:warnings`)** Cross-request warning feed (cursor paginated, `meta.next_cursor`). It is the notification source for `ERP_REVISION_AVAILABLE` and the other ERP warnings: the SPA polls it (60 s while visible) for the banner and bell; no separate push channel exists in the MVP. Recipients by code: `ERP_REVISION_AVAILABLE`, `ERP_NEEDS_COMPLETION` to `dist_admin`; `ERP_REVISION_AFTER_VALIDATION`, `ERP_DOCUMENT_CANCELLED` to `supervisor`, `manager` |
| `POST /requests/{id}/warnings/{code}/dismiss` | `dist_admin`, `supervisor`, `manager` (`super_admin` 403) | **(CR-0001)** Acknowledge an ERP warning (keep the request); records who and when; audited |
| `GET /requests/control-view` | `manager`, `super_admin` | **(CR-0001, FR-003a)** Manual requests without evidence; urgent share per enterer; period filter **Implemented (T-057):** `request:control-view`; `from`/`to` (created date), `limit`, `cursor`; body `data[]` (request rows, manual and not cancelled, no `evidence` attachment, newest first) plus `enterers[] {enteredBy, total, urgent, urgentShare, withoutEvidence}` (urgent = the enterer's requested priority) |
| `GET /requests` filters | all four web roles | **(CR-0001, FR-009, FR-006d)** Adds to the v0.7 filters: `source` (`erp|manual`), `department` (id or code, comma list), `neededFrom`/`neededTo`, `createdFrom`/`createdTo`, `locationId`, `cargoClass`, `enteredBy` (user id), `q` (text over code, business ref, requester name, location name), `priority` comma list; `emergency` filter removed (ignored); statuses include `draft` (visible to `dist_admin`, supervisors and managers only in the list, never in the Distribution queue `status=in_review`). Each row adds `source`, `sourceLabel`, `enteredBy`, `urgentReason`, `warnings[]` **Implemented (T-057):** all filters AND; `department`/`cargoClass` comma lists; a date-only `neededTo`/`createdTo` covers the whole day; `q` min 2 chars; `emergency` is still honoured (T-029 tests), to be dropped with the frontend; invalid values 422 `VALIDATION_FAILED` |
| `POST /requests/{id}/decide`, `POST /requests/{id}/emergency-approve` | — | **(CR-0001) Retired**: 410 `ENDPOINT_RETIRED` for one release, then removed (department approval and emergency path are superseded, APR-0008) |
| `POST /requests` (v0.7 text, historic) | requester | Create DR (FR-001); `Idempotency-Key`; `is_emergency` requires `emergency_reason`; `items[].cargo_class` (default `general`), `locations[].time_window_start/end` (`HH:mm`, end after start) |
| — | — | **Superseded v0.7 rows (kept for history):** the next rows for `PATCH`, `submit`, `approve`/`decide`, `validate` (old text) and `emergency-approve` and the `requester`/`approver`/`planner`/`admin` permissions in them are replaced by the **(CR-0001)** rows above. Unchanged and still valid: list sorting, pagination, `overdue`, `region`, `inPlan`, `GET /requests/{id}`, `GET /requests/{id}/history`, `linkedPlan`. Read access for `GET` endpoints is all four web roles |
| `GET /requests` | all four web roles (v0.7 text: requester (own), approver (own dept), planner/manager/admin/auditor (all)) | List and Distribution queue (FR-010, T-029). Filters: `status` (comma list), `type` (type code), `dept` (department code), `priority` (comma list), `emergency`, `dueBefore`/`dueAfter`, `overdue` (needed_by in the past; closed/cancelled/rejected excluded), `region` (2-100 chars, case-insensitive text in a location's name or address — no region master yet), `inPlan` (0/1: a non-cancelled shipment in a draft/pending/active plan). `sort`: `created` (default, newest first), `priority` (emergency, urgent, high, normal, low, then earliest `needed_by`, none last), `needed_by` (earliest first, none last, then priority). Cursor pagination `limit` 1-100 (`meta.next_cursor`); invalid sort/limit/region/overdue/inPlan → 422. Each row has `linkedPlan {id, code, status}` or null |
| `GET /requests/{id}` | owner or distribution roles | Detail + status timeline |
| `PATCH /requests/{id}` | owner while `Revision` | Revise (request type and emergency flag are fixed after creation) |
| `POST /requests/{id}/submit` | owner | Submit for approval |
| `POST /requests/{id}/approve` | approver (dept head) | Approve/reject w/ note (FR-003). Implemented as `POST /requests/{id}/decide` `{action: approve|reject|revision, note}`; only while `submitted`; approve → `in_review` |
| `POST /requests/{id}/validate` | planner/manager/admin (never own request) | Distribution validation (FR-007) `{decision: validate|reject|revision, priority, note}`; validate → `validated` with operational priority; reject/revision require note |
| `POST /requests/{id}/emergency-approve` | manager (never own request) | Expedited path (FR-004) from `submitted`/`in_review` → `validated`; audit action `request.emergency_approved` |
| `POST /requests/{id}/request-revision` | planner | Return for revision (FR-005) — served by `/decide` (`action: revision`, dept head) and `/validate` (`decision: revision`, Distribution); no separate route |
| `POST /requests/{id}/cancel` | owner/planner | Cancel w/ reason |
| `GET /requests/{id}/history` | owner/distribution | Audit timeline |

### 5.2 Distribution Plans (`/plans`)
**(S7 review)** Every mutation in this section (`POST/PATCH /plans`, `allocations`, `submit`, `approve`, `reject`, `cancel`, `loading-check`, plan-change create/approve/reject/cancel) writes an audit row with action `plan.*` (or `plan_change.*` plus `plan.changed`) **in the same transaction** as the change; the editor test of the approval and loading-check SoD is a prefix match on `plan.` (see §3). A failed audit write rolls the mutation back.
| Method & path | Permission | Purpose |
|---|---|---|
| `POST /plans` | planner/manager | Create a **draft** from a document (T-026): `notes`, `shipments[] {key, distribution_request_id, planned_qty[] {request_item_id, qty>0}}`, `trips[] {vehicle_id?, trip_date, shift?, scheduled_depart_at?, planned_arrival_at?, planned_return_at?, crew[] {crew_member_id, role} (a member once per trip; the same member on two trips is saved and reported as CREW_DOUBLE_BOOKED), shipment_keys[] (job order; once per trip), stops[] {role depot/pickup/delivery/service_point/return, label, request_location_id?, planned_arrival_at?}}`. Requests are those of the shipments; each must be `validated` and not in another draft/pending/active plan. 422 for structural errors only; constraint violations are saved and returned in `validation {errors, warnings, violations[]}` (D-02). Codes `DP-`/`SHP-`/`TRIP-`, status, version, actors and `trips.driver_id` (from the driver crew row's login) are server-side. Requests are locked and re-checked inside the save transaction (concurrent saves cannot plan one request twice). Rate limit 30/min |
| `GET /plans`, `GET /plans/{id}` | planner/manager/admin/auditor/fleet_coordinator/warehouse | List (`?status=&limit=`) / detail with shipments, trips (vehicle, crew names, jobs, stops), `validation`, actor ids and names (`createdById`, `submittedById/By`, `approvedById/By` — first approval), `lastDecision {action: rejected|cancelled, note, at, by}` from the audit log; no crew PII; `context.other_trip` removed for non-builders (T-033) |
| `GET /plans/{id}/versions` | plan viewers | Approved versions newest first (max 100): `version`, `createdAt`, `createdBy` (approver), `change` (the change request that produced it, null for v1), `snapshot` (codes, crew ids, quantities, `violations_at_approval` with `other_trip` removed for non-builders) (T-033) |
| `PATCH /plans/{id}` | planner/manager while `draft` | Same document plus required `expected_updated_at` (the plan's `updatedAt` as last read; stale → **409**). Replaces the draft's shipments and trips (drafts are not executed work; ids change). Codes stay stable when an item's `key` is its existing code — the response returns `key` for shipments and trips and `shipmentId`/`shipmentKey` on jobs. `notes: null` clears notes. `planned_arrival_at ≥ scheduled_depart_at`, `planned_return_at ≥ both`. Non-draft → 403 (D-01); status race → 409. Rate limit 60/min |
| `POST /plans/{id}/validate` | planner/manager (draft or pending) | Run the constraint engine → `{errors, warnings, violations[]}` |
| `POST /plans/{id}/submit` | planner/manager, draft | `{acknowledge_warnings?, expected_updated_at?}` (when given, a draft changed since → **409**; the Plan Builder always sends it). Under lock: requests re-checked (409 if changed), engine re-run — any error → 422 `{message, validation}`; warnings → 422 unless acknowledged. → `pending_approval`; `submitted_by/at` from the session |
| `POST /plans/{id}/approve` | manager, never the plan's creator, submitter or any editor | `{note?, expected_updated_at}` (required — the version reviewed; changed since → 409). Under lock (plan, requests, vehicles, crew): requests re-checked (409), engine re-run — any error → 422. → `active`; trips `planned`; requests `validated → planned`; immutable `plan_versions` v1 snapshot incl. violations at approval. Audited |
| `POST /plans/{id}/reject` | manager, same SoD as approve | `{note}` required → back to `draft` (submitted_by cleared). Audited |
| `GET /plans/{id}/changes`, `GET /plan-changes/{id}` | plan viewers | Change requests of a plan (latest first, max 100) / one change: `kind`, `source`, `status`, `reason`, `baseVersion`, `proposedChange`, requester, decider, `decisionNote`, `resultingPlanVersion` |
| `POST /plans/{id}/changes` | planner/manager, `active` plan | Controlled change (FR-017, T-028): `{kind, reason (≥5), base_version, acknowledge_warnings?}` plus targeted sections — `trips[] {trip_id, vehicle_id?, crew[]?, trip_date?, shift?, scheduled_depart_at?, planned_arrival_at?, planned_return_at?, stops[]?, shipments[]? (job order: shipment ids or new keys), cancel?}`, `shipments[] {shipment_id, planned_qty[]}`, `new_shipments[] {key, distribution_request_id (already in the plan), planned_qty[]}`, `new_trips[] {vehicle_id, trip_date, …, crew[], stops[], shipments[]}`. Allowed per kind: `vehicle` → trips.vehicle_id; `crew` → trips.crew; `schedule` → trips date/shift/times/stops; `qty` → shipments; `split` → shipments, new_shipments, trips.shipments/cancel, new_trips; `other` → all. Only trips not yet started (`planned`/`assigned`) and `pending` shipments. The change is dry-run against the plan: reference/kind problems → 422 (field errors), constraint errors → 422 `{message, validation}`, warnings → 422 unless acknowledged; `base_version` ≠ plan version → 409. Created `pending`; the plan is unchanged. Rate limit 30/min |
| `POST /plan-changes/{id}/approve` | manager ≠ requester | `{note?}`. Under lock (plan → change → requests → vehicles → crew): change still `pending` and plan still `active` at `base_version` (else 409), change re-applied (no longer applicable → 409), engine re-run — any error → 422 and the change stays pending. Plan `version` + 1, next `plan_versions` snapshot with `change {id, kind, reason, requested_by, decided_by, from_version}`, `resultingPlanVersion` set. Audited (`plan_change.approved`, `plan.changed`); `PlanChangeDecided` event for notifications (T-010) |
| `POST /plan-changes/{id}/reject` | manager ≠ requester | `{note}` required → `rejected`. Audited |
| `POST /plan-changes/{id}/cancel` | requester | `{note?}` → `cancelled` (withdrawn). Cancelling the plan also cancels its pending changes |
| `POST /plans/{id}/cancel` | planner/manager (draft/pending), manager only (active) | `{note}` required. Trips and shipments → `cancelled`; for an active plan its requests return `planned → validated` (validation record kept) and the action is refused (409) once any trip is under way. Audited |
| — | — | Status semantics for lifecycle actions: an action not allowed in the plan's current state → **403** (policy); a state change by someone else between reading and acting → **409**; constraint errors / unacknowledged warnings → **422** with `validation` |
| `GET /plans` filters | all four web roles | **(CR-0001, FR-012b)** Adds `status` (comma list), `dateFrom`/`dateTo` (trip dates), `vehicleId`, `driverId` (crew member), `builderId` (created by), `q` (plan code, request code, business ref). `limit`, `cursor` as before |
| `GET /plans/pool` | `supervisor`, `manager` | **(CR-0001, FR-012a)** Validated requests (orders) available for planning, with the filters `q`, `type`, `department`, `priority`, `neededFrom`/`neededTo`, `region` (location region), `locationId`, `cargoClass`, `source`; AND across filters; response `data[]` plus `meta {shown, total}` for the "shown/total" count. Each item adds `urgentReason`, `source`, `remainingQty` per request item (quantity not yet allocated in a draft/pending/active plan) |
| `POST /plans/{id}/allocations` | `supervisor`, `manager`, plan `draft` | **(CR-0001, FR-016a, FR-016c)** Cylinder unit moves: `{expected_updated_at, moves[] {request_item_id, from_trip_key?, to_trip_key, qty}}` or the idempotent form `{request_item_id, trip_key, target_qty}` (explicit target quantity, so a double drop does not move twice). `qty` and `target_qty` are whole numbers greater than 0. Server checks per move: remaining quantity (422 `CYLINDER_MOVE_TOO_MANY` "Sisa hanya 2 tabung"), integer (`CYLINDER_MOVE_INVALID`), weight capacity (`CAPACITY_EXCEEDED`, unit weight = item weight / quantity), cargo compatibility (`CARGO_INCOMPATIBLE`). Returns the updated plan with `validation`. Applies to items with UoM "tabung" or cargo class `pressurized_gas` / `liquid_gas` (OQ-5); other items use the normal plan document. No per-unit rows; `serial` is shown when known (FR-016b, `units[]` optional) |
| `GET /schedule-board` | all four web roles (read-only) | **(CR-0001, FR-024..024b)** Query: `from`, `to` (max 14 days), `view=day|week`, `resource=vehicle|crew|both`, filters `vehicleType`, `ownership`, `depotId`, `readiness` (`ready|not_ready|blocked`), `crewRole` (`driver|helper`). Response: `rows[] {resourceType, resourceId, label, entries[] {kind: trip|block, tripId?, tripCode, planId, planCode, planStatus, tentative, from, to, shift, blockType?: maintenance|downtime|leave|not_ready, reason?}}`, `clashes[] {resourceType, resourceId, severity: error|warning, a {tripCode, planCode, planStatus}, b {...}, overlapFrom, overlapTo}`. Solid = submitted or approved plan, `tentative: true` = draft plan (APR-0007). `clashes[].severity` is `error` (red) only when both are committed, otherwise `warning` (amber) (SYSTEM-FLOW §7.1 rule 7). Uses `VehicleAvailability`, the same service as the validator |
| `POST /plans/{id}/validate`, `submit`, `approve` | as above | **(CR-0001)** The constraint engine now also returns the readiness and weight codes of §4a B; `approve` is the manager only, never the plan's creator, editor or submitter; `supervisor` and `super_admin` get 403 |
| `PUT /plans/{id}/loading-check` | `supervisor` who did not create, edit or submit the plan | **(CR-0001, CR-10)** `{trip_id, result: ok|not_ok, note?}` for trips that carry any cargo class except `general` and `fragile`. 403 `SOD_LOADING_CHECK` for the builder; `manager` and `super_admin` get 403 `FORBIDDEN`. Result is visible to the driver in the field app; audited |

### 5.3 Shipments & Surat Jalan (`/shipments`, `/surat-jalan`)
**(S7 review)** These routes belong to the warehouse module (not in Sprint 3). They are **not registered** until that module is built (deny by absence, SECURITY-PLAN matrix `recon:manage`). The permissions below apply when it is built; the retired `warehouse` role has no replacement yet, so the warehouse write rows have no role until a decision in that module's own change request.
| Method & path | Permission | Purpose |
|---|---|---|
| `GET /shipments` | `supervisor`, `manager`, `super_admin`, `dist_admin` (read) | Pick list w/ filters |
| `GET /shipments/{id}` | `supervisor`, `manager`, `super_admin`, `dist_admin` (read) | Detail: DR link, planned vs actual qty |
| `POST /shipments/{id}/confirm-qty` | (warehouse role, open) | Confirm actual picked qty (FR-031); deviation → auto change request |
| `POST /shipments/{id}/ready` | (warehouse role, open) | Mark goods ready |
| `POST /shipments/{id}/surat-jalan` | (warehouse role, open) | Issue SJ doc (FR-032); returns PDF/print payload |
| `GET /surat-jalan/{id}` | `supervisor`, `manager`, `super_admin`, `dist_admin` (read) | SJ document data |
| `POST /surat-jalan/{id}/void` | `manager` | Void SJ w/ reason (audit); `super_admin` is not an operational role and gets 403 |

### 5.2a Cargo compatibility matrix (`/cargo-rules`) — T-025
| Method & path | Permission | Purpose |
|---|---|---|
| `GET /cargo-rules` | all four web roles (`dist_admin`, `supervisor`, `manager`, `super_admin`) | Full pair matrix: `pair`, `isAllowed`, `severity` (when not allowed), `isProvisional`, `note`, `updatedBy` |
| `PATCH /cargo-rules/{id}` | `manager` only (`super_admin`, `supervisor`, `dist_admin` get 403) | `{is_allowed?, severity?, is_provisional?, note (required, ≥10 chars)}`; pair is immutable; audited with previous values. APR-0006: relaxing a pair with `pressurized_gas`/`liquid_gas`/`hazardous` (allow, or error→warning) and setting `is_provisional=false` require an HSE reference `HSE-YYYY-NNN` in the note (else 422); changing `is_allowed`/`severity` without one sets `is_provisional=true`. No POST/DELETE (matrix fixed by migrations, fail closed) |

Constraint engine (`PlanConstraintChecker`, used by validate/submit/approve and the plan detail; non-builder viewers do not receive `context.other_trip`) returns `violations[]` of `{code, severity, message, entity{type,id,code}, context}`. Error codes: `CAPACITY_WEIGHT`, `CAPACITY_VOLUME`, `CARGO_NOT_ELIGIBLE`, `CARGO_INCOMPATIBLE` (or warning if the rule's severity is warning), `VEHICLE_UNAVAILABLE`, `VEHICLE_DOUBLE_BOOKED`, `CREW_DOUBLE_BOOKED`, `CREW_INACTIVE`, `TRIP_NO_VEHICLE`, `TRIP_NO_DRIVER`, `TRIP_MULTIPLE_DRIVERS`, `TRIP_NO_SCHEDULE`, `TRIP_NO_JOBS`, `SHIPMENT_NOT_ON_TRIP`, `SHIPMENT_ON_MULTIPLE_TRIPS`, `QTY_MISMATCH`, `INVALID_SHIPMENT_LINE`, `WEIGHT_UNKNOWN` (APR-0006). Warning codes: `TIME_WINDOW_MISSED`, `DEADLINE_MISSED` (once per request per trip), `VOLUME_UNKNOWN` (only when a trip's volume data is partial), `VEHICLE_TENTATIVELY_BOOKED` / `CREW_TENTATIVELY_BOOKED` (clash with another **draft** plan — APR-0007; clashes with submitted/active plans are the `*_DOUBLE_BOOKED` errors). Entity types: `trip`, `shipment`, `request`, `stop`. Cancelled/closed trips and cancelled shipments are ignored; output order is stable (trip date, departure, code). Load model: `request_items.weight_kg`/`volume_m3` are line totals; a shipment carries its share by quantity.

### 5.4 Fleet (`/vehicles`, `/crew`)
| Method & path | Permission | Purpose |
|---|---|---|
| `GET /vehicles`, `GET /vehicles/{id}` | read: all four web roles (`dist_admin`, `manager` see masked crew PII) | List (`?status=a,b&ownership=&type=&limit=1..100&cursor=`; invalid filter → 422) / detail |
| `POST /vehicles`, `PATCH /vehicles/{id}` | `supervisor`, `super_admin` | Vehicle master (FR-020): `plate_no` (unique), `type`, `ownership` own/rental/vendor, `capacity_weight_kg` > 0, `capacity_volume_m3`, `capacity_dims{length_m,width_m,height_m}`, `equipment[]`, `eligible_cargo[]` (≥1 known cargo class). `status` is ignored here |
| `POST /vehicles/{id}/status` | `supervisor`, `super_admin` (see the changed row below for downtime) | `{status: available\|maintenance\|downtime\|retired, note}` (FR-022); `assigned` is system-set; audited |
| `GET /vehicles/{id}/availability?date=YYYY-MM-DD&shift=` | all four web roles | `{available, vehicleStatus, conflicts[] {tripCode, planCode, planStatus, committed, ...}}` — trips of live plans holding the vehicle that date/shift; only `committed` (submitted/active plan) conflicts make `available` false (APR-0007) (trip without shift blocks the whole day; cancelled/closed ignored; vehicle status `available` or `assigned` counts as usable — `assigned` only means it has trips; maintenance/downtime/retired → unavailable). Same rules as `VehicleAvailability` service used by planning |
| `GET /crew`, `GET /crew/{id}` | all four web roles | List (`?role=&active=0\|1&limit=1..100`) / detail. `phone`, `licenseNo`, `userId` returned only to `supervisor`, `super_admin`; others get `hasLogin` |
| `POST /crew`, `PATCH /crew/{id}` | `supervisor`, `super_admin` | Crew master (FR-021): `name`, `role` driver/helper/crew, `phone`, `license_no` (required for new drivers), `user_id` (optional unique link to an **active user with the driver role**), `is_active`. A driver (new or via role change) needs `license_no`. Audit omits phone/licence |
| — | — | No DELETE routes: vehicles are retired, crew deactivated (405) |
| `POST /vehicles`, `PATCH /vehicles/{id}` (changed) | `supervisor`, `super_admin` | **(CR-0001, FR-020)** Adds: `brand`, `model`, `year`, `colour`, `chassis_no`, `engine_no`, `stnk_no`, `stnk_expires_on`, `kir_no`, `kir_expires_on`, `insurance_policy_no`, `insurance_expires_on`, `tax_due_on`, `fuel_type`, `odometer_km`, `odometer_read_on`, `required_license_class`, `home_depot_id` (location of type warehouse/depot), `gps_device_id?`, and for `ownership` rental/vendor `vendor_name`, `contract_no`, `contract_from`, `contract_to`. Capacity is weight only (`capacity_weight_kg`); `capacity_volume_m3` is ignored; `capacity_dims` stays informational. Editing an expiry date is audited (old and new value); an edit within 7 days of a trip using the vehicle sends notification `EXPIRY_EDIT_NEAR_TRIP` to the Manager. `manager` and `dist_admin` read only |
| `GET /vehicles/{id}` (changed) | all four web roles | **(CR-0001, FR-020a)** Detail grouped as `identity`, `documents[] {type: stnk|kir|insurance, no, expiresOn, status: valid|expiring|expired, daysLeft, attachments[]}`, `capacity`, `ownership`, `history {trips[], statusChanges[]}`; `warningWindowDays` (default 30, OQ-4) |
| `GET /vehicles?` filters (changed) | | **(CR-0001)** Adds `readiness` (`ready|not_ready|blocked`), `depotId`, `documentStatus` (`expiring|expired`), `q` |
| `POST /vehicles/{id}/documents`, `DELETE /vehicles/{id}/documents/{docId}` | `supervisor`, `super_admin` | **(CR-0001)** Attach a document file (multipart, `type` stnk/kir/insurance/photo/other, max 10 MB, pdf/jpg/png) to a vehicle; remove an attachment (soft, audited) |
| `POST /vehicles/{id}/downtime/clear` | `supervisor` only | **(CR-0001, FR-025a)** `{note}` required (422 `NOTE_REQUIRED`, ≥ 10 chars). Clears the date-scoped `downtime` block (a block created by a failed critical checklist item); audited; notifies the Manager. 409 `NOT_IN_DOWNTIME`. `manager`, `super_admin`, `dist_admin` get 403 |
| `POST /vehicles/{id}/status` (changed) | `supervisor` (all statuses), `super_admin` (not `downtime`) | **(CR-0001, S7 review: manual downtime creation is `supervisor` only, `super_admin` gets 403)** Date-scoped blocks: `{status: maintenance|downtime|retired|available, from?, to?, note}`; the global status is no longer used for planning eligibility (FR-025). **(S5 review H3)** `available` while a downtime block exists answers 409 `DOWNTIME_ACTIVE` ("use downtime/clear"); creating `downtime` by hand is allowed for `supervisor` only. `super_admin` gets 403 on every downtime action (create, clear) and keeps the other status changes of master data |
| `POST /crew`, `PATCH /crew/{id}` (changed) | `supervisor`, `super_admin` | **(CR-0001, FR-021)** `role` is `driver` or `helper` (`crew` is retired); drivers add `license_class`, `license_no`, `license_expires_on`; all add `id_number`, `phone`, `photo_attachment_id`, `user_id` (linked login; required for app use; user must hold `driver` or `helper`). Edits of SIM expiry are audited and may notify the Manager as for vehicles. Phone, licence and ID number are returned only to `supervisor`, `super_admin` (others get `hasLogin`) |
| `GET/POST /crew/{id}/leaves`, `DELETE /crew/{id}/leaves/{leaveId}` | `supervisor`, `super_admin` | **(CR-0001)** Leave or unavailability periods `{from, to, reason}`; overlap with trips is a `CREW_ON_LEAVE` error on assignment |
| `GET /crew` filters (changed) | | **(CR-0001)** Adds `licenseStatus` (`expiring|expired`), `readiness`, `q` |
| `GET /readiness/trips/{tripId}` | all four web roles | **(CR-0001)** Readiness of one trip: eligibility result (§7.2 of SYSTEM-FLOW), checklist state, check-ins per crew member, loading check, `downtime` block, `startable: bool` with `reasons[]` (codes of §4a C) |
| `GET /readiness/checklist-template` | all roles (`GET`); `PUT` by `supervisor` only; confirm by `manager` only | **(CR-0001, OQ-3)** Checklist items `{key, label, critical}`; default list from OQ-3 (tyres, brakes, lights, oil/coolant, APAR (fire extinguisher), cylinder rack and straps, P3K, documents on board (PO decision 2026-12-12: one critical item)); edited by `supervisor` (`PUT`); any change to a `critical` flag does not apply at once but returns `202 {changeId, status: "pending_manager_confirmation"}` and needs `POST /readiness/checklist-template/changes/{changeId}/confirm` by a `manager` (409 `CRITICAL_CHANGE_NEEDS_MANAGER` otherwise); label-only edits and non-critical items apply immediately; `super_admin` gets 403 and cannot weaken the gate (S5 review M10) |
| `POST /readiness/trips/{tripId}/check-in` | `driver`, `helper` of that trip (web recording on behalf: `supervisor`) | **(CR-0001, FR-025a)** `{crew_member_id?, on_behalf_of?}` Opens 3 hours before the planned start (OQ-3); a second check-in is a no-op (200 with the first record). Field-app clients use the event form of §5.10 instead; this endpoint exists for online use and Supervisor correction |
| `POST /readiness/trips/{tripId}/checklist` | `driver` of that trip | **(CR-0001, FR-025a)** `{items[] {key, ok, note?}}`. A failed critical item sets the vehicle to `downtime` (date-scoped from now until cleared), notifies the Supervisors, and returns `startable: false`; a failed non-critical item is a warning. 409 `CHECKLIST_ALREADY_SUBMITTED` |
| `GET /readiness/warnings` | `supervisor`, `manager` | **(CR-0001, FR-025b)** Open warnings from the daily re-check (`VEHICLE_DOCUMENT_EXPIRED`, `CREW_DOCUMENT_EXPIRED`) per approved, not-started trip |

### 5.4a Locations (`/locations`) **(CR-0001, FR-008)**
| Method & path | Permission | Purpose |
|---|---|---|
| `GET /locations` | all four web roles | List `?q=&type=&region=&city=&active=0|1&limit=&cursor=`; typeahead for stop pickers (`q` over code, name, address, city) |
| `GET /locations/{id}` | all four web roles | Detail incl. `usedByRequests` count |
| `POST /locations` | `supervisor`, `super_admin`; `dist_admin` through the separate route `POST /requests/{id}/locations` (below), not through this one (S5 review L1: the rule is enforced by route and policy, not by a client flag; `dist_admin` calling `POST /locations` gets 403 `LOCATION_CREATE_RESTRICTED`) | `{code (unique), name, type (customer|supplier|warehouse|project_site|vendor|other), address, city, region, latitude?, longitude?, contact_name?, contact_phone?, time_window_start?, time_window_end?, access_notes?, erp_partner_code? (unique when set)}`. **(T-055 follow-up)** `time_window_end` must be after `time_window_start` (no overnight windows, PO decision 2026-12-12): equal or inverted gives 422 `VALIDATION_FAILED` on `time_window_end`; `PATCH` compares with the stored value when only one side is sent. A duplicate check on `name`+`address` returns 422 `VALIDATION_FAILED` with `details[].issue = POSSIBLE_DUPLICATE` (T-055 review: `POSSIBLE_DUPLICATE` is an issue, not an error code) and the matching ids unless `confirm_duplicate: true` |
| `POST /requests/{id}/locations` | `dist_admin` only (T-055 review: SECURITY-PLAN `request:enter`; `supervisor` uses `POST /locations`) on a request the caller may edit (`draft` or `revision`) | **(S5 review L1)** Creates a location from the request form with the same body as `POST /locations` except `code` (same duplicate check); the server forces `is_active = true`, `source = request_form`, `created_via_request = {id}`; audited. Admin may not edit or deactivate locations afterwards |
| `PATCH /locations/{id}` | `supervisor`, `super_admin` | Edit; `is_active` false deactivates (inactive locations cannot be chosen: 422 `LOCATION_INACTIVE` on requests). `dist_admin` cannot edit |
| `DELETE /locations/{id}` | — | **(S7 review)** No hard delete for any role, used or not: the route does not exist (405). A location is only deactivated (`PATCH` with `is_active=false`), so history and audit references stay intact |
| `POST /locations/migrate-from-requests` | `super_admin` (S6 migration tool, one time) | Idempotent creation of locations from distinct name+address pairs of existing free-text stops; re-run changes nothing |

### 5.5 Trips & Driver Execution (`/trips`, `/driver/*`)
| Method & path | Permission | Purpose |
|---|---|---|
| `GET /trips` | all four web roles (read) | Trip board w/ per-stop status |
| `GET /trips/{id}` | all four web roles (read); assigned driver and helper through `GET /field/trips/{id}` | Trip detail |
| `POST /trips/{id}/assign` | `supervisor`, `manager` | Assign vehicle+crew+schedule+stop order (FR-012/023) |
| `POST /trips/{id}/dispatch-check` | `supervisor`, `manager` | Verify loading+docs → `Ready` (FR-033) |
| `POST /trips/{id}/depart` | assigned `driver` through the `trip.start` event; web correction by `supervisor` | Trip → In Transit |
| `POST /trips/{id}/return` | assigned `driver` through the `trip.finish` event; web correction by `supervisor` | Trip → Returned |
| `POST /trips/{id}/cancel` | `supervisor` (trip of a draft or pending plan only), `manager`; trip of an `active` plan: `manager` only; started trip 409; `super_admin`, `dist_admin` 403 (SECURITY-PLAN `trip:cancel`) | Cancel w/ cascade handling |
| `/driver/*` rows of v0.7 | — | **(CR-0001) Replaced by §5.10 `/field/*`** (none of the `/driver/*` routes was implemented). `/trips/{id}/depart` and `/return` are served by the start and finish events of §5.10, not by separate driver endpoints. `GET /trips`, `GET /trips/{id}` now permit all four web roles (read); `assign`, `dispatch-check` by `supervisor` and `manager`; trip roles in the rows above read through the role mapping of §1 |

### 5.6 Reconciliation & Closure (`/reconciliation`)
**(S7 review)** Later phase (not in Sprint 3): routes are not registered until the module is built (deny by absence). Roles when built: `manager` and `dist_admin` (matrix `recon:manage`); `supervisor` and `super_admin` get 403.
| Method & path | Permission | Purpose |
|---|---|---|
| `GET /reconciliation` | `manager`, `dist_admin` | Queue of completed/returned trips awaiting recon |
| `GET /reconciliation/{requestId}` | `manager`, `dist_admin` | Plan-vs-actual comparison (FR-050) |
| `POST /reconciliation/{requestId}/variances/{vid}/resolve` | `manager`, `dist_admin` | Resolve variance w/ disposition |
| `POST /requests/{id}/close-check` | `manager`, `dist_admin` | Evaluate closure checklist → returns blockers |
| `POST /requests/{id}/close` | `manager`, `dist_admin` | Close DR (cascades shipment/trip) + enqueue ERP emission (FR-051/054) |
| `GET /assets/movements` | `manager`, `dist_admin` | Movement log incl. Asset_Tracker refs (FR-053) |

### 5.7 Reporting (`/reports`)
| Method & path | Permission | Purpose |
|---|---|---|
| `GET /reports/kpis` | `manager`, `super_admin` | KPI values for period + filters (FR-061); `supervisor`, `dist_admin` and field roles get 403 |
| `GET /reports/kpis/definitions` | the four web roles (S7 reconciliation: SECURITY-PLAN `kpi:definitions`; formulas carry no data; drivers and helpers never) | Versioned KPI formulas (FR-062) |
| `GET /reports/trips`, `/reports/cost` | `manager`, `super_admin` | Drill-down datasets |

### 5.8 Integrations (`/integrations/*`)
**(CR-0001, ADR-0005) ERP pull.** The ERP is pulled by DMS; the inbound `business-references` row below is kept only as an optional later push channel and is not used by the pull.
| Method & path | Permission | Purpose |
|---|---|---|
| `POST /integrations/erp/sync` | `dist_admin`, `manager` | "Sync now". Creates a `queued` run and dispatches the sync job. `202 {runId, status: "queued"}`. 409 `SYNC_IN_PROGRESS` if a run is queued or running; 422 `ERP_NOT_CONFIGURED`; rate limit 6/min per user. `supervisor`, `super_admin` get 403 |
| `GET /integrations/erp/sync-runs` | all four web roles | Runs newest first `?status=&trigger=&limit=&cursor=`: `id, trigger (schedule|manual), triggeredBy, startedAt, finishedAt, status (queued|running|succeeded|partial|failed), read, created, updated, skipped, failed, warnings, errorCode, errorMessage` |
| `GET /integrations/erp/sync-runs/{id}` | all four web roles | One run with `items[] {docType, docNo, revision, outcome (created|updated|skipped|failed|warning), reasonCode, requestId?}`; never contains payloads or secrets |
| `GET /integrations/erp/status` | all four web roles | `{connected: bool, lastRun {id, status, finishedAt}, banner: null or {code: ERP_SYNC_FAILED, message}, quarantined: n, nextRunAt}`; drives the warning banner for `dist_admin` and `manager` |
| `GET /integrations/erp/connection` | `super_admin` | `{system, baseUrl, authType, hasSecret, secretChangedAt, isActive, intervalMinutes}` (secret never returned) |
| `PUT /integrations/erp/connection` | `super_admin` | `{base_url, auth_type, secret? (write-only), is_active, interval_minutes (5..1440)}`. Host must be on the server allow-list (an empty allow-list denies all; 422 `VALIDATION_FAILED`, issue `HOST_NOT_ALLOWED`); port restricted; the host is resolved and pinned and internal ranges are refused (ADR-0005 D9). **Changing the host requires a new `secret` in the same request** (otherwise 422 `SECRET_REQUIRED_FOR_NEW_HOST`) and discards the old one; TLS verification cannot be disabled; audited without the secret value. Refused in production with the mock driver unless explicitly allowed (403 `ERP_MOCK_IN_PRODUCTION` on Sync now) |
| `POST /integrations/erp/connection/test` | `super_admin` | `ping()`; `{ok, error?: code}` |
| `GET /integrations/erp/quarantine` | all four web roles | Quarantined documents with reason code (ADR-0005 D3); part of the sync log (S5 review L2) |
| `POST /integrations/erp/quarantine/{id}/retry` | `super_admin`, `manager` | **(S5 review M9)** Clears the quarantine and failure counter of that document so the next run re-reads it; `202`. 404 `QUARANTINE_NOT_FOUND`. Audited |
| `GET /health` (existing, extended) | public minimal / authenticated detail | Detail adds `erpDriver: mock|http`; the ERP status banner shows "data contoh" when `mock` is active |
| (existing rows below) | | v0.7 rows, roles read through §1 mapping |

| Method & path | Permission | Purpose |
|---|---|---|
| `POST /integrations/erp/business-references` | ERP service token | Register SO/PO refs for DR linking (FR-006) |
| `POST /integrations/events` | ERP/AT service token | Inbound events (e.g., asset status change) |
| `GET /integrations/outbox` | `super_admin` | Outbound queue status (ops monitoring) |
| `POST /integrations/outbox/{id}/replay` | `super_admin` | Manual replay dead-letter; audited |

### 5.9 Admin (`/admin`)
| Method & path | Permission | Purpose |
|---|---|---|
| `GET /admin/users`, `GET /admin/users/{id}` | `super_admin` (read: `manager`) | **(CR-0001, SCR-17)** Users with roles, status, linked crew member; `?role=&active=&q=` |
| `POST /admin/users`, `PATCH /admin/users/{id}` | `super_admin` | **(CR-0001)** Create user, change name, email, active flag, password reset. Deactivating a user revokes their tokens. Roles are **not** changed here (below). **(S5 review H2)** For a target who holds `manager` or `super_admin`, changing email, password or credentials, or deactivating, does not apply at once: `202 {changeId, status: "pending_confirmation"}` and the same four-eyes confirmation as a role grant; on confirmation the target is notified, the Manager and all Super Admins are notified, tokens are revoked and a password change is forced at next login (`mustChangePassword`). 403 `SOD_OWN_ROLE` when the caller is the target |
| `GET /admin/roles` | `super_admin`, `manager` | **(CR-0001)** The six active roles with permissions (read only); retired roles listed as `retired: true` |
| `POST /admin/users/{id}/roles` | `super_admin` | **(CR-0001, §3b)** Role change request `{add: [roleCode], remove: [roleCode], reason}`. 403 `SOD_OWN_ROLE` for the caller's own user. Changes that touch `super_admin` or `manager` do not apply at once: response `202 {changeId, status: "pending_confirmation"}` (four-eyes); all other changes apply immediately (`200`). 409 `LAST_PRIVILEGED_ROLE` when the change would leave fewer than two active Super Admins or two Managers (a go-live condition; before go-live it is a warning) |
| `POST /admin/role-changes/{changeId}/confirm`, `.../reject`, `.../cancel` | `super_admin` other than the requester (confirm, reject); requester (cancel) | **(CR-0001, SCR-18)** Four-eyes confirmation. 403 `CONFIRMATION_SAME_USER` when the confirmer is the requester, and 403 `SOD_OWN_ROLE` when the confirmer is the **target** of the change (S5 review H2b); 409 `ROLE_CHANGE_STALE` (changed since, or older than 24 h). Applies the change, revokes the user's tokens, audits, notifies the Manager and all Super Admins |
| `GET /admin/role-changes` | `super_admin`, `manager` | **(CR-0001)** Pending and past role changes |
| `POST /admin/field-devices/{deviceId}/revoke` | `supervisor`, `super_admin` | **(S5 review)** Revoke the field token of a lost or shared device; next call from it is 401 `SESSION_EXPIRED`; its queue stays on the device until uploaded through the assist flow; audited |
| `GET /audit-logs` | `super_admin`, `manager` | **(CR-0001)** Audit trail query (FR-055), incl. role changes, expiry edits, downtime clearing, discards. `auditor` retired |
| `GET /settings/request-types` | all four web roles | Job category config (FR-001 extensibility); read by every role because the request form needs it |
| `PUT /settings/request-types` | `super_admin` | Change job category config; audited. `manager`, `supervisor`, `dist_admin` get 403 |

### 5.10 Field app (`/field/*`, `/auth/field-login`) **(CR-0001, ADR-0006)**
All routes need a token with exactly the ability `field` (wildcard tokens are refused) and the header `X-Device-Id` equal to the `device_id` bound to the token at login (mismatch: 401 `SESSION_EXPIRED`). Responses carry `Cache-Control: no-store`. Trip, stop and upload ids are UUIDs, not sequential numbers. `client_event_id` and `client_upload_id` are unique **per user** (`(user_id, id)`); another user's id is treated as not found. The local unlock **PIN** (ADR-0006 D4) is chosen by the user on the device, is **separate from the account password** and is never sent to the server, so no endpoint carries it. This whole section is new work (S5 review F3, F8). Rate limits: `field-login` 10/min per IP and per username; `events/batch` 60/min per user; `uploads` 120/min per user.

| Method & path | Permission | Purpose |
|---|---|---|
| `POST /auth/field-login` | public, rate limited | `{username, password, device_name, device_id (UUIDv4 generated by the app)}` → `{token, expiresAt, user {id, name, role, crewMemberId}}`. Token ability `field`, 24 h absolute, bound to `device_id`; a new login revokes the previous token of the same `device_id`. The password is checked first (dummy hash for unknown users); only then 403 `ROLE_NOT_ALLOWED_ON_FIELD` / 403 `ACCOUNT_INACTIVE`; wrong user or password is 401 `UNAUTHENTICATED` with one message. Throttle per IP, and per username+IP with progressive backoff (429) |
| `POST /auth/logout` | field or web token | Revokes the current token |
| `GET /field/trips` | `driver`, `helper` | Own trips (today and next 7 days); `?since=<serverTime>` returns only changed ones plus `removed[]` ids (polling every 60 s, ADR-0006 D11). Each trip: `id, code, planVersion, status, date, shift, plannedStart, vehicle {plate, type}, crew[] {id, name, role, checkedIn}, stops[] {id, seq, role, label, address, mapUrl, contactName, contactPhone, window, items[] {description, qty, uom, unitCount?}}, readiness {checklistDone, loadingCheck, downtime, startable, reasons[]}`, `serverTime`. Only trips where the caller is assigned; no other user's data |
| `GET /field/trips/{id}` | `driver`, `helper` (assigned) | One trip, same shape plus `events[]` accepted so far. Not assigned or not existing: 404 `TRIP_NOT_FOUND` |
| `POST /field/events/batch` | `driver`, `helper` | Ordered, idempotent replay. Body `{sentAt, events[] (1..20)}`, event `{client_event_id (UUIDv4), trip_id, plan_version, type, client_at (ISO with offset), payload, on_behalf_of?}`. Types and payloads: `checkin {}`; `checklist.submit {items[] {key, ok, note?}}` (driver); `trip.start {}` (driver); `stop.arrive {stop_id}`; `stop.complete {stop_id, result (delivered|partial|failed|picked_up), items[] {request_item_id, actual_qty}, exception_reason?}`; `stop.depart {stop_id}`; `evidence.attach {stop_id, kind (photo|signature), upload_id}`; `trip.finish {}` (driver). Events are processed in order per trip under a trip row lock. Response **200** `{results[] {client_event_id, status: accepted|duplicate|rejected|blocked, code?, message?, serverEventId?, receivedAt}}`; the batch status is 200 even when events are rejected. A duplicate returns the stored result and changes nothing (accepted or rejected). Same UUID with different payload: that event gets `rejected` with `EVENT_ID_REUSED`. Each stored event keeps a `payload_hash` (that is what makes `EVENT_ID_REUSED` detectable). `plan_version` is checked **per event** against the current version of that event's own trip. Events are processed in batch order; a rejection makes later events of the **same trip** `blocked`, while events of other trips in the batch continue (blocking is per trip, ordering across trips is the batch order). `lockForUpdate` on the trip is proven only on PostgreSQL, so the concurrency test runs there. `upload_id` must belong to the caller, the same trip and the same stop; `stop_id` must belong to the trip; foreign ids are answered as not found (`rejected`, `NOT_FOUND`). `on_behalf_of` is accepted only for a crew member **without a linked login who is on the same trip**, and never for start or finish (403-style `rejected` with `ON_BEHALF_NOT_ALLOWED`); such events are flagged `onBehalf: true` for Supervisor review. Events whose `client_at` is after the expiry of the recording token are accepted and flagged `lateAfterTokenExpiry`. Whole-batch errors: 401 `SESSION_EXPIRED`, 403, 413 (body above 1 MB), 422 `VALIDATION_FAILED` (structure), 429. `recorded_by` is the caller; `on_behalf_of` is allowed only for a crew member without login on the same trip. Server stores `client_at`, `received_at`, `clock_skew_ms`. Rejection codes: §4a C. After a rejection the server answers `blocked` (`DEPENDS_ON_REJECTED_EVENT`) for later events of that trip in the same batch |
| `POST /field/uploads` | `driver`, `helper` | Multipart `{client_upload_id (UUIDv4), trip_id, stop_id, kind, file}`; idempotent by `client_upload_id` (same id returns the existing upload, 200; new 201 `{uploadId, size}`). **Limits (resolves UI-UX UQ-5):** photo JPEG/PNG/WebP, max 5 MB, max 6 per stop; signature PNG, max 200 KB (max 600 x 300 px), 1 per stop. Image header is read first and an image above about 25 megapixels is refused before decoding (422 `UPLOAD_TYPE_NOT_ALLOWED`, issue `IMAGE_TOO_LARGE`). Type checked by magic bytes and by decoding; images are re-encoded (EXIF/location data stripped); stored on the private disk under random names. Errors 413 `UPLOAD_TOO_LARGE`, 415 `UPLOAD_TYPE_NOT_ALLOWED`, 422 `UPLOAD_LIMIT_REACHED` |
| `GET /field/session` | `driver`, `helper` | Token and device state `{userId, deviceId, expiresAt, serverTime}`; 401 `SESSION_EXPIRED` when expired, revoked or device mismatch |
| `POST /auth/field-assist` | `supervisor` (own web credentials, password checked first) | **(S5 review M4, S7 review)** Shared-phone assist: `{username, password, device_id, previous_user_id}` → token with ability `field-assist`, **device-scoped** (valid only for that `device_id`) and valid for **15 minutes** (`expires_at` set on the token). Conditions, all server-side: (1) at most **3 assist sessions per day per device** (409 `ASSIST_LIMIT_REACHED`); (2) the assisting Supervisor must **not have created, edited or submitted any plan of a trip in the previous user's queue** (403 `SOD_ASSIST_OWN_PLAN`; checked again on upload, because the queue is only known then; another Supervisor or the Manager assists); (3) the token records its **issue time**. This issue route plus the two routes below are the **three** assist routes; the `field-assist` token can call only the two `/field/assist/*` routes and nothing else |
| `POST /field/assist/upload-queue` | `field-assist` token | Uploads the previous user's queued events and discard notices from the device. Each event must carry the original `user_id` it was recorded for and is stored under that user, flagged `uploadedByAssist = supervisorId`; gate rules still apply; response as `events/batch`. **(S7 review)** An event whose `client_at` is **later than the issue time of the assist token** is refused (`rejected`, `CLIENT_AT_AFTER_ASSIST`), so a Supervisor cannot add events after taking the phone. Stored events are **never modified**: each accepted assisted event gets a `field_event_reviews` row with `kind = assist_upload`, `status = pending` (below). `SOD_ASSIST_OWN_PLAN` is returned for the whole call when any trip in the queue belongs to a plan the caller built |
| `POST /field/assist/wipe-confirmation` | `field-assist` token | `{device_id, previous_user_id, event_count}`; allowed only when the server holds results for every queued id (409 `CONFLICT` otherwise); writes audit `field.queue_wiped_by_assist` (device, previous user, count, Supervisor) and returns `{ok: true}` so the app wipes. Offline wipe is refused by the app |
| `GET /field/event-reviews?status=pending` | `driver`, `helper` | **(S7 review)** Events recorded **for the caller** by an assisting Supervisor (or on the caller's behalf) that wait for the caller's decision. The app calls it **at next login** and blocks nothing else until the driver has seen the list. Each item: `{reviewId, clientEventId, tripId, type, clientAt, summary, kind: assist_upload\|on_behalf, status: pending, uploadedByAssist}` |
| `POST /field/event-reviews/{reviewId}/confirm`, `POST /field/event-reviews/{reviewId}/dispute` | `driver`, `helper` (the person the event was recorded for) | **(S7 review)** `confirm {}` or `dispute {reason (≥ 10 chars)}`. Writes the review row only; the event row stays unchanged. A dispute notifies the Supervisors and the Manager, is shown on the trip board and is audited (`field.event_disputed`). Idempotent; a decided review answers 409 `CONFLICT` for a different decision |
| `POST /field/events/discards` | `driver`, `helper` | Discard notice `{discards[] {client_event_id, type, trip_id, client_at, reason (SALAH_INPUT|TIDAK_JADI|SUDAH_DITANGANI_SUPERVISOR|LAINNYA), reason_text?, summary}}`; idempotent by `client_event_id`; visible to Supervisors on the trip board; audited. A discard of an `accepted` event is refused (409 `CONFLICT`) |
| `GET /field/events/{clientEventId}` | `driver`, `helper` | Result of one event (accepted or rejected with code), used to refresh the conflict card |

**Events are immutable (S7 review).** A row in `field_events` is never updated after it is written: not its status, payload, flags or review state. Everything that happens to an event afterwards (driver confirm, driver dispute, Supervisor review of an on-behalf or assisted event) is a row in the separate resource/table `field_event_reviews` (`id`, `field_event_id`, `kind` `assist_upload|on_behalf`, `status` `pending|confirmed|disputed`, `decided_by`, `decided_at`, `reason`). The API shows it as a nested read-only object, never as an editable event field. Example (`GET /field/events/{clientEventId}`, `GET /trips/{id}/events` items):
```json
{ "clientEventId": "…", "status": "accepted", "type": "stop.complete", "clientAt": "…", "receivedAt": "…",
  "onBehalf": false, "uploadedByAssist": "<supervisorId>", "lateAfterTokenExpiry": false,
  "review": { "reviewId": "…", "needsReview": true, "outcome": null,
              "reviewedBy": null, "reviewedAt": null,
              "driverConfirmedAt": null, "driverDisputedAt": null, "disputeNote": null } }
```
`review` mirrors the one `field_event_reviews` row of the event (DATABASE-SCHEMA §8.3a; `outcome` = `review_outcome`: `confirmed|dismissed|escalated`; `uploadedByAssist` is derived from `assist_session_id` → `field_assist_sessions`). It is `null` for events that need none. Supervisors see `needsReview` and the driver confirm/dispute on the trip board; a driver dispute is a visible exception resolved by the Supervisor or Manager (an update of the review row, never an edit of the event). `on_behalf` events are reviewed by a Supervisor with `POST /trips/{id}/events/{clientEventId}/review {decision: confirm|dismiss|escalate, note}` (roles `supervisor`, `manager`; the Supervisor who built the plan is refused, `SOD_ASSIST_OWN_PLAN` rule).

Office side (roles `supervisor`, `manager`, `super_admin`; `dist_admin` 403, SECURITY-PLAN `trip:events`): `GET /trips/{id}/events` returns accepted events, rejected events with their codes, and discard notices, so the Supervisor sees conflicts and unsent evidence (UF-11). Photos are served through `GET /trips/{id}/evidence/{uploadId}` (authenticated `web` token and policy check on every request, roles `supervisor`, `manager`, `super_admin` only; `dist_admin` gets 403; a signed URL is only an additional short-lived, user-bound token and never replaces authentication), with `X-Content-Type-Options: nosniff`, a fixed `Content-Type` from the re-encoded type, and `Content-Disposition: attachment` for non-images (S5 review M11). The Supervisor trip board reads `GET /trips` and `GET /trips/{id}/events` (events, rejections with codes, discard notices, `onBehalf`, `lateAfterTokenExpiry`, `uploadedByAssist` flags); this is the Supervisor review read (S5 review).

**Office attachment limits for requests (UI-UX UQ-5, same decision):** types PDF, JPEG, PNG, WebP; max 10 MB each; max 5 per request; images re-encoded as above; PDFs stored as uploaded, served with `Content-Disposition: attachment` and `nosniff`.

## 6. Webhooks / Events (outbound, via outbox)
| Event | Payload summary | Consumers |
|---|---|---|
| `request.status_changed` | requestId, code, from, to | ERP |
| `trip.completed` | tripId, stops summary | ERP, dashboards |
| `pod.captured` | shipmentId, evidence refs | ERP |
| `asset.movement_recorded` | assetRef, from, to, qty/serials | Asset_Tracker |
| `closure.completed` | requestId, reconciliation summary | ERP |

## 7. Versioning & Deprecation
- `/api/v1` frozen at S5; breaking changes → `/api/v2`; old version ≥ 6 months with `Deprecation`/`Sunset` headers.

## 8. Change Log
| Version | Date | Change |
|---|---|---|
| 0.8-draft (T-056) | 2026-12-14 | T-056 as implemented: `POST /requests` creates a `draft` (Admin only, `location_id` stops from the master, no transitional name+address pair), `PATCH` needs `expected_updated_at`, `submit` answers `REQUEST_INCOMPLETE`/`EVIDENCE_REQUIRED`/`URGENT_REASON_REQUIRED`, `validate` answers `SOD_OWN_ENTRY`/`SOD_OWN_COMPLETION` and `REQUEST_STATE_INVALID`, `decide` and `emergency-approve` answer 410 `ENDPOINT_RETIRED`, `cancel` needs a reason, `GET /requests/{id}/warnings`, `POST /requests/{id}/attachments`; `Idempotency-Key` is not implemented yet (needs storage, DATABASE-SCHEMA 13); Indonesian validation messages on these endpoints only |
| 0.8-draft (S7 review alignment) | 2026-12-10 | S7 review alignment (security and schema reviews): live rows of §5.2a, 5.3, 5.4, 5.5, 5.6, 5.7, 5.8, 5.9 moved from the retired `admin` to the §3b roles per the SECURITY-PLAN matrix (reports and outbox `super_admin`, reconciliation `manager`/`dist_admin` later phase, `settings/request-types` write `super_admin`, read all four); request warnings readable by all four roles (dismiss not `super_admin`); no hard delete of locations (`LOCATION_IN_USE` removed); evidence view `supervisor`, `manager`, `super_admin` only; manual downtime creation `supervisor` only; checklist template edit `supervisor`, critical flag confirmed by `manager`; SOD-08 setup mode closed by one audited command; assist flow conditions (driver confirm or dispute at next login, 3 sessions/day/device, `SOD_ASSIST_OWN_PLAN`, `client_at` after issue refused, device-scoped 15 min token, three assist routes); events immutable, review state in `field_event_reviews` with new review routes; field PIN separate from the password; per-token `expires_at`, global expiration null or at least 1440, idle timeout in `Sanctum::$accessTokenAuthenticationCallback`; `plan.*` audit row in the same transaction; new codes `SOD_ASSIST_OWN_PLAN`, `ASSIST_LIMIT_REACHED`, `CLIENT_AT_AFTER_ASSIST` |
| 0.8-draft (S5 review fixes) | 2026-12-10 | S5 review fixes (security-engineer, backend-engineer): error envelope stated as new work with additive `validation`; pagination documented as implemented; abilities, wildcard refusal and roles stated as new work; device binding (`X-Device-Id`); per-user unique client ids, ownership and on-behalf rules; late-after-expiry flag; login hardening; assist flow and device revoke; request warnings read, acknowledge and feed; quarantine list for all roles and retry; ERP host change clears secret, mock guard; four-eyes for credential changes and confirmer rules; downtime `DOWNTIME_ACTIVE`; checklist template critical flag needs Manager; Admin location creation by separate route; 25 MP image limit, nosniff; new codes |
| 0.8-draft | 2026-12-10 | CR-0001 / APR-0008: role model (four web roles, `driver`, `helper`, token abilities `web` and `field`, §3); error envelope codes and the error and warning catalogue §4a (NFR-009, NFR-011); requests: `draft`, Admin entry, submit/validate rules, SoD, urgent reason, weight-only, filters, control view, retired `/decide` and `/emergency-approve`; plans: filters, order pool, cylinder allocations, schedule board, loading check; fleet: full vehicle and crew detail, documents, leave, readiness endpoints (check-in, checklist, downtime clear); locations CRUD §5.4a; ERP sync and run log §5.8 (ADR-0005); user and role admin with four-eyes §5.9; field app API §5.10 (ADR-0006); `volume` ignored (FR-014); `/driver/*` replaced by `/field/*`; note that routes were already under `/api/v1`; renamed codes `CAPACITY_WEIGHT` → `CAPACITY_EXCEEDED`, `WEIGHT_UNKNOWN` → `WEIGHT_MISSING`, `VEHICLE_UNAVAILABLE` → `VEHICLE_BLOCKED`; validation errors are 422 `VALIDATION_FAILED` (v0.7 said 400) |
| 0.7-draft | 2026-12-04 | T-027: plan lifecycle endpoints; approve requires `expected_updated_at`; APR-0007 tentative bookings |
| 0.6-draft | 2026-12-04 | T-026: plan builder endpoints as implemented (incl. review fixes: optimistic concurrency, stable codes via keys, request lock) |
| 0.5-draft | 2026-12-04 | T-025: cargo rules endpoints and constraint violation codes; APR-0006 governance; review fixes |
| 0.4-draft | 2026-12-04 | T-024: fleet endpoints detailed as implemented (incl. review fixes: PII visibility, login-link rule, validated filters/limit) |
| 0.3-draft | 2026-12-04 | T-020: routes now served under `/api/v1` |
| 0.2-draft | 2026-12-04 | Audit follow-up: request bodies are snake_case; `/decide` body field is `action`; validate permission incl. admin; PATCH only in `Revision`; version header split into API vs document version |
| 0.2-draft | 2026-12-04 | APR-0004: `/validate` endpoint; emergency reason; cargo class & time window fields; documented `/decide` as implemented form of approve/request-revision |
| 0.1-draft | 2026-12-03 | Initial endpoint map from PRD/SYSTEM-FLOW |
