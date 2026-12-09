#!/bin/sh
set -e

# Render injects $PORT; FrankenPHP/Caddy listens on it via SERVER_NAME.
export SERVER_NAME=":${PORT:-8080}"

# Warm caches and link storage. Non-fatal so a cold/booting DB never blocks boot.
php artisan config:cache --no-interaction || true
php artisan route:cache  --no-interaction || true
php artisan view:cache   --no-interaction || true
php artisan migrate --force --no-interaction || true
php artisan storage:link --no-interaction || true

# Hand off to the image's default CMD (frankenphp run --config ...).
exec docker-php-entrypoint "$@"
