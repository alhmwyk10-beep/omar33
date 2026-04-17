#!/bin/sh
set -eu
cd /var/www/html

if [ -z "${APP_KEY:-}" ]; then
    echo "error: set APP_KEY in the host environment (e.g. php artisan key:generate --show on a trusted machine)" >&2
    exit 1
fi

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ] && [ -n "${DB_DATABASE:-}" ]; then
    mkdir -p "$(dirname "$DB_DATABASE")" 2>/dev/null || true
    touch "$DB_DATABASE" 2>/dev/null || true
fi

php artisan config:clear 2>/dev/null || true
php artisan storage:link 2>/dev/null || true
php artisan migrate --force

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
