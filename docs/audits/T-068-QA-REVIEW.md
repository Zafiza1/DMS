# T-068 QA review: Plan Builder API (pool, list filters, cylinder allocations)

Reviewer: qa-engineer (independent). Range: origin/main..HEAD (ce2e78f, f30bbb5). Scope per CR-0002: capacity is T-091; absence not flagged.

## Verdict: APPROVE WITH CHANGES

No High findings. Acceptance behaviour is implemented and tested; two Medium items should be fixed (or consciously accepted) before merge.

## Evidence
- `php -d memory_limit=2G vendor/bin/phpunit --filter='CylinderAllocation|PlanPool|PlanListFilter|PlanAudit|Rbac'`: 161 tests, 161 passed, 4493 assertions (9 incomplete = pre-existing). PG test (`Pg/PlanBuilderApiPgTest`) not run by me (coordinator runs PG suites).
- Checked: route order (`/plans/pool` before `{plan}`), authorization (pool: `create` policy = plan:build; allocations: FormRequest `can('update')`, draft only, 403 on pending_approval tested), RBAC matrix rows for both routes, throttle 120/min, audit `plan.allocated` inside `DB::transaction` (rolled back with a refusal), 409 on stale `expected_updated_at` (tested), `lockForUpdate` on plan, uuid/enum/date validation, LIKE escaping, department codes/uuids split (no 22P02), no new tables (grants.sql N/A), error codes in ErrorCatalogue + lang/id.

## Builder deviations
- Refused move = 422 BUSINESS_RULE_VIOLATION with finding in `details`, rolled back: ACCEPTABLE (see F3 for the doc fix). Tests assert CAPACITY* and CARGO_INCOMPATIBLE issues surface and state is unchanged.
- `target_qty` / `qty` > 0 only: matches API-SPEC line 266. ACCEPT (F6 note).
- `units[].serial` accepted, not stored: matches "no per-unit rows". ACCEPT.
- Pool keeps partly-allocated requests with `linkedPlan`: sensible; ACCEPT.

## Findings

**F1 Medium: dateFrom/dateTo match different trips.** `PlanListFilters.php:47-48` use two separate `whereHas('trips')`, so a plan with trips on 01-Jan and 31-Jan matches `dateFrom=10-Jan&dateTo=20-Jan` although no trip is in range. Fix: one `whereHas` with both bounds. Add a test with a two-day plan (the current test only uses single-day plans).

**F2 Medium: pool enum filters are not validated.** `PlanPoolQuery.php:36-37,42,78-80,84,92`: `priority` silently drops unknown values (all-unknown gives an empty pool, mixed values hide the typo); `type`, `cargoClass`, `department` accept anything. The list filter returns 422 for unknown `status`, so behaviour is inconsistent. Fix: validate `priority` against RequestPriority, `cargoClass` against the cargo-class enum, return 422 VALIDATION_FAILED; add tests (only `source=sms` is tested, `PlanPoolTest.php:135`). Also no tests for bad `locationId`, `neededFrom`, `limit=201`.

**F3 Low: API-SPEC drift.** API-SPEC line 266 promises `CAPACITY_EXCEEDED` / `CARGO_INCOMPATIBLE` as the response; the implementation answers `BUSINESS_RULE_VIOLATION` with those codes in `error.details[].issue`. Fix: amend API-SPEC §5.2 (and the frontend contract note for T-069) to say so, or emit the code directly.

**F4 Low: pool scalability.** `PlanPoolQuery.php:138-155` loads every live-plan shipment into PHP on each call; `whereNotIn('id', $closed)` (line 52) grows unbounded (PostgreSQL 65535 bind limit); output is capped at 200 with no cursor, so rows beyond the cap are unreachable except by filtering. Fix: aggregate in SQL (jsonb) or restrict to candidate ids, chunk/replace the NOT IN with a subquery, and add `offset`/cursor or document the cap. Acceptable for current volumes.

**F5 Low: no-op writes.** A repeated idempotent drop (delta 0) or shrink still bumps `updated_at` and writes a `plan.allocated` row (`CylinderAllocator.php:86-93`), invalidating other editors' token and adding audit noise. Fix: skip save/audit when the before/after allocations are equal.

**F6 Low: target form cannot clear an allocation.** `target_qty` 0 is rejected (`wholeNumber`), so removing a trip's allocation needs a move with `from_trip_key`. Matches the spec text; note for T-069 UI.

**F7 Low: query count and race.** `unassigned()` and `allocations()` issue per-trip queries (N+1 per move, up to 100 moves). The "already in another plan" check for a new request (`CylinderAllocator.php:187-192`) is not serialised across plans (only the plan row is locked); two plans can claim the same unassigned request concurrently. Low given the plan-level validation on submit.

**F8 Low: test gaps.** (a) No multi-move batch test proving move 1 is rolled back when move 2 is refused, and no assertion that no `plan.allocated` row remains after a refusal. (b) PG test covers only the happy path, not the refusal/rollback path. (c) Test names (`test_moves_n`, `test_too_many`) are cryptic. (d) No test for `dateTo < dateFrom`.

**F9 Info:** `CylinderAllocator::BLOCKING_PREFIX` also refuses a move into a trip that already carries a capacity error unrelated to the move; this is consistent with "refused moves surface CAPACITY* findings" but worth knowing for T-091.

## Required before merge
F1, F2 (fix + tests). F3 doc update. F4-F8 may be follow-ups.
