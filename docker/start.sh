#!/bin/sh
set -eu
cd /app

# Never generate a new APP_KEY during container startup. Existing encrypted
# registry data and identity fingerprints depend on a stable key.
if [ "${APP_ENV:-production}" = production ]; then
    if [ -z "${APP_KEY:-}" ]; then
        echo 'APP_KEY must be provided securely before startup.' >&2
        exit 1
    fi
    if [ "${APP_DEBUG:-false}" != false ] || [ "${SESSION_SECURE_COOKIE:-true}" != true ]; then
        echo 'Production requires APP_DEBUG=false and SESSION_SECURE_COOKIE=true.' >&2
        exit 1
    fi
    case "${APP_URL:-}" in https://*) ;; *) echo 'Production requires HTTPS APP_URL.' >&2; exit 1;; esac
    case "${DB_SSLMODE:-}" in require|verify-ca|verify-full) ;; *) echo 'Production requires encrypted PostgreSQL connectivity.' >&2; exit 1;; esac
fi

# Schema is provisioned independently. Startup does not run migrations or
# mutate it. Only the operator may explicitly enable first-admin bootstrap.
if [ "${TAKAFUL_BOOTSTRAP_ADMIN:-0}" = '1' ]; then
    runuser -u www-data -- php artisan takaful:bootstrap-admin --no-interaction
    unset TAKAFUL_BOOTSTRAP_PASSWORD TAKAFUL_BOOTSTRAP_EMAIL TAKAFUL_BOOTSTRAP_NAME
fi
exec apache2-foreground
