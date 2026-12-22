# UX Review 0001: Heuristic and Accessibility Review of Implemented Screens

| Field | Value |
|---|---|
| Document ID | UX-REVIEW-0001 |
| Version | 0.2 |
| Author | ui-ux-designer |
| Date | 2026-12-22 |
| Task | T-088 |
| Requirement | NFR-012, FR-012 (CR-0001 CR-11); error and warning pattern check for CR-09 |
| Method | Nielsen H1..H10 and WCAG 2.2 AA applied to the frontend source of every implemented screen at main e51ec38 (`frontend/src`, office web and field PWA). Source reading plus targeted searches for patterns (labels, `aria-*`, `title=`, colour classes, target sizes, `error.message`, hard-coded strings). Contrast ratios are computed from the Tailwind palette values on the real backgrounds. **The running app was not exercised in this pass** (see "Limits of this version") |
| Screens in scope | Office web: login, change password, dashboard, requests list, request form, request detail, queue, plan list, plan builder (order pool, trip cards, constraint panel), plan detail, schedule, readiness (list and trip), fleet vehicles and crew (list, detail, forms), monitoring, reports, locations (list, detail, picker), admin users (list, detail, role requests), ERP integration (runs, quarantine, connection), notifications bell, shell. Field PWA (Indonesian only by owner decision): login, PIN, review, trips, trip detail, checklist, stop (evidence, signature), queue, supervisor assist |
| Screenshots | None in v0.2 (`docs/design/ux-review-0001/` not created). Items marked "needs run" must be confirmed visually; they are listed in §8 |
| Status | Draft for the product owner and the S8/S9 plan |

## Limits of this version
- The session that produced v0.2 had file and web tools only: no shell, so no database, server, browser, screenshot or axe run was possible. Findings are source evidence (`file:line`) and calculated contrast, not visual confirmation.
- Read in depth: shell, `feedback/*`, `ui.jsx`, login, change password, requests list, request form (and `RequestModel.js`), queue (pattern search), order pool, trip card, plan builder (submit panel), plan list (filters), schedule, monitoring, reports, readiness list, ERP sync and connection, admin users, notification bell, field shell, field login, field shared components. Pattern search only (not read line by line): dashboard, locations, location detail, admin user detail, role requests, request detail, plan detail, fleet detail and crew screens, readiness trip, field trips, trip detail, checklist, stop, queue, review, assist, PIN. A visual pass on these is the first follow-up (§8).
- 360 px behaviour is judged from the markup (card lists below `md` on requests and queue, `overflow-x-auto` on 15 table screens, `max-w-[90vw]` popovers); it is not measured.

## 1. Summary
- v0.1 had 48 issues (10 High, 27 Medium, 11 Low). Of those, **15 are Fixed** with evidence below, 33 remain (2 major, 17 minor, 14 cosmetic) and **15 new** issues were found on the screens built since v0.1 (1 major, 6 minor, 8 cosmetic).
- **Open now: 48 = 0 blocker, 3 major, 23 minor, 22 cosmetic.** Fixed: 15. Total findings: 63.
- **Go-live: no blocker.** Three major items should be fixed or consciously accepted by the owner before go-live: UXR-001 (no error boundary, NFR-010), UXR-008 (WCAG 1.4.3 contrast of `slate-400` text) and UXR-049 (dashboard shows a failed load as "nothing here").
- What changed for the better since v0.1: the UI is bilingual with `lang` set; wrong password no longer reloads the login page (the API answers 422, not 401); the requests list, plan list and order pool have the filters FR-009, FR-012a and FR-012b ask for; the plan builder moves cylinders one by one with a keyboard path and 44 px cards (CR-14); stops come from the location master; the plan detail tabs follow the ARIA tabs pattern; the shared feedback components (`components/feedback`) give a good error pattern.
- Main remaining cause: **the CR-09 pattern exists but is adopted on only about half of the screens** (§6). The rest still use the older `ui.jsx` `Alert` with raw `error.message`, no retry and no reference code, and bare red text in forms that is not tied to its field. Fixing this one cause clears UXR-003, 044 and 049 and part of 015.

## 2. Severity scale
| Severity | Meaning |
|---|---|
| Blocker | Stops a key task for some users, loses or corrupts data, or violates a rule that cannot go live (none found) |
| Major | Fails a WCAG 2.2 A/AA criterion in a systematic way, misleads the user about system state, or contradicts an approved requirement; fix before go-live or record an owner exception |
| Minor | Slows or confuses a user, or fails an AA criterion in one place with a workaround |
| Cosmetic | Polish, wording, small inconsistency |

v0.1 used High/Medium/Low. Mapping used when carrying findings over: High to Major, Medium to Minor, Low to Cosmetic, then re-rated on current evidence (UXR-003 High to Minor because messages are now Indonesian and shown; UXR-008 Medium to Major because the AA failure is systematic).

## 3. Counts (open findings)
| Area | Major | Minor | Cosmetic | Fixed | Total |
|---|---|---|---|---|---|
| Global (shell, errors, a11y, i18n) | 2 | 7 | 6 | 1 | 16 |
| Login and change password | 0 | 0 | 3 | 1 | 4 |
| Dashboard, reports, monitoring | 1 | 1 | 2 | 0 | 4 |
| Requests and request form | 0 | 4 | 0 | 4 | 8 |
| Queue | 0 | 3 | 1 | 2 | 6 |
| Plan builder | 0 | 5 | 3 | 2 | 10 |
| Plan list and detail | 0 | 1 | 2 | 3 | 6 |
| Fleet, readiness, schedule | 0 | 2 | 3 | 2 | 7 |
| Field PWA | 0 | 0 | 2 | 0 | 2 |
| **Total** | **3** | **23** | **22** | **15** | **63** |

Cross-checks: 48 carried (15 fixed + 33 open) + 15 new = 63 findings; 48 open. Rows group by the screen the finding sits on; a few shell items touch several screens.

Heuristics: H1 visibility of system status, H2 match with the real world, H3 user control and freedom, H4 consistency and standards, H5 error prevention, H6 recognition rather than recall, H7 flexibility and efficiency, H8 aesthetic and minimalist design, H9 help users recognise, diagnose and recover from errors, H10 help and documentation. WCAG references are to success criteria (SC).

## 4. Findings
Evidence is `file:line` under `frontend/src/`. Status: Open, Partly fixed, Fixed (with the evidence that shows it), New (added in v0.2, open).

### 4.1 Global (shell, errors, accessibility)
| ID | Screen | Heuristic / SC | Severity | Evidence | Issue | Recommendation | Status |
|---|---|---|---|---|---|---|---|
| UXR-001 | All | H9; NFR-010 | Major | `main.jsx:13-25`; no `ErrorBoundary` or `componentDidCatch` anywhere in `src` | A rendering error or a failed lazy chunk after a deploy (all pages are `lazy`, `App.jsx:9-34`) leaves a blank page with no way to recover. | One `ErrorBoundary` around `<App />` with "Terjadi kesalahan pada tampilan" and a reload button; also catch chunk-load errors | Open |
| UXR-002 | All | H2, H4; SC 3.1.1 | (was High) | `i18n.jsx:35,52` (`tr()`, `document.documentElement.lang`); every page uses `tr(id, en)` | UI is bilingual, Indonesian default, `lang` follows the choice. Residual literals moved to UXR-057 | none | Fixed |
| UXR-003 | Lists, detail, forms (CR-09) | H9; SC 3.3.1 | Minor (was High) | Pattern used: `Locations`, `LocationDetail`, `Admin*`, `ChangePassword`, `Queue`, `Requests`, `RequestDetail`, `RequestForm`. Not used: `PlanList.jsx:103`, `PlanBuilder.jsx:76,435`, `PlanDetail.jsx:52,198,339,469`, `PlanChangeForm.jsx:189`, `FleetVehicles.jsx:80`, `FleetCrew.jsx:65`, `ScheduleBoard.jsx:79`, `Readiness.jsx:50`, `ErpSync.jsx:61-62,142,181,229`, `ErpConnection.jsx:21,106`, `OrderPool.jsx:111`, `Reports.jsx:39`, `Monitoring.jsx:73` | The server message is now Indonesian (T-058 envelope), but ~20 places print `error.message` in the old `Alert` with no "Coba lagi", no reference code and (for read errors) no `role="alert"` on many of them. 4xx/5xx are not told apart. See §6 | Move these screens to `ErrorState` (page-level, retry) and `ApiError` (action-level, reference code) | Partly fixed |
| UXR-004 | Session | H9, H3 | Minor | `api/client.js:38-42` | Any 401 clears the token and hard-sets `/login` with no message and no return path; unsaved plan-builder edits vanish silently. | "Sesi Anda berakhir" notice and return to the same page after login | Open |
| UXR-005 | App shell | H4; SC 2.4.3 | Minor | `Layout.jsx:203,242` (`<main id="main">` has no `tabIndex={-1}`); no focus move on route change | Skip link target is not focusable in some browsers and focus stays on the old link after a route change; screen reader users are not told the page changed (the `document.title` update in `ui.jsx:57-59` helps). Needs run | `tabIndex={-1}` on `main`; focus the page `h1` after navigation | Open |
| UXR-006 | Badges, disabled controls | H10; SC 1.4.13 | Minor | `ui.jsx:30,42` (status hint in `title`), `Queue.jsx:332` (why a checkbox is disabled), `ErpSync.jsx:51-52` (why "Sinkronkan sekarang" is disabled), `ScheduleBoard.jsx:158` (block reason), `Layout.jsx:191` | Explanations are `title` only: not shown on touch or keyboard focus, and disabled controls are not focusable. | Visible reason text next to the control; status meaning in the detail page | Open |
| UXR-007 | Destructive actions | H4, H5 | Cosmetic (was Medium) | Dialogs: `AdminUserDetail.jsx:249`, `LocationDetail.jsx:18`, `AdminRoleRequests.jsx:111`; inline form `RequestDetail.jsx:313-322`. Remaining: `VehicleDocumentFiles.jsx:71` (`window.confirm`) | The request detail no longer uses `confirm()`. One native confirm remains (remove an attached vehicle file). | Use `Dialog` there too | Partly fixed |
| UXR-008 | All | H8; SC 1.4.3 | Major (was Medium) | `slate-400` (#94a3b8, 2.56:1 on white, 2.4:1 on `canvas`) as text: `index.css:66` (placeholders) and `index.css:159` (`.nav-section` on the white sidebar), `Layout.jsx:213` (breadcrumb root), `ui.jsx:220` (segmented counts), `ui.jsx:231` (tracker "Berikutnya"), `NotificationBell.jsx:71` (timestamps), `Reports.jsx:90,103`, `ErpSync.jsx:98,101`, `Dashboard.jsx` (5 uses), `FleetCrew`/`FleetVehicles` inactive rows, `feedback.jsx:112` (reference code) | 4.5:1 is required for text and placeholders; informational text below it is a systematic AA failure. `slate-300` line-through in `ui.jsx:233` is 1.9:1. | Use `slate-600` (7.6:1) for text and placeholders; keep `slate-400` for decorative icons only. Needs run for the exact rendered colours | Open |
| UXR-009 | All | H8; SC 1.4.4 | Cosmetic | `index.css:91` (`btn-sm` is `text-xs`), `index.css:137` (table header 11 px), many `text-xs` hints | Essential text at 11-12 px; dense on phones. Zoom to 200 % should be checked | 14 px minimum for essential text; 16 px in the PWA | Open |
| UXR-054 | Sticky and fixed bars | SC 2.4.11 | Minor | `Layout.jsx:207` (56 px sticky header), `RequestForm.jsx:383` (sticky action bar), `Queue.jsx:372` (fixed selection bar); no `scroll-padding` or `scroll-margin` anywhere in `src` or `index.css` | A focused field can be hidden under a sticky bar when tabbing. Needs run | `scroll-padding-top: 4rem; scroll-padding-bottom: 6rem` on `html`; add bottom padding on pages with fixed bars | New |
| UXR-055 | Icon-only buttons | SC 1.4.11 | Minor | `feedback.jsx:171` (dialog close, `text-slate-400`), `RequestForm.jsx:303` (remove item, `text-slate-400`), `RequestForm.jsx:234` | The only visual of the control is a 2.56:1 icon; 3:1 is required. | `slate-600` default, red on hover | New |
| UXR-053 | Notification bell | H4; SC 4.1.2, 2.4.3 | Minor | `NotificationBell.jsx:24,48-49,58,61,71` | `aria-haspopup="true"` announces a menu but the panel is a plain region of buttons; focus is not moved in on open and not returned to the bell on Escape; "Tandai semua dibaca" is a 12 px text button; timestamps are `slate-400`. | Drop `aria-haspopup`, return focus on close, 24 px minimum target, darker timestamps | New |
| UXR-057 | All | H4; SC 3.1.2 | Cosmetic | English in the Indonesian UI: `ConstraintPanel.jsx:21` ("Checking…", "Re-check"), `ShipmentsSection.jsx:193` ("Adding…"), `PlanBuilder.jsx:426` ("Submitting…"), `FleetVehicleForm.jsx:294` ("Updating…"), `Layout.jsx:231` (`aria-label="Menu"`). Indonesian in the English UI: `RequestForm.jsx:388`, `AdminUserDetail.jsx:167,249,258`, `AdminRoleRequests.jsx:116`, `LocationDetail.jsx:23`, `Readiness.jsx:86,89`, `ScheduleBoard.jsx:126` | Strings outside `tr()` | Wrap in `tr()`; add a lint rule or test that flags quoted sentences in JSX | New |
| UXR-058 | Page titles | H4; SC 2.4.2 | Cosmetic | Page title and nav label differ: `Readiness.jsx:47` "Kesiapan perjalanan" vs `Layout.jsx:109` "Kesiapan trip"; `ScheduleBoard.jsx:54` "Jadwal armada" vs `Layout.jsx:108` "Trip & jadwal"; "Supir" (`PlanList.jsx:82`) vs "Sopir" (`Layout.jsx:116`) | One concept, two names. | Align with the glossary | New |
| UXR-059 | Login, change password, no-access views | SC 2.4.2, 3.1.1 | Cosmetic | `index.html:2,7` (`lang="en"`, title "DMS · Distribution Management"); `PageHeader` sets the title (`ui.jsx:57`) but `Login.jsx`, `ChangePassword.jsx` and the no-access view in `Readiness.jsx:39` do not use it | These screens keep the static English title; `lang` is `en` until React mounts. | Set title in those screens; `lang="id"` in `index.html` | New |
| UXR-060 | Language switch | H5 | Cosmetic | `i18n.jsx:8-11` (the app remounts on a language change and unsaved input is lost) | Switching language on a long form (the switch is in the top bar of every screen) discards what was typed. | Warn when a form is dirty, or keep the state | New |

### 4.2 Login and change password
| ID | Screen | Heuristic / SC | Severity | Evidence | Issue | Recommendation | Status |
|---|---|---|---|---|---|---|---|
| UXR-010 | Login | H9 | (was High) | `AuthController.php:62` throws `ValidationException` with `INVALID_CREDENTIALS` (HTTP 422); the 401 reload branch in `client.js:38` is not reached; `Login.jsx:25,55` shows the message in an `Alert` with `role="alert"` | A wrong password no longer reloads the page; the user sees the message. Exact wording to confirm on a run | none | Fixed |
| UXR-011 | Login | H7, H10; SC 1.3.1 | Cosmetic | `Login.jsx:56-61` (no show-password control, no `aria-invalid` or `aria-describedby` to the alert), `Login.jsx:25` (static 429 text) | The field app has a show-password toggle (`field/pages/LoginPage.jsx:64`), the office login does not. No contact line. | Same toggle, link the error to the fields, "Hubungi Super Admin" | Open |
| UXR-012 | Login | H2 | Cosmetic | `Login.jsx:42` ("Ajukan dan pantau request distribusi"), `Login.jsx:33` (panel `hidden … lg:flex`) | Describes a requester-led flow that CR-0001 retired; phone users never see the panel. | Neutral text, or remove the panel | Open |
| UXR-039 | Login | H9; SC 3.3.1 | Cosmetic (was Medium) | `Login.jsx:57,60` (`required` without `noValidate`). `ChangePassword.jsx:43` and `RequestForm.jsx:151` use `noValidate` with inline messages | Only login still relies on the browser's validation bubble. The plan detail forms were not re-checked | `noValidate` and `Field` | Partly fixed |

### 4.3 Dashboard, reports, monitoring
| ID | Screen | Heuristic / SC | Severity | Evidence | Issue | Recommendation | Status |
|---|---|---|---|---|---|---|---|
| UXR-049 | Dashboard | H1, H9; SC 3.3.1 | Major | `Dashboard.jsx:76,100,127,153,177,198,217,236` (every panel falls back to "Belum ada …" / "Tidak ada …" when the list is empty) and no `.error` or `isError` handling anywhere in the file | If a query fails (server down, 403, 500) each panel shows "No requests yet", "No active trips today", "Data KPI tidak tersedia" as if the data were empty. A manager can read "no urgent requests" when the request failed. Loading text is plain `<p>`, not `role="status"`. | Per-panel `QueryState` or `ErrorState` with retry; distinguish loading, empty and failed | New |
| UXR-050 | Reports | H7; SC 2.1.1, 2.5.8, 2.4.7 | Minor | `Reports.jsx:94-100` (one `<button>` per day, up to 90, `flex-1` so about 3-10 px wide on a phone), `Reports.jsx:97` (focus ring `ring-blue-300`, 1.9:1), `Reports.jsx:90` ("Arahkan ke batang" = hover) | A 90-day chart is 90 tab stops; the bars are below the 24 px target and the focus ring is faint. Touch users cannot read a value except through the table below. | One tab stop with arrow keys (roving), `blue-700` ring, wording without "arahkan", or show the table by default on small screens | New |
| UXR-051 | Reports | H9; SC 1.3.1 | Cosmetic | `Reports.jsx:39` (bare red text, no `role="alert"`, no retry), `Reports.jsx:109-111` (data table with no `caption`, no `scope`) | Failed load is silent for screen readers; the table view lacks structure. | `ErrorState`; `caption` and `scope="col"` | New |
| UXR-052 | Requests list | H4; SC 4.1.2, 2.1.1 | Minor | `Requests.jsx:104-111` (`role="tablist"`/`tab` buttons used as a filter, no `tabpanel`, no arrow keys, no roving `tabindex`) | The same defect UXR-037 had on the plan detail: an ARIA tabs role without the tabs behaviour. The KPI tiles above (`aria-pressed`, `Requests.jsx:73`) do it correctly. | Use `aria-pressed` buttons (like `Segmented`) or implement the tabs pattern | New |
| UXR-061 | Monitoring | H9 | Cosmetic | `Monitoring.jsx:72-73` (error text without `role="alert"`; the Refresh button does act as retry), `Monitoring.jsx:112` (`progressbar` has a name: good) | Failure not announced. | `ErrorState` | New |

### 4.4 Requests and request form
| ID | Screen | Heuristic / SC | Severity | Evidence | Issue | Recommendation | Status |
|---|---|---|---|---|---|---|---|
| UXR-013 | Requests list | H7, H6; FR-009 | (was High) | `Requests.jsx:84-127` (search, status tabs, 6 filters, URL-held), `Requests.jsx:130-137` (loading, error with retry, empty with reset) | Filters and search exist; error, empty and loading states follow CR-09 | none | Fixed |
| UXR-014 | Requests list, form | H2 | (was Medium) | `Requests.jsx:135` ("… setelah Admin Distribusi menginputnya atau ERP menariknya"), `RequestForm.jsx:155` (Supervisor validates) | Copy matches CR-0001 (no department approval) | none | Fixed |
| UXR-015 | Request form | H9; SC 1.4.1, 3.3.1 | Minor | Fixed for header fields: `RequestForm.jsx:161-175` (summary banner with focus, `Field` with `aria-invalid`/`aria-describedby`). Remaining: cargo items `RequestForm.jsx:294-298` and stops show only `aria-invalid` (red border) with the message in the top summary or above the list (`RequestForm.jsx:283`) | The message is not under the item field that is wrong; the summary entries are not links to the fields. | Inline message per item row; make summary entries anchors | Partly fixed |
| UXR-016 | Request form | H5 | (was High) | `RequestModel.js:171-173` (a row with quantity, unit or weight but no description is reported) | No data is dropped silently any more | none | Fixed |
| UXR-017 | Request form | H6; SC 1.3.1, 3.3.2 | Minor | `RequestForm.jsx:284` (header row `hidden … md:grid`, `aria-hidden`), `RequestForm.jsx:294-298` (aria-label only; placeholders "tabung", "kg"; quantity has none) | Below 768 px the cargo row fields carry only a placeholder that disappears once typed. Needs run at 360 px | Visible small labels in the mobile card (`md:sr-only`) | Open |
| UXR-018 | Request form | H3, H5 | Minor | `RequestForm.jsx:386` ("Simpan draf" exists), `RequestForm.jsx:385` (`navigate(-1)`, no dirty check) | Draft saving is fixed; Cancel still discards edits without a question. | Dirty-form leave dialog | Partly fixed |
| UXR-019 | Request form | H6, H7 | (was Medium) | `RequestForm.jsx:322-350`, `LocationPicker.jsx:23-111` (combobox with arrows, Enter, Escape, `aria-activedescendant`; "Tambah lokasi" dialog) | Stops come from the location master | none | Fixed |

### 4.5 Queue
| ID | Screen | Heuristic / SC | Severity | Evidence | Issue | Recommendation | Status |
|---|---|---|---|---|---|---|---|
| UXR-020 | Queue | H6 | Minor | `Queue.jsx:225` (department is a free text box that upper-cases input, placeholder "Mis. SALES") | Recall instead of recognition; the Requests list already has a department select (`Requests.jsx:120`). | Same `FilterSelect` | Open |
| UXR-021 | Queue | H4; SC 2.5.3 | (was Medium) | `Queue.jsx:151,153` (visible "Validasi" / "Rencanakan", accessible name starts with it) | Label in name satisfied | none | Fixed |
| UXR-022 | Queue | H10, H1 | Minor | `Queue.jsx:332` (disabled checkbox with the reason in `title`); the mobile list `Queue.jsx:282` has no reason | Keyboard and touch users never see why a row cannot be selected. | Visible reason under the row | Open |
| UXR-023 | Queue | H3, H5 | Minor | `Queue.jsx:71` (`setSelected({})` on every filter change) | Refining a filter clears the planner's selection without a message. | Keep the selection across filters, or announce it | Open |
| UXR-024 | Queue | H1; SC 1.4.1 | Cosmetic | `Queue.jsx:201` (priority chips `aria-pressed`; selected state by fill) | Needs run to see whether the selected chip has more than a colour change | Add a check icon | Open |
| UXR-025 | Queue | H2, H4 | (was Low) | No `region` key remains in `Queue.jsx` | The label/key mismatch is gone | none | Fixed |

### 4.6 Plan builder
| ID | Screen | Heuristic / SC | Severity | Evidence | Issue | Recommendation | Status |
|---|---|---|---|---|---|---|---|
| UXR-026 | Builder | H7, H3; SC 2.5.7; CR-14 | (was High) | `OrderPool.jsx:174-290` (cylinder cards 44 px, "Pindahkan N", select all, arrow-key navigation, drag as extra, `aria-invalid` and `role="alert"` error) | Per-cylinder moves with a keyboard and typed path | none | Fixed |
| UXR-027 | Builder | H7, H6; FR-012a | (was High) | `OrderPool.jsx:60-109` (search, type, department, priority, date range, region, cargo class, source; live count `role="status"`) | Order pool filters and count | none | Fixed |
| UXR-028 | Builder | H1 | Cosmetic | `PlanBuilder.jsx:309` (one status paragraph at the top) | Result of a move is far from the trip that changed | Echo on the trip card | Open |
| UXR-029 | Builder | H1, H10 | Minor | `PlanBuilder.jsx:428-434` (reason as 12 px text under the button), `PlanBuilder.jsx:402` (`xl:sticky` only) | The reason is now visible, but below 1280 px the panel is below all trips. | Summary at the top on small screens | Partly fixed |
| UXR-030 | Builder | H5, H2 | Minor | `TripCard.jsx:151` (shift is free text, "mis. pagi") | "Pagi", "pagi " and "P" are different shifts; shift overlap cannot be computed. | Select from the shift list | Open |
| UXR-031 | Builder | H2, H6 | Minor | `TripCard.jsx:116` (`v.eligibleCargo.join('/')` raw codes, raw `v.status`) | Vehicle option text shows internal codes and no readiness. | Readable option text; disable ineligible vehicles with a reason | Open |
| UXR-032 | Builder | H3, H5 | Minor | `PlanBuilder.jsx:200,411` | On a 409 the user is told, but unsaved edits are still dropped ("perubahan Anda yang belum disimpan akan hilang"). | Keep a copy and let the user re-apply | Partly fixed |
| UXR-033 | Builder | SC 2.5.8 | Cosmetic | `TripCard.jsx:183-184,213-215` (`px-1.5` arrow and remove buttons, about 22-24 px) | Borderline target size. Needs run | 24 px minimum, 44 px on touch | Open |
| UXR-034 | Builder | H8 | Cosmetic | `PlanBuilder.jsx:321` ("Cara menyusun rencana" strip always shown) | Permanent help strip | Collapse after first use | Open |
| UXR-056 | Builder, trip card | H6; SC 3.3.2 | Minor | `TripCard.jsx:206-215` (stop role, name, arrival have `aria-label` only, no visible label), `TripCard.jsx:139` | Stop rows have no visible labels; with 5 controls per row on a narrow screen a user cannot tell the fields apart. | Visible column headers or labels | New |

### 4.7 Plan list and plan detail
| ID | Screen | Heuristic / SC | Severity | Evidence | Issue | Recommendation | Status |
|---|---|---|---|---|---|---|---|
| UXR-035 | Plan list | H7; FR-012b | (was High) | `PlanList.jsx:65-100` (status, trip date range, vehicle, driver, request code; active-filter chips with remove) | Filters present | none | Fixed |
| UXR-036 | Plan list | H6, H8 | Minor | `PlanList.jsx:118-123` (columns: code, status, version, builder, submitted, approved) | No trip date, trips, vehicles or warning count; triage means opening each plan. | Add those columns | Open |
| UXR-037 | Plan detail | H4; SC 2.1.1, 4.1.2 | (was Medium) | `PlanDetail.jsx:73-76,129-139` (arrow keys, Home, End, roving `tabIndex`, `aria-controls`) | ARIA tabs implemented | none | Fixed |
| UXR-038 | Plan detail | H4, H2 | (was Medium) | `PlanDetail.jsx:183,205,219,396,416` ("Kembalikan ke penyusun" everywhere) | One verb | none | Fixed |
| UXR-040 | Plan detail | H2 | Cosmetic | `PlanDetail.jsx:326,447` (`titleCase(s.status)`, `jobs: N`) | Internal words in change summaries | Glossary labels | Open |
| UXR-041 | Lists | H1 | Cosmetic | `Pagination` summary used by `AdminUsers.jsx:93` and `Requests.jsx:89`; plan, fleet and schedule lists give the count only to screen readers (`PlanList.jsx:104`) | Visible "N of M" is not on every list | Visible count on every list | Partly fixed |

### 4.8 Fleet, schedule, readiness
| ID | Screen | Heuristic / SC | Severity | Evidence | Issue | Recommendation | Status |
|---|---|---|---|---|---|---|---|
| UXR-042 | Vehicle detail | H2, H8; CR-07, CR-13 | (was High) | `FleetVehicleDetail.jsx:55-70` (documents with number, expiry, status, days left, attachment); no volume text left in fleet or plan components | Grouped detail with document expiry states, weight only | none | Fixed |
| UXR-043 | Fleet forms, ERP connection | H4 | Cosmetic | `FleetVehicleForm.jsx:101-133,172`, `FleetCrewForm.jsx:102`, `ErpConnection.jsx:61` (`text-xs text-gray-500` labels, `border px-3 py-2`) vs `.field-label` (`index.css:116`) and `Field` | Two label styles for the same kind of form | One `Field` component | Open |
| UXR-044 | Fleet forms, ERP connection, readiness forms | H9; SC 1.3.1, 3.3.1 | Minor | `FleetVehicleForm.jsx:89,243-244`, `FleetCrewForm.jsx:101,190` (error span after the control, no `aria-invalid`, no `aria-describedby`; the summary says "ditandai merah"), `ErpConnection.jsx:63,74,85` (error text inside the `<label>`, so it is read as part of the label), `ReadinessTrip.jsx:106,144`, `Readiness.jsx:121` | Errors are not tied to their field and rely on colour in the summary line. | Use `Field` from `components/feedback` | Open |
| UXR-045 | Vehicle status | H5, H3 | Minor | `FleetVehicleForm.jsx:283-296` (select, note, button; no confirm) | Setting "Retired" or "Downtime" has no confirmation. | `Dialog` with required note | Open |
| UXR-046 | Crew list | H6 | (was Medium) | `FleetCrew.jsx:82` (SIM column), `Readiness.jsx` (readiness view) | SIM status is listed; readiness has its own screen | none | Fixed |
| UXR-047 | Vehicle list | H6 | Cosmetic | `FleetVehicles.jsx:75` (free-text type filter "mis. Truk") | "truk" and "Truck" differ | Select from existing types | Open |
| UXR-048 | Crew list | H2 | Cosmetic | `FleetCrew.jsx:60` (`${label}s`) | Plural by appending "s" | Static labels | Open |

### 4.9 Field PWA (360 px, Indonesian only)
Good: every action button is `BigButton` with `min-h-12` (`FieldUi.jsx:37`), the back control is 48 px (`FieldUi.jsx:23`), text inputs are `min-h-12 text-base` (16 px, no iOS zoom), the password has a show/hide toggle (`LoginPage.jsx:64`), errors use `role="alert"` and success `role="status"` (`StopPage.jsx:65-67`, `QueuePage.jsx:31`), the signature pad has a text alternative (refusal checkbox, `StopPage.jsx:163`), `lang="id"` and the viewport meta are set (`field.html:2,7`), status colours always come with text.

| ID | Screen | Heuristic / SC | Severity | Evidence | Issue | Recommendation | Status |
|---|---|---|---|---|---|---|---|
| UXR-062 | Field shell, login | H1; SC 4.1.3, 1.3.1 | Cosmetic | `FieldApp.jsx:148` ("Memuat..." plain `<p>`, `text-gray-500`), `LoginPage.jsx:61-69` (the show-password button sits inside the `<label>`, so the field's name includes the button name) | Loading state is not announced; the label name is noisy. | `role="status"`; move the button outside the label | New |
| UXR-063 | Field PIN | H4; SC 2.5.8 | Cosmetic | `PinPage.jsx:34-35` (`p-2` inputs, about 42 px, `aria-label` only) vs the 48 px standard used on every other field screen | Slightly smaller than the rest | `min-h-12 text-base` | New |

## 5. Items CR-0001 and later CRs retired (verified)
Emergency checkbox, department approval wording, retired roles, volume (m3) checks: no remaining references in the screens read (§4.4, §4.8). The `PriorityBadge` still accepts an `emergency` prop (`ui.jsx:45-51`); no screen passes it in the files searched. Remove the dead code with the next UI task.

## 6. CR-09 check: the error and warning pattern
The pattern (`components/feedback`): `Field` (label, hint, `aria-invalid`, `aria-describedby`, inline error), `Banner` (info, success, warning with `role="status"`, error with `role="alert"`, icon plus text, dismiss), `ApiError` (server message, reference code, focus on mount for form submits), `ErrorState` (page-level, "Coba lagi"), `LoadingState`, `EmptyView`, `QueryState`, and `Dialog` (focus in, Tab trapped, Escape, focus returned, `dirty` guard on backdrop). It is well designed: colour is never the only signal, messages are Indonesian from the server envelope, focus is managed. The `Dialog` keyboard model is covered by `Dialog.test.jsx`.

| Screen group | Uses the pattern | Gap |
|---|---|---|
| Admin users, user detail, role requests, locations, location detail and form, change password | Yes (`Field`, `ApiError`, `Banner`, `QueryState`, `Dialog`) | none seen |
| Requests list, request form, request detail, queue | Yes (`ErrorState` with retry, `Banner`, `Field`) | Item and stop rows (UXR-015) |
| Plan list, plan builder, plan detail, plan change form, order pool, constraint panel | No (`ui.jsx` `Alert` or bare `Notice`; no retry, no reference code) | UXR-003 |
| Fleet lists, forms, detail, readiness, schedule | No (`Alert` or `<span class="text-red-600">`; fields not linked) | UXR-003, 044 |
| Monitoring, reports | No (bare red text) | UXR-003, 051, 061 |
| Dashboard | No error state at all | UXR-049 (major) |
| ERP sync and connection | Partly (`role="alert"` set explicitly on some `Alert`s, no retry, no reference code) | UXR-003, 044 |
| Login | `Alert` with `role="alert"`, message shown, no link to fields | UXR-011 |
| Field PWA | Own pattern: `role="alert"` paragraphs with text, offline banner, queue conflict cards; Indonesian | UXR-062 only |

Warning versus error: the shared `Banner` uses amber with an alert icon and `role="status"` for warnings and red with an x-circle and `role="alert"` for errors, so the two are distinguishable without colour. The plan builder follows this in spirit (the constraint panel lists violations and a warning needs an explicit acknowledgement checkbox, `PlanBuilder.jsx:419-423`), which is a good pattern worth keeping. `Alert` in `ui.jsx` gives `role="alert"` to errors only when `tone="error"` and callers sometimes override it; the two components should be merged into one.

## 7. Accessibility summary against WCAG 2.2 AA
| Principle | Status | Main gaps (ids) |
|---|---|---|
| Perceivable | Partly met | Contrast of `slate-400` text and placeholders (UXR-008), icon-only controls (UXR-055), 11-12 px essential text (UXR-009), placeholder-only labels on phones (UXR-017, 056), colour-only chip state (UXR-024) |
| Operable | Mostly met | Focus not managed on route change (UXR-005); tabs misuse on the requests filter (UXR-052); chart bars as 90 tab stops (UXR-050); small arrow buttons (UXR-033); focus obscured by sticky bars (UXR-054); bell popup semantics (UXR-053) |
| Understandable | Mostly met | Failure shown as empty (UXR-049); raw `error.message` without retry (UXR-003); errors not linked to fields (UXR-044); static English title and `lang` before mount (UXR-059); mixed-language strings (UXR-057) |
| WCAG 2.2-only | Mostly met | 2.4.11 focus not obscured: no `scroll-padding` (UXR-054, needs run); 2.5.7 dragging: a typed and keyboard path exists for cylinders (fixed, UXR-026); 2.5.8 target size: `btn-sm` is about 26 px (passes 24), arrow and remove buttons borderline (UXR-033), chart bars fail (UXR-050); 3.3.7 redundant entry: met (location master, UXR-019); 3.3.8 accessible authentication: met, paste allowed, no cognitive test, password managers work (`autoComplete` set on both logins) |
| Robust | Mostly met | Tabs misuse (UXR-052); `aria-haspopup` on a non-menu (UXR-053); nested button in label (UXR-062) |

What passes and should be kept: captions and `scope="col"` on every data table except the reports table, skip link, visible global focus ring (`index.css:75-79`), modal mobile menu with `inert` background and focus return (`Layout.jsx:62-73,207,242`), `aria-pressed` filters, `aria-live` result counts (`PlanList.jsx:104`, `FleetVehicles.jsx:81`, `ScheduleBoard.jsx:81`, `OrderPool.jsx:105`), the order pool cards (44 px, arrow keys, labelled group), the location combobox, `Dialog` (focus trap, Escape, return focus, dirty guard), step and tracker state in sr-only text, progress bars with names, no colour-only status badges (text label always present), schedule clash states with text ("Bentrok", "Peringatan", dashed draft), and the field app's 48 px targets.

## 8. To confirm when the app is run (first follow-up, with screenshots as `UXR-nnn.png`)
1. Rendered contrast of `slate-400` text and placeholders (UXR-008) and of the chart focus ring (UXR-050).
2. The exact text a wrong password shows on the office login (UXR-010) and that no page reload happens.
3. Skip link and `#main` focus in Chrome and Safari (UXR-005); a tab walk past a sticky bar (UXR-054).
4. 360 px: request form cargo rows (UXR-017), plan builder trip cards (UXR-056, 029), schedule board scroll, ERP run list indentation (`px-12`, `ErpSync.jsx:157-185`), notification panel width, the screens read by pattern only (see "Limits").
5. Dashboard with the API stopped (UXR-049) and every list with the API stopped (UXR-003).
6. Axe or equivalent scan on each screen; none is installed in `frontend/node_modules` and no dependency was added.
7. Field PWA at 360 px: trip detail, stop (photo, signature), queue conflict cards, assist.

## 9. Go-live summary
- **Blockers: none.**
- **Major (fix before go-live, or record an owner exception):** UXR-001 (error boundary), UXR-008 (low-contrast text), UXR-049 (dashboard hides failures).
- **Minor and cosmetic:** can ship; group them with the screen they sit on. Highest value: UXR-003 and 044 (one change to adopt `components/feedback` everywhere), UXR-004 (session expiry message), UXR-020, 022, 023 (queue), UXR-030, 031 (plan builder), UXR-045 (confirm before retiring a vehicle).
- The screens read by pattern only (see "Limits") have no blocker found but are not cleared; a visual pass (§8) is recommended before the sign-off.

## 10. Suggested sequence
| Priority | Items |
|---|---|
| Before go-live | UXR-001, 008, 049; UXR-003 with 044 as one task (move remaining screens to `components/feedback`, merge `Alert` into `Banner`) |
| With the screen they sit on | Queue 020, 022, 023; builder 029-032, 056; request form 015, 017, 018; session 004; shell 005, 054, 055, 053 |
| Backlog | Cosmetic items |

## Change Log
| Version | Date | Change | By |
|---|---|---|---|
| 0.2 | 2026-12-22 | T-088: re-review of every implemented screen at main e51ec38 (source, no run): 15 v0.1 findings marked Fixed with evidence, 33 kept (re-rated to blocker/major/minor/cosmetic), 15 added (UXR-049 to 063), CR-09 pattern check (§6), go-live summary (§9). Open: 0 blocker, 3 major, 23 minor, 22 cosmetic | ui-ux-designer |
| 0.1.1 | 2026-12-10 | v0.2 review fixes (frontend-engineer S4 review): measured against WCAG 2.2 AA (2.2-only criteria row added); UXR-015 downgraded to Medium; UXR-013, 027 and 035 marked as missing features rated High under the contradicts-requirement rule; counts now 10 High, 27 Medium, 11 Low | ui-ux-designer |
| 0.1 | 2026-12-10 | Initial heuristic and accessibility review of implemented screens from source (NFR-012) | ui-ux-designer |
