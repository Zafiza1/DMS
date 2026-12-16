# T-067 security and QA review (day-of readiness, FR-025a)

Reviewed commits 3e88c10 and 090190b on feat/T-067-day-of-readiness. Independent reviewer; no product or test code changed.

## Security verdict: APPROVE WITH CHANGES

No High finding. SoD checks (SOD-05, SOD-18) are enforced server-side per user and record, under row locks, by permission read fresh from the DB. Every INSERT/UPDATE/lock the code issues has a grant for `dms_app` in origin/main `deploy/db/grants.sql` (trips SIUD, distribution_plans SIU, vehicles SIU, vehicle_blocks SIU, trip_checklists SI, trip_checklist_results SI, trip_check_ins SI, trip_loading_checks SIU, checklist_items SIU, checklist_item_changes SIU, notifications SIUD, audit_logs SI); the code never UPDATEs an SI-only table. Audit rows are written inside the same transaction; audit payloads hold ids, codes and flags, no phone/KTP/SIM.

## QA verdict: APPROVE WITH CHANGES

Targeted run: `phpunit --filter='Readiness|StartGate|LoadingCheck|Checklist|CheckIn|MultiRoleSod|Rbac|Matrix|ErrorCatalogue'` gives 414 tests, 379 passed, 35 skipped (PG-only), 8 incomplete, 0 failures. Named tests of the T-067 trace block all exist. RBAC matrix rows exist for all 6 new routes. Error codes are in ErrorCatalogue, lang/id/errors.php and API-SPEC.

## Findings

### F1 Medium (QA, acceptance gap): no Supervisor-cleared `not_ready` flag for failed non-critical items
Backlog T-067 block: "Failed non-critical item creates a Supervisor-cleared `not_ready` flag." `ChecklistSubmitService.php:70-86` only sets `has_failed_noncritical`; `TripReadinessWarning` / `trip_readiness_warnings` (granted SIU) is not referenced by any Readiness code (`git grep` finds only the model). StartGate returns a warning string only; nothing a Supervisor can clear. Fix: create the warning row in the submit transaction, expose and clear it (or record an explicit Decision that the gate warning replaces it), with a test.

### F2 Low: readiness actions do not require an active plan or non-draft trip
`CheckInService.php:36-39` and `ChecklistSubmitService.php:45-48` refuse only terminal statuses or a set `actual_depart_at`; a Draft/Planned trip of a draft or cancelled plan can be checked in or have a checklist submitted. `StartGate::evaluate` (StartGate.php:33-66) does not assert plan Active / trip status, relying on the T-074 caller. Fix: require plan Active (as LoadingCheckService does, :40) in check-in and submit, and document the caller contract or add the trip-status reason to evaluate.

### F3 Low: concurrent template edits can 500 instead of 409
`ChecklistTemplateService.php:60` `lockForUpdate()` on a missing item locks nothing; two concurrent creates of one key, or two concurrent proposals on one item (`uq_cic_pending`, :164/:184), raise a unique violation (23505) that aborts the PG transaction and is not mapped to `CRITICAL_CHANGE_NEEDS_MANAGER`/`CONFLICT`. Fix: catch UniqueConstraintViolationException in a savepoint and map it.

### F4 Low: submit service accepts duplicate keys and unvalidated answers
`ChecklistSubmitService.php:58-60` collapses duplicate keys (last wins) although the message says "exactly once"; note length and `ok` type are not validated in the service. No route exists yet (T-074 pipeline); the request validator there must enforce unique keys, boolean ok and note max length. Fix: reject duplicates in the service.

### F5 Low: TripCargo trusts JSON ids
`TripCargo.php:29-40` passes `request_item_id` strings from `planned_qty` JSON to `whereIn('id', ...)` without a uuid check (22P02 on PG for a malformed value) and fails open (no class means no loading check) when planned_qty is empty or malformed. Fix: filter ids with `Str::isUuid`; treat unparseable lines as requiring a check.

### F6 Info: items outside this commit's reach
- Start gate is not wired to any route (no `actual_depart_at` writer exists), so no bypass today. T-074 must call `evaluate($trip, $actor)` under the trip lock and test double start.
- Own check-in (field token, device binding, field_event_id idempotency) is service-only; the web route covers on-behalf by `readiness:record-on-behalf`. Device binding must be enforced in T-074. Idempotency in the service is sound (re-check under trip lock, savepoint around the unique violation, `created=false`).
- `CheckInService` does not check `crew_members.is_active` of the member.
- SOD-05 relies on `plan.*` audit rows (`plan.created/updated/submitted/approved/changed/trip_assigned`); `plan_change.requested` rows are on the change entity, so a pure requester is not counted (the approver is, via `plan.changed`). Acceptable per spec; note it.
- Loading-check `note` (free text, max 1000) is copied into the audit payload; same treatment as other free-text notes.

## SoD verification summary
- Loading check: created_by, submitted_by and every `plan.*` actor refused with SOD_LOADING_CHECK, evaluated on the locked plan after a fresh permission read, so Supervisor+plan:build and Supervisor+Manager-approver are refused (tests present). Plan Active and trip membership validated; second supervisor serialised by the plan lock.
- Template: requester cannot confirm (service and DB CHECK); confirm needs `readiness:checklist-confirm`; Super Admin holds neither; critical flip, deactivating a critical item and non-default new items go pending; label/sort edits immediate; weakening via second route not possible (one pending change per item).
