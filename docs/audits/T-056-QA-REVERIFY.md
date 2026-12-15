# T-056 QA re-verification

Verdict: PASS (after one test-fixture fix, commit cc5d479). Re-verified by qa-engineer, who did not build T-056.
Worktree dms-t056, branch feat/T-056-request-intake, HEAD cc5d479 on top of merge 8bb1067.

## Blocker: PHP "Premature end of PHP process" on test_a_small_file_with_huge_dimensions_is_refused_before_decoding

Root cause: the TEST FIXTURE, not the attachment validation. The test built its 5000x5000 JPEG with
`imagecreatetruecolor(5000, 5000)` + `imagejpeg`, which allocates about 100 MB in the test process itself.
`php -d memory_limit=2G artisan test` does not pass `-d` to the phpunit child, so the child runs with the ini
default of 128M; Laravel's booted baseline plus the 100 MB image exceeds it, and PHP dies with a fatal error before
the request is made. In the full suite and alone it fails the same way.

Proof:
- Same test with a pre-built 392 KB 5000x5000 JPEG (fixture generated elsewhere) passes at 128M. So
  `AttachmentService::reencode` refuses on the header (getimagesizefromstring, 16 MP cap and `fitsMemory`) before
  any decode. The decompression-bomb guard works; no change to the service is needed.
- Original test: 128M crashes, 256M passes.

Fix (small, test-only, committed as `fix(requests): build the huge-dimension test image as a header, not via GD`,
cc5d479; builder unavailable): the fixture is now a hand-assembled header-only JPEG (SOI, JFIF, SOF0 declaring
5000x5000, EOI) of about 50 bytes. finfo reads it as image/jpeg, getimagesizefromstring reads 5000x5000, and the
service answers 422 ATTACHMENT_TOO_LARGE. No memory allocation in the test. Production code unchanged.
Note for the team: `artisan test` ignores `-d memory_limit`; use `php -d memory_limit=2G vendor/bin/phpunit` if a
big run needs it.

## Results (run from backend)
- `php -d memory_limit=2G artisan test --filter='Request|Intake|Attachment'` before fix: fatal crash.
- Same command after fix: 214 tests, 190 passed, 24 skipped, 1517 assertions, 0 failed.
- `php artisan test --filter='Request|Intake|Attachment'` at the default 128M: same result (214 / 190 / 24 skipped).
- `vendor/bin/phpunit --filter=RequestAttachmentTest` at the default 128M: 16 of 16 passed, 99 assertions.
- The 24 skipped were not examined; they are unchanged by this fix. Coordinator: confirm they are the known
  Postgres-only skips.

## Merge resolution of routes/api.php: correct
`git diff origin/main -- backend/routes/api.php` shows exactly four changes and nothing else: `decide` and
`emergency-approve` now point at `retired`, plus new `GET .../warnings` and `POST .../attachments`
(`throttle:30,1`, `whereUuid`). Main's `abilities:web` group and the auth routes are intact. 13 request routes list.

## Fix verification F1-F7 (commit 69bf0e2)
| # | Result | Evidence |
|---|---|---|
| F1 SoD chain | closed | `assertSeparationOfDuties` also reads audit rows (created, updated, attachment_added, submitted) for the actor; tests: earlier completer after another admin edit+submit, submitter after return+resubmit, enterer across cycles, all refused. |
| F2 bomb guard | closed | MAX_PIXELS 16 MP and `fitsMemory` (pixels*6 + usage < memory_limit) checked on the header before decode; proven above at 128M. |
| F3 same-second lost update | closed | `bump()` forces `updated_at` to at least previous second +1 (`startOfSecond()->addSecond()`); test `two_edits_in_the_same_second_with_one_token_cannot_both_win`. |
| F4 test gaps | closed | tests for `%PDF-` prefix (junk before header), pixel cap, PDF/HTML polyglot, download view permission. |
| F5 attachment is completion | closed | upload on an ERP draft sets `completed_by`/`last_human_edit_at` (IntakeService line 191); test `an_evidence_uploader_of_an_erp_draft_cannot_validate_it`. |
| F6 nosniff | closed | header set in controller line 126, asserted in the download test; polyglot PDFs refused. |
| F7 API-SPEC | closed | Idempotency/`attachment_ids` rows marked historic; ATTACHMENT_* codes listed (lines 76, 217-229, 441). Spot-checked, not read end to end. |

## Open risks
- F1-F7 were checked by code reading plus the passing tests above; I did not re-run the mutation set M1-M17.
- The review doc is not committed (coordinator commits it).
