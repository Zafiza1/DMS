#!/bin/sh
# One-off command of the Cloud Run Job "dms-migrate" (dms_owner): removes the locations that are not from the ERP.
# Without REMOVE_CONFIRM=<database> it only lists what it would do.
# REMOVE_MOVE=GDG-1:GUDANG-1 first gives the work of a location to an ERP one (separate several pairs with a comma).
set -eu
cd /var/www/backend
: "${PG_OWNER_PASSWORD:?PG_OWNER_PASSWORD (dms_owner) is required}"
export DB_USERNAME=dms_owner DB_PASSWORD="$PG_OWNER_PASSWORD"
if [ -n "${REMOVE_CONFIRM:-}" ]; then
  exec php artisan dms:remove-non-erp-locations --move="${REMOVE_MOVE:-}" --confirm="$REMOVE_CONFIRM" --no-interaction
fi
exec php artisan dms:remove-non-erp-locations --move="${REMOVE_MOVE:-}" --no-interaction
