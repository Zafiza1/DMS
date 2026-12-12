# T-055 QA review: Locations API (API-SPEC 5.4a)

Reviewer: qa-engineer (independent of the builder). Branch `feat/T-055-locations-api`, commit 4ac0059. Review only; no source changed (every mutant reverted; `git status` shows only the audit files).

## Verdict: APPROVE WITH CHANGES

All eight named tests exist and each kills its main mutant. Role x route matrix, duplicate check, LIKE escaping, lat/long ranges, LOC-M reserved prefix, tool idempotency and the LocationKey == 013 `keyFor` equality are tested. Two required changes (F1, F2, both hand-offs/gaps at the T-056 boundary) and several recommendations.

## Evidence

- SQLite `artisan test --filter=LocationApiTest`: 17/17, 261 assertions. PG: `PG_TEST_DATABASE=dms_t055qa_pgtest PG_FULL_SUITE=0 bash ci/pg.sh`: pgsql group 72/72, 0 skipped.
- Mutants (SQLite suite). Killed: duplicate check removed (create), duplicate check removed (update), lat range removed, long range removed, non-draft status allowed, requester-owner check removed, LIKE escaping removed, `source` not forced, `source` + is_active input accepted, `q` max raised, limit max raised, Super-Admin-only migrate check removed, tool `migration_key` dropped, tool `updated_by` dropped, tool coordinate range dropped, SelectableLocation inactive branch removed. PG: id tiebreaker removed killed by `test_cursor_pages_cover_every_row_once`.
- Survived: removing the forced `is_active => true` alone (equivalent: DB default true and no `is_active` rule on create; harmless), `->ignore()` on the `erp_partner_code` unique rule (F4), removing the `UniqueConstraintViolationException` catch alone, and removing the `code` pre-check alone (F3).
- Probes (deleted): q of 100 chars 200; limit 100 200; limit 0 / abc 422; array `q` 422; invalid cursor 200 (first page); `time_window_end < start` 201; `'maybe'` for confirm_duplicate 422; blank name 422; SQLite `q=école` does not match `ÉCOLE` (F5).

## Acceptance coverage

| Criterion | Test | Verdict |
|---|---|---|
| Admin uses request route, forced `source=request_form`, active, server code `LOC-R`, trust columns ignored, audit | `admin_uses_request_route` (draft and revision) | Yes |
| Wrong state, non-owner, other roles on request route | `request_route_refuses_wrong_state_owner_and_role` | Yes |
| Admin 403 `LOCATION_CREATE_RESTRICTED` incl. empty body | `admin_cannot_post_locations` | Yes |
| Admin cannot PATCH | `admin_cannot_patch` | Yes |
| Duplicate 422 `VALIDATION_FAILED` + `details[0].issue=POSSIBLE_DUPLICATE`, matchingIds, confirm, update path, request route | `duplicate_needs_confirmation`, `..._sees_migrated_locations` | Yes |
| No DELETE (405) | `no_delete_route` | Yes (4 roles x 2 paths) |
| `LOCATION_INACTIVE` | `inactive_refused_on_request` | Rule only, not through a route (F1) |
| Typeahead filters, wildcards literal, validation | `typeahead_filters` | Yes |
| Tool Super Admin only, idempotent, dry run, no contact copy, `LOC-T`, no `LOC-M` | `migrate_tool_idempotent` | Yes |
| Lat/long ranges, reserved prefixes | `validation_ranges_lengths_and_codes` | Yes (boundaries partly, F6) |
| Key equals 013, 013 re-run and rollback after the tool | `migrate_tool_agrees_with_migration_013` | Yes |
| N+1, cursor pages | `cursor_pagination_and_query_count` | Yes (count equal at limit 1 and 100 with 7 rows) |
| PG: non-uuid ids 404, case-insensitive search, cursor with ties, CHECK parity | `LocationApiPgTest` | Yes, except F3 |

Response shape matches API-SPEC 5.4a and section 4 (`error.code`, `details[]`, plus legacy `errors`).

## Findings

### F1 (Medium, REQUIRED): `LOCATION_INACTIVE` is only proven on the rule, not on a request
`tests/Feature/LocationApiTest.php:264`. `SelectableLocation` is not attached to any route until T-056, so the acceptance "inactive location on a request: 422" is not demonstrated end to end. Also the message "LOCATION_INACTIVE: Lokasi X tidak aktif." relies on T-058 to map to `error.code`. Fix: add to the T-056 acceptance block (and T-058) that `RequestIntakeTest` must assert a route-level 422 `LOCATION_INACTIVE` and `LOCATION_NOT_FOUND`; record in the backlog. No T-055 code change.

### F2 (Medium, REQUIRED): request-route policy narrower than API-SPEC for ERP drafts
`Policies/LocationPolicy.php` `createFromRequest` requires `requester_user_id === user->id`. API-SPEC 5.2 says any `dist_admin` may edit an ERP draft (`requester_user_id` is NULL on those rows after 014), so on an ERP draft Admin cannot add a location, contradicting "on a request the caller may edit". Also `supervisor` is listed in 5.4a for this route but gets 403 (matrix test asserts 403 for supervisor; supervisor can use `POST /locations`). Fix: either allow `dist_admin` on `source=erp` drafts (use the T-056 edit rule) or amend API-SPEC 5.4a and record the narrowing; add a test either way. Do it with T-056 if the draft rule lands there, but the decision must be written now.

### F3 (Low): the code "race" test does not exercise the catch
`tests/Feature/Pg/LocationApiPgTest.php:84`. The second POST hits the `exists()` pre-check, so the catch of `UniqueConstraintViolationException` can be removed and the test still passes (and vice versa). Fix: unit-test the catch by inserting the clashing row inside the transaction (mock `CodeSequence`/ stub `Location::exists` via a model event that inserts the same code before `save`), or label the test as pre-check only.

### F4 (Low): PATCH keeping its own `erp_partner_code` is untested
`LocationFormRequest.php` `->ignore($this->route('location'))` can be removed with no test failing. Fix: PATCH a location that has an ERP code with the same code and another field; expect 200.

### F5 (Low): non-ASCII case-insensitive search is engine-dependent and untested
`LocationController.php` index uses `lower()`; SQLite `lower()` is ASCII only (`q=école` misses `ÉCOLE`). PG test data contains `ÉCOLE` but never queries it. Fix: add a PG assertion for `q=école`; document that SQLite is dev/test only. (My PG probe of this errored in the harness and was not re-run; verify.)

### F6 (Low): boundary gaps
Accepted-boundary cases are missing for latitude -90 and longitude 180, `q` of exactly 100 chars, `limit=100` (both pass in my probes). Also `time_window_end < time_window_start` is accepted (201), an invalid cursor silently returns page 1, and `GET`/`PATCH` 401 is asserted only for POST. Fix: add the boundary assertions; decide whether an inverted window is wanted (an overnight window may be legitimate: record it) .

### F7 (Low, note): tool rows are invisible to the 013 rollback
Tool rows carry no `data_migration_log` entry, so `dms:migration-013-rollback` never removes them (test asserts 2 kept); this is consistent with 013 (not contradicted) but worth one line in the 013 runbook: tool output is removed only by deactivation. The tool links no stops (a later 013 re-run links them to the tool rows, tested).

## Builder doc issues

- Issue 2 (POSSIBLE_DUPLICATE as `VALIDATION_FAILED` + `details[].issue`): agree. It matches API-SPEC 5.4a and section 4 exactly (`error.code=VALIDATION_FAILED`, `details[0].issue=POSSIBLE_DUPLICATE`, `matchingIds`); `POSSIBLE_DUPLICATE` is not a top-level code, so the backlog wording "422 `POSSIBLE_DUPLICATE`" should be corrected to the spec's form. The extra `matches` array is a harmless superset. T-058 must keep the catalogue list in sync.
- Issue 4 (server-generated `LOC-R-nnnnnn` code on the request route, client `code` ignored): accept. Admin has no basis to choose a unique master code, a client-chosen code invites clashes, and the prefix is reserved in the validator so master codes cannot collide. API-SPEC 5.4a says "same body as `POST /locations`"; amend it to "except `code`, generated by the server" and DATABASE-SCHEMA to list the `LOC-R`/`LOC-T` prefixes beside `LOC-M`. Required doc edit, no code change.

## Determinism

Tests use fixed fixtures; `static $seq` in `stop()` is per-process and only orders stops. Cursor ordering `(name, id)` is total. No time or random dependence found.
