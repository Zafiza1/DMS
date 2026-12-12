# T-044 Security Review: migration 018b (field app tables)

Reviewer: security-engineer (independent; did not build). Date: 2026-12-12. Branch `feat/T-044-field-tables`, commits `a303782`, `e28e185` (graphify commits ignored).
Scope: `git diff origin/main...HEAD -- backend`: migration `2026_12_05_180000_018b_create_field_tables.php`, the seven models in `backend/app/Domain/Field/Models`, the seven factories, `FieldTablesSchemaTest`, `Pg/FieldTablesPgTest`. Spec: DATABASE-SCHEMA §8, §11, §15, §18.1/§18.2; SECURITY-PLAN §4.6, SR-42..SR-49, PC-10, T-43..T-50; ADR-0006; API §5.10.

## Verdict: APPROVE WITH CHANGES

The migration matches DB §8 table for table. The controls that the schema can carry on its own are present and correct: per-user idempotency uniques, one signature per stop, the 15-minute assist bound, supervisor<>driver, `on_behalf` consistency, status/type CHECKs, no FK on `token_id`/`device_id`, RESTRICT everywhere except the two documented CASCADEs, no raw SQL from input, and a `down()` that refuses to drop tables holding rows. Five changes are required before merge. They are small, and they belong in this migration or its docblock because adding a CHECK later costs another migration. Nothing here is a vulnerability in current behaviour: there is no route, service or grant yet.

Evidence run:
- `php -d memory_limit=2G artisan test --filter=FieldTables` (SQLite): 37 tests, 25 passed, 12 skipped (PG-only), 135 assertions, 0 failures.
- Not re-run: `ci/pg.sh` (builder reports pgsql group 50/0, full PG 647/0). The PG findings below come from reading the DDL and PG semantics.
- Read: full migration, all seven models, factories, both test files, `PlanBuilder::clearStructure`, `ci/pg.sh` header, DB §8/§11/§18, SECURITY-PLAN §4.6.

## Checklist against the focus areas

| Area | Result |
|---|---|
| Idempotency uniques | `UNIQUE(user_id, client_event_id)` on events and discards, `UNIQUE(user_id, client_upload_id)` on uploads, `UNIQUE(user_id, device_id)` on devices, `UNIQUE(field_event_id)` on reviews. Per user, as ADR-0006 D6 requires. Correct, tested (23505 on PG). |
| Assist session bound | `expires_at > issued_at AND expires_at <= issued_at + 15 min` on both engines (migration:97). Correct but relative only (F3, F6). |
| supervisor <> driver | `field_assist_sessions_not_self_check` (migration:96). Correct. SOD_ASSIST_OWN_PLAN is cross-table: application. |
| on_behalf consistency | `on_behalf = (on_behalf_of IS NOT NULL)` (migration:141). Correct, fail closed if a service forgets to set `on_behalf`. "Never for start/finish" and "crew without login on the same trip" are application rules (F8). |
| FK delete actions | All RESTRICT except `field_devices.user_id` and `trip_assignment_history.trip_id` (CASCADE per DB §8.4, §8.6). Test `test_foreign_key_actions` pins the set on PG. See F1(c) and F9 for the audit-trail view. |
| Missing FKs | `token_id`, `device_id` (events, sessions), discards to events: as specified. Test pins them. Consequence for device denial in F7. |
| Mass assignment | Security columns are guarded; two exceptions (F4). Two fully guarded models throw `MassAssignmentException`. |
| PII | `device_name`, `payload`, `storage_path`, `reason_text`, `dispute_note`: no `$hidden`, and no readonly-grant plan (F4, F1(g)). Factories use fixed strings and `fake()->sentence`, no real PII. |
| SQL injection | None. DDL interpolates only internal constants (`$uuid`, `$ts`, `$limit`). No request input reaches the migration. |
| down() | Refuses on any row (migration:53-64), drop order is child first. See F10. |

## Findings

### F1 (Medium, REQUIRED): the T-046 list in the migration docblock is incomplete
Migration:19-23 lists the triggers T-046 must add. It is right for `field_events`, `field_event_discards`, `field_uploads`, `field_event_reviews`, `field_assist_sessions`. It misses the following. Put them in the docblock and in the T-046 acceptance criteria.
(a) `field_devices` and `trip_assignment_history` are "mutable by design" but not wholesale. `field_devices`: `id`, `user_id`, `device_id`, `first_seen_at` must be immutable (rebinding a device row to another user defeats device binding and the denial list). `trip_assignment_history`: only `removed_at` and `removed_in_plan_version` may move, NULL to value. This table decides TRIP_NOT_ASSIGNED versus TRIP_NOT_FOUND (an authorisation answer), so rewriting `user_id` or `assigned_at` is a privilege-relevant edit.
(b) Grants. `ci/pg.sh` gives `dms_app` default privileges on every new table, so until T-046 `dms_app` has full DML on all seven. T-046 must make `dms_app` INSERT/SELECT only on events and discards, and UPDATE (no DELETE, no TRUNCATE) on the rest. `field_devices` and `trip_assignment_history` also need no `dms_app` DELETE: revocation records are security evidence (DB §15 retention is a job run as owner). Also revoke `dms_app` DELETE on `users` and `trips`: a PG referential CASCADE runs with the owner's rights, so a user or trip delete removes `field_devices` / `trip_assignment_history` rows even when the app has no DELETE on those tables.
(c) A BEFORE DELETE trigger on `trip_assignment_history` would also block the legitimate cascade from `PlanBuilder::clearStructure` (PlanBuilder.php:137, hard-deletes trips of a draft plan). Decide explicitly: either the history table gets no delete trigger (accept cascade, see F9), or trip deletes are refused once history exists.
(d) Cross-table insert-time integrity that makes SR-45/§4.6 a database fact rather than an API promise, as a BEFORE INSERT trigger on events, uploads and discards when `assist_session_id IS NOT NULL`: `NEW.user_id = session.driver_user_id`; `received_at` between `issued_at` and `LEAST(expires_at, COALESCE(ended_at, expires_at))`. Without it the 15-minute bound constrains only the session row; the upload-after-expiry refusal is API-only (DB §8.3b says so). Recommended for T-046, not required.
(e) Review separation: a trigger that `reviewed_by <> field_events.user_id` (a recorder does not close a review of their own event) and, for assist events, `reviewed_by <> session.supervisor_user_id`. Not in the spec; raise as a design question to the architect before building.
(f) The §18.2 check "no FK to `users` has SET NULL or CASCADE except `field_devices.user_id`" is not covered by this task's PG test (it only inspects the seven tables). Make sure T-046 or the CI hardening task adds the global information_schema test; this migration adds the one exception it allows.
(g) `dms_readonly`: DB §18.2 grants by column list. The new tables add `field_events.payload`, `field_uploads.storage_path`, `field_devices.device_name`, `reason_text`, `summary`, `dispute_note`. T-046 must grant the reporting role only non-PII columns.
(h) Deployment ordering: 018b must not reach a shared environment without 021 (T-046). State it in the docblock.
Fix: edit the docblock list; add (a), (b), (c), (h) as required T-046 criteria, (d), (e), (f), (g) as recommended.

### F2 (Medium, REQUIRED): a review outcome can exist without a reviewer
`field_event_reviews` has `(reviewed_by IS NULL) = (reviewed_at IS NULL)` (migration:230) and an outcome CHECK, but nothing ties the outcome to the reviewer. A row with `review_outcome = 'confirmed'` and `reviewed_by NULL` is accepted: a decision with no attributable person, which is exactly what the review table exists to prevent (PC-10, A-08).
Fix: `CONSTRAINT field_event_reviews_outcome_reviewer_check CHECK (review_outcome IS NULL OR reviewed_by IS NOT NULL)`. Ask the architect whether `needs_review = false` must imply an outcome (`needs_review OR review_outcome IS NOT NULL`); if yes add it. Add a test on both engines.

### F3 (Low, REQUIRED): assist session lifecycle times are not ordered
Nothing stops `ended_at < issued_at`, or `driver_confirmed_at` / `driver_disputed_at` before `issued_at`. Because the 15-minute CHECK is relative to a caller-supplied `issued_at`, a service bug could also place a valid-looking window anywhere in time (past or future). The CHECK cannot anchor it (the `created_at` default is `CURRENT_TIMESTAMP`, evaluated in the PG session time zone against a `timestamp without time zone` that the app fills in UTC), so do the anchoring in code/T-046 (F1(d)).
Fix: add `CHECK (ended_at IS NULL OR ended_at >= issued_at)` and the same for the two driver columns; note in the docblock that `issued_at` must come from the server clock, never a request. Same shape for `field_devices`: `CHECK (revoked_at IS NULL OR revoked_at >= first_seen_at)` is optional.

### F4 (Low, REQUIRED): two fillable columns and no `$hidden`
- `FieldEvent::$fillable` contains `original_client_at` (FieldEvent.php:37-39). It is "kept on a resend" and must be copied by the server from the rejected original, otherwise a client can spoof the audit time of a resend. Remove it from `$fillable`.
- No model sets `$hidden`. `FieldUpload.storage_path`, `FieldEvent.token_id`/`device_id`, `FieldDevice.token_id` and `payload`/`device_name` would be emitted by any `toArray()`/`toJson()` or a careless Resource. `storage_path` must never reach a client (serving goes through an authorised route). Add `protected $hidden` for `storage_path`, `token_id`, and `token_id`/`device_id` on events; keep the explicit Resources as the contract.
Also add the two assertions to `test_security_columns_are_not_mass_assignable`.

### F5 (Low, REQUIRED): upload dimensions unbounded, `storage_path` not unique
`width`/`height` accept 0 or negative; `storage_path` can be shared by two rows (two users, or a photo row and a signature row), so one retention delete or one tombstone removes another row's file, and a path taken from the wrong source would let a row point at someone else's file (PII).
Fix: `CHECK (width > 0 AND height > 0)`; `CREATE UNIQUE INDEX uq_field_uploads_storage_path ON field_uploads (storage_path)`. Optional defence in depth for SR-47: `CHECK (width::bigint * height <= 25000000)` (on SQLite `width * height <= 25000000`); on PG a plain `int * int` would raise 22003 on overflow, which is also fail-closed. The application still validates; the CHECK is the backstop. Tests on both engines.

### F6 (Low, recommended): ordering of idempotency versus assist, and device-denial scope
Not DB defects, but the schema makes them easy to get wrong.
- `field_events.assist_session_id` and `field_uploads.assist_session_id` do not constrain the device: the session's `device_id` and the event's `device_id` can differ. Cover with F1(d) (`NEW.device_id = session.device_id`).
- `seq` gap/reorder detection (SECURITY-PLAN §4.6 condition 2) has no persisted column: `field_events` has no `seq` (DB §8.1 does not either). Only an in-batch check is possible. Raise to the architect: either accept in-batch only or add a column before the table fills.

### F7 (Low, recommended): device denial must be keyed by `device_id` alone
`field_devices` is unique on `(user_id, device_id)` with a plain index on `device_id`. DB §8.4 says a revoked device id stays denied for new tokens. A login by another user on the same `device_id` creates a second row, so a lookup by `(user_id, device_id)` would allow it. T-0xx (field login) must check `EXISTS (revoked_at IS NOT NULL AND device_id = ?)` across users. Consider a partial index `(device_id) WHERE revoked_at IS NOT NULL` in the migration. Test on login, not here. Note this is detective only against a hostile client (client-generated id, accepted A-04).

### F8 (Low, recommended): SR-46 "never for start/finish" has a row-local CHECK available
`on_behalf = true` with `type IN ('trip.start','trip.finish')` is row-local, so the table can carry it. A rejected attempt may still need to be recorded, so scope it: `CHECK (NOT on_behalf OR status <> 'accepted' OR type NOT IN ('trip.start','trip.finish'))`. Needs the architect's OK since DB §8.1 does not list it; otherwise record it as an application rule with a test in the processor task.

### F9 (Info): CASCADE audit trail view
- `field_devices.user_id` CASCADE: users are deactivated, never deleted (DB §18.2, S7-02), so the cascade does not fire in normal operation. Risk only on a hard user delete or a restore script: device rows, including revocation history and denials, vanish silently. F1(b) (no `dms_app` DELETE on `users`) removes the path. `revoked_by` RESTRICT is the right choice (see answers below).
- `trip_assignment_history.trip_id` CASCADE: reachable today only for trips without events, uploads or discards (those RESTRICT). `PlanBuilder::clearStructure` hard-deletes trips of a plan being rebuilt; those have no history yet because history is written on controlled changes of live trips. If a later change makes history exist on a rebuilt trip, assignment history for that trip is lost silently. Accept per DB §8.6, and add a test in the planning task that a trip with history cannot be rebuilt away, or switch to RESTRICT through an architect decision.

### F10 (Low, recommended): `down()` is check-then-drop without a lock; `migrate:fresh` bypasses it
`down()` checks `exists()` per table and then drops (migration:53-64). On PG the SELECT takes only ACCESS SHARE, which does not block a concurrent insert, so a row written between check and drop is destroyed. Add `LOCK TABLE ... IN SHARE MODE` (PG only) before the checks. `migrate:fresh` drops all tables without calling `down()`; confirm `DB::prohibitDestructiveCommands(app()->isProduction())` is set in `AppServiceProvider` (not found in `backend/app` during this review) and add it if missing, in a separate task. Fixed drop order is otherwise correct, and dropping while a later migration holds an FK to `field_events` fails closed on PG.

## Answers to the builder's open questions

1. `width`/`height` NOT NULL: keep. Both are mandatory outputs of the decode and 25 MP check (SR-47), so a NULL means the file was not inspected. DB §8.2 marks only `captured_at` as NULL. Add `> 0` (F5).
2. `revoked_by` RESTRICT: correct. It is an attribution FK to `users`, and DB §18.2 allows exactly one CASCADE to `users` (`field_devices.user_id`). SET NULL would erase who revoked. Note `revoked_by` is legitimately NULL for system revocations (revoke-all), so do not add a pair CHECK with `revoked_at`.
3. No CHECK on `field_event_discards.event_type`: add one with the same eight values as `field_events.type`. The value is client-reported but must be a known event type, the list is closed by ADR-0006, and a new type needs a migration for `field_events` anyway. Costs one line, removes a free-text channel on an append-only table. Recommended, not required. `trip_assignment_history.role`: a CHECK matching the value set of `trip_crew.role` is also sensible (value used in the TRIP_NOT_ASSIGNED answer); confirm the value set with the database-engineer before adding, since the legacy `crew` role exists (DB §12). Fine to defer.

## Required changes (summary)
F1 docblock/T-046 list, F2 review outcome CHECK, F3 lifecycle CHECKs, F4 `original_client_at` and `$hidden`, F5 dimensions and unique `storage_path`. Each with a test on SQLite and PG. After these, no re-review of the whole task is needed, only of the diff.
