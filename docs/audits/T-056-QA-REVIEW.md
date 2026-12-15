# T-056 QA and security review: request intake rewrite (API-SPEC 5.1)

Reviewer: qa-engineer (independent of the builder). Branch `feat/T-056-request-intake` on origin/main b0e0e1c, commits 94a4261, cbb4c62, 75a5985 (the graphify commit e7bb732 was ignored). Review only: no production code changed. Every mutant and probe was reverted by restoring the original bytes; `git status` was clean after each batch and before this commit, and the only file added is this one.

Checked against: row T-056 in `docs/plans/SPRINT-BACKLOG-S3.md`, `docs/api/API-SPEC.md` 5.1, 4 and 4a, PRD-0001 v0.5 and CR-0001 intake items, SYSTEM-FLOW intake, SECURITY-PLAN SOD-01/02, upload and mass-assignment rules, and the T-058 catalogue rules (literal codes, each asserted on a response).

## Verdict: APPROVE WITH CHANGES

The intake flow does what the backlog row and API 5.1 ask, on both engines, and the required tests exist and prove behaviour. All of authorization (Admin only, own-draft ownership, ERP draft open to any Admin), mass assignment, the state machine, the SoD refusal codes and the upload type checks held up against direct attacks, and 20 of 25 mutants were killed (the 5 survivors are analysed below). I found **no way for a single user to validate their own entry in one step**, and **no upload that reaches storage with an executable payload**.

Two Medium findings must be fixed or explicitly accepted by the product owner before merge:

- **F1.** The SoD check is defeated by a two-step chain: `completed_by` and `submitted_by` keep only the last actor, so an earlier completer of an ERP draft may validate it (reproduced, 200).
- **F2.** The decompression-bomb guard allows 50 megapixels, which needs about 200 MB of GD memory, against PHP's default `memory_limit` of 128M. A 650 KB JPEG of 42 megapixels ends in a PHP fatal error (reproduced), so the intended 422 never happens.

F3 (lost update inside one second) and the test gaps F4 are Low and may follow. Nothing here needs a redesign.

## Evidence

| Check | Result |
|---|---|
| `cd backend && vendor/bin/pint --test` | passed |
| SQLite full suite `php -d memory_limit=2G vendor/bin/phpunit` | 1059 tests, 868 passed, 191 skipped (PG-only), 2 incomplete (the two known `MultiRoleSodTest` placeholders for T-063/T-064/T-067), 9830 assertions, 0 failed, 3m51s |
| `PG_TEST_DATABASE=dms_t056_pgtest bash ci/pg.sh` | negative control failed as required; `pgsql` group 191/191 (1901 assertions); full suite on PostgreSQL 17: 1059 tests, 1051 passed, 8 skipped (SQLite-only), 2 incomplete, 11683 assertions, 0 failed. **Duration 9m22s** (real) |
| Builder's numbers (1059 SQLite, 0 failed, PG about 9 minutes) | reproduced |
| Probe tests (6, throwaway file, deleted) | see Probes below |
| Mutants | 25 runs, 20 killed, see the table |
| `git status` after every batch | clean |

Writes under the 021 triggers and grants on PostgreSQL: `ci/pg.sh` connects as the least-privilege `dms_app`. `grants.sql` gives it `request_warnings=SIU`, `request_attachments=SIU` (no DELETE), `request_items=SIUD`, `request_locations=SIUD`. The intake code only inserts and updates warnings and attachments, and deletes items and locations (`syncItems`, `syncStops`); the attachment path and `request_warnings` updates (open to resolved, data refresh) run in the new tests on PostgreSQL with 0 failures. None of `distribution_requests`, `request_warnings`, `request_locations`, `request_attachments` is append-only or column-guarded in 021 (`request_approvals` is, and is only inserted).

### Acceptance (backlog row T-056)

| Criterion | Status |
|---|---|
| Admin enters, submit goes to `in_review`, no department approval, `entered_by` and `submitted_by` set by the server | met (`RequestIntakeTest::{admin_submit_goes_to_in_review, no_department_approval_step}`) |
| Urgent needs a reason of 10 to 500 characters, trimmed; weight only, volume ignored | met (`urgent_needs_reason`, `volume_ignored`, `weight_required_for_planning`; `URGENT_REASON_REQUIRED` and `URGENT_REASON_TOO_LONG` asserted on responses) |
| Stops from the location master, snapshot copied | met (`stops_from_location_master`, inactive and unknown locations refused) |
| SOD-01/02: entered, completed or submitted; NULL-safe; other validator succeeds on `entered_by = system` | met for the literal rule (`RequestValidationSodTest` 4 named cases plus `MultiRoleSodTest` with `dist_admin`+`supervisor`); but see F1 for the chain |
| Return for revision goes to the Admin, not a department | met (`return_for_revision_goes_back_to_the_admin_who_edits_and_resubmits`) |
| `GET /requests/{id}/warnings` and `request_warnings` | met, gated by `request:warnings` (mutant M18 killed) |
| Attachments: PDF/JPEG/PNG/WebP, 10 MB, 5 per request, images re-encoded | met, with F2 and F4 |
| Strict types, mass assignment (ST-91) | met (`MassAssignmentRequestTest`, 6 tests) |
| Every business error returns a catalogue code, literal, asserted on a response | met: `ErrorCatalogueTest` passes; `URGENT_REASON_*`, `EVIDENCE_REQUIRED`, `REQUEST_INCOMPLETE`, `SOD_OWN_ENTRY`, `SOD_OWN_COMPLETION`, `REQUEST_STATE_INVALID`, `ENDPOINT_RETIRED`, `CONFLICT`, `ATTACHMENT_*` (as `details[].issue`) and `WEIGHT_MISSING_ENTRY` each appear in a response assertion |
| Existing Sprint 1/2 request tests rewritten | met, see "Removed tests" |
| 2026-12-11 follow-up: remove the transitional `decide` rule and cancel-by-enterer | met: `decide` is permission only, `validate` is state plus SoD, cancel by Admin is own draft only |
| Indonesian validation messages (T-058 follow-up) | met for the intake form requests (`test_validation_messages_are_indonesian`); other form requests keep English by design |

## Findings

| Id | Sev | Where | Issue and failure scenario | Fix |
|---|---|---|---|---|
| F1 | Medium | `RequestService::assertSeparationOfDuties` (lines 152-162), `IntakeService::update` (line 90), `IntakeService::submit` (line 130) | SoD compares against one `completed_by` and one `submitted_by`, and both are overwritten. Scenario (probe P2, reproduced): U holds `dist_admin`+`supervisor`. U edits an ERP draft (`completed_by = U`). Admin B edits it (`completed_by = B`) and submits (`submitted_by = B`). U validates: **200**, though U completed the request. The same happens after a return for revision: A completes and submits, V returns it, B edits and resubmits, A is no longer in any column and may validate. The backlog says "nor one they completed or submitted, including ERP drafts they completed"; the code meets the literal API text but not the intent. | Check history, not only the last actor: refuse when the caller appears as actor of `request.updated`, `request.submitted` or `request.attachment_added` for this request in `audit_logs` (append-only, already written), or keep a participants table. If the product owner prefers the literal rule, record that decision in API-SPEC 5.1 and SECURITY-PLAN SOD-02. Add a test for the chain. |
| F2 | Medium | `AttachmentService::MAX_PIXELS` (line 27), `reencode` (lines 82-112) | The pixel budget is 50 000 000, and `imagecreatefromstring` allocates 4 bytes per pixel for a truecolour image (about 200 MB). PHP's default `memory_limit` is 128M (the CLI here reports 128M; the test suite hides it with 2G). Probe: a 7000x6000 JPEG (650 KB on disk, inside both the 10 MB limit and the 50 MP cap) run through the same calls at 128M ends in "Allowed memory size exhausted", a fatal error: a 500 with no JSON envelope, not `ATTACHMENT_TOO_LARGE`. Any Admin can do this with one small file (throttle 30/min). Real phone photos of 48 MP hit the same wall. Mutant M7 (cap removed) survives: the cap is untested. | Derive the cap from the memory budget (for example refuse when `width*height*5 + memory_get_usage()` exceeds `memory_limit`, or set the cap near 16 MP), return `ATTACHMENT_TOO_LARGE` or a new dedicated issue, and add a test with a 20 MP header. Document the required `memory_limit` in the deployment notes. |
| F3 | Low | `IntakeService::assertFresh` (lines 176-184), `RequestIntakeTest::test_edit_needs_a_fresh_expected_updated_at` (uses `travel(5)->seconds()`) | The token is `updated_at` at whole-second precision. A second write in the same wall second as the previous write keeps `updated_at` unchanged, so a stale token passes. Probe P1 (reproduced): create, then two PATCH calls with the same token, no pause: **A=200, B=200, final description = B**, A's edit silently lost. The window is one second and needs two writers (or the UI's own upload plus save), so Low. | Use a monotonic version: an integer `row_version` incremented by `touch`/update, or force `updated_at = max(now, previous + 1 s)`. Test without `travel`. |
| F4 | Low (test gaps) | `RequestAttachmentTest`, `RequestIntakeTest` | Three mutants survive: **M17** (`downloadAttachment` view check removed: no test denies a role without `request:view`, so the IDOR guard on attachments is unproven; the route only has `auth:sanctum`), **M5b** (`%PDF-` prefix check removed), **M7** (pixel cap, see F2). Also missing: SVG, polyglot and GIF bodies are refused in practice (probe P4) but only GIF and plain text are in the tests. | Add: a driver or role-less user gets 403 on download; a PDF with leading junk is refused; an SVG is refused; a 20 MP image header is refused. |
| F5 | Low | `AttachmentService::store` | Uploading an attachment to an ERP draft does not set `completed_by` or `last_human_edit_at` (probe P3: both stay NULL). A multi-role user can add the evidence that unlocks submit of a memo/email ERP draft and remain eligible to validate it. Part of the same SoD gap as F1. | Treat the upload as a human edit on an ERP draft, or cover it with the F1 history check. |
| F6 | Low | `DistributionRequestController::downloadAttachment` | No `X-Content-Type-Options: nosniff` on the download (probe P6, header NULL). Mitigated by `Content-Disposition: attachment` and by the type whitelist, so low. A PDF that is also valid HTML is accepted by design (probe P4 `pdf_html_polyglot`: 201, stored as `application/pdf`, served only as a download). `original_name` strips path and control characters but not bidi override characters (display spoofing in the file name). | Add the header on the download response; strip U+202A to U+202E and U+2066 to U+2069 in `safeName`. |
| F7 | Low (docs) | `docs/api/API-SPEC.md` 5.1 and 4a | The `POST /requests` row still says `Idempotency-Key` required and `attachment_ids[]`, and still allows a transitional `name`+`address` stop; the code has none of the three (deviations the builder listed). `ATTACHMENT_*` appear only in the 5.1 attachments row, not in the 4a catalogue table. Two double-submits of POST create two drafts (benign, but unspecified). | Mark the three as not implemented or removed in the `POST /requests` row, list `ATTACHMENT_*` in 4a (T-090 can close it), or decide to add `Idempotency-Key` in a follow-up. |
| F8 | Info | `DistributionRequestPolicy::decide` (line 64) | Mutant M3d (`request:validate` removed from `decide`) survives. This is an equivalent mutant: `ValidateDistributionRequest::authorize` checks the same permission first. Defence in depth, no action. The same holds for M13 (the state check in `RequestService::decide`): `transition()` refuses any move not listed from the current status. | None. |

No finding was higher than Medium. No finding allows a single actor to validate their own entry in one step.

## Security review

| Topic | Result |
|---|---|
| Authorization, create | `request:enter` (Admin Distribusi only) in the form request; supervisor, manager and super_admin get 403 (`only_admin_distribusi_enters_requests`). |
| Authorization, edit, submit, attach | Manual request: only `entered_by`; ERP draft: any Admin. Another Admin, supervisor, manager and super_admin get 403 on PATCH, submit and attachments (`only_the_enterer_edits_a_manual_request`, `only_the_editing_admin_attaches...`; mutant M3 killed). State is checked under `lockForUpdate`, so a request that left `draft`/`revision` answers 409 `REQUEST_STATE_INVALID` (M12, M15 killed). |
| Authorization, validate | Gate is the `request:validate` permission, then state, then SoD, all on the locked row. Returns 403 `SOD_OWN_ENTRY` or `SOD_OWN_COMPLETION`; NULL columns are skipped, not matched (an ERP row has NULL `entered_by`; `other_validator_ok_on_system_request`). Mutants M1, M2, M2b, M2c, M2d killed: every one of the three columns is pinned by a test. Multi-role `dist_admin`+`supervisor` is refused on all three (`MultiRoleSodTest`). One-step self validation is not possible by any path found. The chain gap is F1. |
| Authorization, cancel | Admin only on their own `draft` (M3b, M3c killed); `request:cancel` holders on any cancellable state; `planned` gives 409; note required. |
| IDOR, attachments | Download resolves the parent request and applies the `view` policy; all four web roles read every request by design (API 5.1). Roles without `request:view` are refused by the same line, but no test proves it (M17, F4). The file lives on the private `local` disk under `requests/{id}/{uuid}.{ext}`; the client name never reaches the path (test and probe P5). |
| IDOR, warnings | `GET /requests/{id}/warnings` requires `request:warnings` (super_admin, manager, supervisor, dist_admin) and is the same for every request, as the spec says (M18 killed). Warning rows hold line numbers and codes, no personal data. |
| Mass assignment | Services read `validated()` only, and `Arr::only` picks named columns. `source`, `status`, `entered_by`, `requester_user_id`, `completed_by`, `submitted_by`, `validated_*`, `decided_*`, `erp_*`, `last_human_edit_at`, `volume_m3`, `is_emergency` in the body are ignored on create, edit, submit and validate (`MassAssignmentRequestTest`, 6 tests). Wrong JSON types give 422, never 500. `request_type_id` stays editable after creation (the v0.7 "type is fixed" rule is historic; not a defect). |
| Upload: content sniffing | `finfo` on the bytes decides the type; client name and MIME are ignored (M5 killed). PDF additionally needs the `%PDF-` prefix (probe: leading junk refused; M5b survives, F4). SVG, HTML, PHP, GIF, zip and text are refused (probe P4). |
| Upload: payload stripping | JPEG, PNG and WebP are decoded and re-encoded with GD. A PNG with trailing PHP stored as `.png` contained no `<?php` (probe P5); the JPEG-with-payload test passes (M6 killed). EXIF and GPS are dropped. A PDF is stored as uploaded (no active-content stripping), always served as `attachment`; flagged F6. |
| Upload: decompression and pixel bombs | The guard exists but is sized wrongly (F2). |
| Upload: size | `getSize()` is checked against 10 MB before the file is read (M8 killed); PHP's own `upload_max_filesize` (default 2M here) and `post_max_size` (8M) cap first and are mapped to `ATTACHMENT_TOO_LARGE`, whose text says "10 MB". Deployment must set both to at least 10 MB or the stated limit is wrong. |
| Upload: path and names | Generated UUID name and a whitelisted extension; the stored `original_name` is display text only; no traversal (test with `../../etc/pass:wd.pdf`). Double extensions are irrelevant because the extension comes from the sniffed type. |
| Races | Edit, submit, validate, cancel and attach lock the row with `lockForUpdate` (a no-op on SQLite, effective on PostgreSQL). The 5-attachment count is read under the lock. The `expected_updated_at` token has a one-second window (F3). A file is written before its row commits, so a failed commit leaves an orphan file (Info, no exposure). |
| Information leakage | Audit entries on edit list field names only; requester name and contact stay out. Errors use the catalogue. |
| Retired endpoints | `/decide` and `/emergency-approve` return 410 `ENDPOINT_RETIRED` for any authenticated caller (`RequestIntakeTest`). |

## Mutants

Run with a small harness (`replace one string, run the request test classes, restore the bytes`). Filter: `RequestIntakeTest|RequestValidationSodTest|RequestAttachmentTest|MassAssignmentRequestTest|MultiRoleSodTest|RequestIntakeSchemaTest` (73 tests, about 15 to 35 s each) on SQLite. The four you named are M1/M2*, M3, M4 and M5.

| # | Mutant | Result |
|---|---|---|
| M1 | SoD call removed from `RequestService::decide` | killed (4 failures, incl. `MultiRoleSodTest`) |
| M2 | SoD `completed_by` and `submitted_by` both dropped | killed (3) |
| M2b | SoD `submitted_by` dropped | killed (2) |
| M2c | SoD `completed_by` dropped | killed (2) |
| M2d | SoD `entered_by` dropped | killed (2) |
| M3 | Ownership removed from `DistributionRequestPolicy::update` | killed (2, e.g. `only_the_editing_admin_attaches`) |
| M3b | Cancel ownership (`entered_by === user`) removed | killed (`test_cancel_rules`) |
| M3c | Cancel draft-only condition removed | killed (`test_cancel_rules`) |
| M3d | `request:validate` removed from the `decide` policy | **survived, equivalent** (form request checks it; F8) |
| M4 | `assertFresh` call removed | killed (`edit_needs_a_fresh_expected_updated_at`) |
| M4b | Stale comparison always equal | killed |
| M5 | MIME from client (`getClientMimeType`) instead of `finfo` | killed (`type_is_decided_by_content...`) |
| M5b | `%PDF-` prefix check removed | **survived** (F4) |
| M6 | Image re-encode skipped | killed (`images_are_re_encoded...`) |
| M7 | Pixel cap removed | **survived** (F2, F4) |
| M8 | 10 MB size check removed | killed (`ten_megabytes_is_the_limit`) |
| M9 | 5-per-request limit removed | killed (`five_attachments_per_request`) |
| M10 | `submitted_by` not recorded | killed (4) |
| M11 | Evidence check at submit removed | killed (2) |
| M12 | `assertEditable` state check removed | killed (2) |
| M13 | State check in `RequestService::decide` removed | **survived, equivalent** (`transition()` refuses the move; F8) |
| M14 | `completed_by` not set on ERP edit | killed (3) |
| M15 | State check in the attachment transaction removed | killed |
| M17 | Download view check removed | **survived** (F4) |
| M18 | `viewWarnings` gate removed | killed |

Of the 25 mutants run, 20 were killed and 5 survived: 2 equivalent (M3d, M13) and 3 real test gaps (M5b, M7, M17). The first run of M5 reported "pattern not found" because of a harness quoting error; it was fixed and rerun (killed).

## Probes (throwaway test file, deleted)

| Probe | Result |
|---|---|
| P1 same-second double edit with one token | both 200, last write wins (F3) |
| P2 multi-role user completes ERP draft, other Admin edits and submits, first user validates | 200 (F1) |
| P3 attachment on an ERP draft by a multi-role user | 201, `completed_by` and `last_human_edit_at` stay NULL (F5) |
| P4 SVG, HTML, leading-junk PDF, GIF, zip | all 422 `ATTACHMENT_TYPE_NOT_ALLOWED`; PDF/HTML polyglot accepted as PDF (served as download) |
| P5 PNG with trailing PHP, name `a.php` | stored `.png` under a UUID, no `<?php` after re-encode |
| P6 download and warnings by role | admin, other Admin, supervisor, manager, super_admin all 200 (as specified); `Content-Disposition: attachment`, no `nosniff` (F6) |
| Memory probe | 42 MP JPEG (650 KB) at `memory_limit=128M`: fatal "Allowed memory size exhausted" (F2) |

## Removed tests: was coverage lost?

Compared `git show b0e0e1c:backend/tests/Feature/DistributionRequestTest.php` (12 tests) and `DistributionValidationTest.php` (23 tests) with the new classes (`RequestIntakeTest` 26 tests, `RequestValidationSodTest` 14, `RequestAttachmentTest` 10, `MassAssignmentRequestTest` 6, plus the extended `MultiRoleSodTest`).

- **Ported**: create and validation of items and stops (`stops_from_location_master`), business reference (`a_type_that_requires_a_business_reference...`), reject and revision flows, `cancel_is_terminal`, cancel from in review (`cancel_rules`), `request_view_holders_see_every_request`, `api_is_served_under_v1_only`, trust columns, operational priority and approval trail, validate only in review, only validators validate, revision clears validation and resubmission restarts the flow (`return_for_revision...` asserts `validated_at` null, one `revision` approval, `decisionNote` cleared), cargo class and window validation and the `general` default (`RequestIntakeTest` lines 209-222), own-request refusal (now `SoD`, stronger).
- **Obsolete by CR-0001, correctly dropped**: department approver tests, requester revision, `emergency` creation, emergency approve, the emergency audit test, `validation_requires_dept_approval_first`.
- **Weaker than before**: `fr007_scenario_queue_trail_and_priorities` is split into `the_queue_shows_in_review_and_never_drafts` and `validation_records_operational_priority_and_approval_trail`; the old test also followed a multi-request queue ordering, which is now owned by the queue tests (`RequestQueueTest`, unchanged and green). I found no silently lost valid behaviour.

## Builder's open questions

| Question | Classification |
|---|---|
| Draft ownership (only the enterer edits a manual draft; any Admin an ERP draft) | Product question, consistent with the attachments row of 5.1. The 5.1 PATCH row says only "`dist_admin` while `draft` or `revision`", so the product owner should confirm "own draft" and write it into that row. Not a defect. |
| `completed_by` holds only the last editor | **Defect**, F1 (with F5). |
| Time windows (`HH:mm`, end after start; no overnight windows) | Product question: an overnight window (22:00 to 02:00) is refused by `after`. Confirm; not a defect against the spec text. |
| Legacy `submitted` rows | Handled by migration 015 (to `in_review`; `entered_by` and `submitted_by` back-filled from the requester). Product question that I could not close from code: legacy `revision` rows keep a department requester as `entered_by`; if that user lacks `request:enter` nobody but a supervisor (cancel) can act on them. Check production data before release. |
| Locale | Meets the T-058 follow-up for the intake form requests. Other form requests stay in English by design; T-078/T-080 and T-090 own the rest. Not a defect. |
| `ATTACHMENT_*` codes | Reasonable additions as `details[].issue` under `VALIDATION_FAILED`, asserted on responses. Doc gap only (F7). Product owner to confirm the names. |

## Open risks and follow-ups

- Merge F1 and F2 first (or record acceptance); F3 to F7 can be a follow-up task.
- Deployment: `upload_max_filesize`, `post_max_size` (at least 10 MB, plus overhead) and `memory_limit` must be set for the app server; today's defaults make the documented limits false.
- The frontend (T-078/T-080) must send `location_id`, read `error.code`, and echo `updatedAt` as `expected_updated_at`.
- The backlog row is **not** marked done: the verdict has open findings.
