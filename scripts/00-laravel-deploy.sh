#!/usr/bin/env bash
# 00-laravel-deploy.sh
#!/usr/bin/env bash
set -e

echo "Running composer"
composer install --no-dev --prefer-dist --optimize-autoloader --working-dir=/var/www/html

echo "Publishing AdminLTE assets (if using jeroennoten/laravel-adminlte)"
php artisan adminlte:install --only=assets || true

echo "Building frontend (Vite or Mix)"
# If you use Vite (Laravel 9+ default):
npm ci
npm run build
# If you use Mix instead, replace with:
# npm ci && npm run production

echo "Link storage (if you serve from storage)"
php artisan storage:link || true

echo "Caching config/routes/views"
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Running migrations"
php artisan migrate --force

