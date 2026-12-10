#!/usr/bin/env bash
# Updates the live site with the latest code from GitHub.
# Run on the server, inside the project folder:   bash deploy.sh
set -euo pipefail
cd "$(dirname "$0")"

echo "==> Turning on maintenance mode"
php artisan down --retry=30 || true

echo "==> Getting the latest code"
git pull --ff-only

echo "==> Installing PHP packages"
composer install --no-dev --optimize-autoloader --no-interaction

echo "==> Updating the database"
php artisan migrate --force

echo "==> Caching settings, routes and pages"
php artisan optimize

echo "==> Back online"
php artisan up
echo "Done."
