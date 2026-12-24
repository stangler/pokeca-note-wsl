#!/usr/bin/env sh
set -eu

export PORT="${PORT:-8080}"
export DB_DATABASE="${DB_DATABASE:-/data/database.sqlite}"

mkdir -p /data /app/storage/framework/sessions /app/storage/framework/views /app/storage/framework/cache /app/storage/logs /app/bootstrap/cache
touch "${DB_DATABASE}"

php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan migrate --force

exec frankenphp php-server --listen ":${PORT}" --root /app/public
