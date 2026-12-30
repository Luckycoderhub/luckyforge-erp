#!/bin/sh
set -eu
export APP_ENV=production APP_DEBUG=false
: "${APP_KEY:?Provide a persistent Laravel key}"
: "${PORT:=8080}"
sed -i "s/^Listen 80$/Listen $PORT/" /etc/apache2/ports.conf
sed -i "s/\*:80>/*:$PORT>/" /etc/apache2/sites-available/000-default.conf
mkdir -p storage/app/public storage/app/private storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views
chown -R www-data:www-data storage bootstrap/cache
[ -L public/storage ] || php artisan storage:link
su -s /bin/sh www-data -c 'php artisan migrate --force'
exec apache2-foreground
