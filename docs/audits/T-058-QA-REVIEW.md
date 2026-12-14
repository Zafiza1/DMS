# T-058 QA review: error and warning catalogue, one exception renderer

Reviewer: qa-engineer (independent of the builder). Branch `feat/T-058-error-catalogue`, commit 2911e5b plus the merge of main (graphify ignored). Review only; no source changed (all mutants and probes were reverted; `git status` shows only this file).

## Verdict: APPROVE WITH CHANGES

The renderer, the catalogue and the texts are correct against API-SPEC 4 and 4a, and the acceptance tests exist and pass. I found no leak and no wrong status. The conditions are about the strength of `ErrorCatalogueTest` as a drift detector (F1 to F3), one untested acceptance line (F5), and response-shape changes the current UI will show to users (F4). None blocks the merge of the backend; F4 needs a recorded decision and a follow-up owner before the merge, F1 to F3 and F5 are to be fixed in this task or accepted with an entry in the progress log.

## Evidence

- SQLite, `php vendor/bin/phpunit --filter 'ErrorCatalogueTest|ErrorFormatTest'`: 11 tests, 982 assertions, passed (run repeatedly, also after every mutant revert). I did not re-run the full suites or `ci/pg.sh`; the builder and coordinator evidence (SQLite 885/0, PG 103/0 and full PG 885/0) is taken as given. The new tests build their `QueryException` with the connection name only and use no engine-specific SQL, so I see no engine dependence.
- Spec text check (script, API-SPEC 4a vs `lang/id/errors.php`, 79 spec rows): every Indonesian text equals the spec after `{x}` becomes `:x`. The only differences are spec annotations ("(or "email")", "e.g. ...", "(back to login)"), the two placeholder names `:capacity` (spec `{kg}` twice) and `:date` (spec `{dd-mm-yyyy}`), and `:role` for `{Kernet/Supir}`. All acceptable.
- Mutants on `ErrorCatalogueTest` (15, each reverted), table below.
- Probe routes (temporary test, deleted), APP_DEBUG=false: `findOrFail` ModelNotFound answers 404 NOT_FOUND "Data tidak ditemukan"; `strlen([])` TypeError and a closure argument TypeError answer 500 INTERNAL_ERROR; a raw `DB::select` on a missing table with a bound value answers 500 generic; `HttpException(503, 'secret ... App\\Foo')`, `HttpException(418, 'teapot App\\Secret')`, `AuthorizationException('policy secret App\\Policy')` and `abort(403, 'custom secret')` show only catalogue text. No class name, SQL, binding or message text in any body. With APP_DEBUG=true the 500 carries `error.debug` with the exception class, the message (SQL with the bound value, `hunter2` in my probe) and file path: intended for developers.
- 401 probe on the real Sanctum guard: idle-expired token (61 min) and a revoked (deleted) token both answer `{"error":{"code":"UNAUTHENTICATED","message":"Sesi berakhir, silakan masuk lagi","details":[],"correlationId":...}}` with the header. Correct, but not asserted by any test (F5).

## Mutation results (`ErrorCatalogueTest`, 2 acceptance tests plus well-formedness)

| # | Mutant | Result |
|---|---|---|
| M1 | `ApiProblem::of('ZZ_NEW_CODE')` literal in app code | killed (`every_raised_code_is_in_catalogue`) |
| M2 | `ApiProblem::of(self::NEWC)` with a class constant | **survived** |
| M3 | `$c = 'ZZ_NEW_CODE'; ApiProblem::of($c)` | **survived** |
| M4 | `ApiProblem::of("ZZ_NEW_CODE")` double quotes | **survived** |
| M5 | `new static(422, 'ZZ_' . 'NEW', 'x')` | killed only by accident (regex matches the prefix `'ZZ_'`) |
| M6 | `static::of('ZZ_NEW_CODE')` | killed |
| M7 | `static::of(code: 'ZZ_NEW_CODE')` named argument | **survived** |
| M8 | `ApiProblem` newline `::of('ZZ_NEW_CODE')` | **survived** |
| M9 | `ErrorCatalogue::message("ZZ_NEW_CODE")` | **survived** |
| M10 | emitted code (`LOCATION_CODE_TAKEN`) marked pending | killed |
| M11 | typo in a catalogue key (`LOCATION_CODE_TAKEM`) | killed |
| M12 | pending code un-pended with no test naming it | killed |
| M13 | catalogue status of an emitted code changed 422 to 409 | **survived** here; killed by `ErrorFormatTest` and `LocationApiTest` |
| M14 | emitted code (`LOCATION_CODE_TAKEN`) changed to kind `removed` | **survived** |
| M15 | pending code un-pended and only a comment `// 'QUARANTINE_NOT_FOUND'` added to another test file | **survived** (the "raised by a test" check is satisfied by a comment) |

The survivors M2 to M4, M7 to M9 would be caught at run time only if a test happens to execute that line (the `ApiProblem` constructor refuses an unknown code), which is exactly what the static scan was added to avoid.

## Findings

| ID | Severity | Where | Evidence | Required fix |
|---|---|---|---|---|
| F1 | Medium | `backend/tests/Feature/ErrorCatalogueTest.php:86-103` (`codesNamedInApp`) | Three regexes accept only a single-quoted literal directly after `::of(` / `message(` / `new ...Problem(N,`. M2, M3, M4, M7, M8, M9 survive: a code from a constant, variable, double-quoted literal, named argument or a line break is invisible. Codes built in `ErrorRenderer::toProblem` (`match` arms at `ErrorRenderer.php:75-82`) and `ValidationException` prefixes are only seen through `httpCases()` and the `SelectableLocation` constants. | Replace the regexes with `token_get_all` (or nikic/php-parser if present): collect the first argument of every `of()`, `message()` and `new *Problem(` call and fail the test when it is not a single string literal (so a constant or variable cannot hide a code); accept both quote styles and named arguments. Add the three mutants M2, M4, M7 as test cases of the scanner itself (feed it source strings). |
| F2 | Medium | `ErrorCatalogueTest.php:156-166` (`$inTests`) | "Raised by a test" means: the code in quotes appears anywhere in any other test file (M15: a comment is enough), and `LOCATION_INACTIVE` / `LOCATION_NOT_FOUND` pass if the string `SelectableLocation::` appears anywhere. A literal in a fixture, a negative assertion or a comment counts. The 5 + 5 generic codes are really driven (good); every later code (T-056 onward) will be checked only by this weak rule, and T-090 closes the list on it. | Strip comments (tokenizer) and require the literal to appear in an assertion on a response (`error.code`, `details.*.issue`, `violations`, `assertJsonPath`) or in a `warnings[]` assertion; or keep an explicit map code => `Class::test_method` in the test and verify by reflection that the method exists and contains the code. Remove the `SelectableLocation::` shortcut (the failing `ErrorFormatTest::test_validation_issues_listed` already proves both codes). |
| F3 | Low | `ErrorCatalogueTest.php:150-152, 158` | M14: an emitted code with kind `removed` or `client` is skipped by both checks, so retiring a code in the catalogue while the code base still emits it is not detected. M13: statuses are not compared with the spec by this test (only incidentally by feature tests). | Assert that no code found by the scan or constants has kind `removed`/`client`; optionally pin status of HTTP-kind codes in a table in the test (or generate the table from API-SPEC 4a in CI later). |
| F4 | Medium (product and frontend) | `ErrorRenderer.php:34-47`, `ConstraintRefusal.php`, `frontend/src/api/client.js:36-39` | The UI builds `err.message` from `data.error.message` first, so every non-422 and the constraint 422 now show generic Indonesian catalogue text. Concrete effects: (1) Plan and plan-change 409s (`PlanChangeService.php:67,72,123,135,232,242`, `PlanBuilder.php:69`) were specific ("Plan X is now version N", "already has N pending change requests", "change request is already decided"); now all read "Data sudah diubah orang lain, muat ulang", which is wrong advice for status conflicts. (2) 403s from `PlanChangeService.php:184,256,259` (only the requester / only a manager other than the requester) now read "Anda tidak punya akses" and lose the reason. (3) `ConstraintRefusal::throw($message, ...)`: `PlanDetail.jsx:187`, `PlanBuilder.jsx:172`, `PlanChangeForm.jsx:188` show `err.message`, which is now "Aturan bisnis tidak terpenuhi, periksa pelanggaran yang tercantum" instead of the engine message; the specific text survives only in the top-level `message` the UI ignores. (4) The constraint 422 now also carries `errors` (built from details under key `error`) where it had none: `PlanBuilder.jsx:268-270` and `PlanChangeForm.jsx:79,189` take the `readableErrors` branch and print the violation messages as a bullet list in addition to `ViolationList` / `validation`. (5) `PlanChangeForm.jsx:188` appends the English "Reload the plan and try again." to the Indonesian text: mixed language in an English UI. (6) LocationProblem lost the top-level `message` on 403 only; no UI page reads locations yet (T-077), no break. (7) Malformed JSON 400 and the correlation header: no UI reader, no break. No frontend test asserts any of the changed texts (grep of `frontend`, backend tests green). | Before merge: record the decision. Preferred: keep a safe specific text for the two generic HTTP codes by giving the plan services catalogue codes with Indonesian text (REQUEST_STATE_INVALID style, T-056/T-059 area) and open a frontend task (T-078 or a small one) to read `error.code` and decide the wording of "Reload the plan"; at minimum list (1) to (5) in the PR and in §11 so T-078/T-077 pick them up. For (4), either do not add `errors` to `BUSINESS_RULE_VIOLATION` (legacy map only for VALIDATION_FAILED) or accept the duplicate list consciously. |
| F5 | Medium | `ErrorFormatTest::test_standard_shape` | Acceptance line added 2026-12-11: 401 for an expired, idle or revoked token uses the envelope with `UNAUTHENTICATED`. Only a request without a token is tested (`/auth/me`); `AccessTokenIdleTest` still asserts status only. My probe shows the behaviour is right today, so a regression would go unnoticed. | Add to `ErrorFormatTest` (or `AccessTokenIdleTest`) an idle token (61 min) and a deleted token that assert `error.code = UNAUTHENTICATED`, no top-level `message`, and the correlation header. |
| F6 | Low | `ErrorRenderer.php:74-83` | A `HttpException` with a status the catalogue does not map keeps its status but gets `BAD_REQUEST`: 410, 413, 415, 418 answer `BAD_REQUEST`; `UnprocessableEntityHttpException` (422) answers `BAD_REQUEST` plus the 422-only legacy keys (`message`, `errors: {}`); 503 answers `INTERNAL_ERROR` with status 503. API-SPEC 4 pairs BAD_REQUEST with 400. No leak, but code and status disagree (and 410 is reserved for `ENDPOINT_RETIRED`, T-056). | Map all other 4xx to status 400 `BAD_REQUEST` only when 400, otherwise keep the status with the generic code but document it in the class docblock; or add a test pinning the intended behaviour. |
| F7 | Low | `ErrorRenderer::validationDetails`, `AuthController.php:27`, `SelectableLocation.php:23-37` | NFR-009 and API-SPEC 4: every message is Indonesian for display. `details[].message` of Laravel rules stays English ("The name field is required."): `APP_LOCALE=en`, no `lang/id/validation.php`. The login failure text is "Invalid credentials." The `SelectableLocation` messages are hard-coded ("Lokasi {code} tidak aktif." with a trailing period) instead of coming from the catalogue, so text can drift (the test even asserts the period version while the spec text has none). | Either add `lang/id/validation.php` (or a `validator` message map) and set the validation locale, or record this as an open gap for T-056/T-078; build the SelectableLocation text from `ErrorCatalogue::message`. |
| F8 | Low | `ErrorFormatTest::test_no_internal_leak` | Covers only `QueryException` (with bindings) and a `RuntimeException`. My probes show ModelNotFound, TypeError, HttpException with a message, AuthorizationException and `abort(403, msg)` are safe today, but nothing pins it. The debug branch (APP_DEBUG=true) is asserted only for presence of `debug`. | Add ModelNotFound, TypeError, `HttpException(…, 'secret')` and `abort(403,'secret')` to the leak loop; assert that `error.debug` is absent when `app.debug=false` (the `debug` needle already does this loosely). Make sure staging/production `.env.example` keeps `APP_DEBUG=false` (debug includes SQL with bound values). |
| F9 | Info | `lang/id/errors.php:5-6` | Header says constraint codes "keep the engine's own message and have no entry", but the file has texts for the B rows (CAPACITY_EXCEEDED, QTY_MISMATCH, ...). | Fix the comment. |

## Acceptance criteria

| Criterion | Test | Verdict |
|---|---|---|
| One handler, standard format, stable code, Indonesian message, `details[]` | `ErrorFormatTest::test_standard_shape` (+ 405, 404, 409, 403, 422 BRV, 429, malformed JSON) | Met; shape asserted with exact key set and header equality. |
| No raw SQL or class name with APP_DEBUG=false | `test_no_internal_leak` | Met for the cases tested; wider probes safe (F8 asks to pin them). |
| `validation_issues_listed` | `test_validation_issues_listed` | Met (rule name as `issue`, catalogue prefix becomes `issue`, legacy keys kept). |
| `every_catalogue_code_is_raised_by_a_test`, `every_raised_code_is_in_catalogue`, pending allowed | `ErrorCatalogueTest` | Present and passing; drift detection weaker than claimed (F1 to F3); pending logic itself works (M10, M12). |
| 401 expired/idle/revoked uses the envelope | none for these cases | Behaviour met (probe), test missing (F5). |
| CR-09 / API-SPEC 4a texts exact | `test_catalogue_is_well_formed` + my script | Met. |
| T-055 follow-ups: `LocationProblem` and `LOCATION_*` mapped, invalid cursor decided | `test_location_problems_use_catalogue_codes`, `test_invalid_cursor_keeps_first_page` | Met (cursor behaviour kept and pinned). `LOCATION_NOT_FOUND`, `ERP_PARTNER_CODE_TAKEN`, `POSSIBLE_DUPLICATE`, `LOCATION_CREATE_RESTRICTED`, `METHOD_NOT_ALLOWED` and `BUSINESS_RULE_VIOLATION` are additions beyond the spec text and are labelled as such in the catalogue; add them to API-SPEC 4a when the PR merges (doc change for the owner). |

## For product confirmation (not blocking)

Texts the spec does not give, written by the builder: `BAD_REQUEST` "Permintaan tidak dapat dibaca"; `METHOD_NOT_ALLOWED` "Metode permintaan tidak diizinkan"; `VALIDATION_FAILED` "Data yang dikirim belum valid, periksa isian Anda"; `BUSINESS_RULE_VIOLATION` "Aturan bisnis tidak terpenuhi, periksa pelanggaran yang tercantum"; `INTERNAL_ERROR` "Terjadi gangguan, coba lagi" (this one is the spec's 5xx text, so fine); `LOCATION_NOT_FOUND` "Lokasi tidak ditemukan". Also confirm the Indonesian message for the generic 409 ("Data sudah diubah orang lain, muat ulang") is acceptable for non-stale conflicts until specific codes exist (F4), and that an Indonesian text is acceptable in the currently English UI.

## Determinism

Both new test classes use `RefreshDatabase` and seed fixed data; routes are registered inside each test or `setUp`, the rate limiter uses the per-test cache, the correlation id is compared with the response header (not a fixed value), and file scans are sorted by nothing the assertions depend on. Repeated runs gave identical results. The only time dependence is `Retry-After` (asserted `> 0` and equal to the header). No SQLite-only or PG-only construct in the new tests.

## Re-verification 2026-12-14

Reviewer: qa-engineer, independent of the builder. Fix commits e7e3385, 7e66fbc, 83e6345 on `feat/T-058-error-catalogue`. Review only; all mutants were reverted (`git status` clean before this edit).

### Verdict: APPROVE WITH CHANGES (one new finding, N1)

F1 to F9 are closed. One regression the fixes introduced remains open (N1, the "old shape" of `BUSINESS_RULE_VIOLATION` is not what the UI sees); it is a one-line frontend fix or a recorded decision. The builder marked the backlog row "done" before this check; it is corrected to "in review" until N1 is decided.

### Evidence

- Backend, `php -d memory_limit=2G vendor/bin/phpunit` (SQLite): 908 tests, 805 passed, 103 skipped (PG-only), 2 incomplete (pre-existing), 0 failed, 9123 assertions.
- `PG_TEST_DATABASE=dms_t058_pgtest bash ci/pg.sh`: full suite 898 run, 0 failed, 10 skipped by design; PG-only tests 0 failed, 0 skipped.
- Debug leftovers: grep of `app`, `tests`, `routes`, `bootstrap` for `codes.log`, `file_put_contents`, `dd(`, `var_dump`, `error_log` finds nothing; `ErrorRenderer` is clean; `git ls-files` shows no log, tmp, orig, probe file; the commits touch only the files listed in the fix summary plus graphify output. Probe routes (`/_t/*`, `/_c/*`) exist only inside tests (grep of `routes`, `app`, `bootstrap`, `config` is empty).

### Mutants re-run against the new tests (all with `--filter ErrorCatalogueTest` unless noted)

| # | Mutant | Now |
|---|---|---|
| M2 | `ApiProblem::of(self::NEWC)` | killed (offender: not a literal) |
| M3 | variable code | killed |
| M4 | double-quoted literal | killed (not in catalogue) |
| M5 | `new static(422, 'ZZ_' . 'NEW', ...)` in an ApiProblem subclass | killed (offender) |
| M6 | `static::of('ZZ_NEW_CODE')` | killed |
| M7 | `static::of(code: 'ZZ_NEW_CODE')` and `ApiProblem::of(details: [], code: ...)` | killed |
| M8 | line break between class and `::of(` | killed |
| M9 | `ErrorCatalogue::message("ZZ_NEW_CODE")` | killed |
| M10 | emitted code marked pending | killed |
| M11 | typo in a catalogue key | killed |
| M12 | pending code un-pended without a test | killed |
| M13 | status of an emitted code 422 to 409 | survives in `ErrorCatalogueTest` alone (not pinned there, F3 asked for it only as optional); killed by `ErrorFormatTest` and `LocationApiTest` |
| M14 | emitted code with kind `removed` | killed (`every_raised_code_is_in_catalogue`) |
| M15 | un-pended code with only a comment, a commented `assertJsonPath` and an array fixture naming it in another test | killed |

Note on M5 to M7: `self::` / `static::` calls are scanned only inside a subclass of `ApiProblem` (documented in the test). A `static::of` in a class that is not an `ApiProblem` is a different method and is rightly not scanned.

### Per finding

| ID | Status | Evidence |
|---|---|---|
| F1 | Closed | `tests/Support/ErrorCodeScanner.php` tokenizer, offenders on any non-literal code argument; 16 scanner cases in `emitterMutants` (quotes, named argument, line break, constant, variable, concatenation, interpolation, comments); M2 to M9 killed above. `ApiProblem.php` is the only exempt file and a test proves it is exempt only because it passes a variable. |
| F2 | Closed | `ErrorCodeScanner::assertedCodes` counts a code only when asserted on a response (`error.code`, `details.*.issue`, `assertJsonPath`, `assertJsonFragment`); comments, fixtures, `assertJsonMissing`, `assertNotSame` are ignored (`test_scanner_counts_only_response_assertions`); M15 killed; `SelectableLocation::` shortcut removed. |
| F3 | Closed | An emitted code with kind `removed`/`client` fails (M14). Status pinning left optional, M13 caught by feature tests. |
| F4 | Closed for the backend, with N1 open for the UI | See next section. |
| F5 | Closed | `AccessTokenIdleTest` has idle (61 min) and revoked-token tests asserting `error.code UNAUTHENTICATED`, no top-level `message`, correlation header. |
| F6 | Closed | `test_unmapped_http_statuses_keep_their_status_with_a_generic_code` pins 400/410/413/415/418 -> BAD_REQUEST, 500/503 -> INTERNAL_ERROR with the status kept, 422 -> VALIDATION_FAILED; mapping documented in the `ErrorRenderer` docblock and API-SPEC 4a. Code and status still differ for 410/413/415/418 by design; documented. |
| F7 | Closed as scoped | `SelectableLocation` text comes from `ErrorCatalogue::message`; test asserts the catalogue text (no trailing period). English Laravel rule messages and "Invalid credentials." recorded for T-052/T-056/T-078 (API-SPEC "UI text effects" item 6, backlog follow-up). |
| F8 | Closed | `test_no_internal_leak` now covers ModelNotFound, TypeError, `HttpException(503, secret)`, `abort(403, secret)` with needles for class names, framework names, file paths and `debug`, and asserts the `debug` block is absent when `app.debug=false`. |
| F9 | Closed | `lang/id/errors.php` header corrected. |

### F4 in detail

- Nine new codes in API-SPEC 4a block B2, `ErrorCatalogue` (kind HTTP, owner null) and `lang/id/errors.php`, marked for product confirmation. Each is asserted on a response: `PLAN_STATE_INVALID` (`PlanLifecycleTest:205`), `PLAN_CHANGE_STALE` (`PlanChangeTest:220`), `PLAN_CHANGE_LIMIT_REACHED` (`:381`), `PLAN_CHANGE_ALREADY_DECIDED`, `PLAN_CHANGE_ONLY_REQUESTER`, `SOD_OWN_CHANGE_REQUEST` (`:418-422`, via test-only probe routes that call the service as a racing request would, asserting code and exact text), `PLAN_TRIPS_UNDER_WAY` (`PlanLifecycleTest:326`), `REQUESTS_CHANGED` (`:191`), `SOD_OWN_PLAN` (`:358`).
- Text accuracy: each text matches the condition that raises it. Checked against the throw sites: `PLAN_STATE_INVALID` (edit of a non-draft plan, action in a status that no longer applies, change request on a non-active plan), `PLAN_CHANGE_STALE` (base version moved, or `ChangeNotApplicable`), `PLAN_CHANGE_LIMIT_REACHED` (cap reached), `PLAN_CHANGE_ALREADY_DECIDED` (lock finds a non-pending change), `PLAN_TRIPS_UNDER_WAY` (cancel with started trips), `REQUESTS_CHANGED` (request recheck), the three 403s. `FORBIDDEN` is kept for "not an active manager".
- `CONFLICT` ("Data sudah diubah orang lain, muat ulang") is thrown in exactly four places, all stale-data checks: `PlanChangeService:66` (`base_version` mismatch), `PlanBuilder:72` and `PlanLifecycle:62,92` (`updated_at` mismatch). No non-stale use anywhere in `app/`. Asserted in `PlanChangeTest:226`, `PlanBuilderApiTest:337`, `PlanLifecycleTest:124,335`.
- `BUSINESS_RULE_VIOLATION`: the renderer skips the legacy `errors` map for it, so the response body is the former shape (`message` = engine text, `validation`) plus `error{...}`; `ErrorFormatTest` asserts no `errors` key. But see N1.
- Frontend untouched (`git diff` of `frontend/` is empty); UI effects 1 to 6 recorded in API-SPEC 4a and the backlog follow-up (T-078, T-080, T-052, T-056).

### New findings

| ID | Severity | Where | Evidence | Required fix |
|---|---|---|---|---|
| N1 | Medium (frontend regression, conditional) | `frontend/src/api/client.js:38`, `PlanChangeForm.jsx:79`, `PlanBuilder.jsx:268` | The client sets `err.errors = data?.errors \|\| data?.error?.details`. Before T-058 a constraint 422 had no `error` key, so `err.errors` was undefined and the screens used `validation`/`ViolationList`. Now `error.details` is a non-empty array of `{issue, severity, message, entity}`, so `err.errors` is that array, and `readableErrors(err.errors)` (which expects a path-to-messages map) returns `["[object Object]"]` per violation (reproduced with node against `planModel.js`). `PlanChangeForm` (`send.error.errors` truthy on 422) prints these bullets in addition to `ViolationList`; the same applies to any `PlanBuilder` save that answers a constraint 422. The builder's "old shape" note (item 3) is true of the body but not of what the UI derives from it, and the follow-up list does not mention it. Visible only when a plan-change request or a save is refused by the constraint engine. | One line in `client.js`: take `error.details` only when it is not an array, or `err.errors = data?.errors` and read `details` explicitly where wanted; or guard `readableErrors` against arrays. If frontend is out of scope for T-058, add this as an explicit item to the API-SPEC "UI text effects" list with owner T-080 and accept the cosmetic regression consciously. |
| N2 | Low | `PlanLifecycle::lockAndRecheckRequests` -> `REQUESTS_CHANGED` | The former message named which requests changed (`$problems`); the catalogue text is generic and the detail is dropped (no `details[]`). Safe, less useful for the planner. | Optional: pass the list as `details[]` entries when T-078/T-080 need it. |
| N3 | Info | `PLAN_STATE_INVALID`, `PLAN_CHANGE_ALREADY_DECIDED` | `{status}` is filled with the English enum value ("cancelled", "active") inside an Indonesian sentence. Matches the spec placeholder; product may want a localized label. | Add to the product-confirmation list. |

### Acceptance criteria (update)

All rows of the first table stay as reviewed; the 401 expired/idle/revoked row is now met by a test (F5). The catalogue-versus-spec text check is unchanged for the 79 spec rows; the nine B2 rows are builder-written and flagged for product confirmation.

## N1 verification 2026-12-14

Verifier: qa-engineer (did not build the fix). Commits reviewed on `feat/T-058-error-catalogue`: bfb8e6f (client.js `fieldErrors`, `client.test.js`, vitest devDependency, API-SPEC N2/N3), a805498 (graphify), 4b6b73b (CI `npm test` step, APR-0013).

| Check | Result |
|---|---|
| N1 closed for both pages | Pass. `readableErrors` is the shared helper of `PlanChangeForm.jsx:79` and `PlanBuilder.jsx:269`; both read `err.errors`. For the constraint 422 body (`BUSINESS_RULE_VIOLATION`, array `details`) `err.errors` is now `undefined`, no bullets, and `err.body.validation.violations` is kept for ViolationList. |
| VALIDATION_FAILED 422 | Pass. Legacy `errors` map wins and still lists the field messages. |
| Other statuses | Pass. Only the `err.errors` derivation changed; status, message and body are untouched. A plain `details` map is still accepted. |
| Mutants | Dropping the array check: 2 of 5 tests fail. Disabling the `errors` map branch: 2 of 5 fail. Both reverted (`git status` clean). |
| Scope | `git diff --stat 6ebdaa0..HEAD -- frontend/src backend`: only `client.js` (+12/-1) and `client.test.js` (new). No backend change, no backend rerun needed. |
| package-lock | Adds only vitest and its tree (@types/chai, deep-eql, estree, @vitest/mocker, spy, assertion-error, chai, es-module-lexer, estree-walker, expect-type, obug, std-env, tinybench, tinyexec, why-is-node-running); no removals except the package.json devDependency line. `npm audit --audit-level=high`: 0 vulnerabilities. |
| Frontend gates | `npm ci` ok; `npm test` 5 of 5 pass; `npm run lint` exit 0 (2 existing warnings in unchanged `AuthContext.jsx`); `npm run build` ok. |
| CI | `npm test` step sits after `npm ci` and lint, before build and audit in the frontend job. APR-0013 present. |
| N2 / N3 | Recorded in API-SPEC 4a (UI text effects item 6 and the product-confirmation note). |

Minor observation (not blocking): the test title "still lists field errors" asserts the text `The this field field is required.`, which pins the current `readableErrors` humanizing of the field name; a future wording change in planModel will need that test updated.

Verdict: N1 closed, no new blocking finding. T-058 approved; backlog row set to done.
