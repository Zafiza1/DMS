#!/bin/sh
# Cloud Run Job "dms-retention" (dms_owner), started nightly by Cloud Scheduler. Deletes nothing until a Super Admin
# has set the retention.* policy values (APR-0009, APR-0016).
set -eu
cd /var/www/backend
: "${PG_OWNER_PASSWORD:?PG_OWNER_PASSWORD (dms_owner) is required}"
exec php artisan dms:retention-prune --no-interaction
