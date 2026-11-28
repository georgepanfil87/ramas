#!/bin/sh
# Boot-time Laravel tasks (docs/arhitectura.md §2: no shell on Render, migrations run on start).
# Sourced by the serversideup entrypoint; only runs for the default web command.
set -e

if [ "$SERVERSIDEUP_DEFAULT_COMMAND" != "true" ]; then
    return 0
fi

cd /var/www/html

php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction

# The database may be waking up (Neon sleep, compose start-up): retry a few times.
attempt=1
until php artisan migrate --force --no-interaction; do
    if [ "$attempt" -ge 5 ]; then
        echo "ramas: migrate failed after ${attempt} attempts" >&2
        exit 1
    fi
    attempt=$((attempt + 1))
    sleep 3
done
