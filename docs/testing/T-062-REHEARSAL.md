# T-062 cutover rehearsal evidence (dry run, SYNTHETIC data)

**This is a rehearsal on SYNTHETIC, production-shaped data, not on production data.** The anonymised production copy of D-S3-6 was not supplied; this is the default of the decision. Consequences:
- Go-live stays **blocked** until the same sequence runs on real-shaped data and the sign-off persons (two Managers, two Super Admins, OQ-11) are named.
- T-060 (independent PostgreSQL suite) is not merged; its report must confirm this sequence before go-live.
- Not exercised: an API call with a pre-cutover token returning 401 (only `personal_access_tokens = 0` was proven), production-only refusal of `@dms.local` accounts (`APP_ENV=local`; seed has 0 such users), restore of the dump (only one database was allowed; the dump was verified with `pg_restore -l` only), `dms:crew-pii --decrypt` (needs an APR record and the pre-022 model), non-zero `role_permission` rows of retired roles (the synthetic roles had none, so "stripped" is 0).

Run: 2026-12-15, `bash deploy/cutover/rehearse.sh` (final run), PostgreSQL 17 local, database `dms_t062_pgtest` (one database, dropped at the end), app user `dms_owner`, free space on C: 27,981 MB at start and 27,954 MB at the end (minimum guard 500 MB never close). Backups and the CSV with names were written to `D:/WORKSPACE/company_project/DMS-wt/t062-rehearsal/` and deleted.
A first run of the same script found a script defect (rollback with `--path` only sees the last batch, so the schema rollback was a no-op and the re-run did not re-apply 013/015). The script and runbook were fixed; the numbers below are the second, complete run.

## Dataset (seed `deploy/cutover/rehearsal-seed.php`, labelled synthetic, emails `@synthetic.invalid`)

55 users (3 `admin`, 3 `manager` of which one also `approver`, 1 `planner`+`fleet_coordinator`, 6 `planner`, 4 `fleet_coordinator`, 12 `driver`, 20 `requester`, 3 `warehouse`, 1 `auditor`, 1 inactive leaver, 1 with no role), 55 tokens, 3,000 requests (1,045 `submitted`, 180 emergency, 58 legacy urgent without reason), 6,000 free-text stops over 250 distinct places with case and spacing variants, 15 crew members with plaintext licence numbers.

## Sequence, timings and counts

| # | Step | Result | Time |
|---|---|---|---|
| 0 | create DB + `roles.sql` | ok | 1.1 s |
| 1 | migrate old schema (through 018a) + seed | ok | 3.6 s |
| 2 | `pg_dump -Fc -n public --no-owner` + `pg_restore -l` | ok (table-data entries listed) | 1.1 s |
| 3 | user mapping report (CSV), deactivation list | exit 0; 26 users listed `DEACTIVATE` | 1.2 s + 0.3 s |
| 4 | `php artisan down` | ok | 1.0 s |
| 5a | migrate 010..019 | ok; pre-check 021 returned 0 rows | 4.3 s |
| 5b | migrate 021..027 | ok | 1.6 s |
| 5c | `grants.sql` | ok | 1.2 s |
| 6 | `dms:role-cutover-signoff` | signed list SHA-256 `582d3a30...33e7` | 2.1 s |
| 7 | `dms:role-cutover` | 13 grants, 41 users changed, 26 deactivated, 55 tokens and 0 sessions deleted, 0 permission rows stripped | 2.8 s |
| 8 | second cutover, same batch | **refused**: "already applied (no second run)", exit 1, `user_role` rows unchanged | 1.2 s |
| 8b | second `migrate` | no-op | 1.7 s |
| 9 | `dms:role-cutover --rollback` | 14 grants removed (13 + the post-cutover `dist_admin`), 55 users restored; batch `rolled_back` | 1.6 s |
| 10a | `dms:migration-015-rollback` | `submitted` back to 1,045 (before: 1,045) | 3.3 s |
| 10b | `dms:migration-013-rollback` | 0 linked stops, 0 migrated locations left; `code_sequences LOC-M = 250` kept | 7.2 s |
| 10c | `migrate:rollback --batch=2 --path=...` for 015, 014, 013 | `migrations` rows for the three: 0 | 4.5 s |
| 11 | `migrate` again (013..015) + `grants.sql` | locations 250, linked stops 6,000, `submitted` 0, `in_review` 1,196, max code `LOC-M-000500` | 5.4 s + 0.7 s |
| 11c | sign-off + cutover on NEW batch `cr-0001-cutover-r2` | applied | 2.7 s |
| 12 | `php artisan up` | ok | 0.9 s |

Counts that must match (ST-70, ST-72):
- Distinct normalised places before = 250 = `locations` after 013 (250). Stops 6,000 = linked stops 6,000 = live 013 log rows 6,000.
- `submitted` before 1,045; after 015 `submitted` 0 and `in_review` 1,196 (1,045 + 151 already in review). Urgent total 281 after (180 emergency + 58 legacy + 43 other urgent requests left unchanged).
- Crew licence numbers encrypted: 15 of 15 (022).
- First run gave `LOC-M-000001..000250`; after rollback and re-run `LOC-M-000251..000500` (T-041 F8 confirmed: the counter is never reused).

## ST ticks

| ST | Evidence | Result |
|---|---|---|
| ST-70 | mapping report: `admin` on the signed list to `super_admin` (2), the third `admin` dropped and deactivated, planner+fleet user to one `supervisor`, 26 role-less users deactivated, multi-role users listed; cutover console report printed | pass |
| ST-71 | after cutover: tokens 0, `admin` permissions 0, active `super_admin` 2, active `manager` 3, active `@dms.local` 0 | pass (synthetic) |
| ST-72 | second cutover refused, second migrate no-op, `user_role` unchanged; 013/015 re-applied correctly after rollback | pass; demo-account refusal in production not exercised |
| ST-73 | a user given `dist_admin` after the cutover: after rollback 0 roles, inactive, tokens 0; role fingerprint and active flags of all other users equal the pre-cutover state | pass |

## Findings for the runbook

1. `migrate:rollback --path=...` only sees the last batch: without `--batch=<n>` it silently does nothing and a later `migrate` also does nothing. The runbook and script use `--batch` and check that the three `migrations` rows are gone.
2. The cutover report prints names and emails; the rehearsal log keeps counts only. The CSV with names is deleted after the run.
3. Open: restore test of the dump, retention job for 015 log rows at one year (none exists), named sign-off persons, real-shaped data, T-060 merge.

## Cleanup confirmation

`dms_t062_pgtest` dropped by the script (`DROP DATABASE ... WITH (FORCE)`); dump and CSV deleted; the maintenance flag of the worktree removed by `php artisan up`.
