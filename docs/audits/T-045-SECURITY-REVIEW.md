# T-045 Security Review: migration 019 (role tables)

Reviewer: security-engineer (independent; did not build). Date: 2026-12-11. Branch `feat/T-045-role-tables`, commits `fb8fbda`, `6aa29af`.
Scope: `git diff origin/main...HEAD -- backend docs`. Spec: SPRINT-BACKLOG-S3 T-045 + notes, DATABASE-SCHEMA §10/§10.3 (shape), SECURITY-PLAN §4.5, §5.3 SOD-07, T-61/T-62/T-66 (authorisation), API §5.9.

## Verdict: APPROVE WITH CHANGES

The database-enforced four-eyes core is correct and matches SECURITY-PLAN §4.5 for requester, target and confirmer. No path in the schema lets a requester confirm their own change or a user raise a change request against themselves. Two small changes are required before merge (F1, F2). The rest are recorded for T-046/T-049/T-053/T-054.

Evidence run:
- `php -d memory_limit=2G artisan test --filter=RoleTables`: 32 tests, 25 passed, 7 skipped (PG-only), 0 failed.
- `PG_TEST_DATABASE=dms_t045sec_pgtest PG_FULL_SUITE=0 bash ci/pg.sh`: 29 PG-only tests run, 0 failed, 0 skipped. Log: `scratchpad/t045sec-pg.log`.
- Read the full migration, models, factories, both test files and the doc diff.

## Builder deviations: decisions

1. **Snapshot FKs RESTRICT (doc edited): CORRECT.** DB §3 line 110 and S7-02/S7-07 say users are never deleted, only deactivated, and every attribution FK to `users` is RESTRICT. DB §10.3's own closing paragraph says the three snapshots are append-only. A CASCADE from `users` would let a user delete erase privilege history that is also the cutover rollback input. RESTRICT is also what T-046 `AttributionFkTest` will assert (only `field_devices.user_id` may cascade). The doc edit is acceptable (the schema doc is the right place; it records the reason). Not a finding.
2. **Raw DDL for two tables: ACCEPTED.** SQLite cannot add table CHECKs through the builder. The SQL is static (the only interpolated pieces are four fixed type-name strings chosen by driver, no user input). PG column types are asserted by `RoleTablesPgTest::test_column_types_match_the_schema_doc`, which limits engine drift. See F6 for a minor drift note.
3. **Extra defaults; batches without timestamps: ACCEPTED.** `status` default `pending`/`taken` is the safe initial state. `requires_confirmation` correctly has no default, so a service cannot forget it. Batches have `taken_at` and are append/once-only by design, so no `updated_at` is right.
4. **`User::roles()` without `withPivot`: ACCEPTED, see F8** (T-053 needs `granted_by` visible for audit; trivial).
5. **Batch sign-offs differ (four-eyes on cutover) and `applied_at` forced when `status='applied'`: not required by the security plan.** The plan (SECURITY-PLAN §4.5, SOD-08) requires "Manager and Super Admin sign-off" as two roles, not two distinct people, and nothing says status `applied` implies a timestamp. They are cheap and recommended (F3), not required.

## Requirement-by-requirement check (migration:line)

| Rule | Plan | DB enforcement | Result |
|---|---|---|---|
| No self change (`SOD_OWN_ROLE`) | §4.5 | `not_self_check` requested_by <> target (migration:132) | Match |
| Confirmer not requester (`CONFIRMATION_SAME_USER`) | §4.5, SOD-07 | migration:133 | Match |
| Confirmer not target (`SOD_OWN_ROLE`) | §4.5 | migration:134 | Match |
| Cancel is requester-only | §4.5 "requester may cancel"; matrix "cancel = requester" | CHECKs are skipped when status=cancelled, but nothing requires decided_by = requested_by | **Gap, F1** |
| Applied only after a confirmer when confirmation needed | §4.5 | migration:135 | Match (see F4 for what the DB cannot know) |
| One open change per target | not stated; T-045 row says forward-only | partial unique index (migration:139) | Acceptable, see F5 |
| 24 h expiry | §4.5 | `expires_at NOT NULL`; no CHECK and no job | App (T-053) |
| Confirmer is an active `super_admin` | §4.5 | not expressible in a CHECK | App (T-053), F4 |

## Findings

### F1 (Medium, REQUIRED before merge): cancel is not bound to the requester
`role_change_requests_confirmer_not_requester_check` and `..._not_target_check` both exempt `status = 'cancelled'` (migration:133-134). The exemption is needed (the requester legitimately cancels), but it is too wide: a row with `status='cancelled'` and `decided_by` = any user, including the target or a third party, is accepted. SECURITY-PLAN §4.5 and the matrix row `admin:role-confirm` (line 227) say cancel = requester. The test only inserts the happy case (`RoleTablesSchemaTest.php` ~line 163).
Impact: a bug or a hostile service call can record a cancel by someone who is not allowed to, and the audit trail (`role.cancelled`) would attribute it to the wrong person. It cannot cause a grant, so Medium, not High.
Fix: add `CONSTRAINT role_change_requests_cancel_by_requester_check CHECK (status <> 'cancelled' OR decided_by IS NULL OR decided_by = requested_by)` (NULL allowed for a system cancel such as "user deactivated", which T-053 must audit as a system actor). Add a violating-insert test (third party cancel, target cancel) and keep the requester-cancel positive case. Update DB §10.2 text. Same on both engines (plain CHECK, no engine difference).

### F2 (Medium, REQUIRED before merge): `RoleChangeRequest::$fillable` makes the decision columns mass-assignable
`RoleChangeRequest.php` lists `status, decided_by, decided_at, requested_by, requires_confirmation` in `$fillable`, while the class docblock says it is "not mass-assignable beyond what the service sets". A T-053 controller that passes validated or raw request data to `create()` or `fill()` can set `requires_confirmation=false` and `status='applied'` on a privileged change, and the DB CHECKs do not cover that (F4). Same pattern for `RoleMigrationBatch` sign-off columns.
Fix: reduce `$fillable` to the creation inputs (`target_user_id`, `add_roles`, `remove_roles`, `change_type`, `payload`, `reason`, `expires_at`); set `requested_by`, `requires_confirmation`, `status`, `decided_*` explicitly in the service. Do the same for batch sign-off and `status` columns. Factories use `forceFill`/state arrays so tests are unaffected; run the suite after.

### F3 (Low, recommended): batch sign-offs may be the same user; `status='applied'` does not force `applied_at`
`role_migration_batches_signoff_before_apply_check` (migration:163) requires both sign-offs before `applied_at`, correct as written. Gaps: (a) one user holding manager and super_admin could fill both columns (the plan's SOD-15 treats multi-role as a per-record SoD, and SOD-07 prevents granting that combination without a second confirmer, so the exposure is small); (b) `status='applied'` with `applied_at NULL` bypasses the sign-off CHECK, because the CHECK keys on `applied_at`, not on `status`.
Fix (b) is the one that matters: `CHECK (status <> 'applied' OR (applied_at IS NOT NULL AND signed_off_by_manager IS NOT NULL AND signed_off_by_super_admin IS NOT NULL))`. Optional (a): `CHECK (signed_off_by_manager IS NULL OR signed_off_by_super_admin IS NULL OR signed_off_by_manager <> signed_off_by_super_admin)`. If the product owner does not want (a), record it in T-054 as a precondition check instead. Because migration 019 is unmerged, adding the CHECK now is free; later it needs a migration.

### F4 (Info/High if forgotten, T-053): the DB cannot tie `requires_confirmation` to privileged roles
Whether a change touches `super_admin`/`manager` (or credentials of such a target) lives in JSON (`add_roles`, `remove_roles`, `payload`) and in other tables. The DB therefore guarantees "if the row says confirmation is required, nobody applies it without a different confirmer", but not that the row says so. Also not DB-enforced: confirmer holds active `super_admin`, 24 h expiry, `ROLE_CHANGE_STALE` re-validation under row lock, confirmer self-grant races.
Record for T-053: compute `requires_confirmation` server-side only (never from input); test `privileged_grant_pending_until_second_confirms`, `same_user_cannot_confirm`, `stale_change_rejected`, `credential_change_of_manager_needs_confirmation`, plus "client-supplied requires_confirmation=false is ignored". Lock the target row, re-read roles, check `expires_at` and confirmer's active super_admin inside one transaction.

### F5 (Low, T-053): pending uniqueness and expiry
`uq_rcr_one_pending_per_user` (migration:139) is keyed on `status='pending'` only. An expired-by-time request stays `pending` until a job flips it, so it blocks new requests for that target and any race on the job leaves a stale grantable request. Also one slot is shared by role and credential changes, and a malicious Super Admin can park a pending request on a victim to block the legitimate one (requester or confirmer can clear it). Not a privilege issue.
Record for T-053: confirm and create must treat `expires_at < now()` as expired and transition it first (same transaction), and a scheduled expiry job (`role.expired` audit) is required; audit both parking and cancel.

### F6 (Low, informational): PostgreSQL `json` vs the documented type; SQLite `tinyint(1)`
`payload`, `add_roles`, `remove_roles` are `json` on PG (not `jsonb`), `text` on SQLite. Matches the doc as tested; no length limit on `payload`. Record for T-053: validate `payload` against an allow-list schema (no unknown keys) and cap its size. `payload` must never hold a password, hash, token, PIN or secret: the docblock claims the service rejects extra keys, but no such service exists yet. Credential-change details should hold field names and a boolean only (SECURITY-PLAN audit events: "field names only"). The new password itself is applied at request time or on confirm from a secure channel, never persisted here. T-053 test: `payload_never_contains_secret`. Factory default `payload=null` is fine.

### F7 (Medium, record for T-046 + T-049): retired roles and grants are not protected by the DB yet
T-66 requires retired codes never reused and retired roles to hold nothing. Migration 019 adds `retired_at` but nothing stops: setting `retired_at` back to NULL, changing `roles.code`, deleting a retired role row (`user_role.role_id` and `role_permission.role_id` are still CASCADE from the original migration, so a delete silently drops grants and a later insert re-uses the code), inserting a `user_role` row for a retired role, or `granted_by = user_id` (self-grant metadata) because `user_role.granted_by` has no CHECK. These are genuinely T-046 territory (the T-045 text says triggers belong to 021), so not blocking, but they must not fall through the gap.
Record for T-046: trigger or immutability test so that `roles.retired_at` goes NULL to value only, `roles.code` is immutable, roles are not deletable (RESTRICT on `user_role.role_id` and `role_permission.role_id`), `user_role` INSERT refused for a role with `retired_at` set, and `role_change_requests` content columns (`target_user_id, requested_by, add_roles, remove_roles, change_type, payload, requires_confirmation, expires_at`) immutable after insert plus forward-only status (pending to one final state) and `decided_*` once only. Without the immutability, a CHECK-compliant row can be edited after confirmation (confirm, then swap `add_roles`), which is a TOCTOU the CHECKs cannot see. Also the `user_role.role_change_request_id` FK does not prove the request is `applied`, for the same user, and contains that role: consider a composite check in T-053/T-046 and a `user_role.granted_by <> user_id` rule for roles that need confirmation (a privileged grant must carry a request id).
Record for T-049: seeder never reuses a retired code; test `retired_roles_have_no_permissions` also asserts no `user_role` row holds a retired role after cutover.

### F8 (Low, T-053): `User::roles()` has no pivot columns
Builder deviation 4. `Role::users()` exposes `granted_at/granted_by/role_change_request_id` but `User::roles()` (used by `TokenValidity`) does not. No security impact; T-053 needs `granted_by` for the audit view. Add `->withPivot([...])` when T-053 reads it. Do not use mass-assignment on the pivot.

### F9 (Low, tests): coverage gaps
Each named CHECK is hit by a violating insert on SQLite and PG (status, change_type, channel, not_self, confirmer_not_requester, confirmer_not_target, confirmation_needed, batch status, sign-off) and the unique index. Missing:
- the `cancelled` exemption has no negative test (will be added with F1);
- a positive pair for target decide, requester applied via UPDATE (the CHECKs are only tested on INSERT except the sign-off one): add one UPDATE-violation test for `applied` with `decided_by = requested_by`;
- `status='applied'` with `applied_at NULL` batch (F3);
- `requires_confirmation` omitted on insert (NOT NULL, no default).

### F10 (OK): down() guard and engine safety
`refuseWhenDataWouldBeLost()` (migration:168-185) runs before any drop, covers all five new tables, `user_role` grant metadata and retired/non-web roles; throws before changing anything (PG DDL is transactional; on SQLite nothing has been changed when it throws). `RoleTablesPgTest::test_down_refuses_with_data_and_changes_nothing` and the SQLite equivalents exercise it. Raw DDL is static; FK actions are RESTRICT everywhere new. Existing `user_role` CASCADE is untouched (asserted). One caveat for devops: the guard intentionally blocks rollback of a production database with any request history; the runbook must say the rollback path is restore-from-backup plus 020 `--rollback`, not `migrate:rollback`.

### F11 (OK): impact on T-051 `TokenValidity`
`TokenValidity.php:46-48` reads `roles()` by `code` against `sanctum.privileged_roles` on every request. The migration adds only nullable columns and defaults; the query, its result and the cascade behaviour are unchanged, and `roles.code` stays unique. Nothing consults `retired_at` yet: a retired role that is still in `privileged_roles` (`admin` today) would keep the 10 h token privilege cap. T-049 already owns replacing `admin` by `super_admin` and the test "every configured privileged role exists"; add "retired roles are not treated as privileged" there.

## Required before merge
- F1 cancel-by-requester CHECK + test + doc line.
- F2 narrow `$fillable` on `RoleChangeRequest` (and sign-off/status columns on `RoleMigrationBatch`).
- Strongly recommended in the same commit (no cost now): F3(b) `status='applied'` implies `applied_at` and both sign-offs; tests from F9.

## Items to record
- **T-046:** F7 list (retired_at forward-only, code immutable, roles not deletable, no grant of retired role, `role_change_requests` content immutable and forward-only status, `role_migration_batches` once-only columns, snapshot append-only triggers; snapshot FKs RESTRICT is already satisfied here).
- **T-049:** retired role never reused or granted; `privileged_roles` includes only existing, non-retired codes (also from the T-051 note).
- **T-053:** F4, F5, F6, F8; confirmer must be an active `super_admin`, 24 h expiry and stale check under row lock, server-side `requires_confirmation`, payload allow-list with no secrets, system-cancel audit, tokens revoked on confirm.
- **T-054:** batch sign-offs are two distinct, authorised people (decide F3(a)); apply only when status `taken` and both sign-offs set; single transaction; rollback leaves the batch and snapshots (never deleted) and the 019 down guard in mind.
