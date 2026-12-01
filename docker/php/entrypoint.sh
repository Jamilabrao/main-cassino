#!/bin/bash
set -e

cd /var/www/html

mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chmod -R 777 storage bootstrap/cache 2>/dev/null || true
touch storage/logs/laravel.log
chmod 666 storage/logs/laravel.log 2>/dev/null || true

if [ ! -f vendor/autoload.php ]; then
    echo "vendor ausente: instalando dependencias do Composer..."
    composer install --no-interaction --prefer-dist --no-dev --no-scripts --optimize-autoloader
fi

php artisan package:discover --ansi
if [ -d vendor/filament/filament ] && [ ! -d public/js/filament ]; then
    php artisan filament:assets || true
fi

exec apache2-foreground
