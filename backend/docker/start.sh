#!/bin/sh
# Starts the API ("php-fpm") or the queue worker. The API prepares the database first.
set -e

if [ "$1" = "php-fpm" ]; then
    php artisan migrate --force

    # First start only: add the demo data and make an app key. The key stays in a Docker volume, never in the image.
    if [ ! -s /state/app.key ]; then
        php artisan db:seed --force
        php artisan key:generate --show > /state/app.key
    fi
fi

APP_KEY=$(cat /state/app.key)
export APP_KEY

exec "$@"
