#!/bin/sh
set -e

cd /var/www/html

# Ensure writable storage and cache directories exist when mounted over volumes
mkdir -p \
    storage/app/public \
    storage/app/private \
    storage/app/private/infra/nginx \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# Sync freshly built static public assets (build/, company-assets/, frontend-assets/)
# into shared public volume when mounted cleanly for Nginx.
if [ -d /var/www/public-dist ] && [ "${SKIP_PUBLIC_ASSET_SYNC:-false}" != "true" ]; then
    cp -a /var/www/public-dist/. /var/www/html/public/
fi

# Recreate storage symlink inside public/ pointing to storage/app/public
rm -rf /var/www/html/public/storage
ln -s /var/www/html/storage/app/public /var/www/html/public/storage

# Apply writable permissions for php-fpm, queue worker, and scheduler
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

# Run config/route/view optimization only for the primary php-fpm container in production
if [ "${APP_ENV:-production}" = "production" ] && [ "${1:-php-fpm}" = "php-fpm" ]; then
    if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
        php artisan migrate --force --no-interaction
    fi
    php artisan config:cache --no-interaction || true
    php artisan route:cache --no-interaction || true
    php artisan view:cache --no-interaction || true
fi

exec "$@"
