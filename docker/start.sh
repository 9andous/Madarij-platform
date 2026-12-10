#!/bin/sh
# Start script for the trial container. The host generates a random
# base64 value for APP_KEY; Laravel expects it with the base64: prefix.
set -e
case "$APP_KEY" in base64:*) ;; *) export APP_KEY="base64:$APP_KEY" ;; esac
export APP_URL="${APP_URL:-$RENDER_EXTERNAL_URL}"

php artisan migrate --force
if [ "$APP_ENV" = "staging" ]; then
    php artisan madarij:trial-setup
fi
php artisan view:cache

exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}" --no-reload
