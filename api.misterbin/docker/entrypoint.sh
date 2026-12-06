#!/bin/sh
# Waits for the database, runs the migrations and, in demo mode, seeds an empty database.
set -e
cd /var/www/app

if [ "$1" = "apache2-foreground" ]; then
    echo "Waiting for the database..."
    i=0
    until php bin/console dbal:run-sql -q "SELECT 1" >/dev/null 2>&1; do
        i=$((i+1))
        if [ "$i" -ge 60 ]; then echo "Database unreachable" >&2; exit 1; fi
        sleep 2
    done
    php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
    if [ "${APP_DEMO:-0}" = "1" ]; then
        php bin/console app:demo:reset --if-empty --no-interaction
    fi
    chown -R www-data:www-data var
fi

exec docker-php-entrypoint "$@"
