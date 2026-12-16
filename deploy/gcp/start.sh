#!/bin/sh
# Cloud Run service entrypoint: runs as dms_app only; owner credentials are never present here.
set -eu
cd /var/www/backend
if [ -n "${PG_OWNER_PASSWORD:-}" ]; then
  echo "Refusing to start: the app service must not hold the dms_owner password (deploy/README.md)." >&2
  exit 1
fi
# storage/app is the Cloud Storage volume (files survive restarts); the rest is local scratch.
mkdir -p storage/app/private storage/app/public storage/framework/cache storage/framework/sessions storage/framework/views storage/logs
chown -R www-data:www-data storage/framework storage/logs bootstrap/cache
su -s /bin/sh www-data -c "php artisan config:cache --no-interaction"
exec /usr/bin/supervisord -c /etc/supervisor/supervisord.conf
