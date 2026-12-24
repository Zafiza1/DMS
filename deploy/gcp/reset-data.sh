#!/bin/sh
# One-off command of the Cloud Run Job "dms-migrate" (dms_owner), pre-operational use only: deletes all vehicles, crew,
# locations and requests (with their plans and trips) and enters sample data. Without RESET_CONFIRM=<database> it only counts.
set -eu
cd /var/www/backend
: "${PG_OWNER_PASSWORD:?PG_OWNER_PASSWORD (dms_owner) is required}"
export DB_USERNAME=dms_owner DB_PASSWORD="$PG_OWNER_PASSWORD"
if [ -n "${RESET_CONFIRM:-}" ]; then
  exec php artisan dms:reset-operational-data --confirm="$RESET_CONFIRM" --no-interaction
fi
exec php artisan dms:reset-operational-data --no-interaction
