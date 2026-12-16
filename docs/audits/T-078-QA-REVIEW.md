# T-078 QA review: request form SCR-01, detail validation (CR-0002), queue and list filters

| Item | Value |
|---|---|
| Reviewer | qa-engineer (independent; did not build T-078) |
| Date | 2026-12-16 |
| Branch | `feat/T-078-request-form` (stacked on T-077 `22ef7a6`) |
| Commit reviewed | `ace9c76` |
| Contract checked against | `IntakeRules` and `ValidateDistributionRequest` on `feat/T-091-cargo-dimensions`; `IntakeService::update`; API-SPEC 5.1 |

## Verdict

**APPROVE WITH CHANGES.** The payload mapping matches the backend FormRequests field for field, edits keep stops correctly, the retired decide/emergency UI is gone from the request screens, navigation follows the new roles and the checks are green. F1 must be fixed (it needs `GET /departments` from `fix/requests-api-gaps`, commit `89cdaa3`). F2 to F4 are small follow-ups.

## Findings

| # | Severity | Finding | Evidence | Required fix |
|---|---|---|---|---|
| F1 | Medium | The requesting department is the **Admin's own account department**, shown read-only. Admin Distribusi enters requests on behalf of other departments (FR-001, API-SPEC 5.1 `department_id` in the body), so every manual request gets the Admin's department, and the list/queue `department` filter and reports become wrong. An Admin without a department cannot save at all. | `frontend/src/pages/RequestForm.jsx:45` (`newForm(user?.department?.id)`), `:143`, `:183-187` | Replace the read-only text with a required select fed by `GET /departments` (`{data: [{id, code, name}]}`, readable by the four web roles); keep the account department as the default. Test: choosing another department sends its id. |
| F2 | Low | Item rows with a quantity, unit or weight but an empty description are **silently dropped** from the payload, so typed data disappears without a message. | `frontend/src/pages/RequestModel.js:126` | Flag a row that has any value but no description in `checkForm` (draft and submit), instead of filtering it out. |
| F3 | Low | The validation form checks the urgent reason minimum (10) but not the maximum (500); a long reason only fails on the server (`URGENT_REASON_TOO_LONG`). The entry form checks both. | `frontend/src/pages/RequestDetail.jsx:64` | Reuse `URGENT_REASON_MIN`/`MAX` from `RequestModel.js` there. |
| F4 | Low | Stops loaded without `locationId` (legacy free-text) are kept by name and must be re-picked. With `89cdaa3` every stop created through the master returns `locationId`, so this only remains for legacy rows. | `RequestModel.js:87-95` | None once `89cdaa3` merges; add a test that a loaded stop with `locationId` is sent back unchanged when the route is touched. |
| F5 | Info | Known gaps listed by the builder, not part of this review: Playwright spec (E2E task), plan screens still show `isEmergency` badges (`components/plan/LoadBoard.jsx:60`, `ShipmentsSection.jsx:62`, T-080). | — | Track in T-080 / E2E task. |

## Verified (no finding)

- **Create/edit body** (`toPayload`): `request_type_id`, `department_id`, `requester_name`, `requester_contact`, `channel`, `channel_ref`, `priority`, `urgent_reason` (only when urgent), `needed_by` (local to UTC ISO), `business_ref_type`/`no`, `description`, `special_requirements`, `cargo_weight_kg`/`volume_m3`/`area_m2`, `items[] {direction, description, qty, uom, weight_kg, cargo_class}`, `locations[] {location_id, role, contact_name, contact_phone, time_window_start, time_window_end}` match `IntakeRules` names and types; retired `is_emergency`, `emergency_reason` and line volume are never sent.
- **Edits**: `expected_updated_at` sent; `locations` omitted when the route was not touched, and `IntakeService::update` only replaces stops when the key is present (`array_key_exists`), so stops survive an edit.
- **Draft vs submit**: the client mirrors the server (draft needs type, department, requester, channel, priority; submit adds evidence for memo/email, at least one item, two stops); the server stays the authority.
- **Validation (CR-0002)**: `{decision, priority, urgent_reason?, note, cargo_weight_kg, cargo_volume_m3, cargo_area_m2}` matches `ValidateDistributionRequest` (`gt:0` on the three dimensions, `note` required unless validate); the three dimensions are correctable by Supervisor/Manager and blocked client-side when not > 0.
- **Errors**: `apiFieldErrors` reads Laravel `errors` and the envelope's `details[].field`, which is how `CARGO_DIMENSIONS_REQUIRED`, `REQUEST_INCOMPLETE`, `EVIDENCE_REQUIRED` and `URGENT_REASON_*` arrive; field labels map to Indonesian names.
- **Roles and navigation**: `Input request` only for `dist_admin` (`request:enter`), list for the four web roles, queue for Supervisor, Manager and Super Admin; validation only for `supervisor`/`manager`; old roles (`requester`, `approver`, `planner`, ...) removed from the request nav.
- **Filters** in the list and queue live in the URL (`useSearchParams`), so they survive reload and can be shared.
- Indonesian copy throughout the new screens; labelled fields with `id`/`aria` wiring through `Field`; `noValidate` with own messages.

## Checks run

From `frontend` (worktree `dms-t078`): `npm test -- --run` 10 files, 99 tests passed; `npm run lint` exit 0 (2 warnings in `src/auth/AuthContext.jsx`, not touched by T-078); `npm run build` exit 0.
