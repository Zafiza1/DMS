# UX Review 0001: Heuristic and Accessibility Review of Implemented Screens

| Field | Value |
|---|---|
| Document ID | UX-REVIEW-0001 |
| Version | 0.1 |
| Author | ui-ux-designer |
| Date | 2026-12-10 |
| Requirement | NFR-012 (CR-0001 CR-11) |
| Method | Static review of the frontend source (`frontend/src`, React + Vite + Tailwind): reading each screen and shared component, applying Nielsen's 10 heuristics (H1..H10) and WCAG 2.2 AA (the project target; the 2.2-only criteria 2.4.11, 2.5.7, 2.5.8, 3.3.7 and 3.3.8 are checked explicitly in §6). No application was run and no dev server was started. |
| Screens in scope | Login, Daftar request (`Requests.jsx`) and the request form (`RequestForm.jsx`), Antrian (`Queue.jsx`), Penyusun rencana (`PlanBuilder.jsx` + `components/plan/*`), Daftar rencana (`PlanList.jsx`), Detail rencana (`PlanDetail.jsx`), Fleet (`FleetVehicles.jsx`, `FleetVehicleForm.jsx`, `FleetCrew.jsx`), shared shell (`Layout.jsx`, `ui.jsx`, `api/client.js`) |
| Screenshots | Not included: the review is from source. Add them to a `docs/design/ux-review-0001/` folder named `UXR-nnn.png` when the app is next run, then fill the "Screenshot" column of §4. Findings marked "needs run" below must be confirmed visually at that time |
| Status | Draft — findings for the sprint plan; the product owner adds the points management found confusing (OQ-6) |

## 1. Summary
- 48 issues: **10 High, 27 Medium, 11 Low** (UXR-015 downgraded to Medium after the frontend-engineer review; UXR-013, 027 and 035 are missing features rated High under the "contradicts an approved requirement" rule).
- The code is good on structure: semantic tables with captions, labelled inputs on most screens, `aria-live` result counts on lists, a skip link, a modal mobile menu with focus handling, URL-held filters on the queue and fleet list, cursor pagination, and clear next-step text on the plan detail. The review concentrates on what is missing or inconsistent, not on rewriting what works.
- Cross-cutting causes of most issues: (1) the UI is entirely in English while the requirement is Indonesian everywhere; (2) errors are shown from `error.message` with no mapping, no retry and no error boundary; (3) form errors rely on red borders and on the browser's own validation bubbles; (4) lists beyond the queue have almost no filters; (5) the plan builder moves a whole request at a time.
- Fix plan: High and Medium issues become S8 tasks (traceable by UXR id). Low issues are fixed together with the screen they sit on. The target design for each fix is in UI-UX.md v0.2 (section numbers given in the "Fix" column).

## 2. Severity scale
| Severity | Meaning |
|---|---|
| High | Blocks or misleads a key task, risks losing data, fails WCAG A/AA in a way that stops some users, or contradicts an approved requirement |
| Medium | Slows or confuses a user, or fails an AA criterion with a workaround |
| Low | Polish, minor inconsistency, small AA risk with an easy workaround |

## 3. Counts
| Area | High | Medium | Low | Total |
|---|---|---|---|---|
| Global (shell, errors, a11y) | 3 | 5 | 1 | 9 |
| Login | 1 | 0 | 2 | 3 |
| Daftar request and form | 2 | 5 | 0 | 7 |
| Antrian (queue) | 0 | 4 | 2 | 6 |
| Penyusun rencana | 2 | 5 | 2 | 9 |
| Daftar and detail rencana | 1 | 4 | 2 | 7 |
| Fleet | 1 | 4 | 2 | 7 |
| **Total** | **10** | **27** | **11** | **48** |

Heuristics: H1 visibility of system status, H2 match with the real world, H3 user control and freedom, H4 consistency and standards, H5 error prevention, H6 recognition rather than recall, H7 flexibility and efficiency, H8 aesthetic and minimalist design, H9 help users recognise, diagnose and recover from errors, H10 help and documentation. WCAG references are to success criteria (SC).

## 4. Findings
Evidence is `file:line` under `frontend/src/`. "Fix" cites UI-UX.md v0.2 sections.

### 4.1 Global (shell, errors, accessibility)
| ID | Screen | Heuristic | Severity | Evidence | Issue | Fix |
|---|---|---|---|---|---|---|
| UXR-001 | All | H9 | High | `main.jsx:11-21` | No error boundary: a rendering error leaves a blank page with no way to recover (NFR-010 requires a global boundary with reload). | `ErrorBoundary` with "Terjadi kesalahan pada tampilan" and reload (§6.1) |
| UXR-002 | All | H2, H4 | High | `Login.jsx:50-60`, `Layout.jsx:38-58`, `labels.js:9-136`, every page title | All labels, hints, statuses and messages are English; CR-09/CR-11 require consistent Indonesian. Terms also vary by screen (e.g. "Reject", "Send back", "Reject to draft"). | Glossary and Indonesian strings in one module (§7); no English literals in components |
| UXR-003 | All lists, plan builder, forms | H9 | High | `Requests.jsx:30`, `Queue.jsx:229`, `PlanList.jsx:61`, `FleetVehicles.jsx:80`, `FleetCrew.jsx:63`, `PlanDetail.jsx:51,328`, `PlanBuilder.jsx:71`, `FleetVehicleForm.jsx:193,245,282`, `api/client.js:36` | The UI prints `error.message` from the API, falling back to `HTTP 500`. Users can see raw or English text, and no screen offers "Coba lagi"; the queue disables retries for 4xx/5xx (`Queue.jsx:89`). 403, 409, 422, 429 and 5xx are not told apart (NFR-009). | One error mapper with the exact messages and retry action (§6.3); API client throws typed errors |
| UXR-004 | Session handling | H9, H3 | Medium | `api/client.js:27-31` | Any 401 hard-reloads to `/login` with no message and forgets the page the user was on; unsaved work is lost without a word. | "Sesi Anda berakhir" notice and return to the same page after login (§6.3) |
| UXR-005 | App shell | H4 (2.4.3) | Medium | `Layout.jsx:121,144`, `App.jsx:36-62` | After a route change focus stays where it was and nothing is announced; the skip link targets `#main` that is not focusable (`<main>` has no `tabIndex=-1`) in some browsers (needs run). | Focus the page heading on navigation; make `main` focusable (§5.2 item 11) |
| UXR-006 | Status badges, disabled controls | H10 (1.4.13) | Medium | `ui.jsx:41,49`, `Queue.jsx:301`, `RequestForm.jsx:296` | Explanations such as what a status means or why a checkbox is disabled are in `title` attributes only: not available on touch or keyboard focus. | Visible text or a focusable help control (§3.2, §5.2 item 7) |
| UXR-007 | Request detail | H4, H5 | Medium | `RequestDetail.jsx:249,257` | Destructive actions use the browser `confirm()` ("This cannot be undone") while the plan screens use inline forms: inconsistent, unstyled, English. | `ConfirmDialog` pattern (§6.1, §6.2) |
| UXR-008 | All | H8 (1.4.3) | Medium | `Layout.jsx:83` (group titles `text-slate-400`), `index.css:55` (placeholders `slate-400`), `FleetCrew.jsx:87` (inactive rows `text-slate-400`), `Queue.jsx:322` | `slate-400` text on white is about 2.6:1, below 4.5:1; inactive crew rows and sidebar group labels are unreadable for low-vision users. | Minimum `slate-600` for text and placeholders (§5.2 item 2) |
| UXR-009 | All | H8 (1.4.4) | Low | `index.css:76-80`, `Queue.jsx:147-206`, `TripCard.jsx:88-100` | Essential information (field hints, buttons `btn-sm`, trip load text, filter labels) is `text-xs` (12 px); dense on phones. | 14 px minimum for essential text; 16 px in the PWA (§5.1) |

### 4.2 Login
| ID | Screen | Heuristic | Severity | Evidence | Issue | Fix |
|---|---|---|---|---|---|---|
| UXR-010 | Login | H9 | High | `Login.jsx:20-24` with `api/client.js:27-30` | A wrong password returns 401; the client treats it as an expired session, sets the location to `/login` (a reload of the same page) and throws "Unauthenticated". The inline error is lost or flashes. Users cannot tell they typed the wrong password. | A 401 from the login call is a credential error: "Email atau kata sandi salah." inline, no redirect (§6.3) |
| UXR-011 | Login | H7, H10 | Low | `Login.jsx:53-58` | No show-password toggle and no "who to contact" line; inputs are not linked to the alert (`aria-describedby`, `aria-invalid`). The 429 text is static ("wait a minute", `Login.jsx:23`) instead of a countdown. | Show-password control, "Hubungi Super Admin" help, countdown (§6.3) |
| UXR-012 | Login | H2 | Low | `Login.jsx:40` | Marketing bullets describe a requester-led flow ("Submit and track distribution requests") that CR-0001 retires; the left panel is hidden below 1024 px so phone users never see it. | Replace with neutral text or remove |

### 4.3 Daftar request and request form
| ID | Screen | Heuristic | Severity | Evidence | Issue | Fix |
|---|---|---|---|---|---|---|
| UXR-013 | Daftar request | H7, H6 | High (missing feature; High under the contradicts-requirement rule, FR-009) | `Requests.jsx:14-17,39-66` | No filter or search (FR-009) and a fixed `limit=50` with no pagination component: older requests cannot be reached. The queue has filters but is a different screen with a different purpose. | SCR-02a (§3.2) |
| UXR-014 | Daftar request | H2 | Medium | `Requests.jsx:34-37`, `labels.js:11-13,28-29`, `RequestForm.jsx:174` | Copy says "Your department head approves it" and statuses mean department approval; CR-02 removed that step, so users are told a process that no longer exists. | Copy and status labels per §4 and §7 |
| UXR-015 | Request form | H9 (1.4.1, 3.3.1) | Medium | `RequestForm.jsx:164-165,281-293` | Field errors are a red border (`border-red-400`) only; cargo lines and stops have no message under the field, only an entry in the top summary. Errors are shown only after the server answers, so users get no help while typing. Colour alone marks the field. | Inline message with icon, `aria-invalid`, summary with links, client checks first (§6.1) |
| UXR-016 | Request form | H5 | High | `RequestForm.jsx:154-155` | On submit, cargo lines without a description and stops without a name are silently filtered out: a user who typed quantity and weight but forgot the description loses the line and gets no warning. | Error "Deskripsi muatan wajib diisi" on the line; never drop data silently (§3.1) |
| UXR-017 | Request form | H6 (1.3.1, 3.3.2) | Medium | `RequestForm.jsx:266-293` | Below 768 px the column header row is hidden; the inputs have only `aria-label` and a placeholder ("0", "kg", "m3") that disappears once typed, so sighted users on a phone cannot tell which box is weight or unit. | Visible labels per field on small screens (§3.1) |
| UXR-018 | Request form | H3, H5 | Medium | `RequestForm.jsx:365-371,367` | Only "Submit"; no save draft (v0.1 SCR-01 promised draft and autosave), Cancel uses `navigate(-1)` and discards edits with no confirmation. | Draft status, autosave, leave dialog (§3.1) |
| UXR-019 | Request form | H6, H7 | Medium | `RequestForm.jsx:326-334` | Every stop is typed as free text (name, address, contact) per request, so the same customer is retyped and spelled differently; region filters cannot work (FR-008). | Location master picker and "Tambah lokasi" (§3.1, §3.5) |

### 4.4 Antrian distribusi (queue)
| ID | Screen | Heuristic | Severity | Evidence | Issue | Fix |
|---|---|---|---|---|---|---|
| UXR-020 | Queue | H6 | Medium | `Queue.jsx:197-199` | The department filter asks the user to type an upper-case department code ("e.g. SALES"): recall, not recognition; wrong codes give an empty list. | Searchable select of departments (§3.2) |
| UXR-021 | Queue | H4 (2.5.3) | Medium | `Queue.jsx:327,330` | The button text "Review" has the accessible name "Validate DR-0102" and "Decide" is named "Decide on DR-0102": the name does not contain the visible label, so voice-control users cannot say what they see. | Name starts with the visible text (§5.2 item 5) |
| UXR-022 | Queue | H10, H1 | Medium | `Queue.jsx:301` | Why a row cannot be selected is a `title` on a disabled checkbox; disabled controls are not focusable, so keyboard and touch users never see the reason. | Visible reason under the row (§3.2) |
| UXR-023 | Queue | H3, H5 | Medium | `Queue.jsx:55,124-130` | Changing any filter or pressing "Reset filters" clears the selected requests without notice, so a planner who selected five requests and then refined a filter silently loses the selection. | Keep selection and show "(N di luar filter)" or warn (§3.2) |
| UXR-024 | Queue | H1 (1.4.1) | Low | `Queue.jsx:174-180` | Selected priority chips differ from unselected by fill colour only (`aria-pressed` helps screen readers). | Add a check icon to the selected state |
| UXR-025 | Queue | H2, H4 | Low | `Queue.jsx:33,69-81,155-161` | Label "Search location" writes the URL key `region`; typing one character silently applies nothing until a hint appears; the label, key and behaviour differ. | Separate "Wilayah" (select) and "Lokasi" (search) per FR-012a |

### 4.5 Penyusun rencana (plan builder)
| ID | Screen | Heuristic | Severity | Evidence | Issue | Fix |
|---|---|---|---|---|---|---|
| UXR-026 | Builder | H7, H3 | High | `LoadBoard.jsx:48-56,76`, `PlanBuilder.jsx:221-250,349-358` | A drop or "Load onto..." loads "as much as fits" of the whole request; the user cannot choose a quantity or move cylinders one by one (CR-14). The only way to set exact quantities is a collapsed "Adjust loaded quantities manually" section. | Per-cylinder cards, "Pindahkan N", keyboard path (§3.3) |
| UXR-027 | Builder | H7, H6 | High (missing feature; High under the contradicts-requirement rule, FR-012a) | `ShipmentsSection.jsx:156-159`, `PlanBuilder.jsx:43` | Orders reach the builder only from the queue selection (max 50) or via an "Add request" list limited to 100 with no filters; a Supervisor cannot narrow orders by department, region, cargo, date or source (FR-012a). | Order-pool filter bar and count (§3.3) |
| UXR-028 | Builder | H1 | Medium | `PlanBuilder.jsx:283` | The result of every drop or move appears in one status paragraph at the top of the page, far from the trip that changed, and is easy to miss on tall pages. | Echo the result on the changed trip and keep the status region (§3.3) |
| UXR-029 | Builder | H1, H10 | Medium | `PlanBuilder.jsx:367,393-399` | Why "Submit for approval" is disabled is a 12 px line below the button; on screens narrower than 1280 px the whole panel sits below all trips, so users scroll to find it. | Reason in visible text beside the button; summary at the top on small screens (§3.3) |
| UXR-030 | Builder | H5, H2 | Medium | `TripCard.jsx:149` | Shift is a free text box ("e.g. pagi"): "Pagi", "pagi " and "P" are different shifts, so shift overlap (FR-024a) cannot be computed reliably. | Select from the shift list (§3.3, UQ-2) |
| UXR-031 | Builder | H2, H6 | Medium | `TripCard.jsx:113-115`, `PlanBuilder.jsx:98-103` | Vehicle options are one long English string (plate, type, kg, raw cargo codes such as `pressurized_gas`, raw status "not usable") and carry no readiness (documents, blocks, FR-025). Ineligible vehicles cannot be told from eligible ones. | Readable options with readiness text; disabled with reason (§3.3, §3.10) |
| UXR-032 | Builder | H3, H5 | Medium | `PlanBuilder.jsx:376` | On a 409 the only action is "Reload the latest version (your unsaved edits are dropped)": the warning comes after the user has already lost the work. | Keep a copy of the edits and let the user re-apply (§6.3) |
| UXR-033 | Builder | H7 (2.5.8) | Low | `TripCard.jsx:181-182,211-213`, `LoadBoard.jsx:58` | The up/down/remove buttons are icon-only boxes of about 20 x 24 px; the drag grip is aria-hidden and the card is not focusable (the `Load onto...` select is the keyboard path, which is good). | 24 px minimum, 44 px on touch |
| UXR-034 | Builder | H8 | Low | `PlanBuilder.jsx:294-308` | A four-step "how to build a plan" strip stays above the work area permanently, even for experienced users. | Collapse after first use |

### 4.6 Daftar rencana and detail rencana
| ID | Screen | Heuristic | Severity | Evidence | Issue | Fix |
|---|---|---|---|---|---|---|
| UXR-035 | Plan list | H7 | High (missing feature; High under the contradicts-requirement rule, FR-012b) | `PlanList.jsx:56-59` | Status is the only filter (FR-012b asks for date range, vehicle, driver, builder, request code). A Manager looking for "plans for B 1234 CD this week" must open plans one by one. | SCR-09 filters (§3.4) |
| UXR-036 | Plan list | H6, H8 | Medium | `PlanList.jsx:76-82` | Columns are version, builder, submitted, approved; nothing about the plan's trips, date, vehicles or warnings, so triage needs opening each plan. The Manager's default filter is also invisible (`PlanList.jsx:15`). | Date, trips, vehicles, warnings columns; default shown as a chip (§3.4) |
| UXR-037 | Plan detail | H4 (2.1.1, 4.1.2) | Medium | `PlanDetail.jsx:118-127` | `role="tablist"` without arrow-key navigation or roving tabindex (ARIA tabs pattern); each tab is a separate tab stop. | Arrow keys, `tabindex` (§5.2 item 3) |
| UXR-038 | Plan detail | H4, H2 | Medium | `PlanDetail.jsx:172,194,208` | The same action is called "Reject", "Send back to the planner" and "Reject to draft"; the plan returns to draft, not rejected. | One verb: "Kembalikan ke penyusun" (§7) |
| UXR-039 | Plan detail, login, forms | H9 (3.3.1) | Medium | `PlanDetail.jsx:183,395`, `Login.jsx:54,57`, `RequestForm.jsx:192,232,250` | Validation relies on the browser's `required`/`minLength` bubbles: language and wording follow the browser, they vanish on blur, and screen-reader support varies. | Inline Indonesian messages (§6.1) |
| UXR-040 | Plan detail | H2 | Low | `PlanDetail.jsx:315,428-439` | Change summaries print terms such as `jobs: 2`, `date 2026-12-14`, `cancel trip` and `titleCase(status)`; ISO dates and internal words. | Format with the glossary and dd-mm-yyyy |
| UXR-041 | All lists | H1 | Low | `ui.jsx:144-161` | Pagination offers only Previous/Next with an optional summary that no list passes: users never see "N of M". | Count text on every list (§3.2) |

### 4.7 Fleet
| ID | Screen | Heuristic | Severity | Evidence | Issue | Fix |
|---|---|---|---|---|---|---|
| UXR-042 | Vehicle detail | H2, H8 | High | `FleetVehicleForm.jsx:127-185`, `FleetVehicles.jsx:95-100` | The vehicle page is one flat form with plate, type, ownership, capacity and cargo; no brand, model, year, documents or expiry, nothing about readiness. This is the screen management called incomplete (CR-07). The list shows a Volume column that CR-13 retires. | SCR-12 grouped page with expiry states (§3.6) |
| UXR-043 | Fleet forms | H4 | Medium | `FleetVehicleForm.jsx:133-175` vs `index.css:105-107` | Fleet forms use `text-xs text-gray-500` labels and `border px-3 py-2`, the request form uses `.field-label` (14 px, slate-700): two label styles for the same kind of form. | One field component |
| UXR-044 | Vehicle form | H9 (1.3.3, 1.4.1) | Medium | `FleetVehicleForm.jsx:194,109` | After a failed save, the only text is "Please fix the fields marked in red"; the per-field text is small red 12 px and there is no summary or focus move. | Inline messages with icons, summary (§6.1) |
| UXR-045 | Vehicle status | H5, H3 | Medium | `FleetVehicleForm.jsx:228-246` | Setting "Retired" or "Downtime" is a select plus an optional note and one button, with no confirmation; clearing Downtime needs a mandatory note and a Manager notice under FR-025a. | Confirm dialog, required note (§3.6) |
| UXR-046 | Crew list | H6 | Medium | `FleetCrew.jsx:75-83` | No SIM expiry, leave or readiness in the list; the data a Supervisor needs to assign a driver is not visible (FR-021, FR-025). | SCR-13 columns and detail (§3.7) |
| UXR-047 | Vehicle list | H6 | Low | `FleetVehicles.jsx:73-76` | "Vehicle type" is a free text filter ("e.g. Truk"); "truk" and "Truck" give different results. | Select built from existing types |
| UXR-048 | Crew list | H2 | Low | `FleetCrew.jsx:57-58` | Role filter builds labels by appending "s" to the English label (`${label}s`); not valid in Indonesian. | Static glossary labels |

## 5. Changes CR-0001 requires (not counted as issues)
These are not usability defects; they are removals and replacements the design already covers. Listed so the engineer does not keep them.
| Item | Evidence | Replaced by |
|---|---|---|
| Emergency checkbox, reason, "Only emergencies" filter, "emergency first" sort, red Emergency badge | `RequestForm.jsx:222-238`, `Queue.jsx:166,218`, `ui.jsx:49`, `labels.js:109` | Urgent reason "Kenapa urgent?" (§3.1) |
| Department approval wording and `submitted` status | `labels.js:11-13,28-29`, `Queue.jsx:17-24,264,329`, `RequestForm.jsx:174` | Draft, Menunggu validasi |
| Retired roles in menus, landing page and permissions | `Layout.jsx:36-59`, `App.jsx:26-33`, `PlanBuilder.jsx:18,67`, `FleetVehicleForm.jsx:79`, `labels.js:76-86` | Four roles (§2) |
| Volume (m3) checks and display | `LoadBoard.jsx:72`, `TripCard.jsx:42-49,91-98`, `ConstraintPanel.jsx:49`, `FleetVehicles.jsx:98,112`, `FleetVehicleForm.jsx:155-159`, `RequestForm.jsx:272,289`, `labels.js:115-117` | Weight only (CR-13) |
| Missing screens | — | SCR-10..19, SCR-20..26 |

## 6. Accessibility summary against WCAG 2.2 AA
| Principle | Status | Main gaps (issue ids) |
|---|---|---|
| Perceivable | Partly met | Text contrast (UXR-008); colour-only errors and chips (UXR-015, UXR-024, UXR-044); placeholder-only labels on phones (UXR-017); hover-only help (UXR-006); small text (UXR-009) |
| Operable | Mostly met | Tabs without arrow keys (UXR-037); focus not managed on navigation (UXR-005); label-in-name mismatch (UXR-021); small targets (UXR-033); drag has a keyboard alternative but only whole-request (UXR-026) |
| Understandable | Partly met | Language is not Indonesian and `lang` must be set (UXR-002); native validation bubbles (UXR-039); raw error text (UXR-003) |
| WCAG 2.2-only criteria | Partly met | 2.5.8 target size: icon buttons about 20 x 24 px (UXR-033) and `btn-sm` (`index.css:79`) are below 24 px spacing-free targets; 2.5.7 dragging: a non-drag path exists but only for whole requests (UXR-026); 2.4.11 focus not obscured: sticky bars at `Queue.jsx:348` and `RequestForm.jsx:365` may cover the focused control, no `scroll-padding` set (needs run, folded into UXR-029); 3.3.7 redundant entry: stops are retyped per request (UXR-019); 3.3.8 accessible authentication: met, the login fields do not block paste (`Login.jsx:54-58`), no cognitive test |
| Robust | Mostly met | Tabs pattern (UXR-037); disabled controls with explanations in `title` (UXR-022); status messages already use `role="status"` and `aria-live` correctly |

What already passes (keep): captions on every table, `scope="col"` headers, visible focus ring (`index.css:64-68`), skip link, modal menu with focus return (`Layout.jsx:19-29`), `aria-pressed` filter buttons, `aria-live` result counts, step tracker with `sr-only` state text (`ui.jsx:188`), capacity bars with a text equivalent (`TripCard.jsx:100`), and no reliance on colour for plan status badges (text label present).

## 7. Items to confirm when the app is run (screenshots)
1. Skip link and `#main` focus behaviour (UXR-005).
2. Real contrast of `slate-400` text on the actual backgrounds (UXR-008).
3. Phone view (360 px) of the request form cargo lines (UXR-017) and the plan builder column order (UXR-029).
4. What users see on a wrong password (UXR-010).
5. Keyboard walk-through of the builder with "Load onto..." (UXR-026) and tab order of the queue bar.

## 8. Sprint planning input
| Priority | Issues |
|---|---|
| Sprint 3, first | UXR-001, 002, 003, 010, 013, 016, 026, 027, 035, 042 (all High) |
| Sprint 3, with the screen they sit on | Medium issues attach to the CR task that rebuilds the screen (request form: 017-019; queue: 020-023; builder: 028-032; plan list/detail: 036-039; fleet: 043-046; global: 004-008) |
| Backlog | Low issues |

## Change Log
| Version | Date | Change | By |
|---|---|---|---|
| 0.1.1 | 2026-12-10 | v0.2 review fixes (frontend-engineer S4 review): measured against WCAG 2.2 AA (2.2-only criteria row added); UXR-015 downgraded to Medium; UXR-013, 027, 035 marked as missing features rated High under the contradicts-requirement rule; counts now 10 High, 27 Medium, 11 Low | ui-ux-designer |
| 0.1 | 2026-12-10 | Initial heuristic and accessibility review of implemented screens from source (NFR-012) | ui-ux-designer |
