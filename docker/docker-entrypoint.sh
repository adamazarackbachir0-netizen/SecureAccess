#!/bin/sh
set -e

mkdir -p /app/storage/framework/{cache,data,sessions,views} /app/storage/logs /app/bootstrap/cache
chown -R www-data:www-data /app/storage /app/bootstrap/cache

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    cd /app
    php artisan migrate --force --no-interaction
    php artisan db:seed --force --no-interaction
fi

php-fpm -D
exec nginx -g 'daemon off;'
