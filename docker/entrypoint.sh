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

mkdir -p /var/www/html/var/cache /var/www/html/var/log \
         /var/www/html/public/uploads/services \
         /var/www/html/public/uploads/praticiens \
         /var/www/html/public/uploads/avatars

chown -R www-data:www-data /var/www/html/var /var/www/html/public/uploads

php /var/www/html/bin/console cache:warmup --env="${APP_ENV}" --no-debug || true

# Initialisation automatique du schéma et des données démo si une BDD distante est configurée
if [ -n "$DATABASE_URL" ] && [[ "$DATABASE_URL" != *"127.0.0.1"* ]]; then
    php /var/www/html/bin/console doctrine:schema:update --force --no-interaction || true
    php /var/www/html/bin/console app:seed-if-empty --no-interaction || true
fi

exec apache2-foreground
