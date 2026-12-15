#!/usr/bin/env bash
# CR-0001 cutover rehearsal on ONE throwaway PostgreSQL database (T-062). Runs the whole runbook sequence against
# SYNTHETIC, production-shaped data and prints a timed log. It is a rehearsal, not a deployment tool:
#   - refuses any database name that does not end in _pgtest (the database is created, filled and DROPPED here);
#   - aborts when free space on the data drive drops below MIN_FREE_MB (PostgreSQL data lives there);
#   - writes backups outside the repository (OUT_DIR) and deletes them at the end.
#
#   bash deploy/cutover/rehearse.sh            # from the repository root, needs php, psql, pg_dump, pg_restore on PATH
# Env: REHEARSAL_DB (dms_t062_pgtest) OUT_DIR (backup/log directory outside git) REQUESTS (3000) MIN_FREE_MB (500)
#      FREE_CHECK_PATH (/c) PG_SUPER_USER (postgres, trust auth) PG_OWNER_PASSWORD (dms_owner_test, throwaway)
#      KEEP_DB=1 keeps the database (default: DROP at the end, also on failure)
set -uo pipefail
cd "$(dirname "$0")/../.."
ROOT=$(pwd)
DB=${REHEARSAL_DB:-dms_t062_pgtest}
OUT=${OUT_DIR:?set OUT_DIR to a directory outside the repository (backups and the log go there)}
REQUESTS=${REQUESTS:-3000}
MIN_FREE_MB=${MIN_FREE_MB:-500}
FREE_PATH=${FREE_CHECK_PATH:-/c}
SU=${PG_SUPER_USER:-postgres}
case "$DB" in *_pgtest) ;; *) echo "Refusing: database '$DB' must end in _pgtest" >&2; exit 1 ;; esac
mkdir -p "$OUT"
OUT=$(realpath "$OUT"); REAL_ROOT=$(realpath "$ROOT")
case "$OUT/" in "$REAL_ROOT"/*) echo "Refusing: OUT_DIR must be outside the repository" >&2; exit 1 ;; esac
LOG="$OUT/rehearsal.log"; : > "$LOG"
PGBIN=${PGBIN:-/c/Program Files/PostgreSQL/17/bin}
PSQL="$PGBIN/psql.exe"; DUMP="$PGBIN/pg_dump.exe"; RESTORE="$PGBIN/pg_restore.exe"
[ -x "$PSQL" ] || { PSQL=psql; DUMP=pg_dump; RESTORE=pg_restore; }
export DB_CONNECTION=pgsql DB_HOST=127.0.0.1 DB_PORT=5432 DB_DATABASE=$DB DB_USERNAME=dms_owner DB_PASSWORD=${PG_OWNER_PASSWORD:-dms_owner_test}
OWNER_PW=$DB_PASSWORD
suq() { "$PSQL" -X -q -tA -h 127.0.0.1 -U "$SU" -d "$1" -c "$2"; }
ownq() { PGPASSWORD=$OWNER_PW "$PSQL" -X -q -tA -h 127.0.0.1 -U dms_owner -d "$DB" -c "$1"; }
say() { printf '%s\n' "$*" | tee -a "$LOG"; }
free_mb() { df -Pm "$FREE_PATH" | awk 'NR==2{print $4}'; }
guard() { local f; f=$(free_mb); if [ "$f" -lt "$MIN_FREE_MB" ]; then say "ABORT: free space on $FREE_PATH is ${f} MB (< ${MIN_FREE_MB} MB)"; cleanup; exit 3; fi; }
art() { ( cd "$ROOT/backend" && php artisan "$@" ) 2>&1 | tee -a "$LOG"; return "${PIPESTATUS[0]}"; }
ART_RC=0
timed() { # timed <label> <cmd...>: runs, logs seconds and exit code
  local label=$1; shift; guard
  local s e; s=$(date +%s.%N); say ""; say "### $label"; "$@"; ART_RC=$?; e=$(date +%s.%N)
  say "--- $label: exit $ART_RC, $(awk "BEGIN{printf \"%.2f\", $e-$s}") s, free $FREE_PATH $(free_mb) MB"
}
cleanup() {
  rm -f "$OUT/pre-migration.dump" "$OUT/mapping-report.csv"
  ( cd "$ROOT/backend" && php artisan up >/dev/null 2>&1 )
  if [ "${KEEP_DB:-0}" != "1" ]; then
    suq postgres "DROP DATABASE IF EXISTS $DB WITH (FORCE)" >/dev/null 2>&1 && say "database $DB dropped"
  fi
}
trap 'rc=$?; [ $rc -ne 0 ] && say "ABORTED rc=$rc"; cleanup; exit $rc' EXIT

OLD=(0001_01_01_000000_create_users_table 0001_01_01_000001_create_cache_table 0001_01_01_000002_create_jobs_table 2026_12_03_041811_create_personal_access_tokens_table 2026_12_03_050000_create_identity_tables 2026_12_03_050100_create_distribution_requests_tables 2026_12_03_050200_create_audit_outbox_tables 2026_12_03_050300_create_code_sequences_table 2026_12_04_000000_add_distribution_validation_fields 2026_12_04_100000_create_fleet_tables 2026_12_04_110000_create_planning_tables 2026_12_05_000000_018a_fix_token_and_session_uuid_owner)
paths() { local o=""; for f in "$@"; do o="$o --path=database/migrations/$f.php"; done; echo "$o"; }
MIG013=2026_12_05_130000_013_locations_from_request_stops; MIG014=2026_12_05_140000_014_request_intake_columns; MIG015=2026_12_05_150000_015_request_data_migration
STAGE_A=$(cd backend/database/migrations && ls 2026_12_05_1*_*.php 2026_12_05_000000_018a*.php 2>/dev/null | sed 's/\.php$//' | grep -E '_(010|011|012|013|014|015|016|017|018b|019)_' )
q() { ownq "$1" | tr '\n' ' '; }

say "T-062 rehearsal on SYNTHETIC data, database $DB, $(date -Is)"
say "free $FREE_PATH at start: $(free_mb) MB (minimum $MIN_FREE_MB MB)"
guard

timed "0. create database + roles.sql" bash -c "suq() { \"$PSQL\" -X -q -tA -h 127.0.0.1 -U $SU -d \"\$1\" -c \"\$2\"; }; suq postgres \"CREATE DATABASE $DB OWNER dms_owner\" && \"$PSQL\" -X -q -v ON_ERROR_STOP=1 -h 127.0.0.1 -U $SU -d $DB -f '$ROOT/deploy/db/roles.sql'"
[ "$ART_RC" -eq 0 ] || exit 1

timed "1. old schema (migrations up to 018a) + synthetic seed" bash -c "cd '$ROOT/backend' && php artisan migrate --force $(paths "${OLD[@]}") | tail -3 && php ../deploy/cutover/rehearsal-seed.php $REQUESTS"
[ "$ART_RC" -eq 0 ] || exit 1
BEFORE_USERS=$(q "select count(*) from users"); BEFORE_REQ=$(q "select count(*) from distribution_requests"); BEFORE_STOPS=$(q "select count(*) from request_locations")
BEFORE_SUBMITTED=$(q "select count(*) from distribution_requests where status='submitted'")
BEFORE_EMER=$(q "select count(*) from distribution_requests where is_emergency")
BEFORE_URGENT_BLANK=$(q "select count(*) from distribution_requests where priority='urgent' and not is_emergency and status not in ('closed','cancelled','rejected')")
BEFORE_DISTINCT=$(q "select count(distinct (lower(regexp_replace(trim(location_name),'\s+',' ','g')) || '|' || lower(regexp_replace(trim(coalesce(address,'')),'\s+',' ','g')))) from request_locations")
ROLEFP_BEFORE=$(q "select md5(string_agg(u.email||':'||r.code, ',' order by u.email, r.code)) from user_role ur join users u on u.id=ur.user_id join roles r on r.id=ur.role_id")
ACTIVE_BEFORE=$(q "select md5(string_agg(email||':'||is_active::text, ',' order by email)) from users")
say "before: users=$BEFORE_USERS requests=$BEFORE_REQ stops=$BEFORE_STOPS submitted=$BEFORE_SUBMITTED emergency=$BEFORE_EMER urgent-no-reason=$BEFORE_URGENT_BLANK distinct-places(normalised)=$BEFORE_DISTINCT"

timed "2. pre-migration backup (pg_dump custom format, schema public) + verify" bash -c "'$DUMP' -h 127.0.0.1 -U $SU -Fc -n public --no-owner -f '$OUT/pre-migration.dump' $DB && '$RESTORE' -l '$OUT/pre-migration.dump' | grep -c ' TABLE DATA '; ls -l '$OUT/pre-migration.dump' | awk '{print \"dump bytes:\", \$5}'"
[ "$ART_RC" -eq 0 ] || exit 1

SA="syn.user1@synthetic.invalid,syn.user2@synthetic.invalid"
timed "3. user mapping report for sign-off (read-only; exit 0 expected)" bash -c "cd '$ROOT/backend' && php ../deploy/cutover/user-mapping-report.php --super-admins=$SA --format=csv > '$OUT/mapping-report.csv'; rc=\$?; wc -l < '$OUT/mapping-report.csv'; cut -d, -f6 '$OUT/mapping-report.csv' | sort | uniq -c; exit \$rc"
timed "3b. deactivation list (users who end with no role)" bash -c "grep DEACTIVATE '$OUT/mapping-report.csv' | cut -d, -f1,2"

timed "4. maintenance mode on" art down --retry=60

timed "5a. migrate 010..019" bash -c "cd '$ROOT/backend' && php artisan migrate --force $(paths $STAGE_A)"
S5=$ART_RC
say "pre-migrate check for 021 (expect 0 rows): $(q "SELECT 'trip_checklists', id FROM trip_checklists t WHERE field_event_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM field_events e WHERE e.id = t.field_event_id) UNION ALL SELECT 'trip_check_ins', id FROM trip_check_ins t WHERE field_event_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM field_events e WHERE e.id = t.field_event_id)" | wc -w) tokens"
timed "5b. migrate 021..027 (remaining, as dms_owner)" art migrate --force
timed "5c. grants.sql as dms_owner" bash -c "PGPASSWORD=$OWNER_PW '$PSQL' -v ON_ERROR_STOP=1 -X -q -h 127.0.0.1 -U dms_owner -d $DB -f '$ROOT/deploy/db/grants.sql' && echo grants applied"
say "after migrate: locations=$(q "select count(*) from locations") stops-linked=$(q "select count(*) from request_locations where location_id is not null") log013=$(q "select count(*) from data_migration_log where migration like '013%' and rolled_back_at is null") log015=$(q "select count(*) from data_migration_log where migration like '015%' and rolled_back_at is null") submitted-left=$(q "select count(*) from distribution_requests where status='submitted'") in_review=$(q "select count(*) from distribution_requests where status='in_review'") urgent-total=$(q "select count(*) from distribution_requests where priority='urgent'") max-LOC-M=$(q "select max(code) from locations where code like 'LOC-M-%'") crew-encrypted=$(q "select count(*) from crew_members where license_no like 'eyJ%'")"

timed "6. sign-offs (Manager + Super Admin, SHA-256 of the signed list)" art dms:role-cutover-signoff --batch=cr-0001-cutover --manager=syn.user4@synthetic.invalid --super-admin=syn.user1@synthetic.invalid --super-admins=$SA
timed "7. role cutover" art dms:role-cutover --batch=cr-0001-cutover --super-admins=$SA --force
say "post-checks (ST-71): tokens=$(q "select count(*) from personal_access_tokens") admin-permissions=$(q "select count(*) from role_permission rp join roles r on r.id=rp.role_id where r.code='admin'") active-super_admin=$(q "select count(*) from user_role ur join roles r on r.id=ur.role_id join users u on u.id=ur.user_id where r.code='super_admin' and u.is_active") active-manager=$(q "select count(*) from user_role ur join roles r on r.id=ur.role_id join users u on u.id=ur.user_id where r.code='manager' and u.is_active") active-demo(@dms.local)=$(q "select count(*) from users where is_active and lower(email) like '%@dms.local'") inactive-users-total(26 by cutover + 1 pre-existing leaver)=$(q "select count(*) from users where not is_active") batch=$(q "select status from role_migration_batches where label='cr-0001-cutover'")"
say "role fingerprint after cutover differs from before: $([ "$(q "select md5(string_agg(u.email||':'||r.code, ',' order by u.email, r.code)) from user_role ur join users u on u.id=ur.user_id join roles r on r.id=ur.role_id")" != "$ROLEFP_BEFORE" ] && echo yes || echo NO)"
APPLIED_GRANTS=$(q "select count(*) from user_role")
timed "8. idempotent second cutover on the same batch (must be refused)" art dms:role-cutover --batch=cr-0001-cutover --super-admins=$SA --force
say "user_role rows unchanged by the refused re-run: $([ "$(q "select count(*) from user_role")" = "$APPLIED_GRANTS" ] && echo yes || echo NO)"
timed "8b. second migrate (must be a no-op)" art migrate --force

# post-cutover user that holds dist_admin: the rollback must strip it
ownq "insert into users (id,name,email,password,is_active,created_at,updated_at) values (gen_random_uuid(),'Syn Post Cutover','syn.post@synthetic.invalid','x',true,now(),now()); insert into user_role (user_id, role_id) select u.id, r.id from users u, roles r where u.email='syn.post@synthetic.invalid' and r.code='dist_admin'" >/dev/null
say "post-cutover user holding dist_admin created"

timed "9. rollback of the cutover (maintenance mode on)" art dms:role-cutover --batch=cr-0001-cutover --rollback --reason="T-062 rehearsal rollback" --force
say "after rollback: role fingerprint equals pre-cutover: $([ "$(q "select md5(string_agg(u.email||':'||r.code, ',' order by u.email, r.code)) from user_role ur join users u on u.id=ur.user_id join roles r on r.id=ur.role_id where u.email <> 'syn.post@synthetic.invalid'")" = "$ROLEFP_BEFORE" ] && echo yes || echo NO) active-flags equal pre-cutover: $([ "$(q "select md5(string_agg(email||':'||is_active::text, ',' order by email)) from users where email <> 'syn.post@synthetic.invalid'")" = "$ACTIVE_BEFORE" ] && echo yes || echo NO) post-cutover user: roles=$(q "select count(*) from user_role ur join users u on u.id=ur.user_id where u.email='syn.post@synthetic.invalid'") active=$(q "select is_active from users where email='syn.post@synthetic.invalid'") tokens=$(q "select count(*) from personal_access_tokens") batch=$(q "select status from role_migration_batches where label='cr-0001-cutover'")"

timed "10a. 015 data rollback" art dms:migration-015-rollback --reason="T-062 rehearsal" --force
timed "10b. 013 data rollback" art dms:migration-013-rollback --reason="T-062 rehearsal" --force
say "after data rollbacks: submitted=$(q "select count(*) from distribution_requests where status='submitted'") (before: $BEFORE_SUBMITTED) stops-linked=$(q "select count(*) from request_locations where location_id is not null") locations-left=$(q "select count(*) from locations where code like 'LOC-M-%'") code_sequences=$(q "select string_agg(t::text, ';') from code_sequences t")"
B13=$(q "select batch from migrations where migration='$MIG013'"); B14=$(q "select batch from migrations where migration='$MIG014'"); B15=$(q "select batch from migrations where migration='$MIG015'")
say "migration batches: 013=$B13 014=$B14 015=$B15 (migrate:rollback --path alone only sees the LAST batch, so --batch is required)"
timed "10c. migrate:rollback 015, 014, 013 (in this order)" bash -c "cd '$ROOT/backend' && php artisan migrate:rollback --force --batch=$B15 $(paths $MIG015) && php artisan migrate:rollback --force --batch=$B14 $(paths $MIG014) && php artisan migrate:rollback --force --batch=$B13 $(paths $MIG013)"
say "rolled back: 013/014/015 rows left in migrations table = $(q "select count(*) from migrations where migration in ('$MIG013','$MIG014','$MIG015')") (expect 0)"

timed "11. re-run after rollback: migrate (013..015 again)" art migrate --force
timed "11b. grants.sql again" bash -c "PGPASSWORD=$OWNER_PW '$PSQL' -v ON_ERROR_STOP=1 -X -q -h 127.0.0.1 -U dms_owner -d $DB -f '$ROOT/deploy/db/grants.sql' && echo grants applied"
say "after re-run: locations=$(q "select count(*) from locations") stops-linked=$(q "select count(*) from request_locations where location_id is not null") submitted-left=$(q "select count(*) from distribution_requests where status='submitted'") in_review=$(q "select count(*) from distribution_requests where status='in_review'") urgent-total=$(q "select count(*) from distribution_requests where priority='urgent'") max-LOC-M=$(q "select max(code) from locations where code like 'LOC-M-%'")"
timed "11c. second sign-off + cutover on a NEW batch (a rolled back batch is never reused)" bash -c "cd '$ROOT/backend' && php artisan dms:role-cutover-signoff --batch=cr-0001-cutover-r2 --manager=syn.user4@synthetic.invalid --super-admin=syn.user1@synthetic.invalid --super-admins=$SA && php artisan dms:role-cutover --batch=cr-0001-cutover-r2 --super-admins=$SA --force | head -3"
say "final post-checks: tokens=$(q "select count(*) from personal_access_tokens") active-super_admin=$(q "select count(*) from user_role ur join roles r on r.id=ur.role_id join users u on u.id=ur.user_id where r.code='super_admin' and u.is_active") active-manager=$(q "select count(*) from user_role ur join roles r on r.id=ur.role_id join users u on u.id=ur.user_id where r.code='manager' and u.is_active")"
timed "12. maintenance mode off" art up

say ""; say "free $FREE_PATH at end: $(free_mb) MB"
rm -f "$OUT/pre-migration.dump" "$OUT/mapping-report.csv"
say "backup and mapping report (names and emails) deleted from $OUT"
exit 0
