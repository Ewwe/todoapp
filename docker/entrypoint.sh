#!/bin/sh
set -eu

cd /var/www/html

if [ ! -f .env ]; then
    cp .env.example .env
fi

if ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force --no-interaction
fi

if [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist
fi

mkdir -p database storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

php artisan migrate --force --no-interaction

# Remove a stale dev-server marker from a host-side `pnpm run dev` run, so the
# app always serves the build below instead of trying to reach :5173.
rm -f public/hot

pnpm install --frozen-lockfile
pnpm run build

exec php artisan serve --host=0.0.0.0 --port=8000
