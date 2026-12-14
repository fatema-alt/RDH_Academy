#!/usr/bin/env bash
set -euo pipefail

# RDH Academy Hostinger deployment script
git pull origin main
rm -f bootstrap/cache/*.php
composer install --no-dev --no-scripts --optimize-autoloader --no-interaction
rm -f bootstrap/cache/*.php
composer dump-autoload --optimize --no-dev --no-interaction
php artisan package:discover --ansi
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Deployment complete."
