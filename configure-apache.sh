#!/bin/sh
# Sourced after package installation and again before each container start.
set -eu
export APACHE_CONFDIR=/etc/apache2 APACHE_ENVVARS=/etc/apache2/envvars
unset APACHE_ARGUMENTS APACHE_HTTPD
: "${PORT:=8080}"
case "$PORT" in *[!0-9]*) echo "Invalid PORT" >&2; exit 1 ;; esac
if ! [ "$PORT" -ge 1 ] || ! [ "$PORT" -le 65535 ]; then
    echo "PORT must be between 1 and 65535" >&2
    exit 1
fi

(
    cd "$APACHE_CONFDIR"
    # mod_php requires prefork. Clear stale module links even if Apache
    # cannot parse its current configuration, then restore the packaged pair.
    rm -f mods-enabled/mpm_*.load mods-enabled/mpm_*.conf
    a2enmod -q mpm_prefork

    # Keep a single MPM directive, including when a drop-in loads one directly.
    pattern='^[[:space:]]*LoadModule[[:space:]]+mpm_[[:alnum:]_]+_module[[:space:]]'
    for file in apache2.conf mods-enabled/*.load mods-enabled/*.conf conf-enabled/*.conf sites-enabled/*.conf; do
        [ -f "$file" ] || continue
        [ "$file" != mods-enabled/mpm_prefork.load ] || continue
        if grep -Eiq "$pattern" "$file"; then
            sed -Ei --follow-symlinks "/$pattern/Id" "$file"
        fi
    done

    printf 'Listen 0.0.0.0:%s\n' "$PORT" > ports.conf
    sed -Ei "s/<VirtualHost [*]:[0-9]+>/<VirtualHost *:$PORT>/" sites-available/000-default.conf
    apache2ctl configtest
    modules=$(apache2ctl -M)
    mpms=$(printf '%s\n' "$modules" | awk '$1 ~ /^mpm_/ {print $1}')
    echo "Apache MPM: $mpms"
    [ "$mpms" = mpm_prefork_module ]
)
