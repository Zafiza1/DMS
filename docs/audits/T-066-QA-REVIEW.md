# T-066 QA review: planning eligibility (FR-025) and daily readiness re-check (FR-025b)

| Item | Value |
|---|---|
| Reviewer | qa-engineer (independent; did not build T-066) |
| Date | 2026-12-16 |
| Branch | `feat/T-066-planning-eligibility` (stacked on T-091 `98c85f1` and T-065 merge `2aac522`) |
| Commits reviewed | `2b7ddf0` eligibility rules and daily re-check, `d357e72` `GET /readiness/warnings` (T-065 and T-091 commits excluded) |
| Spec | SPRINT-BACKLOG-S3 T-066 row and Trace block; SYSTEM-FLOW §7.2; API-SPEC §4a B; DATABASE-SCHEMA OQ-S6-5 |

## Verdict

**APPROVE WITH CHANGES.** The rules, the approve re-check under lock and the re-check job are sound and well tested. F1 and F2 are spec gaps in the rules that let an ineligible resource through and must be fixed before merge. F3 needs an owner decision recorded. F4 to F8 can be follow-ups.

## Findings

| # | Severity | Finding | Evidence | Required fix |
|---|---|---|---|---|
| F1 | Medium | `VEHICLE_BLOCKED` is checked on the trip's **first day only**. A multi-day trip whose vehicle gets a maintenance or downtime block starting on day 2 or later passes validate, submit, approve and the daily re-check. SYSTEM-FLOW §7.2 asks for "no maintenance or downtime block on the trip dates". Documents (last date) and leave (first..last) already use the whole span. | `backend/app/Domain/Planning/Constraints/EligibilityRules.php:91` (`statusAllowsAssignment($vehicle, $first)`); `VehicleAvailability::blocksOn` looks at one day | Check blocks overlapping `[first, last + 1 day)` (e.g. `VehicleBlock::overlapping`), and use the same span in `blockReason()`. Add `EligibilityRulesTest` case: two-day trip, block starting on day 2, expects `VEHICLE_BLOCKED`. |
| F2 | Medium | Rental contract: only `contract_to` is checked. A contract that **starts after** the trip date (`contract_from > first`) is accepted, although SYSTEM-FLOW §7.2 requires the "rental contract covers the dates". | `EligibilityRules.php:101` | Error `VEHICLE_DOCUMENT_EXPIRED` (document `contract`) when `contract_from` is after the first trip date; test it. |
| F3 | Medium (decision) | "A document without a recorded expiry date is not tracked and never blocks". No spec text supports this. SYSTEM-FLOW §7.2 says STNK, KIR and insurance must be **valid** on every trip date, which reads as fail-closed. The same reading is used by the crew `readiness` filter and the vehicle list (`ready` includes NULL expiries). | `EligibilityRules.php:26`, `:154`; test `test_untracked_document_never_blocks` | Record the decision (PM / fleet team) in the decision log or OQ list. If fail-closed is chosen, NULL becomes an error (or at least a warning) for STNK/KIR/insurance and SIM; contract stays optional for owned vehicles. |
| F4 | Low | N+1 in the rules: one `crew_leaves` query per crew member per trip (`:119`) and one `vehicle_blocks` query per trip (via `statusAllowsAssignment`, plus `blockReason`). For a plan this is small; the daily job runs it for **every** active future trip, so queries grow with trips x crew. | `EligibilityRules.php:91`, `:119`, `:187`; `RecheckTripReadiness.php:37-51` | Preload leaves and blocks for the trip set (job) or the plan (engine) and pass them in; add a query-count assertion to `ReadinessRecheckJobTest`. |
| F5 | Low | The re-check turns only **errors** into `trip_readiness_warnings`. A document that enters the warning window after approval (`DOCUMENT_EXPIRING`) never reaches the Manager before it becomes an error. The Trace block does not say either way. | `RecheckTripReadiness.php:68` (`filter->isError()`) | Confirm with PM; if wanted, store expiring findings too (they already carry `document` and `expires_on`). |
| F6 | Low | The de-duplication key is resource + code + document, without `expires_on`. If a document is renewed and lapses again with a new date while the row is still open, the open row keeps the old `expires_on`. | `RecheckTripReadiness.php:71`, `:103` | Either update `expires_on` on the open row when it differs, or include it in the key (resolve + raise). |
| F7 | Info | `GET /readiness/warnings` gates on `readiness:view` **and** a hard-coded Supervisor/Manager role check. The catalogue already limits the permission; two sources can drift. | `ReadinessWarningController.php:25` | Keep the permission as the single source, or add a comment pointing at SECURITY-PLAN for the extra role check. |
| F8 | Info | Concurrency: `withoutOverlapping()` protects the scheduled run; a manual `dispatch` running at the same time would hit `uq_trw_open` and abort that trip's transaction (no corruption, but the run fails). | `routes/console.php`; `RecheckTripReadiness.php:82` | Optional: take a cache lock in `handle()` or catch the unique violation per trip. |

## Verified (no finding)

- Document boundaries match SYSTEM-FLOW §7.2 for a trip on 14 Dec 2026: expiry 13 Dec error, 14 Dec warning, 13 Jan 2027 warning (30 days), 14 Jan 2027 clean (`documentFinding`, diff from the last trip date).
- Multi-day trips check documents on the last date (`tripDates` uses `planned_arrival_at` / `planned_return_at`); test `test_multi_day_trip_checks_the_last_date`.
- Leave overlap is inclusive over first..last; helpers are checked for leave only.
- SIM class is an exact match; DATABASE-SCHEMA:804 (OQ-S6-5) confirms "exact match only until a rule is given". A missing `license_class` against a required class is an error. Reported as `CREW_DOCUMENT_EXPIRED` with `details.issue = SIM_CLASS_MISMATCH`, as API-SPEC §4a row 107 says.
- Approve re-check under lock: `PlanLifecycle::approve` locks plan, requests and the trips' vehicles and crew rows before `checker->check()`. The writers serialise on the same rows (`CrewLeaveService` locks the crew member; `VehicleBlockService` and the expiry edit UPDATE the vehicle row), so a leave, block or expiry change cannot slip between the check and the approval. `EligibilityOnApproveTest::test_approve_rechecks_eligibility_at_that_moment` covers a lapse after submit.
- Re-check job: one open row per trip/resource/code/document, stale rows resolved, rows of trips that left the scope resolved, one in-app notification to Managers per run (payload capped at 50), schedule time from `app_settings.daily_recheck_time` with a validated fallback. Tests `writes_warning_once`, `clears_when_fixed`, `notifies_manager` exist and assert behaviour; PG test `ReadinessRecheckPgTest` covers the open-row unique index.
- `GET /crew?readiness=ready|not_ready` validated; RBAC matrix rows for the new routes present.
- `VEHICLE_UNAVAILABLE` to `VEHICLE_BLOCKED`: no emitter left; the catalogue keeps it as `REMOVED` (owner T-066), API-SPEC lists the rename, `frontend/src/labels.js` updated, no frontend reference left.
- T-091 capacity logic untouched by T-066 (the checker diff only swaps the old availability block for `EligibilityRules`).
- No PII in the warnings API (plate and name only) or in the notification payload (ids, codes, dates).

## Tests run

`php -d memory_limit=2G vendor/bin/phpunit --filter='Eligibility|ReadinessRecheck|ReadinessWarnings|CrewReadinessFilter|ConstraintEngine|PlanLifecycle|PlanBuilderApi|PlanChange|PlanGherkin|ErrorCatalogue|Rbac|Matrix'` (SQLite): 454 tests, 452 passed, 2 skipped, 9 incomplete, 0 failed. PostgreSQL not run by the reviewer (coordinator runs the PG harness).
