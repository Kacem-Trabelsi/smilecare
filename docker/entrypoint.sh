#!/usr/bin/env bash
set -e

PORT_TO_USE="${PORT:-80}"
sed -i "s/Listen 80/Listen ${PORT_TO_USE}/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost \*:${PORT_TO_USE}>/g" /etc/apache2/sites-available/000-default.conf

export APP_ENV="${APP_ENV:-prod}"
export APP_DEBUG="${APP_DEBUG:-0}"

if [ -z "$APP_SECRET" ]; then
    export APP_SECRET="smilecare_prod_8f4e2a9c1b7d6034e5a8c92f"
fi

# Résolution automatique de DATABASE_URL (Vercel Neon / Postgres / MySQL)
RESOLVED_DB_URL=""
if [ -n "$DATABASE_URL" ] && [[ "$DATABASE_URL" != *"127.0.0.1"* ]]; then
    RESOLVED_DB_URL="$DATABASE_URL"
elif [ -n "$POSTGRES_URL" ]; then
    RESOLVED_DB_URL="$POSTGRES_URL"
elif [ -n "$POSTGRES_PRISMA_URL" ]; then
    RESOLVED_DB_URL="$POSTGRES_PRISMA_URL"
elif [ -n "$DATABASE_URL_UNPOOLED" ]; then
    RESOLVED_DB_URL="$DATABASE_URL_UNPOOLED"
fi

MIGRATION_DB_URL="${DATABASE_URL_UNPOOLED:-$RESOLVED_DB_URL}"

append_pg_server_version() {
    local url="$1"
    if [ -n "$url" ] && [[ "$url" == postgres* || "$url" == pgsql://* ]] && [[ "$url" != *"serverVersion="* ]]; then
        if [[ "$url" == *"?"* ]]; then
            url="${url}&serverVersion=16.0.0"
        else
            url="${url}?serverVersion=16.0.0"
        fi
    fi
    printf '%s' "$url"
}

RESOLVED_DB_URL="$(append_pg_server_version "$RESOLVED_DB_URL")"
MIGRATION_DB_URL="$(append_pg_server_version "$MIGRATION_DB_URL")"

if [ -n "$RESOLVED_DB_URL" ]; then
    export DATABASE_URL="$RESOLVED_DB_URL"
fi

# Écrit .env.local pour que Apache/mod_php et Symfony Dotenv disposent toujours des variables runtime
{
    echo "APP_ENV=${APP_ENV}"
    echo "APP_DEBUG=${APP_DEBUG}"
    echo "APP_SECRET='${APP_SECRET}'"
    if [ -n "$RESOLVED_DB_URL" ]; then
        echo "DATABASE_URL='${RESOLVED_DB_URL}'"
    else
        echo "[WARN] Aucune variable DATABASE_URL/POSTGRES_URL distante détectée !" >&2
    fi
} > /var/www/html/.env.local

mkdir -p /var/www/html/var/cache /var/www/html/var/log \
         /var/www/html/public/uploads/services \
         /var/www/html/public/uploads/praticiens \
         /var/www/html/public/uploads/avatars

php /var/www/html/bin/console cache:clear --env="${APP_ENV}" --no-debug || true
php /var/www/html/bin/console cache:warmup --env="${APP_ENV}" --no-debug || true

if [ -n "$MIGRATION_DB_URL" ]; then
    DATABASE_URL="$MIGRATION_DB_URL" php /var/www/html/bin/console doctrine:schema:update --force --no-interaction || echo "[ERR] schema:update failed" >&2
    DATABASE_URL="$MIGRATION_DB_URL" php /var/www/html/bin/console app:seed-if-empty --no-interaction || echo "[ERR] seed-if-empty failed" >&2
fi

# Toujours réappliquer les droits www-data APRÈS les commandes console exécutées en root
chown -R www-data:www-data /var/www/html/var /var/www/html/public/uploads /var/www/html/.env.local
chmod -R 775 /var/www/html/var /var/www/html/public/uploads

exec apache2-foreground
