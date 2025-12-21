#!/usr/bin/env bash
set -e

cd /var/www/html

if [ ! -f artisan ]; then
  echo "artisan not found. Make sure you mounted a Laravel project into /var/www/html"
  exec "$@"
fi

if [ ! -f .env ] && [ -f .env.example ]; then
  cp .env.example .env
fi

mkdir -p storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache || true
chmod -R 775 storage bootstrap/cache || true

if [ ! -d vendor ]; then
  composer install --no-interaction --prefer-dist --optimize-autoloader
fi

php -r "file_exists('.env') || exit(0);" \
  && php artisan key:generate --force >/dev/null 2>&1 || true

exec "$@"
