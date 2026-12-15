# T-062 QA review: CR-0001 cutover runbook and rehearsal

Reviewer: qa-engineer (independent; did not build). Date: 2026-12-15. Branch `docs/T-062-cutover-runbook` (4 commits on origin/main e6ed95d).
Scope: `docs/runbooks/cutover-cr-0001.md`, `docs/testing/T-062-REHEARSAL.md`, `deploy/cutover/{rehearse.sh, rehearsal-seed.php, user-mapping-report.php}`, against the T-062 row and Trace block in `docs/plans/SPRINT-BACKLOG-S3.md` and the audit obligations (`git grep T-062 -- docs/audits`).

## Verdict: APPROVE WITH CHANGES

No product defect found. Two documentation changes are required before the runbook is used (F1, F2). Go-live stays blocked on the items the runbook already names (real-shaped data D-S3-6, named signers OQ-11, T-060).

## Key decision: the `dist_admin` user ends with 0 roles and inactive after rollback

**Intended behaviour, not a defect in T-054. No code change.** The runbook must state it and give the operator step (F1).

Evidence:
- `backend/app/Domain/Identity/Cutover/RoleCutoverRollback.php:23` documents step (f): "users created after the cutover (no snapshot row): no role, no token, `is_active = false`; never deleted, listed in the report". Implemented at lines 134-145 (delete `user_role`, delete tokens, set `is_active=false`, report `post_cutover_users`); the command prints the list (`RoleCutoverCommand.php:93`).
- Pinned by test `RoleCutoverRollbackTest::test_dist_admin_granted_after_cutover_has_no_rights` (line 71). I ran `php artisan test --filter=RoleCutover` on SQLite from the worktree: 44 passed, 8 skipped (PG-only), 0 failed.
- `docs/audits/T-054-SECURITY-REVIEW.md` lines 44 and 75 reviewed this as a privilege control (step (f) removes roles and tokens of post-cutover users). It is fail-safe: the old model has no `dist_admin`, and the system cannot know which old role such a user should get. Guessing a role would be privilege creation by rollback.
- The rehearsal is consistent with this (REHEARSAL line 31 "14 grants removed (13 + the post-cutover dist_admin)", line 52).

Operator step to add: after the rollback command, read the "post-cutover users" table it prints, and for each user decide, before `php artisan up`, to (a) leave inactive, or (b) re-onboard under the old model with an explicit old role and reactivation by the owner; record the decision in the change record. Same review for the "leavers kept inactive" list that the runbook already mentions.

## Findings

| # | Severity | Finding | Evidence | Required fix |
|---|---|---|---|---|
| F1 | Medium | The runbook says post-cutover users "end with no role, no token and deactivated" but gives no operator step for them. An operator could `up` with a locked-out admin, or hand-edit roles ad hoc. The behaviour is intended, so the gap is the runbook only. | `docs/runbooks/cutover-cr-0001.md:120`; code `RoleCutoverRollback.php:134-145` | Add to section 8 step 1: the decision rule above, that `dist_admin` is not representable in the old model so it is never restored, and that the list is printed in the rollback report (key `post_cutover_users`) and must be saved with the change record. Also add the rehearsal evidence reference. |
| F2 | Medium | Section 5 step 1 says `php artisan migrate --force` "for 010..019" and step 3 the same command "for 021..027". A plain `migrate --force` runs every pending migration, so the pre-migrate check for 021 cannot be taken between them as written; the parenthesis (line 80) is confusing ("only if 018b is already present"). The rehearsal used explicit `--path` lists (`rehearse.sh:52-54,84,87`). The operator is not told the real command. | `cutover-cr-0001.md:80-82`; `rehearse.sh:84` | Replace with the actual commands: run the 021 pre-check query first (it needs 018b, so after 5a only), give the `--path` form used by the rehearsal, or state plainly that a single `migrate --force` is used and the 021 failure rolls back cleanly. Pick one and rehearse that one. |
| F3 | Low | Schema rollback covers only 015, 014, 013. 010-012, 016-019 and 021-027 (role tables, grants revocation, PII encryption, etc.) stay. The runbook does not say they are forward-only and additive, nor that old-code compatibility with them was not verified; the rehearsal never ran old code. | `cutover-cr-0001.md:117-128`; REHEARSAL steps 10c | State explicitly: "schema 010-012, 016-019, 021-027 are not reversed; old application code compatibility with them is unverified (T-060); the disaster path is the dump restore". |
| F4 | Low | Numbering inconsistencies: section 1 says maintenance mode "stays down until step 11" (no such step; "up" is in section 7); "covers everything between step 3 and 6" does not match section numbers 4-7. | `cutover-cr-0001.md:29,32,35` | Renumber or reference sections. |
| F5 | Low | Spec says the runbook carries "timings, outputs and the signed report template". Timings and outputs live in `T-062-REHEARSAL.md`, the template is in the runbook (lines 60-67). Acceptable; the runbook links to the evidence. The spec also says "no pre-cutover token works": the rehearsal proves `personal_access_tokens = 0`, not an API 401 with an old token. The runbook does list the API check (line 115), but it was not exercised. | spec Trace block; REHEARSAL lines 50, 6 | Add "API rejection of a pre-cutover token not exercised" to the "Not exercised" list in REHEARSAL line 6. |
| F6 | Low | `rehearse.sh` guards: database name must end `_pgtest` (line 21) and host is hardcoded `127.0.0.1` (line 28), so it cannot reach production by name or host. But `OUT_DIR` check `case "$OUT" in "$ROOT"*` (line 22) is a string prefix on an unresolved path (a `..` path or relative path inside the repo passes), the trap always runs `php artisan up` (line 44) and `DROP DATABASE ... WITH (FORCE)` happens via the `postgres` maintenance DB (line 46). No `APP_ENV` assertion. | `rehearse.sh:21-22,44-46` | Resolve `OUT` with `realpath`/`cd && pwd` before the comparison; optionally assert `APP_ENV` is not `production`. Not blocking. |
| F7 | Info | Hardcoded `dms_owner_test` password (`rehearse.sh:28`) and `synthetic-rehearsal-only` bcrypt password (`rehearsal-seed.php:66`) are throwaway, labelled, for a local `_pgtest` database. No real secret, key, token or production email found (`git grep` of password/secret/key across the five files). | grep result | None. |

## Checklist

| Check | Result |
|---|---|
| Script defect `migrate:rollback --path` vs `--batch` fixed | Yes. `rehearse.sh:110-113` reads each migration's batch from `migrations` and uses `--batch=<n> --path=...` in order 015, 014, 013, then asserts 0 rows left. Runbook lines 124-125 say the same. Rehearsal step 10c and step 11 (re-run gives `LOC-M-000251..500`) confirm it. |
| Audit obligations: T-041 F1/F2 (013 and rollback in maintenance mode) | Yes: lines 35, 73-74, 123. |
| T-041 F8 (counter not reset) | Yes: line 127; rehearsal line 43 confirms. |
| T-041 F8/SECURITY-PLAN T-73 (backup first) | Yes: section 2, sequence step 1; restore test is stated as not done and required before go-live (line 45). |
| T-041 F9 (audit row for 013) | Optional; not required. |
| T-042 QA (015 after last old-code deploy) and T-042 security (retention at 1 year, no export) | Yes: lines 19, 137, 141 (open item: no retention job exists, stated). |
| T-047 QA (decrypt needs pre-022 model, maintenance stays on) | Yes: line 121; not rehearsed, stated. |
| T-054 F2 (signed list SHA-256), batch/sign-off command | Yes: lines 54, 58-67, 96-99. |
| T-054 F5 (`@dms.local` in production, credential sweep) | Yes: lines 20, 112; not exercised, stated (REHEARSAL line 6). |
| Maintenance mode / backup-first | Yes (sequence steps 1 and 3; sections 2 and 4). |
| Sign-off two Managers + two Super Admins, OQ-11 | Yes: section 0 table with blanks, section 3 template, conditions line 18; names marked open. |
| Go-live blocked on D-S3-6 real-shaped data | Yes: runbook line 3, REHEARSAL lines 3-5. Honest labelling of SYNTHETIC data throughout. |
| Scripts refuse non-test DBs | Seed: `rehearsal-seed.php:23` (name `_pgtest` and pgsql driver). Rehearse: `rehearse.sh:21`. Report: read-only by construction (only SELECTs; checked lines 33-47), so no guard needed. See F6 for hardening. |
| No secrets in files | Yes (F7). Names/emails output kept out of git; CSV deleted at end (`rehearse.sh:123`). |
| Spec elements: mapping report, 010-019/021/022, cutover, post-checks, rollback, re-run, ST-70..73 ticks, counts vs `data_migration_log` | Present in REHEARSAL lines 17-52; counts match (250 places, 6,000 stops). |

## Open risks (unchanged, already documented by the builder)
Rehearsal is on synthetic data only; dump restore not tested; `dms:crew-pii --decrypt` not rehearsed; production-only `@dms.local` refusal not exercised; no 015 log retention job; T-060 not merged; signers unnamed.

## Evidence of my work
- Read: `RoleCutoverRollback.php`, runbook, rehearsal file, all three scripts, audits and spec rows.
- Ran: `php -d memory_limit=2G artisan test --filter=RoleCutover` (SQLite, worktree backend): 52 tests, 44 passed, 8 skipped, 222 assertions, 0 failed.
- No PostgreSQL database created; no product, runbook or script file changed; nothing committed. Only this file added.
