#!/usr/bin/env bash
set -euo pipefail

ROLE="${CONTAINER_ROLE:-app}"
cd /var/www/html

# Ensure persistent and runtime writable directories exist with proper ownership
mkdir -p \
    storage/app/private \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/testing \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache

wait_for_postgres() {
    if [ "${DB_CONNECTION:-pgsql}" != "pgsql" ]; then
        return 0
    fi

    local host="${DB_HOST:-postgres}"
    local port="${DB_PORT:-5432}"
    local user="${DB_USERNAME:-teammatch}"
    local db="${DB_DATABASE:-teammatch}"
    local retries=30

    echo "[entrypoint:${ROLE}] Waiting for PostgreSQL at ${host}:${port}..."
    until pg_isready -h "${host}" -p "${port}" -U "${user}" -d "${db}" >/dev/null 2>&1; do
        retries=$((retries - 1))
        if [ "${retries}" -le 0 ]; then
            echo "[entrypoint:${ROLE}] ERROR: PostgreSQL did not become ready in time." >&2
            exit 1
        fi
        sleep 2
    done
    echo "[entrypoint:${ROLE}] PostgreSQL is ready."
}

if [ "${ROLE}" = "app" ]; then
    wait_for_postgres

    # Clear stale caches before rebuilding from runtime environment variables
    su-exec www-data php artisan optimize:clear --no-interaction >/dev/null 2>&1 || true

    # Ensure public storage symlink exists
    if [ ! -L public/storage ]; then
        su-exec www-data php artisan storage:link --force --no-interaction || true
    fi

    # Optional automatic migrations (idempotent)
    if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
        echo "[entrypoint:app] Running database migrations..."
        su-exec www-data php artisan migrate --force --no-interaction
    fi

    # Optional idempotent master data seeder (skills & interests)
    if [ "${RUN_MASTER_SEEDER:-false}" = "true" ]; then
        echo "[entrypoint:app] Running MasterDataSeeder..."
        su-exec www-data php artisan db:seed --class=MasterDataSeeder --force --no-interaction
    fi

    # Cache configuration, routes, events, and views for production performance
    if [ "${APP_ENV:-production}" = "production" ]; then
        echo "[entrypoint:app] Optimizing Laravel caches..."
        su-exec www-data php artisan optimize --no-interaction
    fi

    echo "[entrypoint:app] Starting web runtime (Nginx + PHP-FPM)..."
    exec "$@"
else
    wait_for_postgres

    if [ "${APP_ENV:-production}" = "production" ]; then
        su-exec www-data php artisan config:cache --no-interaction
    fi

    echo "[entrypoint:${ROLE}] Starting role process as www-data..."
    exec su-exec www-data "$@"
fi
