# T-057 QA Review (independent)

Branch feat/T-057-request-filters, commit cae899d (+ merge 58eecf6). Reviewer: qa-engineer (did not build it).

## Verdict: PASS (no blockers; 4 Low findings)

## Evidence
- `php -d memory_limit=2G artisan test --filter=Request`: aborts with the known PHP crash in `RequestAttachmentTest::test_a_small_file_with_huge_dimensions_is_refused_before_decoding` (T-056, not T-057).
- Same filter excluding that test: 218 tests, 195 passed, 23 skipped, 0 failed (1577 assertions).
- `tests/Feature/RequestFilterTest.php`: 8/8 passed (76 assertions).

## Checklist
- Validation: source in enum; locationId/enteredBy `uuid`; all dates `date`; q min 2 / max 100; limit 1..100; sort whitelisted by `Rule::in` (RequestListQuery.php paginate). OK. 422 test covers source, 2 uuids, date, q.
- SQL injection: sort never interpolated (rank CASE uses enum constants); LIKE values bound with `ESCAPE '!'` and wildcards escaped; no raw user input. OK.
- 22P02: uuid filters validated before the query; `department` splits ids (Str::isUuid) from codes so a code never hits a uuid column (filterDepartments). OK.
- 42P10: no DISTINCT anywhere; filters use whereHas/EXISTS. OK.
- Pagination: cursorPaginate with deterministic tiebreak (`created_at,id` / `...,id`). OK.
- Control-view route: declared at routes/api.php:37 before `/requests/{distributionRequest}` (line 39), inside the web group after the 58eecf6 merge. OK.
- Authorization: `viewControl` = active user with `request:control-view` (Manager, Super Admin per PermissionCatalogue.php:29). Test asserts supervisor, distadmin, driver get 403. OK.
- N+1: list eager-loads enteredBy/openWarnings/department; control query is one grouped query plus one user lookup. Test asserts no N+1 for warnings. OK.
- Acceptance tests: each filter, AND-combination, 422, provenance fields, warnings, control-view for manager, period filter, role 403. Covered.

## Findings
1. Low - tests run on SQLite only, so the PostgreSQL paths (22P02 guard, ESCAPE '!' LIKE, `COALESCE(needed_by, text)` in queueOrder) are unverified at runtime. Fix: run RequestFilterTest once against PG in CI.
2. Low - ManualIntakeControlQuery.php:67-68 `from`/`to` have no `after_or_equal:from`; an inverted range silently returns empty. Fix: add the rule.
3. Low - ManualIntakeControlQuery.php:79-80 and RequestListQuery `bound()` parse date-only strings in app timezone; `created_at` is stored UTC, so day boundaries can shift if app timezone is not UTC. Fix: document, or parse with `Carbon::parse(..., 'UTC')`.
4. Low - no test that a non-uuid department code does not break and that control-view `enterers` urgentShare/withoutEvidence figures are exact (test_manual_without_evidence covers the list; confirm share assertion). Pre-existing: `status`/`type` filters are unvalidated (not T-057).
