#!/bin/sh
set -e

mkdir -p /var/www/html/storage/framework/cache /var/www/html/storage/framework/sessions /var/www/html/storage/framework/views
mkdir -p /var/www/html/storage/logs /var/www/html/bootstrap/cache
touch /var/www/html/database/database.sqlite
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/database

php artisan config:cache
php artisan migrate --force

exec apache2-foreground
