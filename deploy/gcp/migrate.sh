#!/bin/sh
# Cloud Run Job "dms-migrate" (dms_owner). Order of deploy/db/README.md: migrate -> grants.sql -> reference data.
# The app keeps serving during migrate (no `artisan down` across instances): run it before deploying a new revision.
set -eu
cd /var/www/backend
: "${PG_OWNER_PASSWORD:?PG_OWNER_PASSWORD (dms_owner) is required}"
export DB_USERNAME=dms_owner DB_PASSWORD="$PG_OWNER_PASSWORD"

echo "==> migrate (dms_owner)"
php artisan migrate --force --no-interaction

echo "==> grants.sql (dms_owner)"
PGPASSWORD="$PG_OWNER_PASSWORD" psql -v ON_ERROR_STOP=1 -X -q -h "$DB_HOST" -p "${DB_PORT:-5432}" -U dms_owner -d "$DB_DATABASE" \
  -f /var/www/deploy/db/grants.sql

echo "==> reference data (DmsSeeder: departments, roles and permissions, request types; no users in production)"
php artisan db:seed --class=DmsSeeder --force --no-interaction

if [ -n "${BOOTSTRAP_SUPER_ADMIN_EMAIL:-}" ]; then
  echo "==> first Super Admin and Manager (dms:bootstrap-admins)"
  php artisan dms:bootstrap-admins --no-interaction \
    --super-admin-email="$BOOTSTRAP_SUPER_ADMIN_EMAIL" --super-admin-name="${BOOTSTRAP_SUPER_ADMIN_NAME:-}" \
    --manager-email="${BOOTSTRAP_MANAGER_EMAIL:-}" --manager-name="${BOOTSTRAP_MANAGER_NAME:-}"
fi
echo "==> done"
