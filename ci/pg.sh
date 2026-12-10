#!/usr/bin/env bash
# PostgreSQL-only test harness runner (T-037). Same script for GitHub Actions and a local PostgreSQL 17.
#
#   bash ci/pg.sh                       # local: superuser "postgres" (trust auth), DB "dms_pgtest"
#   PG_FULL_SUITE=0 bash ci/pg.sh       # only the `pgsql` group (plus negative control)
#
# What it does:
#   1. creates roles dms_owner (owns the DB and schema, DDL) and dms_app (DML only) and the throwaway
#      test database (idempotent; DATABASE-SCHEMA 18.1). The DB name MUST end in "test": it is wiped
#      with migrate:fresh.
#   2. migrate:fresh, then grants dms_app DML on every table (default privileges cover tables created later)
#   3. negative control: CI_REQUIRE_PG=1 against SQLite must FAIL the `pgsql` group
#   4. runs group `pgsql` with CI_REQUIRE_PG=1, then (PG_FULL_SUITE=1) the full suite on PostgreSQL
#   5. writes the PG-only report to stdout and $GITHUB_STEP_SUMMARY
# WARNING: local runs execute ALTER ROLE ... PASSWORD on dms_owner and dms_app, resetting them to the known
#   throwaway test passwords below. Only run against a development PostgreSQL, never a shared or real one.
# Settings (env): DB_HOST DB_PORT PG_TEST_DATABASE (default dms_pgtest; DB_DATABASE is ignored) DB_USERNAME (default dms_owner)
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
export DB_USERNAME=${DB_USERNAME:-$PG_OWNER_USERNAME}
export DB_PASSWORD=${DB_PASSWORD:-$PG_OWNER_PASSWORD}

case "$PG_TEST_DATABASE" in
  *test) ;;
  *) echo "Refusing: PG_TEST_DATABASE='$PG_TEST_DATABASE' must end in 'test' (it is wiped with migrate:fresh)." >&2; exit 1 ;;
esac

PSQL=${PSQL:-$(command -v psql || true)}
[ -z "$PSQL" ] && [ -x "/c/Program Files/PostgreSQL/17/bin/psql.exe" ] && PSQL="/c/Program Files/PostgreSQL/17/bin/psql.exe"
[ -n "$PSQL" ] || { echo "psql not found (set PSQL=...)" >&2; exit 1; }
[ -z "${PG_SUPER_PASSWORD:-}" ] || export PGPASSWORD=$PG_SUPER_PASSWORD
sql() { "$PSQL" -v ON_ERROR_STOP=1 -X -q -h "$DB_HOST" -p "$DB_PORT" -U "$PG_SUPER_USER" "$@"; }

step() { printf '\n==> %s\n' "$*"; }
REPORTS=$(mktemp -d)
PHPUNIT=(php -d memory_limit=2G vendor/bin/phpunit)

step "roles and database ($PG_OWNER_USERNAME, $PG_APP_USERNAME, $DB_DATABASE)"
sql -d postgres <<SQL
DO \$\$ BEGIN
  IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = '$PG_OWNER_USERNAME') THEN
    CREATE ROLE $PG_OWNER_USERNAME LOGIN;
  END IF;
  IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = '$PG_APP_USERNAME') THEN
    CREATE ROLE $PG_APP_USERNAME LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE;
  END IF;
END \$\$;
ALTER ROLE $PG_OWNER_USERNAME PASSWORD '$PG_OWNER_PASSWORD';
ALTER ROLE $PG_APP_USERNAME PASSWORD '$PG_APP_PASSWORD';
SQL
if [ -z "$(sql -d postgres -tA -c "SELECT 1 FROM pg_database WHERE datname = '$DB_DATABASE'")" ]; then
  sql -d postgres -c "CREATE DATABASE $DB_DATABASE OWNER $PG_OWNER_USERNAME"
fi
sql -d "$DB_DATABASE" <<SQL
ALTER DATABASE $DB_DATABASE OWNER TO $PG_OWNER_USERNAME;
ALTER SCHEMA public OWNER TO $PG_OWNER_USERNAME;
REVOKE CREATE ON SCHEMA public FROM PUBLIC;
GRANT CONNECT ON DATABASE $DB_DATABASE TO $PG_APP_USERNAME;
GRANT USAGE ON SCHEMA public TO $PG_APP_USERNAME;
ALTER DEFAULT PRIVILEGES FOR ROLE $PG_OWNER_USERNAME IN SCHEMA public GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO $PG_APP_USERNAME;
ALTER DEFAULT PRIVILEGES FOR ROLE $PG_OWNER_USERNAME IN SCHEMA public GRANT USAGE, SELECT ON SEQUENCES TO $PG_APP_USERNAME;
ALTER DEFAULT PRIVILEGES FOR ROLE $PG_SUPER_USER IN SCHEMA public GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO $PG_APP_USERNAME;
ALTER DEFAULT PRIVILEGES FOR ROLE $PG_SUPER_USER IN SCHEMA public GRANT USAGE, SELECT ON SEQUENCES TO $PG_APP_USERNAME;
SQL

cd backend
if [ ! -f .env ]; then cp .env.example .env && php artisan key:generate --quiet; fi
step "migrate:fresh on PostgreSQL"
DB_CONNECTION=pgsql php artisan migrate:fresh --force
sql -d "$DB_DATABASE" -c "GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO $PG_APP_USERNAME; GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO $PG_APP_USERNAME"

step "negative control: CI_REQUIRE_PG=1 on SQLite must fail the pgsql group"
set +e
neg=$(CI_REQUIRE_PG=1 DB_CONNECTION=sqlite DB_DATABASE=:memory: DB_USERNAME= DB_PASSWORD= "${PHPUNIT[@]}" --group pgsql 2>&1)
neg_rc=$?
set -e
if [ "$neg_rc" -eq 0 ] || ! grep -q "CI_REQUIRE_PG=1" <<<"$neg"; then
  echo "FAIL: pgsql group did not fail on SQLite with CI_REQUIRE_PG=1 (rc=$neg_rc)" >&2
  exit 1
fi
echo "ok: failed as required (rc=$neg_rc)"

step "pgsql group on PostgreSQL 17 (CI_REQUIRE_PG=1)"
export DB_CONNECTION=pgsql CI_REQUIRE_PG=1 DB_URL=
rc=0
"${PHPUNIT[@]}" --group pgsql --log-junit "$REPORTS/pg.xml" || rc=$?

full_xml=-
if [ "$PG_FULL_SUITE" = "1" ]; then
  step "full suite on PostgreSQL"
  full_rc=0
  "${PHPUNIT[@]}" --log-junit "$REPORTS/full.xml" || full_rc=$?
  [ "$full_rc" -eq 0 ] || rc=$full_rc
  full_xml=$REPORTS/full.xml
fi

step "PG-only report"
report_rc=0
php "$ROOT/ci/pg-report.php" "$REPORTS/pg.xml" "$full_xml" | tee "$REPORTS/report.md" || report_rc=$?
[ -z "${GITHUB_STEP_SUMMARY:-}" ] || cat "$REPORTS/report.md" >> "$GITHUB_STEP_SUMMARY"
[ "$report_rc" -eq 0 ] || rc=$report_rc
rm -rf "$REPORTS"
exit "$rc"
