# T-053 QA review: role administration API

| | |
|---|---|
| Task | T-053 (API-SPEC 5.9), plus APR-0011 and APR-0012 |
| Branch | `feat/T-053-role-admin` at `7c68f09` (`git diff origin/main...HEAD`) |
| Reviewer | qa-engineer (independent; did not build it) |
| Date | 2026-12-14 |
| Scope | Acceptance criteria (SPRINT-BACKLOG-S3, T-053 row and trace notes), API-SPEC 5.9 versus behaviour, test quality (mutation), determinism of the PostgreSQL race tests, migrations 023 to 026 rollback, docs consistency, commits, line endings, Pint. Security work is not repeated (see `T-053-SECURITY-REVIEW.md`). |

## Verdict: APPROVE WITH CHANGES

Every acceptance criterion in the backlog trace notes is implemented and covered by a named, passing test, and every test the backlog names exists. All suites are green, twice on PostgreSQL. No blocking defect was found in the implementation.

The changes requested are test and documentation gaps. They matter because mutation testing found 19 behaviours that can be broken without any test failing, among them the `logout` exemption of `EnforcePasswordChange`, the list filters and the `change-password` rules. None needs production code to change. QA-01 to QA-05 should be closed before T-059 (the frontend) builds on this API; QA-06 to QA-13 can be follow-ups.

## Evidence

| Check | Result |
|---|---|
| `php -d memory_limit=2G vendor/bin/phpunit` (SQLite) | 928 tests: 820 passed, 108 skipped (PG-only), 2 incomplete (known T-049 placeholders), 0 failed; 8380 assertions; 115 s |
| `PG_TEST_DATABASE=dms_t053_pgtest bash ci/pg.sh`, run 1 | `pgsql` group 108/108 (796 assertions, 35.8 s); full suite on PG 928 tests, 920 passed, 8 skipped by design, 2 incomplete, 0 failed; negative control failed as required |
| `bash ci/pg.sh`, run 2 | Identical: `pgsql` 108/108 (33.6 s); full suite 920 passed, 0 failed. No flake in 2 of 2 runs |
| `vendor/bin/pint --test` (whole backend) | passed |
| LF endings | no CR in any non-graphify file changed by the branch |
| Commits (10 on top of `origin/main`) | all conventional (`feat`, `fix`, `docs`, `test`, `style`, `chore`, merge); all carry a `Co-Authored-By` trailer |
| Migrations 023 to 026 on PG 17 | see "Migration rollback" below; all pass |
| Mutation testing | 65 valid mutants (62 on SQLite, 3 more on PG): 42 killed, 19 survived (real gaps), 3 survived as equivalent, 1 survived on SQLite but is killed on PG (QA-05). One more SQLite mutant was a no-op and is not counted. Working tree verified clean after each run |

New-code test inventory (54 tests): `RoleAdminTest` 26, `Apr0012Test` 14, `RoleRemovedTokenTest` 3, `SetupModeTest` 6, `RoleAdminPgTest` 5 (concurrent confirm, concurrent removals, lock order, non-UUID params, search/filters on PG).

## Acceptance criteria versus tests

| Criterion (backlog T-053) | Verdict | Test |
|---|---|---|
| Own role, own password via admin, own active flag refused (`SOD_OWN_ROLE`); confirmer never the target | met | `test_own_role_refused`, `test_own_password_via_admin_refused`, `test_target_cannot_confirm`, `test_manager_cannot_confirm_own_change` |
| Privileged grant or removal returns 202 and applies only after a second person; `CONFIRMATION_SAME_USER`; stale and 24 h `ROLE_CHANGE_STALE`; concurrent confirm applies once (PG) | met | `test_privileged_grant_pending_until_second_confirms`, `test_same_user_cannot_confirm`, `test_stale_change_rejected`, `test_confirm_twice_applies_once`, PG `test_concurrent_confirm_applies_once` |
| Credential change or deactivation of a privileged target is pending | met | `test_credential_change_of_manager_needs_confirmation`, `test_deactivating_a_manager_is_pending_and_ordinary_user_is_immediate` |
| `LAST_PRIVILEGED_ROLE` warning before close and 409 after; close command refuses below two each, is audited, no API route reopens | met | `test_cannot_remove_second_to_last_manager`, `test_cannot_deactivate_second_to_last_super_admin`, `SetupModeTest` (6 tests), `test_deleting_audit_rows_cannot_reopen_setup_mode`, `test_unreadable_flag_fails_closed` |
| Confirm revokes tokens, audits, notifies Manager and all Super Admins | met for confirm and request; reject, cancel not asserted (QA-07) | `test_notifications_sent`, `test_audit_events_for_request_confirm_reject_cancel`, `RoleRemovedTokenTest` |
| `abilities:web` on every office route, `field` and `*` tokens get 403; route sweep | met | `RoleRemovedTokenTest::test_field_and_wildcard_tokens_get_403_on_office_routes`, `test_every_authenticated_office_route_carries_abilities_web` |
| `requires_confirmation` computed server-side; confirmer active; 24 h with row lock; expiry job; payload never holds secrets; pivot columns filled | met | `test_client_supplied_requires_confirmation_is_ignored`, `test_requester_who_lost_authority_makes_confirmation_stale`, `test_expiry_command_expires_old_pending_changes`, `test_credential_secrets_live_in_pending_credentials_and_payload_is_never_updated`, `test_non_privileged_change_applies_at_once_and_revokes_tokens` |
| APR-0011 Manager confirms and rejects, cannot request or create | met | `test_manager_can_confirm`, `test_manager_can_reject_and_cannot_request_or_create`, `test_other_roles_cannot_confirm_or_read` |
| APR-0012: scope, `pending_credentials` lifecycle, forced password change, privileged reactivation, case-insensitive e-mail, role availability | met, with the gaps listed as QA-02, QA-03, QA-06 | `Apr0012Test` |

## API-SPEC 5.9 versus behaviour

Verified against the code: route set and permissions; 200 for immediate role changes, 202 `{changeId, status: "pending_confirmation", expiresAt, change, warnings}` for pending; 403 `SOD_OWN_ROLE`, `CONFIRMATION_SAME_USER`; 409 `ROLE_CHANGE_STALE`, `LAST_PRIVILEGED_ROLE`, `CONFLICT` (one pending change per target); 422 `NOTE_REQUIRED`; non-UUID ids are 404; error envelope `{message, error{code, message, details}}` is the same as in the other admin problems; cursor pagination `{data, links, meta}` with `limit` 1..100 matches API-SPEC section 1; `GET /admin/roles` returns 13 roles with `retired` flags and permission codes. Deviations are in QA-04, QA-08, QA-09 and QA-12.

## Findings

| ID | Sev | File:line | Issue | Fix |
|---|---|---|---|---|
| QA-01 | Medium | `backend/tests/Feature/Admin/RoleAdminTest.php:354-355`, `backend/tests/Feature/Pg/RoleAdminPgTest.php:195-201` | List and detail endpoints have no assertion on content. Mutants that switch off the `active`, `role` and `q` filters (`UserAdminService.php:33-38`) and the `status` filter of `GET /admin/role-changes` (`RoleChangeController.php:33`) all survive; `linkedCrewMemberId`, `limit` and cursor paging and the `GET /admin/users/{id}` field names are never asserted. The PG test only asserts HTTP 200. | Add a list test: seed 3 users with different roles, active flags and names; assert the result set and order for each filter, `q` with `%` and `_` escaping, `limit=1` with `meta.next_cursor`, a linked crew member, and `GET /admin/role-changes?status=`. |
| QA-02 | Medium | `AuthController.php` `changePassword` (route `routes/api.php:27`), `backend/tests/Feature/Admin/Apr0012Test.php:173-175` | `POST /auth/change-password` is tested only for wrong-current (422) and success. Removing the `different:current_password` rule and removing the revoke-other-tokens line both survive. No test for the 12-character minimum, the e-mail-in-password rule, an inactive user, or that the current token stays valid. | Add tests for each rule and for token behaviour (other tokens deleted, current token still works). |
| QA-03 | Medium | `backend/routes/api.php:25-27`, `backend/tests/Feature/Admin/Apr0012Test.php:133-155` | `EnforcePasswordChange` exemptions are tested for `me` and `change-password` but not for `logout`: a mutant that removes the exemption (a flagged user could not log out) survives. Only `/requests` is shown to be blocked; a mutant that exempts `/admin/users` also survives. The abilities-web route sweep has no counterpart for this middleware. | Add a flagged-user test for `POST /auth/logout` (200) and a route sweep that asserts every authenticated route except the three carries the middleware (copy `test_every_authenticated_office_route_carries_abilities_web`). |
| QA-04 | Medium | `docs/api/API-SPEC.md:150-170` (catalogue 4a D), `:350`, `:352`; `backend/app/Domain/Identity/Admin/Exceptions/AdminProblem.php:69-72`, `RoleAdminController.php:61` | Error codes versus the catalogue (T-058 sense). (a) `PASSWORD_CHANGE_REQUIRED` is not in 4a. (b) 5.9 says "422 `ROLE_UNAVAILABLE`", but the wire code is `VALIDATION_FAILED` with `details[0].issue = ROLE_UNAVAILABLE`; the test asserts only status 422. The same applies to the undocumented `NO_CHANGE`, `ONE_SENSITIVE_CHANGE` and `ROLE_IN_ADD_AND_REMOVE`. (c) 4a still lists `CONFIRMATION_REQUIRED` and `ACCOUNT_CHANGE_CONFIRMATION_REQUIRED` as 409, while the API returns 202 `pending_confirmation`. | Add `PASSWORD_CHANGE_REQUIRED` to 4a; reword 5.9 to "422 `VALIDATION_FAILED`, issue `ROLE_UNAVAILABLE`" (or promote the code); document the three issue codes; mark the two 409 rows as superseded by 202. Assert `error.details.0.issue` in the 422 test. |
| QA-05 | Medium | `RoleChangeService.php:281-305` (`revalidate`) | The re-validation of a stored change at confirm time is unproven for four of its branches on SQLite: deactivation stale, reactivation stale, `LAST_PRIVILEGED_ROLE` for a deactivation at confirm, and e-mail taken by another user at confirm. All four mutants survive. Backlog and API-SPEC say the guard is "checked on request and again on confirmation". The PG race test kills only the role-removal variant (mutant Q1 below), and does not touch deactivation. | One test per branch: request, move the state (deactivate or reactivate the target, create a user with the pending e-mail, drop a second Manager), then confirm and assert 409 and unchanged state. |
| QA-06 | Low | `RoleChangeService.php:57` and `:166-170` | On-demand expiry is unproven. Removing `expireDue()` from `requestRoles` (a request after expiry would then be blocked by `CONFLICT` until the hourly job) survives; so does skipping `markExpired` in `cancel()` for an expired change. Related: `pending_credentials` deletion is proven for confirm, reject, cancel and the expiry job, but not for the confirm-after-expiry and cancel-after-expiry paths (they share `markExpired`, which is covered through the job). | Test: after `travel(25)->hours()`, a new request for the same target succeeds; cancel by the requester returns 409 and the row is `expired` with its credentials gone. |
| QA-07 | Low | `RoleChangeService.php:175, 237` | Notifications on reject and cancel are untested (both mutants survive). `test_notifications_sent` covers request, confirm and user creation only. | Assert the notification events after reject and cancel. |
| QA-08 | Low | `docs/api/API-SPEC.md:350` versus `AdminNotifier.php:16-20` | API-SPEC says "on confirmation the target is notified". The code notifies only active Super Admins and Managers (as SECURITY-PLAN 4.5 and the backlog say); the target gets nothing. | Decide: delete "the target is notified" from API-SPEC (SECURITY-PLAN is authoritative), or add a target notification and a test. |
| QA-09 | Low | `backend/tests/Feature/Pg/RoleAdminPgTest.php:82-181` | Race tests. Outcomes were deterministic in 2 of 2 runs (and the sort of the outputs removes ordering noise), but: (a) removing `lockForUpdate` on the change row in `decide()` survives (P2): the concurrent-confirm test passes because the role-row lock already serialises, so it proves the role lock, not the row lock its docblock claims; (b) there is no cancel-versus-confirm or reject-versus-confirm race, and `cancel()` does not take the role lock; (c) the child boot wait is a fixed `usleep(2_500_000)`; on a slower host the lock-order test (`:160-181`) can pass vacuously because the `NOWAIT` probe succeeds before the child has taken any lock. | Poll `pg_stat_activity` / `pg_locks` for the waiting children instead of a fixed sleep; add a cancel-versus-confirm race; fix the docblock. |
| QA-10 | Low | `UserAdminController.php:50`, `RoleAdminController.php:47-49`, `RoleChangeService.php:396-403` | A user who holds a retired role cannot have it removed through the API (`remove.*` must be an active code, `heldCodes` ignores retired roles). Probably intended; not documented. | State in API-SPEC 5.9 that retired roles are removed only by migration, or allow removal of retired codes. |
| QA-11 | Low | `backend/app/Domain/Identity/Admin/Console/CloseSetupMode.php:32-33` | The two sign-offs may be the same person if that user holds both `manager` and `super_admin`; no test. The command's purpose is two-person sign-off. | Require `manager.id != superAdmin.id` (and test it), or record the owner decision that one dual-role person may sign both. |
| QA-12 | Low | `UserAdminService.php:144-149` | Reactivating an ordinary user is audited but does not notify Manager and Super Admins, while deactivation and credential changes do. SECURITY-PLAN T-63 asks for notification on user creation and role grants only, so this is a gap in symmetry, not a defect. | Notify, or state in 5.9 that reactivation is audit-only. |
| QA-13 | Low | `RoleChangeService.php:380-384`; `docs/api/API-SPEC.md` | (a) The docblock above `clearCredentials()` carries `@param` lines for `$add`, `$remove` and `$payload` that do not belong to it (left over from `newChange`). (b) `POST /auth/change-password` (body `{current_password, password}`, 422 on wrong current password, rate limit 10/min, `abilities:web`, revokes other tokens) is described only inside the 5.9 `PATCH /admin/users` row; there is no endpoint row. `GET /admin/role-changes` filters `status`, `limit`, `cursor` and `GET /admin/users` `limit`, `cursor`, comma-list `role` are not documented. | Move the docblock; add an auth row and the filter documentation. |
| QA-14 | Info | `docs/plans/SPRINT-BACKLOG-S3.md:68`; `backend/routes/api.php` | The T-053 row is still `todo` and there is no change-log entry (expected at merge). Follow-up for T-073: field routes do not exist yet, so `EnforcePasswordChange` and the `field-login` response for a user with `must_change_password` set are untested; T-073 must carry the middleware to `/field/*`. The branch also carries a 12-file graphify refresh (`267f296`, about 5 000 changed lines), unrelated to review. | Record both in the T-053 done entry and the T-073 notes. |

## Mutation testing

Method: one source change at a time, `phpunit tests/Feature/Admin --stop-on-failure` (SQLite) for the application mutants, `PG_FULL_SUITE=0 bash ci/pg.sh` for the lock mutants; the file was restored after each run and `git status` was clean afterwards. "Killed" means at least one test failed.

### Killed (42): the key guards are properly tested

| Mutant | Result |
|---|---|
| Self-confirm allowed (`CONFIRMATION_SAME_USER` guard removed) | killed |
| Target may confirm (`SOD_OWN_ROLE` guard in `decide`) | killed |
| Requester may be the target of own role request (`assertNotSelf`) | killed |
| `LAST_PRIVILEGED_ROLE` never a hard 409 after close | killed |
| `LAST_PRIVILEGED_ROLE` shortfall off by one (`< 2` to `< 1`) | killed |
| `setup_mode_closures` read error fails open | killed |
| Close command: sign-offs unchecked; below-two-each check removed | killed, killed |
| `EnforcePasswordChange` disabled; `me` not exempt; `change-password` not exempt | killed, killed, killed |
| `pending_credentials` deletion: all four paths (no-op, reject, cancel, expiry, apply) | killed (5 of 5) |
| Four-eyes scope narrowed to "add only" and to "not held" (APR-0012) | killed, killed |
| Tokens not revoked on apply; deactivation without revoke | killed, killed |
| Expiry check in `decide` removed; expired confirm not marked | killed, killed |
| Requester re-check at confirm removed; stale roles check removed | killed, killed |
| Privileged reactivation applied at once | killed |
| `must_change_password`: not set on create, on confirmed credential change, on admin password change of an ordinary user; not cleared by `change-password` | killed (4 of 4) |
| One pending change per target removed | killed |
| Reason (`NOTE_REQUIRED`) check removed; retired-role check removed | killed, killed |
| Audit rows skipped: `role.confirmed`, `role.rejected`, `role.expired`, `role.setup_warning`; `granted_by` not filled | killed (5 of 5) |
| Notification skipped on confirm; recipients include inactive users; recipients exclude Managers | killed, killed, killed |
| PG: `lockPrivilegedRoles()` made a no-op | killed by `test_concurrent_removals_cannot_breach_last_privileged_role` |
| PG: `lock order` in `UserAdminService::update` reversed (target before roles) | killed by `test_update_locks_privileged_roles_before_the_target` |
| PG: `revalidate` last-privileged check for role removal removed (Q1) | killed by the same race test (and only by it) |

### Survived (19): gaps, mapped to findings

| Mutant | Finding |
|---|---|
| `logout` loses its `EnforcePasswordChange` exemption | QA-03 |
| `/admin/users` exempted from `EnforcePasswordChange` | QA-03 |
| `different:current_password` rule removed | QA-02 |
| `change-password` keeps other tokens | QA-02 |
| Active, role and `q` filters of `GET /admin/users` switched off (3 mutants) | QA-01 |
| `status` filter of `GET /admin/role-changes` switched off | QA-01 |
| Confirm-time re-validation: deactivation stale, reactivation stale, e-mail taken, last-privileged on deactivation (4 mutants). The role-removal variant also survives on SQLite and is killed only on PG | QA-05 |
| `expireDue()` not called on a new request | QA-06 |
| `cancel()` of an expired change does not mark it expired | QA-06 |
| Cancel and reject notifications skipped (2 mutants) | QA-07 |
| `ONE_SENSITIVE_CHANGE` rule (several sensitive changes to a privileged target in one PATCH) removed | QA-04 (undocumented) and QA-05 (add one test) |
| `isExpired` always false in the resource | QA-01 |
| PG: `lockForUpdate` on the change row in `decide()` removed (P2) | QA-09 |

The table groups mutants by finding. Count: logout, admin exemption, `different`, tokens (4), filters (4), isExpired (1), re-validation (4), expireDue and cancel (2), notifications (2), `ONE_SENSITIVE_CHANGE` (1), P2 (1) = 19.

### Equivalent (3): redundant guards, no test needed

Removing the service-level requester check in `cancel()`, the inactive-confirmer check in `decide()`, or the own-user check in `UserAdminService::update()` changes nothing observable, because `RoleChangePolicy` and `UserAdminPolicy` or the second `assertNotSelf` already refuse the same requests. They are defence in depth. Note: every actor in the tests is a Super Admin or Manager; if `admin:users` were ever granted to a non-privileged role, the own-user check in the service would be the only guard and has no test of its own.

## Migration rollback (PG 17, `dms_t053_pgtest`)

| Step | Result |
|---|---|
| `migrate:rollback --step=4` on empty tables (026, 025, 024, 023), then `migrate` | exit 0 both ways; all four re-apply |
| 023 down with a row in `setup_mode_closures` | refused: "Migration 023 down refused: setup mode is closed..."; exit 1; the row is still there |
| 026 down with a row in `pending_credentials` | refused: "Migration 026 down refused: undecided credential changes exist..."; exit 1; the row is still there |
| After clearing the data: rollback and re-apply | exit 0 |

Note for operators: because Laravel does not wrap a rollback batch in one transaction, `rollback --step=3` that reaches a refusing 023 leaves the later migrations (025, 024) already rolled back. This is acceptable (each is independent) but belongs in the runbook. Migration 024 down (`DROP INDEX IF EXISTS`) and 025 down were not run against data other than the empty case.

## Determinism and flakiness

- The two PG runs were identical in counts and both green; the `pgsql` group takes about 34 to 37 s.
- Race outcomes cannot flip: the assertions compare sorted outputs and either serial order yields the same pair of results. The only fragile spot is the fixed 2.5 s boot wait (QA-09 (c)): a slow machine weakens what the lock-order test proves, but cannot make it fail.
- Tests that call `travel()` and `dms:expire-role-changes` are time-independent (they move the clock forward by 25 h and update `expires_at`).
- `RoleAdminPgTest` commits data and cleans it in `tearDown`; no leftover rows were seen between run 1 and run 2.

## Out of scope and not tested

Throttling of the admin write routes (30 per minute) is not asserted; the hardening bundle T-086 owns it. dms_app grants for `setup_mode_closures` and `pending_credentials` belong to T-046 (recorded in APR-0012).

## Re-verification 2026-12-14

Scope: builder fixes in `7fbbed3` (code and tests), `7c2ed43` (docs, `T-053-REVIEW-FIX-NOTES.md`), `648b017` (graphify). Owner decisions applied: QA-11 distinct sign-offs, QA-08 API-SPEC follows SECURITY-PLAN, QA-10 documented as intended, QA-12 notify on ordinary reactivation.

### Verdict: APPROVE (all findings closed, no new findings)

### Evidence

| Check | Result |
|---|---|
| `vendor/bin/pint --test` (whole backend) | passed |
| SQLite phpunit | 961 tests: 851 passed, 110 skipped (PG-only), 2 incomplete (T-049 placeholders), 0 failed; 8655 assertions |
| `PG_TEST_DATABASE=dms_t053_pgtest bash ci/pg.sh`, run 1 | `pgsql` group 110/110 (811 assertions, 30 s); full suite 953 passed, 8 skipped, 2 incomplete, 0 failed |
| `bash ci/pg.sh`, run 2 | `pgsql` 110/110 (34 s); full suite 953 passed, 0 failed. Deterministic in 2 of 2 runs (the race tests now poll `pg_locks` instead of a fixed sleep) |
| Working tree after mutation runs | clean |

### Mutants re-run

All 19 survivors and P2 are now killed, each by running the Admin suite (or the PG group for P2) with the mutation applied: logout and `/admin/users` exemptions, `different` rule, other-token revoke, the four list filters, `isExpired`, the four confirm-time re-validation branches (including role removal), `expireDue` on request, cancel of an expired change, reject and cancel notifications, `ONE_SENSITIVE_CHANGE`, and P2 (change-row `lockForUpdate` in `decide()`, killed by the new `test_a_cancel_cannot_slip_in_after_a_confirm_has_read_the_change` and the confirm/cancel race). The three equivalent mutants were not re-run.

### Per finding

| ID | Status | Evidence |
|---|---|---|
| QA-01 | closed | `AdminListsTest`; filter, `isExpired` mutants killed |
| QA-02 | closed | `ChangePasswordTest`; `different` and token-revoke mutants killed |
| QA-03 | closed | `ChangePasswordTest` route sweep and logout test; N01, N04 killed |
| QA-04 | closed | API-SPEC 4a has `PASSWORD_CHANGE_REQUIRED`, the VALIDATION_FAILED issue codes (`ROLE_UNAVAILABLE`, `ONE_SENSITIVE_CHANGE`, `ROLE_IN_ADD_AND_REMOVE`), and the superseded 409 rows are explained |
| QA-05 | closed | `ConfirmRevalidationTest`; four branches killed |
| QA-06 | closed | `expireDue` and expired-cancel mutants killed |
| QA-07 | closed | reject and cancel notification mutants killed |
| QA-08 | closed | no "target is notified" text remains in API-SPEC |
| QA-09 | closed | `pg_locks` polling, two new races (cancel after confirm read; confirm and cancel one winner); P2 killed; two green runs |
| QA-10 | closed | documented as intended in API-SPEC 5.9 |
| QA-11 | closed | distinct sign-offs required; `SetupModeTest` covers the dual-role person |
| QA-12 | closed | ordinary reactivation notifies (`user.reactivated`, Apr0012Test:222) |
| QA-13 | closed | endpoint row for `POST /auth/change-password` and filter docs present in API-SPEC |
| QA-14 | closed | backlog note added (T-073 must carry `EnforcePasswordChange` to `/field/*`, sweep test named) |

New findings: none.

## Integration check (T-058 merge) 2026-12-14

Scope: `095bb6e..HEAD` (faffc63) minus what came from origin/main; independent re-check of merge e3b7cd9 and 854cca3 / bcadd68 / faffc63. QA did not build the integration. Review only, no source changed.

**Verdict: APPROVE.** No Critical/High/Medium findings. Two Low and two Info notes, all recorded behaviour differences or wording, none blocking.

### Evidence

| Check | Result |
|---|---|
| `vendor/bin/pint --test` (whole backend) | passed |
| `php -d memory_limit=2G vendor/bin/phpunit` (SQLite) | 995 tests, 885 passed, 110 skipped (PG group), 2 incomplete (pre-existing), 0 failed, 10057 assertions |
| `PG_TEST_DATABASE=dms_t053_pgtest bash ci/pg.sh` | exit 0; pgsql group 110 run / 0 failed / 0 skipped; full suite on PG 985 run / 0 failed / 10 skipped by design |
| frontend `npm test` | 1 file, 5 tests passed |

Suites were run one at a time, never together.

### Merge of `bootstrap/app.php`
Both sides kept: aliases `abilities` (RequireTokenAbility) and `password.changed` (EnforcePasswordChange); `append(CorrelationId)` global; `api(append: RejectMalformedJson)`; `shouldRenderJsonWhen` plus the single `ErrorRenderer::render`. No leftover T-053 per-class `render()`. `routes/api.php` is unchanged: `EnforcePasswordChange` on the whole `auth:sanctum` group with `withoutMiddleware` only on logout, me, change-password; `ChangePasswordTest::test_every_authenticated_route_carries_enforce_password_change_except_the_three_exemptions` is green.

### Envelope, status and code per registered T-053 code
All thrown through `ApiProblem::of` / `AdminProblem` (status from the catalogue, unknown code fails where thrown), rendered by the shared renderer as `{error:{code,message,details,correlationId}}` plus `X-Correlation-Id`. Asserted on responses (not fixtures) in: SOD_OWN_ROLE 403 and CONFIRMATION_SAME_USER 403 (RoleAdminTest), ROLE_CHANGE_STALE 409 (RoleAdminTest, ConfirmRevalidationTest, RoleAdminPgTest), LAST_PRIVILEGED_ROLE 409 (Apr0012Test, ConfirmRevalidationTest, RoleAdminTest, SetupModeTest, RoleAdminPgTest), CONFLICT with `details[0].issue = ROLE_CHANGE_PENDING` 409, NOTE_REQUIRED 422 (RoleAdminTest), VALIDATION_FAILED 422 with issues NO_CHANGE, ROLE_IN_ADD_AND_REMOVE, ROLE_UNAVAILABLE, ONE_SENSITIVE_CHANGE (ConfirmRevalidationTest, Apr0012Test), PASSWORD_CHANGE_REQUIRED 403 (ChangePasswordTest, Apr0012Test), wrong-token FORBIDDEN 403 (RoleRemovedTokenTest:39). `ErrorCatalogueTest` (scanner counts only response assertions, one string literal per code, retired codes CONFIRMATION_REQUIRED / ACCOUNT_CHANGE_CONFIRMATION_REQUIRED not emitted, T-053 owners cleared) passes genuinely.

### Authorisation unchanged: mutants (all reverted, `git status` clean)
| Mutant | Result |
|---|---|
| M1 self-confirm guard `requested_by` check disabled | killed (RoleAdminTest:95, 202/403 mismatch) |
| M2 last-privileged guard after setup mode closed disabled | killed (SetupModeTest:77, expected 409 got 202) |
| M3 EnforcePasswordChange exemption dropped on logout and me | killed (sweep test: "the three exemptions must not carry it") |
| M4 `EnforcePasswordChange` gate disabled | killed (ChangePasswordTest:167, expected 403 got 200) |

The self-target check (`ownRole`) and the requested-by check are untouched by the diff; only the exception constructors changed.

### Frontend dependence on the listed behaviour differences
`grep frontend/src` for ROLE_CHANGE_STALE, PASSWORD_CHANGE_REQUIRED, LAST_PRIVILEGED, mode penyiapan, Token ini tidak, CONFIRMATION_REQUIRED, NO_CHANGE: no hit. There is no role-admin UI yet. `api/client.js:47` reads `data?.error?.message || data?.message`, so loss of top-level `message` on non-422 bodies is harmless; the one other consumer (`PlanChangeForm.jsx:188`) uses `err.message`. No frontend code relies on the five wordings, the wrong-token text or the setup-mode suffix.

### Findings
| ID | Sev | Where | Finding | Fix |
|---|---|---|---|---|
| INT-01 | Low | `backend/lang/id/errors.php:125`, used at `RoleChangeService.php` (revalidate/applyChange, `AdminProblem::stale()`) | The single ROLE_CHANGE_STALE text ("kedaluwarsa atau diubah orang lain") is imprecise for the cases that used to have their own wording: requester lost `admin:roles`, pending credentials gone, e-mail now taken, role retired. Status and code are right; the user is told "expired or changed by someone else" when e.g. the requester was deactivated. | Accepted as recorded for product confirmation; optionally add a `details[0].issue` per cause (cheap, no catalogue change) when the UI is built. |
| INT-02 | Low | `RoleChangeService.php:516` (`guardLastPrivileged` warning) + `errors.php:124` | The setup-mode warning now reuses the refusal text ("... harus tersisa (peran: x)") with raw role codes, and no longer says it is only a warning. `severity: warning` and HTTP 202 still carry that meaning; a UI that shows only `message` could read it as a block. Several short roles are joined by comma as raw codes. | Accepted as recorded; when the role-admin UI lands, render by `severity` and map role codes to labels (T-073/T-074 UI). |
| INT-03 | Info | `RequireTokenAbility.php:28`, `errors.php:15` | Wrong-token 403 now says "Anda tidak punya akses" (generic FORBIDDEN) instead of the token hint. Code and status unchanged (RoleRemovedTokenTest). | None. |
| INT-04 | Info | `AdminProblem::pendingExists` | Still `new self(409, 'CONFLICT', ...)` with the real issue in `details[0].issue = ROLE_CHANGE_PENDING`; consistent with the 409 CONFLICT envelope and test-asserted. | None. |

Counts: Critical 0, High 0, Medium 0, Low 2, Info 2. Indonesian texts checked against each situation: accurate except the two wording losses above.

## Integration review after T-046 merge (migration 027)

Reviewer: qa-engineer (independent; did not build the integration). Scope: merge commit 71f2e23 (origin/main b0e0e1c incl. T-046) and 1cf3e6b (migration 027). Pre-merge T-053 code is not re-reviewed. 527539f (graphify) ignored.

**Verdict: APPROVE WITH CHANGES.** The integration is correct and every item of the "Merge checklist for T-053" in `deploy/db/README.md` is done. One change is required before merge: the CI timeout of the `backend-pgsql` job (F1). The rest are Low/Info.

### Evidence

| Check | Command | Result |
|---|---|---|
| Style | `cd backend && vendor/bin/pint --test` | passed |
| SQLite suite | `php -d memory_limit=2G vendor/bin/phpunit` | 1135 tests, 930 passed, 205 skipped (PG-only), 2 incomplete, 10228 assertions, 3m00s |
| PostgreSQL | `PG_TEST_DATABASE=dms_t053_pgtest bash ci/pg.sh` | rc 0, **611 s (10m11s) in all**. migrate:fresh + grants.sql ok, negative control ok. `pgsql` group 205/205 (1995 assertions, 59 s). Full suite on PG 1135 tests, 1127 passed, 8 skipped, 2 incomplete, 0 failed (12175 assertions, 527 s). PG-only report: 205 run, 0 failed, 0 skipped. |
| Migration order, SQLite | `migrate:fresh`, `migrate:rollback --step=1`, `migrate`, then `migrate:reset` + `migrate` | rollback drops only 027 (46 -> 43 `dms_%` triggers), re-migrate gives 46; full reset and re-migrate clean |
| Migration order, PG (dms_t053_pgtest) | same | 68 -> 64 after rollback of 027, 68 after re-migrate, `migrate:reset` + `migrate` clean, 68 |
| Mutants (all reverted with `git checkout`, tree clean) | see below | 5/5 killed |

Mutants:

| Mutant | Killed by |
|---|---|
| 027: `NO_UPDATE = []` (no pending_credentials UPDATE trigger) | `AppendOnlyTriggerTest::test_no_update_table_refuses_update...` ("the statement succeeded") and `AttributionFkTest` (count and list) |
| 027: SQLite `setup_mode_closures` DELETE trigger removed | `AppendOnlyTriggerTest::test_delete_denied[setup_mode_closures]` |
| `grants.sql` `pending_credentials=SID` -> `SIU` | `Pg\DbGrantsTest::test_least_privilege_decisions` ("consumed by DELETE") |
| `grants.sql` `setup_mode_closures=SI` -> `SID` | `Pg\DbGrantsTest` ("matrix applied" and "insert-only") |
| `RoleChangeService::clearCredentials` delete removed | `Apr0012Test` (credentials not deleted on apply, reject, cancel, expire) |

Not mutated: the PostgreSQL TRUNCATE trigger of `setup_mode_closures` and the PG `dms_pending_credentials_update`. They are covered by `Pg\AppendOnlyTriggerPgTest` (provider plus exact TRUNCATE count 22) and `Pg\PendingCredentialsPgTest` (exact trigger names), which passed; I did not prove them with a PG mutant.

### Checklist walk-through

1. `grants.sql`: `pending_credentials=SID`, `setup_mode_closures=SI` present, only `S?I?U?D?` letters; `DbGrantsTest` asserts the privileges, no UPDATE on pending_credentials, insert-only on closures, and that `dms_readonly` has no SELECT on either (12/12 pass). `dms_readonly` is column-allowlist based, so it stays closed. OK.
2. Triggers: 027 reuses `dms_deny_update`, `dms_deny_truncate`, `dms_guard_delete('!')` on PG and carries its own SQLite triggers. `users` has no 021 trigger and 024/025 are index/ADD COLUMN only. No 023-026 migration rebuilds a protected table. OK.
3. Counts and lists: 46 SQLite / 68 PG, 22 TRUNCATE tables, `ProtectedRows`, `RetentionPathPgTest::RULES` (`'!'`), provider and `AttributionFkTest` updated; a new `noUpdateTables()` list keeps `pending_credentials` out of the append-only provider. OK.
4. FK order: `clearCredentials` runs inside the deciding transaction (apply, reject, cancel, expire all call it after the status write). `PendingCredentialsPgTest` proves UPDATE refused, consumption DELETE works as `dms_app`, and a retention delete of the request fails with 23503 while the credential exists. OK.

### Judgement: pending_credentials has no DELETE and no TRUNCATE trigger

Acceptable, and "SID" is satisfied.
- DELETE: `dms_guard_delete` is owner-only past a retention horizon. Attaching it would stop `dms_app` from consuming the row, which is the only legitimate delete, so the grant is the right control. Residual risk is a compromised app role deleting pending credentials (a denial of service for in-flight credential changes; the request then fails as stale). It can already INSERT arbitrary credentials, so DELETE adds no new capability.
- TRUNCATE: `dms_app` has no TRUNCATE privilege (`DbGrantsTest`: only `dms_owner` has it). Only the owner or a superuser can truncate, and either can `DISABLE TRIGGER`, so a guard would not stop them. Truncating this table destroys secrets rather than history, which is the safe direction, and the table is transient (at most 24 h). The "no trigger, the grant is the control" rule is the same one 021 applied to `user_role` and `trips` (DATABASE-SCHEMA 18.1a). Not a finding; a one-line "TRUNCATE not granted" note is already in the schema doc.

### Production code vs the 021/027 triggers (PG runtime)

Grepped `app/` for UPDATE, `->save()`, `forceFill`, `delete`, `truncate` on guarded or append-only tables. No write would be refused:
- `role_change_requests` (guard: `decided_by`/`decided_at` once, `status` only from `pending`, `updated_at` free): all updates are `pending` -> applied/rejected/cancelled/expired with `decided_by`/`decided_at` set from NULL (`markExpired` writes status only). `expires_at` is written only on INSERT (`newChange`); the payload is never updated.
- `setup_mode_closures`: only `CloseSetupMode` INSERT (with the audit row); `SetupMode` only reads.
- `pending_credentials`: `forceCreate` and `delete` only, no update.
- `audit_logs`, `roles`: no UPDATE or DELETE anywhere in `app/` (AuditLogger, CrewPii and the rollback commands only insert). `RoleChangeService` reads `roles`; `retired_at` is only filtered on.
- `users` updates are not guarded by 021.

So `travel()`, `suspendHardening()` and the owner teardown hide no product defect; they simulate things the application never does (a retention purge of audit rows, a deleted role row, an overdue request).

### Test changes to T-053 tests

- `AdminListsTest` and `Apr0012Test` (expiry): `travel(-(TTL_HOURS + 1))->hours()` creates the request in the past and `travelBack()` follows, replacing an UPDATE of the now-immutable `expires_at`. Still tests the same thing (an overdue pending request is listed as expired and `dms:expire-role-changes` expires it), and is closer to production (expiry by time). Narrow. In `Apr0012Test` the credential is created while travelling, so `created_at` is also in the past; irrelevant to the assertion.
- `Apr0012Test` `test_deleting_audit_rows_cannot_reopen_setup_mode` and `test_missing_or_retired_role_row_is_422_not_500` call `suspendHardening()`: justified (they simulate a purge or a missing row, which 021 forbids by design) and the assertions are unchanged. See F3 for the width of the suspension.
- `RoleAdminPgTest::tearDown`: runs as owner in one transaction. It disables only `dms_setup_mode_closures_delete` and `dms_roles_delete` (the two rules with retention `!`), re-enables them in the same transaction, and sets the retention horizon to the transaction start for the other tables. Deletes credentials before their requests (FK). On SQLite it only calls `parent::tearDown()`. Narrow, and it passed 205/205 plus full-suite on PG. It is cleanup only; no product path depends on it.

### `down()` of 027

Drops only its own triggers with `DROP TRIGGER IF EXISTS` (PG: `ON table`, which skips quietly if 023/026 are already gone), changes no rows. Verified on both engines: rollback of 027 leaves exactly the 021 set (43 / 64), re-migrate restores 46 / 68, `migrate:reset` works. `AttributionFkTest::test_down_restores` also covers it. Rolling back 027 is the documented way to reopen setup mode (then delete the row as owner); `down()` of 023 still refuses while the row exists.

### Docs

`deploy/db/README.md` resolution and `DATABASE-SCHEMA.md` (migration table row 027, protection matrix rows, "13 append-only", "22 tables carry a TRUNCATE trigger", grants paragraph) are accurate against the code and counts above. No stale 12 / 21 left in `docs/` or `deploy/`. Two cosmetic leftovers: F4.

### Findings

| ID | Sev | Where | Finding / failure scenario | Fix |
|---|---|---|---|---|
| F1 | **Medium (required)** | `.github/workflows/ci.yml` job `backend-pgsql`, `timeout-minutes: 15` | The job is checkout, setup-php, `composer install`, `migrate`/`migrate:reset`/`migrate`/`db:seed`, then `ci/pg.sh`. `pg.sh` alone took 611 s here (builder: 12m05) on a fast local PC with a local PG. On a 2-vCPU GitHub runner, PG as a service container, plus about 2 min of setup, 15 min is exceeded or nearly so. A timeout cancels the job, so the PG gate (CI_REQUIRE_PG) would report red or worse be misread as a flake. Each new protected table adds PG tests (this branch: 205 group tests, 1135 full). | See CI recommendation. |
| F2 | Info | `deploy/db/README.md` | Judged: `pending_credentials` without DELETE/TRUNCATE trigger is acceptable (see above). | None. |
| F3 | Low | `Apr0012Test` (two tests), `SuspendsHardening` | `suspendHardening()` runs 021 `down()`: all 021 triggers are off for the rest of the test, not just the one being simulated. The requests made afterwards (a role-change POST that INSERTs, a 422 path) run unhardened, so a trigger-incompatible write in that tail would not be seen. Today none exists (grep above) and the same endpoints run hardened in other tests. | Optional: drop only `dms_audit_logs_delete` / `dms_roles_delete` in these two tests, or call `suspendHardening()` last. |
| F4 | Info | `026_create_pending_credentials.php` and `023_create_setup_mode_closures.php` header comments ("T-046 must add ...", "immutable after insert under T-046's trigger"); `deploy/db/README.md` line 33 still quotes 43/64 | Stale wording; the README line is the original checklist text and the resolution below it has the new counts. 027 is the implementation. | Optional comment touch-up pointing at 027; do not edit applied migrations in a release branch if checksums matter, so a doc-only note is enough. |
| F5 | Info | `RoleAdminPgTest::tearDown` | If a run is killed hard, committed rows (users, closures, roles) stay, and the next run's owner cleanup only deletes this run's ids. Pre-existing property of the class; `ci/pg.sh` uses a throwaway DB. | None. |

No Critical or High findings. No finding in the security properties: no path lets `dms_app` update a credential hash, reopen setup mode, or delete append-only history, and the retention rule `'!'` means not even the owner path can delete a closure row.

### CI timing recommendation

Measured: group 59 s, full suite 527 s, whole `pg.sh` 611 s locally (builder 725 s). Observations:
1. `pg.sh` runs the 205 `pgsql` tests twice (group, then again inside the full suite) -> about 60 s wasted.
2. The workflow also does an extra `migrate`/`reset`/`migrate`/`seed` (small) and `composer install`.
3. The SQLite `backend` job takes about 3 min and is not affected.

Concrete fix (do both, in this order):
- **Now (required for this branch):** set `timeout-minutes: 30` on `backend-pgsql`. This removes the red-by-timeout risk and costs nothing when the job is fast.
- **Follow-up:** split the job so the long part runs in parallel, e.g. matrix `suite: [group, full]` with `PG_FULL_SUITE=0` for the group job (about 3 min) and, for the full job, `--exclude-group pgsql` on the full run in `ci/pg.sh` (the group result is already in `pg.xml`; `pg-report.php` can add the two counts), or run PHPUnit through ParaTest with one scratch DB per worker. Target: under 8 min.
