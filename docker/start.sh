#!/usr/bin/env bash
set -e

PORT_TO_USE="${PORT:-8080}"

# Configure Apache to listen on Railway's assigned $PORT
sed -ri "s/Listen [0-9]+/Listen ${PORT_TO_USE}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT_TO_USE}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure writable directories exist (important if a Railway volume is mounted on /storage)
mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs storage/app/public bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

# Clear stale caches, wait briefly if MySQL is still booting, then run migrations + idempotent seeder
php artisan config:clear
php artisan view:clear

for i in 1 2 3 4 5; do
    if php artisan migrate --force; then
        php artisan db:seed --force
        break
    fi
    echo "Database not ready yet (attempt $i/5), retrying in 3s..."
    sleep 3
done

# Symlink public/storage -> storage/app/public for uploaded child photos
php artisan storage:link || true

# Cache config, routes, and views for fast production responses
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Re-apply ownership AFTER artisan commands so Apache (www-data) can write sessions, views, cache, and logs
touch storage/logs/laravel.log
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

exec apache2-foreground
