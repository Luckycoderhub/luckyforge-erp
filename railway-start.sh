#!/bin/sh
set -eu
export APP_ENV=production APP_DEBUG=false
: "${APP_KEY:?Provide a persistent Laravel key}"
. ./configure-apache.sh
mkdir -p storage/app/public storage/app/private storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views
chown -R www-data:www-data storage bootstrap/cache
[ -L public/storage ] || php artisan storage:link
# Use runtime Railway variables, including explicit demo opt-outs.
su -s /bin/sh www-data -c 'php artisan config:clear'
su -s /bin/sh www-data -c 'php artisan migrate --force'
su -s /bin/sh www-data -c 'php artisan luckyforge:demo-setup --if-enabled' || echo "Demo unavailable. Staff sign-in remains active." >&2
exec apache2-foreground
