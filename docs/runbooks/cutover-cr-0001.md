# Runbook: CR-0001 cutover (schema 010..027, role cutover, rollback)

Task T-062. Status: **rehearsed once on SYNTHETIC data only** (evidence: [T-062-REHEARSAL.md](../testing/T-062-REHEARSAL.md)). **Go-live stays blocked** until (1) the rehearsal has run on an anonymised copy of real production data (D-S3-6, not supplied), (2) the sign-off persons below are named (OQ-11), and (3) T-060 (independent PostgreSQL suite) is merged and green. T-060 is built in parallel and is not merged at the time of writing: this runbook is not final until its report (`docs/testing/S3-PG-EVIDENCE.md`) confirms the same sequence.

Design sources: CR-0001 3a/3b, DATABASE-SCHEMA 13 and 18.1, SECURITY-PLAN SR-66/SR-67, ST-70..73, audits T-041, T-042, T-047, T-054, `deploy/db/README.md`.

## 0. Roles, people and conditions

| Who | Needed for | Named? |
|---|---|---|
| Manager A (signs the cutover batch) | step 6; must be an active Manager | **NAME HERE: ________ (open, OQ-11)** |
| Manager B | the go-live rule needs at least two active Managers | **NAME HERE: ________** |
| Super Admin A (signs the batch, is on the signed list) | step 6 | **NAME HERE: ________** |
| Super Admin B | at least two active Super Admins | **NAME HERE: ________** |
| Operator with `dms_owner` credentials | all steps | **NAME HERE: ________** |

Conditions before the window opens:
- Two Managers and two Super Admins exist as active users (the cutover refuses with fewer). The two Super Admins are today `admin` users (or already `super_admin`).
- The last release of the OLD application code is deployed. Migration 015 must run after the last old-code deploy: the old `store()` writes `status = submitted` until T-056 ships (T-042 QA). If old code ran after 015, re-run 015 data (see 10).
- No `@dms.local` account is active in production (the cutover refuses in production; deactivate or delete them first).
- Production environment set per [deploy/README.md](../../deploy/README.md) "Production environment" (S3 security review F3): `APP_ENV=production`, `APP_DEBUG=false` (the application refuses to boot otherwise), `LOG_LEVEL=warning` or higher, `TRUSTED_PROXIES` = the real proxy, `SESSION_SECURE_COOKIE=true`, application connection `dms_app`. Verify with `php artisan about --only=environment` (Debug Mode OFF) before the window opens.
- Queue worker (`queue:work --queue=erp,default`) and the `schedule:run` cron are installed per [deploy/README.md](../../deploy/README.md) "Queue worker and scheduler" and run as the application user with `dms_app` (T-072 QA F2).
- `APP_KEY` is set and stored away from the backups (backups hold ciphertext of encrypted columns). Keep the OLD `APP_KEY` safe until the retention period of the backup ends.
- Operator uses the **owner** database credentials for migrate, `grants.sql` and every command below. With `dms_app` they fail with `42501`.
- A free-disk check on the database volume (rehearsal minimum 500 MB; size the production minimum from the dump size, which is about 3 times the dump).

## 1. Sequence at a glance

Section 2 backup (verified), section 3 mapping report and sign-off, section 4 `php artisan down`, section 5 migrate and `grants.sql`, section 6 sign-off command and `dms:role-cutover`, section 7 post-checks then `php artisan up`. Rollback paths (section 8) are decided BEFORE the window.

Maintenance mode (section 4) covers everything from section 4 to section 7: 013, 015, the cutover and every rollback command refuse (or must not run) with the application up.

## 2. Pre-migration backup (SECURITY-PLAN T-73)

```bash
pg_dump -h <host> -U <superuser or backup role> -Fc -n public --no-owner -f <backup-dir>/pre-cr0001-<date>.dump <database>
pg_restore -l <backup-dir>/pre-cr0001-<date>.dump | grep -c ' TABLE DATA '   # expect the table count
```
- Backup directory outside the repository and outside the web root; encrypted at rest; never committed. Keep until the rollback window has closed.
- The backup role needs `GRANT CONNECT` (021 revokes it from PUBLIC; superusers are unaffected).
- A restore test (restore into a scratch database, row counts against the live DB) is required by SECURITY-PLAN T-73. The rehearsal could not do it (it was limited to one database); do it once on the staging copy before go-live and record it in the evidence file.
- The pgsql-specific flags used for other projects on this workstation (`--enable-row-security`, `PGOPTIONS=platform_context=on`) are **not** part of DMS: DMS has no row security policies.

## 3. User mapping report and sign-off (CR 3b step 1, ST-70)

Read-only, prints names and emails (for the two signers only, never to tickets or chat):
```bash
cd backend && php ../deploy/cutover/user-mapping-report.php --super-admins=<sa1@x>,<sa2@x> [--format=csv] > <private-dir>/mapping.csv
```
It uses the same mapping function as the cutover. Output: per user the old roles, new roles and `DEACTIVATE` for users who end with no role; the multi-role count; the SHA-256 of the signed Super Admin list. Exit 2 when a listed email does not exist.

Mapping rules: `admin` to `super_admin` only for emails on the signed list, otherwise dropped; `planner` and `fleet_coordinator` to ONE `supervisor`; `manager`, `driver` unchanged; `requester`, `approver`, `warehouse`, `auditor` removed; `dist_admin` is never granted by the cutover. Inactive users are not touched. A user left with no role is deactivated. 

Both signers review: the **deactivation list**, every multi-role user, the Super Admin list and its SHA-256. Signed-report template (keep the signed copy with the change record, not in git):

```
CR-0001 role cutover, batch <label>            Date: ________
Signed Super Admin list (emails): ______________________________  SHA-256: ____________________
Users in scope: ___   Will be deactivated: ___ (list attached)   Multi-role users: ___ (list attached)
Manager sign-off:      name ________________ date ______ signature ________
Super Admin sign-off:  name ________________ date ______ signature ________
Two different people. Neither signer is the operator unless the Manager role allows it (policy decision, OQ-11).
```

## 4. Maintenance mode on

```bash
cd backend && php artisan down --retry=60
```
Verify the public URL answers 503 before continuing.

## 5. Migrate (as `dms_owner`)

`roles.sql` ran once earlier (first deployment of T-046); if the database has never run `deploy/db/roles.sql`, run it first as superuser.

1. Migrate 010..019 with explicit paths (a plain `migrate --force` would run everything pending, so the 021 check could not be taken in between):
   `php artisan migrate --force --path=database/migrations/<file>.php` once per file 010, 011, 012, 013, 014, 015, 016, 017, 018b, 019 (exact list: `STAGE_A` in `deploy/cutover/rehearse.sh`).
2. **Pre-migrate check for 021**: the query in `deploy/db/README.md` ("Pre-migrate check") must return 0 rows. Fix or null orphan `field_event_id` first.
3. `php artisan migrate --force` (now only 021..027 are pending; confirm with `php artisan migrate:status` that nothing else is).
4. `psql -v ON_ERROR_STOP=1 -U dms_owner -d <db> -f deploy/db/grants.sql` (after **every** migrate; aborts on a table without an entry).

What the data migrations do (all inside maintenance mode):
- **013**: free-text stops to `locations` (dedupe by normalised name+address, `LOC-M-NNNNNN` codes from `code_sequences`, ids-only `data_migration_log`). Idempotent.
- **014**: schema only (intake columns, nullable requester/department, `request_warnings`...).
- **015**: `submitted` to `in_review`, emergency to `priority = urgent` with a reason, legacy urgent without reason. State-based, idempotent. Keeps free text in `data_migration_log`: retention below.
- **022**: encrypts `crew_members.license_no` and `id_number` with the `encrypted` cast (needs `APP_KEY`; one transaction; decrypt-back and row-count check). The application deployed with it uses the new model.

Record per step: duration and the counts in section 9.

## 6. Sign-off, then the role cutover (020)

```bash
php artisan dms:role-cutover-signoff --batch=cr-0001-cutover --manager=<manager email> --super-admin=<super admin email> --super-admins=<sa1>,<sa2>
php artisan dms:role-cutover --batch=cr-0001-cutover --super-admins=<sa1>,<sa2>   # asks for confirmation; --force only in a scripted rehearsal
```
- The same `--super-admins` list must be passed (its SHA-256 is checked against the signed one).
- One transaction in seven steps: snapshot, delete every token/session/reset token, ensure roles, map users, strip retired-role permissions then run `RbacSeeder`, deactivate role-less users, mark batch applied (T-054). The console prints the report (old roles to new roles), keep it with the signed report.
- A failure at any step rolls everything back and prints only a class name; see the application log.
- A second run on the same batch is refused ("already applied"); nothing changes.

## 7. Post-checks (ST-71, ST-72) and go-live

Run as `dms_owner` and expect:
```sql
select count(*) from personal_access_tokens;                                  -- 0
select count(*) from role_permission rp join roles r on r.id=rp.role_id where r.code='admin';   -- 0
select count(*) from user_role ur join roles r on r.id=ur.role_id join users u on u.id=ur.user_id where r.code='super_admin' and u.is_active;  -- >= 2
select count(*) from user_role ur join roles r on r.id=ur.role_id join users u on u.id=ur.user_id where r.code='manager' and u.is_active;      -- >= 2
select count(*) from users where is_active and lower(email) like '%@dms.local';  -- 0
select status from role_migration_batches where label='cr-0001-cutover';          -- applied
```
Environment check (S3 security review F3), same session: `php artisan about --only=environment` shows `Environment production` and `Debug Mode OFF`, and `curl -s -H 'Accept: application/json' https://<host>/api/v1/plans/not-a-uuid` returns a plain 404 envelope without `exception`, `file` or `trace`. If `APP_DEBUG=true` slipped in, the application refuses to boot (`APP_DEBUG must be false when APP_ENV=production`): fix the environment file, do not lift maintenance mode before the check passes.

Also compare counts of 013/015 against `data_migration_log` (section 9) and confirm a pre-cutover token is rejected by the API. Then `php artisan up` and run the smoke checks. After go-live Super Admins assign `dist_admin` under the four-eyes rules.

## 8. Rollback (decide before the window; all in maintenance mode, owner credentials)

Order, reverse of the application:
1. **Cutover**: `php artisan dms:role-cutover --batch=cr-0001-cutover --rollback --reason="<why>"`. Refuses unless the batch is `applied`. Removes every post-cutover `super_admin`/`dist_admin`/`supervisor`/`helper` grant, restores the snapshot, revokes tokens again, cancels pending role changes. Users created after the cutover end with no role, no token and deactivated. Leavers deactivated since stay inactive (the report lists them: review before `up`). **Operator step for post-cutover users (before `up`)**: the report prints `post_cutover_users` (created after the cutover, for example a user given `dist_admin`; this loss of rights is intended). For each one decide, with the Super Admin, either leave inactive or re-onboard through the four-eyes role administration with an explicit role from the OLD model; never edit `user_role` by hand, never `up` with a locked-out admin. Record the decision per user. A rolled back batch is never reused: the next attempt needs a **new batch label** and a new sign-off.
2. **022 (only if going back to the old code)**: `php artisan dms:crew-pii --decrypt --approved=APR-nnnn --reason="..."` (approval record required). **Decrypting needs the pre-022 model: deploy the pre-022 application code, or never serve traffic in between; maintenance mode stays on for the whole time** (T-047 QA). It was not rehearsed here (see rehearsal file).
3. **015**: `php artisan dms:migration-015-rollback --reason="..."` restores status/priority/urgent_reason of still-unchanged requests, lists the rest.
4. **013**: `php artisan dms:migration-013-rollback --reason="..."` (the command refuses outside maintenance mode); deletes unreferenced migrated locations, keeps and lists referenced ones.
5. **Schema**: `migrate:rollback` in the order **015, 014, 013**. `--path` alone only sees the LAST batch; the rehearsal needs `--batch=<batch of that migration>` for each (read it from the `migrations` table):
   `php artisan migrate:rollback --force --batch=<n> --path=database/migrations/<file>.php`
**Forward-only schema**: 010-012, 016-019 and 021-027 (including role tables, grants and PII encryption) are NOT reversed by this procedure; they are additive and stay. Compatibility of the old application code with them was not verified (the rehearsal never ran old code). Verify on staging before relying on a return to old code.
6. After any rollback run `grants.sql` again before `php artisan up`.
- `code_sequences` keeps its `LOC-M` counter: a re-run issues `LOC-M-000251...`, not `000001...` (T-041 F8). Expect it; it is not a defect.
- Disaster path: restore the pre-migration dump (section 2) into a new database, point the application at it, and re-run `grants.sql`. This loses everything written after the backup; use only if 1..5 fail.

## 9. Counts to record and compare (SP ST-70..73)

Before: users, requests, stops, requests with status `submitted`, emergency requests, urgent requests without reason, distinct normalised places. After 5: `locations` equals distinct normalised places; linked stops equals stops; live 013 log rows equal stops; no `submitted` left; `max(code)` of `LOC-M`. After 6: grants, users changed, deactivated, tokens deleted (equals tokens before). The rehearsal script prints all of them.

## 10. Idempotent re-run and old code

- `php artisan migrate` again: nothing to run. 013, 015 and the cutover are idempotent or refuse (cutover: "already applied").
- If the OLD application wrote new `submitted` requests after 015: while in maintenance mode, run 015 again by rolling back and re-applying it (section 8 steps 3 and 5, then `migrate`), or repeat the state-based rule. Do not let old code run after the cutover.

## 11. Retention of migration data (T-042 security)

`data_migration_log` rows of migration 015 hold the original emergency free text. **Delete them at 1 year** with the approved owner retention job (deploy/db/README.md "Retention delete of an append-only table": one transaction, `SET LOCAL dms.retention_horizon`, children before parents, counts written to `audit_logs`). No such job exists yet: open item for the owner of retention (before go-live + 1 year). Keep the table out of every API, export, report or backup extract that leaves the production trust boundary. If `is_emergency`/`emergency_reason` are ever dropped, delete the log copy in the same change.

## 12. Rehearsal tooling (`deploy/cutover/`)

| File | Purpose |
|---|---|
| `rehearse.sh` | whole sequence on ONE `*_pgtest` database with timings, disk guard (abort under 500 MB), backup outside git, drops the database at the end |
| `rehearsal-seed.php` | SYNTHETIC production-shaped old-schema data (refuses non `_pgtest` databases) |
| `user-mapping-report.php` | read-only sign-off report (section 3) |

```bash
OUT_DIR=<dir outside the repo> bash deploy/cutover/rehearse.sh
```
Never run it against a shared or real cluster; it creates and drops a database.
