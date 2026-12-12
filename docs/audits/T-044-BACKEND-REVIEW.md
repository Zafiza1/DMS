# T-044 backend review: migration 018b (field app tables and models)

Reviewer: backend-engineer (independent of the builder). Branch `feat/T-044-field-tables`, commits a303782 and e28e185. Review only; no source changed, nothing committed. Reviewed as the future owner of the T-073..T-076 field APIs.

## Verdict: APPROVE WITH CHANGES

The schema matches DATABASE-SCHEMA section 8 (8.1, 8.2, 8.3, 8.3a, 8.3b, 8.4, 8.6) and the section 11 index table column for column, on both engines. No blocking defect. The changes below are small and concern the model layer (silent attribute discarding that will bite the T-073 services), one derived-field gap against API 5.10, and a few test gaps. None changes the migration DDL.

## Evidence

- `php artisan test` equivalent on `tests/Feature/FieldTablesSchemaTest.php` (SQLite): 25 tests, 25 passed, 135 assertions.
- `PG_TEST_DATABASE=dms_t044be_pgtest PG_FULL_SUITE=0 bash ci/pg.sh`: pgsql group 50 run, 0 failed, 0 skipped.
- Artisan round trip on a scratch SQLite file: `migrate` (all migrations), `migrate:rollback --step=2` (019 then 018b rolled back), `migrate` again: all DONE, 19 `field_*`, `trip_assignment_history` and `uq_fu_signature` schema objects present afterwards. Scratch file deleted.
- Line by line comparison of the migration with sections 8 and 11 (below). Not done: mutation testing of the CHECKs, full-suite rerun (builder's 649/0 and 647/0 not independently repeated).

## Schema conformance

| Item | Result |
|---|---|
| Columns, types, lengths, nullability, defaults of all 7 tables | Match the doc. Columns the doc leaves unmarked are NOT NULL (consistent with the rest of the doc, e.g. `captured_at` is the only one called out as NULL). |
| FK actions | RESTRICT everywhere; CASCADE only on `field_devices.user_id` and `trip_assignment_history.trip_id`, as written. No FK on `field_events.token_id/device_id`, `field_assist_sessions.device_id`, discards to events, as written. |
| CHECKs | All 14 named CHECKs present and equal to the doc, including the 15 minute TTL (interval on PG, `datetime(issued_at,'+15 minutes')` on SQLite) and `on_behalf = (on_behalf_of IS NOT NULL)`. |
| Unique | `(user_id, client_event_id)` events and discards, `(user_id, client_upload_id)`, `field_event_reviews.field_event_id`, `(user_id, device_id)`. |
| Partial indexes | `uq_fu_signature` (`kind = 'signature'`) and `field_event_reviews_needs_review_index` (`WHERE needs_review` PG, `= 1` SQLite), both as in section 11. |
| Plain indexes | All 9 documented indexes present, plus `field_devices(device_id)` and `trip_assignment_history(user_id, trip_id)`. |
| Conventions vs 010-013/019 | Raw `CREATE TABLE` with named CHECKs on both engines (same as 019 `role_change_requests`), `down()` refuses with data (same pattern as 019 `refuseWhenDataWouldBeLost`), migration order 180000 sits after 018a/013 and before 019, depends only on tables created earlier. |
| `down()` | Checks all seven tables before dropping any, so it cannot half-drop. Verified through artisan rollback and by the tests. |

## Answers to the builder's questions

1. **`field_uploads.width/height` NOT NULL: agree.** The doc leaves them unmarked, and the API 5.10 pipeline decodes every image (magic bytes, header read for the 25 MP refusal, re-encode to strip EXIF), so both values always exist, signatures included (PNG canvas, max 600 x 300). NOT NULL also makes a service that forgets to record them fail loudly. Keep.
2. **No CHECK on `trip_assignment_history.role`: agree.** It mirrors `trip_crew.role`, which has no DB CHECK either; the vocabulary is the `CrewRole` enum (`driver`, `helper`). A CHECK would need migrating if a role is added. Validate in the writer. Optional: cast `role` to `CrewRole` on the model (F6).
3. **No CHECK on `field_event_discards.event_type`: agree, with a reason.** The table is append-only (T-046). A CHECK that rejects a type the app does not yet know would make the discard notice unrecordable and unfixable, and the notice is evidence. Validate with `Rule::in(FieldEvent::TYPES)` at the API (T-075), not in the database.

## Findings

| ID | Severity | Where | Finding | Required fix |
|---|---|---|---|---|
| F1 | Medium | `app/Domain/Field/Models/FieldEvent.php:37`, `FieldUpload.php:32`, `FieldDevice.php:24`, `FieldEventReview.php:23`, `FieldEventDiscard.php:26`; test `FieldTablesSchemaTest.php:322` | The guarded design is right (recorder, status, token, device and assist attribution must come from the auth context), but `Model::preventSilentlyDiscardingAttributes` is not enabled anywhere in `app/` or `bootstrap/` (grep found nothing). So `FieldEvent::create([... 'assist_session_id' => $s, 'token_id' => ...])` drops those keys without error. `user_id`, `status`, `received_at` are NOT NULL and fail loudly, but `assist_session_id`, `device_id`, `token_id`, `clock_skew_ms`, `late_after_token_expiry` are nullable or defaulted: the audit attribution of an assisted event would be lost silently. Only the two fully guarded models throw (`MassAssignmentException`, asserted at test line 335). | Before T-073: pick one convention and write it in the model docblocks or the field service README: services always use `forceCreate()` / `forceFill()` for the guarded columns, and enable `Model::preventSilentlyDiscardingAttributes(! app()->isProduction())` in `AppServiceProvider::boot` (or a named factory method on `FieldEvent`). Add one test that a `FieldEvent::forceCreate` with all attribution columns round-trips. Not a schema change. |
| F2 | Low | `FieldEvent.php:37` | `on_behalf_of` is fillable but `on_behalf` is not, and the DB CHECK requires `on_behalf = (on_behalf_of IS NOT NULL)`. A service that mass-assigns `on_behalf_of` alone inserts `on_behalf = false` and gets SQLSTATE 23514 (500), not a 422. | Derive the flag in the model, for example a `saving` hook (`on_behalf = on_behalf_of !== null`), or have the service set both. Add a model-level test. |
| F3 | Low | `docs/api/API-SPEC.md` 5.10 (review object, line 375) vs DATABASE-SCHEMA 8.3a; ADR-0006 line 127 | API returns `kind: assist_upload\|on_behalf` and `status: pending\|confirmed\|disputed`; the table has neither column (it has `needs_review`, `review_outcome`, the two driver timestamps). Both are derivable (`kind` from `assist_session_id` or `on_behalf_of` on the event; `status` from the two driver timestamps), but an event that is both assisted and on behalf, and reviews created for blocked events or clock skew (no kind in the API enum), are not defined. ADR-0006 still describes the older `kind/status` columns. | No change to 018b. Record the derivation rule (precedence when both apply; how blocked/skew reviews are shown) before T-076, in the API spec or a decision-log entry, so T-076 does not invent it. |
| F4 | Low | `FieldTablesSchemaTest.php:186` | `$this->assertTrue($upload->stop->is($upload->stop));` compares an object with itself and proves nothing. | Compare with `TripStop::find($upload->stop_id)`. |
| F5 | Low | `FieldTablesSchemaTest.php` (SQLite file), both test files | Gaps: (a) `size_bytes = 1` accepted, the lower boundary of `> 0`, is not tested on either engine (only 0 rejected); (b) on SQLite nothing checks the named indexes or the `needs_review = 1` predicate of the partial index, so a typo there passes (the PG file checks it, `FieldTablesPgTest.php:169`); (c) FK RESTRICT is not tested for `field_events.stop_id`, `field_uploads.stop_id/trip_id`, `field_devices.revoked_by`, `trip_assignment_history.user_id`. Existing boundary tests are good: TTL exactly 15 min accepted and +1 s rejected on both engines, zero length, negative, self assist. | Add (a) and (b) (a `sqlite_master.sql` lookup is enough). (c) is optional. |
| F6 | Info | `TripAssignmentHistory.php:30` | `role` is a plain string while `TripCrew` exposes `CrewRole`. T-073 compares roles. | Optional `'role' => CrewRole::class` cast. |
| F7 | Info | Models | Convenience relations the T-073..T-076 services will want are missing: `FieldEvent::uploads()` (hasMany on `attached_event_id`), `Trip::fieldEvents()`, `FieldEvent::resends()`. | Add when needed; not required now. |
| F8 | Info | migration | No index on the nullable FK columns the services will filter or that RESTRICT deletes must scan: `field_events.assist_session_id`, `resend_of_event_id`, `stop_id`, `field_uploads.attached_event_id`, `assist_session_id`, `field_event_reviews.reviewed_by`. The doc does not list them and the tables are small, so correct as written (section 11 says unused indexes are dropped before freeze). | Revisit with EXPLAIN when T-073 queries exist. |
| F9 | Info | migration | `created_at ... DEFAULT CURRENT_TIMESTAMP` and `updated_at` default are not in the doc; harmless because Eloquent sets them, but on PG `CURRENT_TIMESTAMP` is the session time zone. Also on SQLite a raw insert with an ISO-8601 `T`/`Z` timestamp makes `datetime(issued_at,...)` NULL and the TTL CHECK then passes (NULL is not a violation); the app path stores `Y-m-d H:i:s`, so only raw SQL is affected. | None now. Note for T-046 trigger tests, which will write raw SQL. |

## Fit for T-073..T-076

- Idempotent replay: `(user_id, client_event_id)` unique plus the stored `payload_hash` supports "same id, other hash is EVENT_ID_REUSED"; a duplicate returns the stored row. Service must hash the raw canonical request payload, not the `array` cast (an empty JSON object round-trips as `[]`).
- `GET /field/events/{clientEventId}` and `GET /trips/{id}/events` are served by the unique and the `(trip_id, received_at)` index.
- Uploads: `(user_id, client_upload_id)` idempotency, one signature per stop by partial unique, 6 photo limit left to the API under the trip lock, as designed.
- Assist: all three assist indexes, self-assist and TTL CHECKs, and attribution FKs are there; every column T-046 needs to freeze exists.
- Factories produce valid rows (uploads create a stop that belongs to the trip; reviews build their event; assist TTL sits exactly on the 15 minute limit, deliberately boundary-valid).
- Tests are deterministic: fixed `startOfSecond()` base per test, no sleeps, savepoint wrapped negative cases so PG does not abort the transaction.

## Required before merge

F1 (convention plus guard), F4 (tautology), F5(a)(b). F2 and F3 may be tracked as T-073/T-076 follow-ups if recorded in the task notes.
