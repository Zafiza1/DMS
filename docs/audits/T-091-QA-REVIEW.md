# T-091 QA review (CR-0002 cargo dimensions, three-dimension capacity)

Reviewer: qa-engineer (independent). Range: origin/main..HEAD (98c85f1). Spec: CR-0002, APR-0014, T-091 row/trace.

## Verdict: APPROVE WITH CHANGES

Tests run (backend, memory_limit=2G): `--filter='CargoDimensions|ThreeDimensionCapacity|VehicleCapacity|ConstraintEngine|PlanLifecycle|ErpSyncService|VehicleBlockMigration|PlanChange|PlanBuilderApi|PlanGherkinGaps|PlanStateTransition'` = 248 tests, 246 passed, 2 skipped (PG-only tests, not run: coordinator runs PG suites), 0 failures.

## Acceptance checks
| Item | Result |
|---|---|
| Admin entry only draft/revision | OK. IntakeService edit guard (IntakeService.php:186) unchanged; `test_admin_cannot_edit_after_validated` (409). |
| ERP never sets values; revision keeps them | OK. No `cargo_*` in the ERP code; `ErpSyncServiceTest::test_erp_never_sets_cargo_dimensions_and_a_revision_keeps_them` would fail if a revision wiped them. |
| Validate needs all three > 0, `CARGO_DIMENSIONS_REQUIRED` with `details[]` per field | OK (RequestService.php:435-455, RequestProblem). Draft accepts 0/empty (0 stored as null). |
| Supervisor correction audited before/after, same transaction, rollback | OK. `applyCargoCorrection` runs inside `decide()` transaction; throw rolls back update and audit (`test_failed_validation_leaves_no_correction_behind`). Correction only read on `decision=validate`. |
| Migration 028 | OK. Nullable; named PG CHECKs `IS NULL OR > 0`; down() drops checks then columns; PG-guarded. Precision matches request max rules. App grants are table-level, so `dms_app` needs nothing; `dms_readonly` allowlist stays closed (see F5). |
| Vehicle deck area via create/update | OK (rules `gt:0`, fillable, resources, audited, `fleet:manage` test). |
| Checker | Per-dimension `details[]` (dimension, unit, load, capacity), one CAPACITY_EXCEEDED per trip, `VEHICLE_CAPACITY_MISSING` with dimensions, equal-to-limit passes (tolerance 0.0005), request without values = `CARGO_DIMENSIONS_REQUIRED`. Tests cover each. |
| Removed codes | Backend: not emitted; catalogue marks them REMOVED. Frontend still references (F4). |
| Existing tests changed | Only code renames, fixture dimensions, and deletion of `test_partial_volume_data_warns...` (VOLUME_UNKNOWN removed by spec). Justified. |

## Findings

### F1 Medium: pro-rata share is the unweighted mean of per-line ratios
`PlanConstraintChecker.php:315-325` (`requestShare`). Spec FR-014b: share of the request value "pro rata to the allocated quantity share". For a single-line request (the cylinder example) it is exact (7/10 = 0.7; test covers this). For multi-line requests with different units/sizes, a shipment carrying only the heavy line of two gets 0.5 regardless of the line's weight, so a trip can be under-counted and an overload pass (shares still sum to 1 across a full allocation, but the distribution is not load-faithful). Fix: weight each line ratio by the line's `weight_kg` when all lines have it (else by qty, else fall back to the mean) and add a two-line test (1 heavy line + 1 light line, carry only the heavy one). Or record explicitly as an accepted simplification in CR-0002 OQ with Supervisor sign-off.

### F2 Low: rounding-remainder rule (FR-014b) not implemented
Shares are floats and never persisted/rounded, so the sum equals the whole within float error and the check compares unrounded loads with a 0.0005 tolerance. No functional gap today, but "remainder goes to the last allocation" has no code or test (`test_split_shares_sum` covers 70/30 only). Either document that the rule is moot (no rounded per-trip values) or add it when per-trip loads are persisted/displayed (T-078..80). A three-way 1/3 split should be added as a test so the sum stays equal to the full value.

### F3 Low: float arithmetic with `+ 0.0005` tolerance
Equal-to-limit passes, but 0.0005 slack means 4000.0004 kg passes (and volume is stored to 3 decimals, so area/weight at 2 decimals are fine). Acceptable; note only. Consider BCMath/scaled-integer if the threshold ever needs to be exact.

### F4 Low: frontend still carries removed codes and has no labels for the new ones
`frontend/src/labels.js:114-117` (CAPACITY_WEIGHT, CAPACITY_VOLUME, WEIGHT_UNKNOWN, VOLUME_UNKNOWN), `frontend/src/components/plan/planModel.js:333` comment (WEIGHT_UNKNOWN). No labels for `CAPACITY_EXCEEDED`, `VEHICLE_CAPACITY_MISSING`, `CARGO_DIMENSIONS_REQUIRED`, and nothing renders `details[].dimension`. Backend-only task, so this is not a blocker, but it must be owned by the T-078/079/080 frontend tasks (add to their acceptance lines) or the UI shows raw codes.

### F5 Low: FR-006b and FR-020b display parts not in this change
The ERP "needs completion" warning does not list the three cargo values (`RequestWarnings` untouched), and the vehicle resources have no "Kapasitas belum lengkap" flag (`capacityComplete`) for list/detail. Neither is in the T-091 row text, so not a defect of this task, but assign them (T-078..80 or a follow-up) so they are not lost. `dms_readonly` column allowlist: new columns stay closed by default (safe); add them (and `DbGrantsTest` fixture) only if reporting needs them.

### F6 Info: API-SPEC and docs
API-SPEC updated (error codes, endpoints, line 28 supersession). No inconsistency found. `lang/id` has all three new codes.

## Dev databases: null deck area blocks planning
Existing dev/staging DBs keep `capacity_deck_area_m2 = null` after `migrate`, so every plan using those vehicles fails with `VEHICLE_CAPACITY_MISSING`. Recommendation (in order of preference):
1. Do not backfill silently in the migration (inventing physical capacity is a data-quality risk and contradicts CR-0002 FR-020b/§3a: Supervisor fills it).
2. For dev/test DBs only: re-run `FleetSeeder` if it is idempotent (it now sets areas for B 9101..9105), or a documented one-off `PATCH /vehicles/{id}` / tinker snippet in the dev README/runbook.
3. For production: keep the go-live checklist item "list vehicles with null capacity" (CR-0002 §3a) and add a read-only query to the runbook: `SELECT plate_no FROM vehicles WHERE capacity_deck_area_m2 IS NULL OR capacity_volume_m3 IS NULL`.
4. Same applies to validated requests with null dimensions: re-validating their plan gives `CARGO_DIMENSIONS_REQUIRED` (spec OQ-2); the checker covers it with its own error.

## Not run
PG tests (`Pg/CargoDimensionsPgTest`: CHECK constraints) and frontend suite: out of scope per REVIEW-RULES (coordinator).
