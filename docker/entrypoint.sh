#!/bin/sh
set -eu

if [ -f /var/www/html/.env ] && ! grep -q '^APP_KEY=base64:' /var/www/html/.env; then
    php artisan key:generate --force --no-interaction
fi

exec "$@"
