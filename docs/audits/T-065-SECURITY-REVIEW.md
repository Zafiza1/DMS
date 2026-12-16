# T-065 security review (crew backend: PII masking, reveal, leave, SIM)

Reviewer: security-engineer (independent). Range: `origin/main..HEAD` (4f7d48e). Date: 2026-12-15.

## Verdict: APPROVE (3 Low, 3 Info; no required change before merge)

Tests run (backend): `phpunit --filter='Crew|PiiReveal|CoCrew|FleetApi|Rbac'` -> 287 tests, 271 passed, 16 skipped (PG-only), 9 incomplete, 0 failures.

## Checked and sound

- Reveal authorization: route is under `abilities:web`; `CrewPiiController::reveal` calls `authorize('revealPii')` -> `FleetPolicy::viewPii` = active user + `fleet:pii-view` (only super_admin and supervisor, `PermissionCatalogue.php:42`). Manager and dist_admin get 403 (`PiiRevealTest::test_other_roles_cannot_reveal`, RBAC matrix row `POST /crew/{crewMember}/reveal`). Field is whitelisted (`Rule::in(PiiMask::FIELDS)`), unknown field 422 and not counted. POST, `Cache-Control: no-store, private`, `whereUuid`.
- Rate limit: `RateLimiter::hit` (atomic) keyed per user, 3600 s; 31st call -> 429 + Retry-After, audited as `crew.pii_reveal_refused`. Alert exactly when count == 21 (`> 20`), once per window, audit + `CrewPiiRevealThresholdReached` (ids/counts only). Matches PC-03 (30/h, alert above 20).
- Audit never holds values: reveal audits `{field}` only; create/update audit non-PII fields plus `pii_changed`/`pii_fields` names (`CrewMemberController.php`); leave audit stores dates and `has_reason`, not the reason. `PiiRevealTest::test_no_pii_in_audit_payloads_or_logs...` covers it.
- Lists: `CrewMemberResource` never emits KTP/SIM (not even masked); phone only with `viewPii`; class/expiry/userId only with `update`. Detail adds masked values for `viewPii` only. Manager/dist_admin see name, role, active, hasLogin, expiry chip. `CrewMember::$hidden` now covers `id_number` and `license_no`. No other app code serialises crew PII (grep: PlanResource/TripController expose id, name, role only).
- At rest: `id_number` and `license_no` keep the `encrypted` cast (T-047/T-048); `CrewPiiAtRestTest` present. Search `q` is name-only (PII not searchable).
- PC-04: `CoCrewView` returns name and role only; contact is the Supervisor `app_settings` entry (`CoCrewPhoneTest`).
- Leave: dates to all four web roles, `reason` only for `viewPii`; write/delete need `update` (fleet:manage); delete scopes the leave to the crew member (404 otherwise); overlap check serialised with `lockForUpdate` inside the transaction; audit in the same transaction.
- DB: no new table or column. `crew_leaves` and `crew_members` already in `deploy/db/grants.sql` (dms_app SIU; dms_readonly allowlist excludes phone, license_no, id_number, reason, name).
- Error codes: `CREW_LEAVE_OVERLAP` in catalogue + lang; `RATE_LIMITED` existing; API-SPEC updated.

## Findings

**F1 (Low) Legacy driver without `license_class` cannot be edited (builder's known risk).** `CrewMemberRequest::after()` (lines ~64-79) re-validates `license_no`/`license_class` from the stored record for ANY PATCH of a driver, including a bare `is_active=false`. Judgement: acceptable for merge because the editor can supply the class in the same PATCH and no PII is exposed, but it makes deactivating (offboarding) a legacy driver depend on data entry. Suggested fix (can follow in T-079/T-085): enforce only when the request touches `role`, `license_no` or `license_class`, or exempt payloads that only set `is_active=false`.

**F2 (Low) Refused reveals are an unbounded audit write.** `CrewPiiRevealer.php` writes `crew.pii_reveal_refused` on every request over 30 (counter still increments, window does not extend). A compromised supervisor token could flood `audit_logs`. Fix: audit only the first refusal per window (`$count === LIMIT + 1`) or add a coarse `throttle` middleware on the route.

**F3 (Low) Reveal counter is cache-backed (`CACHE_STORE=database`).** A cache flush or `cache:clear` resets the 30/h window and the alert. Acceptable for a zero-cost deployment; document that cache clearing in production resets the limiter, or add a note to the runbook.

**F4 (Info)** `phone` is plain text at rest (no `encrypted` cast); only KTP/SIM are encrypted per T-047/T-048. Consistent with the schema, but it is a PII column readable by anyone with DB access other than `dms_readonly`.

**F5 (Info)** Leave `reason` is plain text at rest and is returned in the response of POST /leaves, always to holders of `fleet:pii-view` (all `fleet:manage` holders have it today). If `fleet:manage` is ever granted to a role without `fleet:pii-view`, the resource still redacts correctly (it checks `viewPii`), so no leak.

**F6 (Info)** `CoCrewView` has no route yet; PC-04 is covered at service level only. The consuming endpoint (field trip view) must call it and must not add crew phone; re-check at that task. `GET /crew/{id}/leaves` caps at 200 rows without pagination (acceptable).

Frontend `FleetCrew` still reads `licenseNo` (T-079): it will show nothing instead of leaking; no security impact.
