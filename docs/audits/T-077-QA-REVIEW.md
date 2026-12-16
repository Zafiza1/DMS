# T-077 QA review (frontend: location master SCR-10/11 and LocationPicker)

Reviewer: qa-engineer (independent). Range: `origin/main..HEAD` (22ef7a6). Spec: SPRINT-BACKLOG-S3 T-077, API-SPEC 5.4a, UI-UX 3.5, Locations API on main (T-055).

## Verdict: APPROVE WITH CHANGES

Evidence: `npm test` 8 files / 65 tests pass; `npm run lint` 0 errors (2 pre-existing warnings in `auth/AuthContext.jsx`, not in this diff); `npm run build` succeeds (chunk-size warning pre-existing).

## Checked and correct
- Visibility: menu entry only for supervisor/super_admin (`Layout.jsx`); list, detail and new screens render `LocationForbidden` (403 state) for others and the queries are `enabled: canManage` (test asserts no API call for dist_admin).
- POSSIBLE_DUPLICATE: `duplicateMatches` reads `error.details[].issue`, list is shown, "Tetap simpan" resends the same body with `confirm_duplicate: true`; editing any field clears the banner. Works for create, PATCH (server also checks identity change) and the picker dialog.
- Code only on create: `toPayload` sends `code` only with `withCode`; the edit form and the dist_admin route omit it (model test plus picker test "no code field").
- Deactivation: confirmation dialog states `usedByRequests` (detail endpoint only; list does not need it), PATCH `{is_active:false}`, errors shown in the dialog.
- Picker: combobox roles, `aria-activedescendant`, arrows/Enter/Escape, live status region, active-only search (`active:1`), debounce, loading/empty/error rows, dist_admin add through `POST /requests/{id}/locations` only when a `requestId` exists.
- Indonesian copy is consistent with UI-UX 3.5 (dialog text matches the design word for word).

## Findings

### F1 (Medium) Region filter is exact-match but behaves as type-ahead
`Locations.jsx:90` fires a request and a URL update on every keystroke; the API matches `lower(region) = ?` exactly (`LocationController.php:52`). Typing "Jat" shows "Tidak ada lokasi yang cocok" until the full word "Jatim" is typed, and each key is a request. Required fix: debounce like the search box (reuse the `q` pattern) and add a hint, or build a region `<select>` from the distinct regions of the loaded list. The design shows a dropdown; the builder's "free text" gap is acceptable only with the debounce plus an "exact" hint. Not acceptable as is.

### F2 (Low) Test gaps
No test for a successful Supervisor edit (PATCH body without `code`, success notice), for reactivation, for the detail 404/error state, for picker error state or for the 403 state on `/locations/:id` and `/locations/new` (only the list and the form for dist_admin are covered). Add at least the edit-PATCH-without-code and picker-error cases.

### F3 (Low) Client limits differ from the API
Code `maxLength` 40 vs API 30 plus `^[A-Z0-9][A-Z0-9._-]*$` and reserved prefixes; phone 40 vs 30; address 500 vs 1000 and notes 1000 vs 2000 (a stored longer value cannot be edited without trimming). Server errors are shown per field so nothing breaks; align the numbers and add a code-format hint.

### F4 (Low) Picker accessibility details
- With a value chosen the label `htmlFor` points to a `<span>` (`LocationPicker.jsx:76,83`), so the label is not associated; use `aria-labelledby` on the summary block.
- `aria-controls` references a listbox that is not in the DOM when closed.
- Enter can pick a stale row while the debounced term is still catching up (`placeholderData`); clear `active` when `term` changes.

### F5 (Low) Design deltas
UI-UX 3.5 shows a "Lihat request" link in Pemakaian and card layout on mobile; neither is implemented (table scrolls horizontally). Track for T-078/polish.

### F6 (Info) Deliberate gaps judged
- Playwright `locations.spec` and screenshots deferred to T-016: acceptable, the trace line demands them as task evidence, so T-016 must cover roles (supervisor vs dist_admin), duplicate flow and picker; note it in the sprint backlog.
- RequestForm not wired (T-078): acceptable, the picker has component tests including the dist_admin request route.
- Region free text: see F1 (change required).
- Page-count summary: acceptable, the API is cursor-paginated with no total; the "Menampilkan N lokasi" text is a fair substitute.

## Required before merge
F1. F2 and F3 recommended; F4 to F5 optional.
