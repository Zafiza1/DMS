# T-055 Security Review: Locations API (API-SPEC 5.4a)

Reviewer: security-engineer (independent; did not build). Date: 2026-12-12. Branch `feat/T-055-locations-api`, commit `4ac0059` (graphify commit `c8e5fc0` ignored).
Scope: `git diff origin/main...HEAD -- backend`. Checked against SECURITY-PLAN 5.1 / 8.1 / 6.1, API-SPEC 4, 4a, 5.4a, DATABASE-SCHEMA locations (migration 010/013), T-041 security review F8.

## Verdict: APPROVE WITH CHANGES

No exploitable authorisation bypass, IDOR, mass-assignment or injection was found. Every route matches the SECURITY-PLAN 5.1 matrix. Four small changes are required before merge (F1, F2 are documentation/audit completeness; F3, F4 are low-risk hardening). None needs a redesign.

Evidence run:
- `php -d memory_limit=2G artisan test --filter=LocationApi`: 23 tests, 17 passed, 6 skipped (PG-only), 0 failed, 261 assertions.
- Not re-run: ci/pg.sh and the full suite (builder evidence: SQLite 738/0, pgsql 72/0, full PG 735/0). I read all 19 changed files in full.

## Authorisation matrix (checked against PermissionCatalogue and SP 5.1)

| Route | Gate | SA | Manager | Supervisor | dist_admin | driver/helper |
|---|---|---|---|---|---|---|
| `GET /locations`, `GET /locations/{id}` | `location:view` | Y | Y | Y | Y | 403 |
| `POST /locations` | `location:manage` | Y | 403 | Y | 403 `LOCATION_CREATE_RESTRICTED` | 403 |
| `PATCH /locations/{id}` | `location:manage` | Y | 403 | Y | 403 | 403 |
| `POST /requests/{id}/locations` | `request:enter` + own + `draft`/`revision` | 403 | 403 | 403 | Y | 403 |
| `POST /locations/migrate-from-requests` | `location:manage` and role `super_admin` | Y | 403 | 403 | 403 | 403 |
| `DELETE` anything | no route | 405 | 405 | 405 | 405 | 405 |

`location:view`/`manage` come from `PermissionCatalogue.php:43-44` and equal SP 5.1 line 215-216. Policy methods also require `is_active`. Drivers and helpers hold neither permission, so the web API is closed to them (they use the field token ability anyway). `test_every_role_gets_the_matrix_outcome` and `test_request_route_refuses_wrong_state_owner_and_role` assert this for all six roles.

## Findings

### F1 (Medium, documentation and audit completeness): location audit events are not in SECURITY-PLAN 8.1
`LocationService.php:396,447,450` and `LocationMigrationTool.php:84` write `location.created`, `location.created_via_request`, `location.updated`, `location.deactivated`, `location.reactivated`, `location.migrated_from_requests`. SP 8.1 has no Locations row (the Fleet row lists `crew.created/updated` etc.). Builder issue 3 is confirmed as a real gap. The implementation is right (writes are in the same transaction as the change, actor and IP come from AuditLogger, before/after are non-PII); the plan is what is missing.
Required fix: add a row `Locations: location.created, location.created_via_request, location.updated (contact_changed flag, no contact values), location.deactivated, location.reactivated, location.migrated_from_requests (counts)` to SP 8.1 in the same PR, and note it in the T-055 handoff.

### F2 (Low, audit): migration audit is written after the transaction commits, and per-row identity is lost
`LocationMigrationTool.php:56-84`: the rows are inserted in `DB::transaction` but `AuditLogger::record('location.migrated_from_requests', ...)` runs after it. If the audit insert fails the locations exist unaudited (SP 8.2 requires the audit row in the same transaction as the mutation). The audit payload has only counts, so which codes were created cannot be told from the log (rows are traceable only via `source = migration`, `created_by`).
Required fix: move the `AuditLogger::record` call inside the transaction closure, and add the first and last created code (or the list of codes when under about 200) to the payload. Also consider auditing a dry run is NOT needed (read only); leave as is.

### F3 (Low, data minimisation): `access_notes` and `erp_partner_code` are copied into audit before/after
`LocationService.php:342` (`AUDITED`). Contact name and phone are correctly excluded (flag-only `contact_changed`), which satisfies SP 8.1 "non-sensitive fields" for PII. `access_notes` is free text up to 2000 chars and in practice holds gate codes, guard instructions and site safety remarks; the audit log is readable by Manager (`audit:view`), who is not a `location:manage` holder and sees contacts only through the resource. Treat as Confidential: log `access_notes_changed: true` instead of the value, exactly like contact.
Required fix: remove `access_notes` from `AUDITED` and emit a `access_notes_changed` flag. (Address and `erp_partner_code` are fine to keep.)

### F4 (Low, input and abuse): the request route lets `dist_admin` set `erp_partner_code` and acts as an ERP-code existence oracle
`LocationFormRequest.php:163`, shared with `StoreRequestLocationRequest`. API-SPEC 5.4a says "same body as POST /locations", so this is spec-compliant, but the Admin path is the one with no master-data curation: an Admin can bind a new active shared location to an ERP partner code (the key the ERP sync and PC-07 "unknown location" anomaly logic would later trust), and the `unique` rule plus `erpCodeTaken` message tells any `request:enter` holder whether a given ERP code is already in use. Impact is low (Admin already enters ERP-like requests, a Supervisor can edit the row), but it is a trust column set by the least-curated writer.
Required fix (minimal): in `StoreRequestLocationRequest::rules()` make `erp_partner_code` `prohibited` (Supervisor sets it later with PATCH), and note the API-SPEC deviation in the doc issues. If the product owner wants it kept, record the decision in the handoff; this is then ACCEPTED RISK, not a blocker.

### F5 (Info): contact data is returned to every `location:view` holder and in bulk through the typeahead
`LocationResource.php:24-25`. SP 5.1 gives `location:view` to SA, Manager, Supervisor, dist_admin, and the builder's comment is right that a stop picker needs the contact. Residual: any of the four roles can page the whole master list with contacts (`limit` max 100, cursor), and `GET /locations*` has no throttle (the API has no global limiter either; same state as fleet). T-041 F8 / Q-S7-3 (contact retention of a requester's contact as shared master data) is still open and the tool correctly does NOT copy contacts from stops (`LocationMigrationTool.php` header). No change required for T-055; record against Q-S7-3 that contacts are readable by Manager and dist_admin, and consider `throttle:120,1` on the two GETs in a later hardening task.

### F6 (Info): route binding runs before authorisation on `POST /requests/{id}/locations`
A foreign request id answers 403 and an unknown id 404, so a `request:enter` holder can tell whether a UUID exists. Ids are unguessable v4/v7 UUIDs, `whereUuid` returns 404 for anything else, and the same pattern exists on `/requests/{id}`. Not worth changing.

## Items verified clean

- **IDOR on the request route**: `LocationPolicy::createFromRequest` (`LocationPolicy.php:41-47`) requires `is_active`, `request:enter`, `requester_user_id === user->id` and raw status in `draft`/`revision`. Raw read is correct: the status enum has no Draft yet (T-056), and `getRawOriginal` avoids an enum cast error. Other users' requests, submitted requests and all other roles are 403 (test lines 95-108). Small TOCTOU between the status check and insert is harmless (the location is a master row; only `created_via_request_id` is recorded).
- **Builder issue 1 (supervisor on the request route)**: the code follows SECURITY-PLAN, which wins. In SP 5.1 the supervisor holds neither `request:enter` nor operational request-entry rights, and the SoD design (SA must hold none of the operational permissions, supervisor does not enter requests) depends on that. The code correctly refuses supervisor; API-SPEC 5.4a "(also `supervisor`)" is the document to correct, since supervisor already has `POST /locations`. DECISION: change API-SPEC, not the code.
- **Builder issue 5 (migrate tool by role check)**: ACCEPTED. SP 5.1 line 216 names "SA only" for this one route and defines no `location:migrate` permission; the check (`LocationPolicy.php:50-53`) requires both `location:manage` and the `super_admin` role, so it cannot widen. A new permission would add catalogue and role-table churn for a one-time tool. Condition: add one sentence to SP 5.1 that the route is guarded by role, not permission, so a future permission audit (ST tests) does not flag it. Throttle `3,1` and idempotent `insertOrIgnore` are adequate.
- **Mass assignment and trust columns**: `source`, `created_via_request_id`, `created_by`, `updated_by`, `migration_key` were removed from `$fillable` (`Location.php`) and are set with `forceFill` from the actor and route (`LocationService.php:386-393`, `439`). `is_active` is forced true on create and only accepted on PATCH. `code` is `prohibited` on PATCH and `unset` on the request route. Validated data only is passed (`$request->validated()`), so unknown keys never reach the model. `test_patch_cannot_change_code_or_trust_columns` covers it. Note `preventSilentlyDiscardingAttributes` would throw on a stray key only if it passed validation, which none can.
- **Reserved prefixes (T-041 F8)**: `LOC-M-`, `LOC-R-`, `LOC-T-` are refused case-insensitively (code is upper-cased in `prepareForValidation` first, `LocationFormRequest.php:187`); regex anchors and the 30-char cap match the column. Generated codes use their own sequences; the tool never touches `LOC-M`. Stops keep free text; `SelectableLocation` only checks existence and active state and is not wired until T-056.
- **LIKE injection**: the term is normalised, `%`, `_` and the escape char `!` are escaped, bound as a parameter, with `escape '!'`; column names are a fixed list. `q` max 100, `limit` max 100, filters validated (`type` enum, `active` in `0,1`). Leading-wildcard scan on four columns is a performance matter only at large volume (note for a trigram index).
- **Duplicate-check disclosure**: `POSSIBLE_DUPLICATE` returns id, code, name, address, isActive of matches (`LocationService.php:479`). Every caller able to reach it (`location:manage` or `request:enter`) also holds `location:view` (all four web roles), so nothing new is exposed, and contacts and notes are not included. Capped at 10 matches (200 scanned).
- **Error shape**: `LocationProblem::render` emits fixed Indonesian messages and codes; the unique-violation handler maps by `str_contains(message, 'erp_partner_code')` but never echoes the driver message. Non-uuid ids on `show`, `update` and the request route give 404 via `whereUuid`. Validation 422 carries Laravel's `errors` key like the rest of the API. A 403 refusal is not written as `security.denied` (SP 8.1 last paragraph), but no route in the codebase does that yet (grep finds none), so it is a platform-wide gap, not a T-055 one.
- **Race on unique code**: pre-check plus `UniqueConstraintViolationException` catch, transaction wraps the insert, request path uses `CodeSequence::next('LOC-R')`. The unique index is the final arbiter; update locks the row (`lockForUpdate`) before the before/after snapshot, so audit before values are not racy.
- **Throttles**: 60/min per user on writes, 3/min on migrate (key prefixes set), 10/min login unchanged. Adequate for the SR input-abuse rows.
- **Audit content**: created, updated, deactivated, reactivated, migrated all recorded in the same transaction (except F2); no contact name or phone ever enters a payload; `contact_changed` flag only.
- **Migration tool data handling**: creates only, `type = other`, contacts and time windows not copied, coordinates range-checked, `name` capped at 200, `source = migration`, key equals migration 013 (test `test_migrate_tool_agrees_with_migration_013`). It loads all unlinked stops into memory (`groups()`), acceptable for a one-time SA tool at the expected volume.

## Summary of required changes

| ID | Severity | Fix |
|---|---|---|
| F1 | Medium | Add Locations row to SP 8.1; correct API-SPEC 5.4a supervisor wording; SP 5.1 note that migrate is role-guarded |
| F2 | Low | Move migration audit into the transaction; include created codes |
| F3 | Low | Do not log `access_notes` values; log a changed flag |
| F4 | Low | Make `erp_partner_code` prohibited on the request route (or record accepted risk) |

F5 and F6 are information only. After F1 to F4 no re-review is needed beyond the author's updated test evidence.
