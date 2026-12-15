# T-059 QA review: users and roles screen, four-eyes confirmation, feedback components

Reviewer: qa-engineer (independent, did not build). Branch `feat/T-059-admin-ui`, task commit 4290d8c, merge 851eed2.
Spec: SPRINT-BACKLOG-S3 T-059; API-SPEC 5.9; APR-0011/0012; T-058 error catalogue.

## Verdict: CONDITIONAL PASS (fix F-1 before merge; the rest can follow)

The UI matches the merged T-053 contract (role-change fields `changeType`, `addRoles`, `removeRoles`, `fields`, `requestedBy`, `targetUserId`, `isExpired`, `expiresAt`, `meta.next_cursor`; PATCH body `name/email/phone/is_active/reason`; `current_password` + `password`). One functional bug (F-1) and coverage gaps remain.

## Commands run (frontend/)
| Command | Result |
|---|---|
| `npm test` (vitest run) | 4 files, 37 tests passed |
| typecheck | not applicable: JS project, no tsconfig and no typecheck script (vue-tsc is not used either) |
| `npm run lint` (oxlint) | 0 errors; 2 warnings, both in pre-existing `auth/AuthContext.jsx` (lines 14, 48) |
| `npm run build` | success (1.81 s); chunk-size warning 518 kB, pre-existing |

## Checklist
| Area | Result |
|---|---|
| Contract and field names | Pass (checked against `RoleChangeResource.php`, `UserAdminController.php`) |
| Four-eyes in UI | Pass. `changeActions` (AdminModel.js:76-92) disables confirm/reject for requester and target and shows the reason via `aria-describedby`; cancel only for requester. Server 403 `CONFIRMATION_SAME_USER`/`SOD_OWN_ROLE` still surface through `ApiError`. `ROLE_CHANGE_STALE` refreshes the list (AdminRoleRequests.jsx:104) |
| Permission visibility | Pass. Routes wrapped in `AdminOnly` (App.jsx:32-36, 57-59); nav items for `super_admin`/`manager` only (Layout.jsx:62-63); write controls (add user, role save, profile, deactivate) only for `super_admin`; self-edit locked |
| One-time credential not persisted | Pass. The UI never displays a generated credential; the initial password is typed by the Super Admin and lives only in component state. The only `localStorage` use is the pre-existing auth token (client.js:4-9). Note: no admin password-reset action exists in the UI (see F-6) |
| Accessibility | Mostly pass: labels via `Field`, `aria-invalid`/`aria-describedby`, `sr-only` table caption and legends, Dialog traps Tab and handles Escape and restores focus, errors focus the `ApiError` banner. Gaps F-4, F-5 |
| Loading/error/empty | Pass (`QueryState`, retry button, empty views on all three screens) |
| Tests | Weak: see F-3 |

## Findings

| ID | Severity | Location | Finding | Fix |
|---|---|---|---|---|
| F-1 | Medium | `frontend/src/pages/AdminUsers.jsx:123` and `:100-102` | `createUser` returns the Laravel resource `{data: {...}}` (201, no `withoutWrapping` in backend). `onCreated(u)` reads `u.name`, so the success banner reads "Pengguna undefined dibuat". Not caught: no test covers the create flow | Use `const u = res.data ?? res` (as `AdminUserDetail.jsx:28` does) and add a test that mocks the wrapped response |
| F-2 | Low | `AdminUserDetail.jsx:93-97`, `RolesCard` (key = roles) | After a 202 the roles are unchanged, so the checkbox selection stays dirty and "Simpan perubahan peran" stays enabled: the user can send a duplicate request. The detail page also shows no pending-change indicator (only the list does, AdminUsers.jsx:84) | After a 202 reset `selected` to `user.roles`; show the pending change (or disable save) on the detail page using `listRoleChanges({status:'pending'})` filtered by target |
| F-3 | Medium | `frontend/src/pages/*.test`, `components/feedback/feedback.test.jsx` | No test renders `AdminUsers`, `AdminUserDetail`, `AdminRoleRequests` or `ChangePassword`. Only pure model functions and API helpers are tested, so F-1 slipped through. The Dialog focus trap, Escape and focus restore are untested; `ApiError focus` is untested; no test for the `ROLE_CHANGE_STALE` path or for hiding admin controls from a non-SA | Add component tests (Testing Library) for: create user success banner, requester sees disabled confirm with reason, manager sees read-only roles, 409 stale refresh, Dialog Tab trap/Escape |
| F-4 | Low | `AdminRoleRequests.jsx:106-115`, `feedback.jsx:135-142` | After a confirm/reject the item disappears from the list and the opener button is unmounted, so focus is lost to `body` (the restore in Dialog's cleanup targets a removed node) | Move focus to the page heading or the status banner after `onDone` |
| F-5 | Low | `feedback.jsx:159` | Clicking the backdrop closes the dialog and discards a typed reason (SCR-18 step 1) without warning | Ignore backdrop clicks when the form is dirty, or only close on Escape/Batal |
| F-6 | Low | UI scope | Super Admin cannot reset another user's password from the UI (API 5.9 `PATCH` supports it); `ChangePassword` is reachable only by redirect, with no link in the nav and no back link when not forced. Probably acceptable for T-059 scope, but record it | Log as follow-up (T-052 single-use reset link) or add a menu entry and a Cancel link |
| F-7 | Low | `AdminUserDetail.jsx:13`, `AdminUsers.jsx:84` | Pending text says "Super Admin lain" only; APR-0011 lets a Manager confirm too (the dialog text at :155 is correct) | Use "Super Admin lain atau Manager" |
| F-8 | Info | `AdminUsers.jsx:26-31` | Go-live shortfall counts use `limit: 100` and count `data.length`; correct for the "fewer than 2" check, only a cap above 100 | none |
| F-9 | Info | `AdminUsers.jsx:25` | Pending badge uses the first 100 pending changes only; also shows for `isExpired` changes | Filter `!c.isExpired` |

Open risks: no browser/e2e run was done (dev servers on 5173 not started per instruction); screen-reader behaviour of dynamically inserted `role="status"` banners (success notices) is not verified and is less reliable than `role="alert"`.
