#!/usr/bin/env bash
set -euo pipefail

APP_PORT="${PORT:-80}"

if [[ "$APP_PORT" =~ ^[0-9]+$ ]] && [[ "$APP_PORT" != "80" ]]; then
    sed -ri "s/^Listen [0-9]+/Listen ${APP_PORT}/g" /etc/apache2/ports.conf
    sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${APP_PORT}>/g" /etc/apache2/sites-available/000-default.conf
fi

exec docker-entrypoint.sh "$@"
