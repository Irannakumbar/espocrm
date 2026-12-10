#!/usr/bin/env bash
set -euo pipefail

APP_PORT="${PORT:-80}"

if [[ "$APP_PORT" =~ ^[0-9]+$ ]] && [[ "$APP_PORT" != "80" ]]; then
    sed -ri "s/^Listen [0-9]+/Listen ${APP_PORT}/g" /etc/apache2/ports.conf
    sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${APP_PORT}>/g" /etc/apache2/sites-available/000-default.conf
fi

if [[ -f /usr/local/bin/bootstrap-existing-db.php ]]; then
    php /usr/local/bin/bootstrap-existing-db.php || true
    chown -R www-data:www-data /var/www/html/data || true
fi

exec docker-entrypoint.sh "$@"
