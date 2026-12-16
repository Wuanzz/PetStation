#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

mkdir -p \
    storage/app/public/categories \
    storage/app/public/products \
    storage/app/public/spa-services \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

rm -f bootstrap/cache/config.php bootstrap/cache/routes-v7.php bootstrap/cache/events.php

echo "Waiting for database connection..."
max_attempts=30
attempt=1
until php -r '
    require "vendor/autoload.php";
    $app = require "bootstrap/app.php";
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    Illuminate\Support\Facades\DB::connection()->getPdo();
' >/dev/null 2>&1; do
    if [ "$attempt" -ge "$max_attempts" ]; then
        echo "Database connection failed after ${max_attempts} attempts."
        php -r '
            require "vendor/autoload.php";
            $app = require "bootstrap/app.php";
            $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            Illuminate\Support\Facades\DB::connection()->getPdo();
        ' || true
        exit 1
    fi
    echo "Database not ready yet (${attempt}/${max_attempts})..."
    attempt=$((attempt + 1))
    sleep 2
done
echo "Database connection established."

php artisan storage:link --force
php artisan migrate --force

USER_COUNT=$(php -r '
    require "vendor/autoload.php";
    $app = require "bootstrap/app.php";
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    echo (int) App\Models\User::count();
')

if [ "${USER_COUNT}" -eq 0 ]; then
    echo "Users table is empty. Running php artisan db:seed --force..."
    php artisan db:seed --force
else
    echo "Users table already has ${USER_COUNT} record(s). Skipping db:seed."
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data storage bootstrap/cache
chown -h www-data:www-data public/storage
chmod -R ug+rwX storage bootstrap/cache

export PORT="${PORT:-10000}"
envsubst '${PORT}' < /etc/nginx/templates/default.conf.template > /etc/nginx/conf.d/default.conf

php-fpm -D
echo "Starting PetStation web server on port ${PORT}..."
exec nginx -g "daemon off;"
