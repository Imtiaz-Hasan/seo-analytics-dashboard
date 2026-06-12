#!/usr/bin/env sh
set -e
cd /var/www/html

# CONTAINER_ROLE is one of: app | queue | scheduler. Only "app" bootstraps the
# databases; the others wait until that's done before starting their worker.
ROLE="${CONTAINER_ROLE:-app}"

wait_for_mysql() {
    echo "Waiting for MySQL at ${DB_HOST}:${DB_PORT}..."
    until php -r "try { new PDO('mysql:host='.getenv('DB_HOST').';port='.getenv('DB_PORT'), getenv('DB_USERNAME'), getenv('DB_PASSWORD')); } catch (Throwable \$e) { exit(1); }" 2>/dev/null; do
        sleep 2
    done
}

wait_for_clickhouse() {
    echo "Waiting for ClickHouse at ${CLICKHOUSE_HOST}:${CLICKHOUSE_PORT}..."
    until php -r "exit(@file_get_contents('http://'.getenv('CLICKHOUSE_HOST').':'.getenv('CLICKHOUSE_PORT').'/ping') ? 0 : 1);" 2>/dev/null; do
        sleep 2
    done
}

wait_for_migrations() {
    echo "Waiting for migrations to complete..."
    until php artisan migrate:status >/dev/null 2>&1; do
        sleep 2
    done
}

wait_for_mysql

if [ "$ROLE" = "app" ]; then
    # Generate an APP_KEY on first run only (persisted via the mounted .env).
    if ! grep -q "^APP_KEY=base64:" .env 2>/dev/null; then
        php artisan key:generate --force
    fi

    wait_for_clickhouse

    php artisan config:clear
    php artisan migrate --force
    php artisan clickhouse:install

    if [ "$DEMO_MODE" = "true" ]; then
        php artisan db:seed --force
    else
        php artisan db:seed --class="Database\\Seeders\\AdminSeeder" --force
    fi
else
    wait_for_migrations
fi

exec "$@"
