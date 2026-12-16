# T-069 QA review: schedule board API (`GET /schedule-board`)

Reviewer: qa-engineer (independent). Range: `d357e72..HEAD` (6dc8fbe feat, 7b283f4 test fix). Date: 2026-12-16.

## Verdict: APPROVE WITH CHANGES

No High findings. Two Medium findings (spec divergence from SYSTEM-FLOW 7.1 and missing tests for the cap and several inputs) should be fixed or recorded as accepted before merge.

## Checks run

`php -d memory_limit=2G vendor/bin/phpunit --filter='ScheduleBoard|Rbac|Matrix|ErrorCatalogue|VehicleApi|Availability|ConstraintEngine|PlanConstraint|Eligibility'`
Result: 388 tests, 383 passed, 5 skipped (PG group), 9 incomplete (existing RBAC gap markers), 6644 assertions, 0 failures. No PostgreSQL database created (rules); `ScheduleBoardPgTest` was read, not run.

## What was verified

- Validator agreement: `PlanConstraintChecker::shiftsOverlap` now delegates to `VehicleAvailability::shiftsOverlap`, body identical (`null || null || equal`). `conflicts()` now builds on `liveTrips()` with the same two predicates (inactive trip statuses, plan in committed+tentative statuses); only clause order changed. No validator behaviour change. `test_same_result_as_validator` compares vehicle and crew pairs.
- Severity: `error` only when both `isCommitted`, covered by `test_clash_severity` (error, warning with draft, no clash for other shift).
- Tentative/cancelled/superseded: covered by `test_tentative_draft`.
- Blocks, leave (reason null), not_ready with expiry inclusive (KIR valid through 17 Dec, not_ready from 18 Dec): covered. Code: `lt($to)` plus `addDay()` is right, an expiry on `to` shows nothing.
- `Vehicle::scopeReadiness`: body is the old closures moved verbatim; `GET /vehicles` readiness assertions (`VehicleApiTest` lines 113-116) pass. `$hasExpired` is still used for `documentStatus`; no dead code left.
- 14-day limit: `diffInDays + 1 > 14`; 1-14 Dec is OK, 1-15 Dec is 422 `RANGE_TOO_LARGE` with `details[0].field = to`. No off-by-one. Code is in ErrorCatalogue, lang/id and API-SPEC 4a.
- Inputs: from/to `date_format:Y-m-d` (rejects 2026-02-31), `after_or_equal`, view, resource, readiness, crewRole in-lists, ownership enum, depotId `uuid`, vehicleType string max 40. Ids passed to `whereIn` come from the DB (no 22P02 risk); `depotId` is validated as uuid before use.
- Auth: route inside `abilities:web` group (field tokens 403), `request:view` check, throttle 60/min, RBAC matrix row with payload. Driver/helper 403 and anonymous 401 tested. No new tables or columns, so no grants change.
- Redaction: `tripId`, `tripCode`, `planId`, `planCode` are null in entries and in both clash sides when `! can('create', DistributionPlan)` (super_admin, dist_admin). `planStatus`, `tentative`, `shift`, severity stay (documented). No other field carries a code: row labels are plate/name, block reasons are free text (see F5).
- Query count: constant queries, `plan` and `crew` eager loaded, no per-row lookups. The test compares 1 row set with 9 and asserts equal counts and at most 20, so an N+1 would fail it.

## Findings

### F1 (Medium) Clash and listing rule diverge from SYSTEM-FLOW 7.1 rules 3-5
`ScheduleBoard.php` (build trips query, `trip_date` between from and to; `VehicleAvailability::tripsClash`). The doc defines overlap on time intervals `[start, end)`. The implementation clashes only on the same `trip_date` with equal or empty shift (the validator's rule, which is what rule 8 asks to share). Consequences versus 7.1:
1. Rule 5 example "shift 3 on 14 Dec with return 08:00 on 15 Dec vs shift 1 on 15 Dec: overlap" is not flagged (different dates), by the board or the validator.
2. Rule 3 multi-day trips: a trip whose `planned_return_at` extends past its date does not clash with trips on later dates.
3. Trips are selected by `trip_date` inside the range only, so an overnight or multi-day trip that started the day before `from` is missing from the first column of the board.
4. Same label on the same date always clashes (matches rule 4 last sentence), but display intervals of such trips may not overlap (`planned_return_at` earlier); `overlapTo` is then clamped to `overlapFrom` (zero length). Acceptable, but undocumented.
Required: either record the decision (date+shift rule is canonical, 7.1 rules 3 and 5 are deferred, with a note in SYSTEM-FLOW or the task evidence) or extend `VehicleAvailability::tripsClash` and the trip selection to interval overlap for both validator and board. The coordinator should decide; the board must not diverge from the validator in either case.

### F2 (Medium) Test gaps for acceptance-relevant behaviour
No test would fail if these were broken:
- 200-row cap and `meta.truncated` / `maxRows` (never asserted; `truncated` logic `count() > MAX_ROWS` after `limit(MAX_ROWS + 1)` reads correct).
- `readiness=not_ready` and `ready` on the board (only `blocked` in the SQLite test; `not_ready` negative case in the PG test), `depotId` filter, `view` values, `resource=both` default shape.
- Crew-specific paths: crew clash severity, crew `not_ready` from `license_expires_on`, crew with trips only via `trip_crew`.
- Cross-midnight shift display and `planned_return_at` precedence on SQLite (only the PG test covers the midnight shift; a multi-day return is untested everywhere).
- Validation of single bad inputs one at a time: the combined invalid request in `test_filters` stops at the first failing key set, so `ownership`, `view`, `vehicleType` over 40 and `depotId` are not individually proven (depotId only in PG).
Required: add focused tests for the cap (e.g. temporarily lower via many rows is costly; a 201-vehicle factory run is acceptable) and the readiness/crew paths.

### F3 (Low) `readiness` is evaluated at `from`, display is per day
`readiness=not_ready` uses `$from` as "today". A vehicle whose document expires mid-range is `ready` for the filter yet shows a `not_ready` block later in the range. Also `blocked` uses blocks active now, not blocks overlapping the range (a future block shows on the board but the vehicle is not `blocked`). Also the filter is silently ignored for crew rows. Document in API-SPEC or accept.

### F4 (Low) Clash against blocks and leave not flagged
7.1 rule 6 says blocked periods overlap by the same rule; FR-024a speaks of trip overlaps only. The board shows both side by side but raises no clash for a trip on a blocked day or on leave. Confirm intent (the validator handles blocks under its own codes).

### F5 (Low/Info) Redaction scope
Vehicle block `reason` (maintenance/downtime free text) is shown to all four web roles including `dist_admin` and `super_admin`; `not_ready` reason names the expired document type. SEC-04 only covers trip and plan codes, so this is compliant, but confirm no block reason is expected to be restricted. Crew names are visible to redacted roles (needed for rows).

### F6 (Info) Unknown or inactive shift labels
A trip whose shift label is missing from the active catalogue is drawn as the whole date, while `tripsClash` treats two different labels on one date as non-clashing; the picture can show overlapping bars with no clash. Test data uses labels (`S1`) without catalogue rows in most tests. `view` is validated and echoed but changes nothing server side.

## Test counts

388 run, 383 passed, 5 skipped, 9 incomplete, 0 failed. New in this task: 10 SQLite tests in `ScheduleBoardTest`, 1 PG test (not run by reviewer), 1 RBAC matrix row.
