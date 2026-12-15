# T-064 QA review: vehicle backend (FR-020/020a)

Reviewer: qa-engineer (independent, did not build). Branch `feat/T-064-vehicle-backend`, 5 commits on `origin/main` e6ed95d.
Evidence: `php artisan test --filter='Fleet|Vehicle|Downtime|PlanChange|PlanGherkinGaps|PlanConstraint|ErrorCatalogue|Rbac'` (SQLite): 294 tests, 281 passed, 13 skipped (PG-only), 2 incomplete (MultiRoleSodTest placeholders, expected), 0 failed, 5844 assertions. No PG run (coordinator).

## Verdict: APPROVE WITH CHANGES
The spec items and every T-040 follow-up are implemented and tested. No blocker. Two Medium items should be fixed before merge; the rest can be recorded.

## T-040 follow-ups
| Follow-up | Result |
|---|---|
| year, odometer, contract dates, depot rules in API (both engines) | Met: `VehicleRequest.php:43-103`, tests `VehicleApiTest` |
| block `ends_at > starts_at`, clear-note >= 10 | Met: `VehicleController.php:150`, `VehicleBlockService.php:786`; `DowntimeTest` |
| SOD-16 before/after audit | Met: `VehicleExpiryService.php:862`; no-op edit not audited |
| attachment file deletion (row and vehicle) | Met: `VehicleAttachment.php::booted`, `Vehicle.php::booted`; tests |
| SEC-04 redaction | Met for the endpoint; see F5 |
| depot warehouse + active, `exists:` | Met (`VehicleRequest.php:72`) |
| eligibility from active blocks | Met (`VehicleAvailability.php:40-58`) |
| missing `checklist_critical_default` | `AppSetting::valueOr` handles missing keys; used for `document_warning_days` only (T-043/T-067 own the checklist key) |

## Points you asked about
1. Adjusted tests: all four follow the spec, none hides a regression.
   - `FleetApiTest:309`: downtime now created with a block (`downtime()` factory); retired/assigned/available unchanged.
   - `PlanChangeTest:199`: status flip plus an explicit block; the re-check still fails with the same assertion.
   - `PlanGherkinGapsTest:1094`: added `from`; needed because a default `from = now()` correctly does not block an earlier trip date (2026-12-10).
   - `DowntimePermissionTest:58-62`: `available` while downtime is active now answers 409 `DOWNTIME_ACTIVE`, and the new `/downtime/clear` is exercised; matches API-SPEC and SOD-09.
2. `PlanConstraintChecker` now passes the trip date (`:200`): behaviour is correct (only overlapping blocks count; `retired` stays global). Side effect F2.
3. `EXPIRY_EDIT_NEAR_TRIP` pending in the catalogue: acceptable, it is a notification event, not an HTTP code (see F6 for the catalogue entry).
4. Attachment rejections as plain 422: acceptable, `UPLOAD_*` is T-075.
5. Permission matrix: SECURITY-PLAN §5.1 lines 211-213 already hold `fleet:manage`, `fleet:clear-downtime`, `fleet:downtime-create`, so no new permission and `RbacCatalogueTest` passes. The backlog says "matrix rows added": nothing was needed, but F4 lists doc drift.
6. Factory plates: `fake()->unique()->bothify('B #### ???')` (~1.7e8 space); no collision risk seen. `maintenance()` / `downtime()` states now add a block starting 10 years back, good.

## Findings
| # | Sev | Where | Finding | Required fix |
|---|---|---|---|---|
| F1 | Medium | `backend/database/seeders/FleetSeeder.php:24` | Seeded vehicle `B 9105 DMS` has `status=maintenance` but no `vehicle_blocks` row. After this task it is eligible for planning, so demo/E2E data silently changed. | Seed an open maintenance block for it (or use the factory state). |
| F2 | Medium | `VehicleController.php:164-176` | Setting `maintenance` while a downtime block is active passes `clearDowntime` auth, creates the maintenance block, but leaves the downtime block uncleared and sets `status=maintenance`. Later `/downtime/clear` clears the block but status stays `maintenance` (`VehicleBlockService.php:796` only resets from `downtime`). Supervisor can also end up with a vehicle whose display status disagrees with its block set. | Refuse (409 `DOWNTIME_ACTIVE`) any non-downtime target while a downtime block is active, except `retired`; add a test. |
| F3 | Low | `PlanConstraintChecker.php:200-202` | Message says "which is {vehicles.status}"; a vehicle with status `available` but an overlapping block reads "which is available". | Use the blocking block type in the message. |
| F4 | Low | docs | SECURITY-PLAN §5.1:213 says audit `vehicle.downtime_created`; code writes `vehicle.block_created` (and `statusChanges` history filters on that). SOD-09 row names `DowntimeClearTest::*`/`DowntimeCreateTest::*`, tests live in `DowntimeTest`. Download is all four web roles in API-SPEC but `fleet:view` shows Manager as view-only. | Align action name or doc; update test names in backlog/SECURITY-PLAN. |
| F5 | Low | `VehicleController.php:207` | SEC-04 uses `can('create', DistributionPlan)` (plan:build): Manager and Supervisor see codes, dist_admin and super_admin do not. Consistent with D-S7-9 and `PlanController::redactViolations`, but `tripId` is also nulled and `conflicts[].shift/status` stay. Note for the security reviewer: timing/shift still reveals bookings; availability is not redacted in `GET /vehicles/{id}` `history.trips` (`VehicleDetailResource.php:671`, returns trip codes and ids to any `fleet:view` role including dist_admin/super_admin). | Security reviewer to decide; I recommend redacting `history.trips` the same way. |
| F6 | Low | `VehicleDocumentController.php:588-598`, `VehicleAttachment.php:446` | File stored before the DB transaction (orphan file if insert fails); the `deleted` event removes the file inside the transaction (file lost if it rolls back). | Store after commit or clean up on failure; delete file via `afterCommit`. |
| F7 | Low | `VehicleRequest.php:300` | Rental/vendor contract dates required only on create; PATCH to `ownership=rental` can leave dates null. | Apply the rule when ownership changes to non-own. |
| F8 | Info | `ErrorCatalogue.php` | `EXPIRY_EDIT_NEAR_TRIP` still pending, matching the stated decision; `NOT_IN_DOWNTIME`/`DOWNTIME_ACTIVE` now live and tested. | None. |

## Residual risks
PostgreSQL run of `Pg/VehicleApiPgTest` and the full suite not executed by me. Notification channel is database only (no push), as designed.
