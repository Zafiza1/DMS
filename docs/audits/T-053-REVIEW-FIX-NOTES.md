# T-053 review fix notes (builder)

Date: 2026-12-14. Branch `feat/T-053-role-admin`. Answers `T-053-QA-REVIEW.md` (QA-01 to QA-14) and the re-verification section of `T-053-SECURITY-REVIEW.md` (SEC-T053-13 to -16). The reviewers decide whether each finding is closed; this file only records what changed and the rulings taken while fixing. SEC-T053-15 is accepted as is (informational, a flagged user sees 403 versus 404 on bound routes; UUIDs are not guessable).

## Decisions taken while fixing

| Topic | Decision | Basis |
|---|---|---|
| QA-08: target notification | SECURITY-PLAN 4.5 wins. API-SPEC no longer says the target is notified; Manager and all Super Admins are notified, the target is not. No code change | SECURITY-PLAN is authoritative; adding a target notification was not trivial (the target may be inactive or the one being locked out) |
| QA-10: retired role codes | Not removable through the API, by design; documented in API-SPEC 5.9. Retired assignments go only through the role migration | Probably intended in the review; allowing it would let a request touch the CR-0001 mapping |
| QA-11: setup-mode close sign-offs | The two sign-offs must be two different people. A person who holds both `manager` and `super_admin` may sign one line only. Orchestrator decision, conservative default; the product owner may relax it later by removing one check in `CloseSetupMode` | SOD-08 is a two-person control |
| QA-12: reactivation of an ordinary user | Notifies the Manager and all Super Admins (`user.reactivated`), like deactivation | symmetry |
| SEC-T053-14 | Accepted residual plus detective control: a forced password change completed by a holder of `super_admin` or `manager` is audited with `forcedChange: true` and notified to oversight. Single-use reset link is recorded as a T-052 follow-up in the backlog | review proposal |
| Multi-step rollback of 023 to 026 | Runbook line in DATABASE-SCHEMA 13.4: the rollback may stop at 023 after 026, 025, 024 are already rolled back; this is expected | QA review, migration section |

## Per finding

| ID | Change |
|---|---|
| QA-01 | `tests/Feature/Admin/AdminListsTest.php` (list and detail content, `role`, `active`, `q` filters, `%`/`_` escaping, `limit` and cursor, `linkedCrewMemberId`, role-change `status` filter, `isExpired`, paging). API-SPEC 5.9 documents the filters and paging |
| QA-02 | `tests/Feature/Admin/ChangePasswordTest.php`: 12-character minimum, `different`, e-mail rule, wrong current password, inactive user, current token stays valid and other tokens (web and field) are revoked. `AuthController::changePassword` no longer reads `->id` of a transient token (a latent 500 found while writing the tests) |
| QA-03 | Same file: flagged user may log out, read `me` and change the password but gets 403 `PASSWORD_CHANGE_REQUIRED` on `/admin/*`; a router sweep asserts every `api/v1` route except login carries `EnforcePasswordChange`, and the three exemptions do not |
| QA-04 | API-SPEC 4a: `PASSWORD_CHANGE_REQUIRED` and the `VALIDATION_FAILED` issue codes added, the two stale 409 rows removed with a note; 5.9 reworded. `ConfirmRevalidationTest::test_role_validation_problems_carry_stable_issue_codes`, `Apr0012Test` and `test_several_sensitive_changes...` assert `error.details.0.issue` |
| QA-05 | `ConfirmRevalidationTest`: deactivation stale, reactivation stale, `LAST_PRIVILEGED_ROLE` at confirm for a deactivation and for a role removal, e-mail taken at confirm, `ONE_SENSITIVE_CHANGE` |
| QA-06 | `ConfirmRevalidationTest`: a new request after 25 h succeeds without the job (roles and credential routes), cancel of an expired change marks it expired and drops credentials, confirm of an expired change drops credentials |
| QA-07 | `ConfirmRevalidationTest::test_reject_and_cancel_notify_the_manager_and_all_super_admins` |
| QA-08 | API-SPEC only (see above) |
| QA-09 | `RoleAdminPgTest`: fixed 2.5 s sleeps replaced by `waitForBlocked()` polling `pg_locks`; new `test_a_cancel_cannot_slip_in_after_a_confirm_has_read_the_change` fails without `lockForUpdate` on the change row in `decide()`; new `test_confirm_and_cancel_racing_for_one_change_have_one_winner`; class docblock says what each test proves. `tests/Support/confirm_child.php` takes `confirm`, `reject` or `cancel` |
| QA-10 | API-SPEC 5.9 |
| QA-11 | `CloseSetupMode` refuses the same person on both lines; `SetupModeTest::test_one_person_holding_both_roles_cannot_sign_twice` |
| QA-12 | `UserAdminService::update` notifies on ordinary reactivation; `Apr0012Test::test_reactivating_an_ordinary_user_notifies_oversight` |
| QA-13 | Docblock moved from `clearCredentials()` to `newChange()`; API-SPEC has the `POST /auth/change-password` row and the filter and paging text |
| QA-14 | T-053 backlog row set to "built, review fixes applied, re-verification pending" (reviewers flip it to done); T-073 note that `EnforcePasswordChange` must cover `/field/*` |
| SEC-T053-13 | One rule class `App\Domain\Identity\Auth\PasswordNotContainingEmail` (full address always, local part only from 4 characters) used by admin create, admin update and `change-password`; tests in `ChangePasswordTest` |
| SEC-T053-14 | See decisions; `ChangePasswordTest` forced-privileged, voluntary-privileged and forced-ordinary cases |
| SEC-T053-16 | `SetupMode::readFlag()` lets a read error through; `dms:close-setup-mode` uses it and exits 1 with "migration 023" in the message; `SetupModeTest::test_close_fails_loudly_when_migration_023_is_not_applied` |

## Test runs (2026-12-14, final tree)
- `vendor/bin/pint --test` (whole backend): passed.
- `php -d memory_limit=2G vendor/bin/phpunit` (SQLite): 961 tests, 851 passed, 110 skipped (pgsql group), 2 incomplete, 0 failed, 8655 assertions.
- `PG_TEST_DATABASE=dms_t053_pgtest bash ci/pg.sh`: exit 0; negative control failed as required; pgsql group 110/110 (811 assertions); full suite on PostgreSQL 961 tests, 953 passed, 8 skipped, 2 incomplete, 0 failed, 9418 assertions.
- Mutants: the 29 survivors listed in the QA review plus PG mutant P2 (no `lockForUpdate` on the change row in `decide()`) are killed (table above).
