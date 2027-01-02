# DMS on Cloud Run (APR-0017): one image, three uses.
#   service (default CMD): nginx + php-fpm + queue worker + scheduler, as dms_app
#   job "migrate":   deploy/gcp/migrate.sh   (dms_owner: migrate, grants.sql, reference data, optional first admins)
#   job "retention": deploy/gcp/retention.sh (dms_owner: dms:retention-prune)
# Build from the repository root: docker build -f deploy/gcp/Dockerfile .

FROM node:24-bookworm-slim AS frontend
WORKDIR /src/frontend
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY frontend/ ./
RUN npm run build

FROM composer:2 AS vendor
WORKDIR /src/backend
COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs
COPY backend/ ./
RUN composer dump-autoload --no-dev --optimize --no-scripts

FROM php:8.5-fpm
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
# gd: every uploaded photo and signature is re-encoded; the check stops a build without it.
RUN install-php-extensions pdo_pgsql pgsql intl opcache gd \
    && php -r 'foreach (["imagejpeg", "imagepng", "imagewebp", "finfo_open"] as $f) { if (! function_exists($f)) { fwrite(STDERR, "missing $f\n"); exit(1); } }' \
    && apt-get update \
    && apt-get install -y --no-install-recommends nginx supervisor postgresql-client \
    && rm -rf /var/lib/apt/lists/* /etc/nginx/sites-enabled/default

WORKDIR /var/www
COPY --from=vendor /src/backend /var/www/backend
COPY --from=frontend /src/frontend/dist /var/www/frontend/dist
COPY deploy/db /var/www/deploy/db
COPY deploy/gcp /var/www/deploy/gcp
RUN cp deploy/gcp/nginx.conf /etc/nginx/nginx.conf \
    && cp deploy/gcp/supervisord.conf /etc/supervisor/supervisord.conf \
    && cp deploy/gcp/php.ini /usr/local/etc/php/conf.d/zz-dms.ini \
    && cp deploy/gcp/php-fpm.conf /usr/local/etc/php-fpm.d/zz-dms.conf \
    && chmod 755 deploy/gcp/*.sh \
    && rm -f backend/.env \
    && cd backend && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache

ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr LOG_LEVEL=warning LOG_SECURITY_CHANNELS=stderr \
    DB_CONNECTION=pgsql DB_PORT=5432 QUEUE_CONNECTION=database CACHE_STORE=database \
    SESSION_DRIVER=database SESSION_SECURE_COOKIE=true SESSION_ENCRYPT=true FILESYSTEM_DISK=local \
    RETENTION_IN_APP_SCHEDULER=false
EXPOSE 8080
CMD ["/var/www/deploy/gcp/start.sh"]
