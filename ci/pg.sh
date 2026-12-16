#!/usr/bin/env bash
# PostgreSQL-only test harness runner (T-037). Same script for GitHub Actions and a local PostgreSQL 17.
#
#   bash ci/pg.sh                       # local: superuser "postgres" (trust auth), DB "dms_pgtest"
#   PG_FULL_SUITE=0 bash ci/pg.sh       # only the `pgsql` group (plus negative control)
#
# What it does:
#   1. creates roles dms_owner, dms_app, dms_readonly from deploy/db/roles.sql and the throwaway test database
#      (idempotent; DATABASE-SCHEMA 18.1). The DB name MUST end in "_test" or "_pgtest": it is wiped with migrate:fresh.
#   2. migrate:fresh as dms_owner (the tables are owned by it), then deploy/db/grants.sql (T-046: per-table
#      least privilege for dms_app, column grants for dms_readonly)
#   3. negative control: CI_REQUIRE_PG=1 against SQLite must FAIL the `pgsql` group
#   4. runs group `pgsql` with CI_REQUIRE_PG=1, then (PG_FULL_SUITE=1) the full suite on PostgreSQL. Both run with the
#      application connection as dms_app, like production (S3 security review F2: as the table owner a grant gap hides).
#      Tests that need the owner (retention, cutover, migration round trip, grants) use the `pgsql_owner` connection.
#      PG_APP_SUITE=0 runs the suites as dms_owner instead (debugging only, never CI).
#   5. writes the PG-only report to stdout and $GITHUB_STEP_SUMMARY
# WARNING: local runs execute ALTER ROLE ... PASSWORD on dms_owner and dms_app, resetting them to the known
#   throwaway test passwords below. Only run against a development PostgreSQL, never a shared or real one.
# Settings (env): DB_HOST DB_PORT PG_TEST_DATABASE (default dms_pgtest; DB_DATABASE is ignored)
#   PG_APP_SUITE (1: suites run as dms_app; 0: as dms_owner)
#   PG_RESET_ROLES (0; set 1 to allow resetting roles that own non-test databases)
#   PG_SUPER_USER (postgres) PG_SUPER_PASSWORD PG_OWNER_PASSWORD PG_APP_PASSWORD (throwaway test values) PSQL
set -euo pipefail
cd "$(dirname "$0")/.."
ROOT=$(pwd)

export DB_HOST=${DB_HOST:-127.0.0.1}
export DB_PORT=${DB_PORT:-5432}
PG_TEST_DATABASE=${PG_TEST_DATABASE:-dms_pgtest}
export DB_DATABASE=$PG_TEST_DATABASE   # never inherited from the caller shell: this DB is dropped/wiped
export PG_OWNER_USERNAME=${PG_OWNER_USERNAME:-dms_owner}
export PG_OWNER_PASSWORD=${PG_OWNER_PASSWORD:-dms_owner_test}
export PG_APP_USERNAME=${PG_APP_USERNAME:-dms_app}
export PG_APP_PASSWORD=${PG_APP_PASSWORD:-dms_app_test}
PG_SUPER_USER=${PG_SUPER_USER:-postgres}
PG_FULL_SUITE=${PG_FULL_SUITE:-1}
PG_APP_SUITE=${PG_APP_SUITE:-1}
# the tables must be OWNED by dms_owner (trigger retention path, grants): migrate:fresh and grants.sql always run as it;
# the suites switch to dms_app below (PG_APP_SUITE=1)
export DB_USERNAME=$PG_OWNER_USERNAME
export DB_PASSWORD=$PG_OWNER_PASSWORD

case "$PG_TEST_DATABASE" in
  *_test|*_pgtest) ;;
  *) echo "Refusing: PG_TEST_DATABASE='$PG_TEST_DATABASE' must end in '_test' or '_pgtest' (it is wiped with migrate:fresh)." >&2; exit 1 ;;
esac

PSQL=${PSQL:-$(command -v psql || true)}
[ -z "$PSQL" ] && [ -x "/c/Program Files/PostgreSQL/17/bin/psql.exe" ] && PSQL="/c/Program Files/PostgreSQL/17/bin/psql.exe"
[ -n "$PSQL" ] || { echo "psql not found (set PSQL=...)" >&2; exit 1; }
[ -z "${PG_SUPER_PASSWORD:-}" ] || export PGPASSWORD=$PG_SUPER_PASSWORD
sql() { "$PSQL" -v ON_ERROR_STOP=1 -X -q -h "$DB_HOST" -p "$DB_PORT" -U "$PG_SUPER_USER" "$@"; }

step() { printf '\n==> %s\n' "$*"; }
# PG_KEEP_REPORTS=<dir>: keep the junit files there (triage of failures); default a temp dir removed at the end
REPORTS=${PG_KEEP_REPORTS:-$(mktemp -d)}
mkdir -p "$REPORTS"
PHPUNIT=(php -d memory_limit=2G vendor/bin/phpunit)

step "roles and database ($PG_OWNER_USERNAME, $PG_APP_USERNAME, $DB_DATABASE)"
# roles.sql (T-046) creates dms_owner, dms_app and dms_readonly (idempotent) and fixes the schema ownership; the
# throwaway passwords are set here, never in the file.
# Guard (T-046 review F1/F5): the roles are cluster-wide and the passwords below are reset to known throwaway values.
# Refuse when dms_owner or dms_app already own a database whose name does not end in "test" (a real DMS cluster),
# unless PG_RESET_ROLES=1 is set explicitly.
if [ "${PG_RESET_ROLES:-0}" != "1" ]; then
  foreign=$(sql -d postgres -tA -c "SELECT string_agg(d.datname, ', ') FROM pg_database d JOIN pg_roles r ON r.oid = d.datdba WHERE r.rolname IN ('$PG_OWNER_USERNAME', '$PG_APP_USERNAME', 'dms_readonly') AND d.datname NOT LIKE '%test'")
  if [ -n "$foreign" ]; then
    echo "Refusing: roles $PG_OWNER_USERNAME/$PG_APP_USERNAME already own non-test database(s): $foreign. This script resets their passwords to known test values. Set PG_RESET_ROLES=1 only if this cluster is a disposable development one." >&2
    exit 1
  fi
fi
if [ -z "$(sql -d postgres -tA -c "SELECT 1 FROM pg_database WHERE datname = '$DB_DATABASE'")" ]; then
  sql -d postgres -c "DO \$\$ BEGIN IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = '$PG_OWNER_USERNAME') THEN CREATE ROLE $PG_OWNER_USERNAME LOGIN; END IF; END \$\$"
  sql -d postgres -c "CREATE DATABASE $DB_DATABASE OWNER $PG_OWNER_USERNAME"
fi
sql -d "$DB_DATABASE" -f deploy/db/roles.sql
sql -d "$DB_DATABASE" <<SQL
ALTER ROLE $PG_OWNER_USERNAME PASSWORD '$PG_OWNER_PASSWORD';
ALTER ROLE $PG_APP_USERNAME PASSWORD '$PG_APP_PASSWORD';
SQL

cd backend
if [ ! -f .env ]; then cp .env.example .env && php artisan key:generate --quiet; fi
# Schema + grants + reference data, always as dms_owner. Repeated before the dms_app pass because the owner-only tests
# (migration round trip, cutover) rebuild the schema.
prepare_database() {
  step "migrate:fresh on PostgreSQL"
  DB_CONNECTION=pgsql php artisan migrate:fresh --force
  step "grants.sql as $PG_OWNER_USERNAME (dms_app: least privilege; fails closed on a table without an entry)"
  PGPASSWORD=$PG_OWNER_PASSWORD "$PSQL" -v ON_ERROR_STOP=1 -X -q -h "$DB_HOST" -p "$DB_PORT" -U "$PG_OWNER_USERNAME" -d "$DB_DATABASE" -f "$ROOT/deploy/db/grants.sql"
  if [ "${1:-}" = "seed" ]; then
    # roles and permissions are SELECT-only for dms_app: seeded once by the owner, like the cutover does
    step "reference data as $PG_OWNER_USERNAME (RbacSeeder)"
    DB_CONNECTION=pgsql php artisan db:seed --class='Database\Seeders\RbacSeeder' --force
  fi
}
prepare_database

step "negative control: CI_REQUIRE_PG=1 on SQLite must fail the pgsql group"
set +e
neg=$(PG_APP_SUITE=0 CI_REQUIRE_PG=1 DB_CONNECTION=sqlite DB_DATABASE=:memory: DB_USERNAME= DB_PASSWORD= "${PHPUNIT[@]}" --group pgsql 2>&1)
neg_rc=$?
set -e
if [ "$neg_rc" -eq 0 ] || ! grep -q "CI_REQUIRE_PG=1" <<<"$neg"; then
  echo "FAIL: pgsql group did not fail on SQLite with CI_REQUIRE_PG=1 (rc=$neg_rc)" >&2
  exit 1
fi
echo "ok: failed as required (rc=$neg_rc)"

export DB_CONNECTION=pgsql CI_REQUIRE_PG=1 DB_URL=
rc=0
pg_xml=$REPORTS/pg.xml
full_xml=-
owner_xml=
if [ "$PG_APP_SUITE" = "1" ]; then
  # Pass 1: the tests that need the table owner (group pg-owner: triggers, retention, cutover, migration round trip,
  # schema DDL), on the dms_owner connection. They may rebuild the schema, so pass 2 prepares the database again.
  step "pgsql owner-only tests on PostgreSQL 17 (group pg-owner, application connection: $DB_USERNAME)"
  "${PHPUNIT[@]}" --group pg-owner --log-junit "$REPORTS/pg-owner.xml" || rc=$?
  prepare_database seed

  # Pass 2: everything else with the application connection as dms_app, like production. migrate:fresh and the
  # reference data happened above (tests/TestCase.php skips RefreshDatabase's migrate:fresh on PG_APP_SUITE=1).
  export DB_USERNAME=$PG_APP_USERNAME DB_PASSWORD=$PG_APP_PASSWORD PG_APP_SUITE=1
  step "pgsql group on PostgreSQL 17 (CI_REQUIRE_PG=1, application connection: $DB_USERNAME)"
  "${PHPUNIT[@]}" --group pgsql --exclude-group pg-owner --log-junit "$REPORTS/pg.xml" || rc=$?
  owner_xml=$REPORTS/pg-owner.xml
  if [ "$PG_FULL_SUITE" = "1" ]; then
    step "full suite on PostgreSQL (application connection: $DB_USERNAME)"
    full_rc=0
    "${PHPUNIT[@]}" --exclude-group pg-owner --log-junit "$REPORTS/full.xml" || full_rc=$?
    [ "$full_rc" -eq 0 ] || rc=$full_rc
    full_xml=$REPORTS/full.xml
  fi
else
  step "pgsql group on PostgreSQL 17 (CI_REQUIRE_PG=1, application connection: $DB_USERNAME)"
  "${PHPUNIT[@]}" --group pgsql --log-junit "$REPORTS/pg.xml" || rc=$?
  if [ "$PG_FULL_SUITE" = "1" ]; then
    step "full suite on PostgreSQL (application connection: $DB_USERNAME)"
    full_rc=0
    "${PHPUNIT[@]}" --log-junit "$REPORTS/full.xml" || full_rc=$?
    [ "$full_rc" -eq 0 ] || rc=$full_rc
    full_xml=$REPORTS/full.xml
  fi
fi

step "PG-only report"
report_rc=0
php "$ROOT/ci/pg-report.php" "$pg_xml" "$full_xml" $owner_xml | tee "$REPORTS/report.md" || report_rc=$?
[ -z "${GITHUB_STEP_SUMMARY:-}" ] || cat "$REPORTS/report.md" >> "$GITHUB_STEP_SUMMARY"
[ "$report_rc" -eq 0 ] || rc=$report_rc
[ -n "${PG_KEEP_REPORTS:-}" ] || rm -rf "$REPORTS"
exit "$rc"
