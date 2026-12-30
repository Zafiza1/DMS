#!/bin/sh
# One-off command of the Cloud Run Job "dms-migrate" (dms_owner): removes the drivers and crew that are not from the ERP.
# REMOVE_FROM_TRIPS=1 takes them off their trips first, so that they all go.
# Without REMOVE_CONFIRM=<database> it only lists what it would do.
set -eu
cd /var/www/backend
: "${PG_OWNER_PASSWORD:?PG_OWNER_PASSWORD (dms_owner) is required}"
export DB_USERNAME=dms_owner DB_PASSWORD="$PG_OWNER_PASSWORD"
set -- --no-interaction
if [ -n "${REMOVE_FROM_TRIPS:-}" ]; then set -- "$@" --from-trips; fi
if [ -n "${REMOVE_CONFIRM:-}" ]; then
  set -- "$@" --confirm="$REMOVE_CONFIRM"
fi
exec php artisan dms:remove-manual-crew "$@"
