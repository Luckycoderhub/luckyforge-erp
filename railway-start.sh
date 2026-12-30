#!/bin/sh
set -eu
export APP_ENV=production APP_DEBUG=false
: "${APP_KEY:?Provide a persistent Laravel key}"
. ./configure-apache.sh
mkdir -p storage/app/public storage/app/private storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views
chown -R www-data:www-data storage bootstrap/cache
[ -L public/storage ] || php artisan storage:link
su -s /bin/sh www-data -c 'php artisan migrate --force'
exec apache2-foreground
