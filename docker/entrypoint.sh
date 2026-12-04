#!/bin/sh
# Démarrage du conteneur de production : prépare le stockage persistant, met en cache
# la configuration (lue depuis les variables d'environnement de Coolify), applique
# les migrations, puis lance la commande (supervisord).
set -e

cd /var/www/html

# Le volume persistant monté sur storage/ peut être vide au premier démarrage.
mkdir -p storage/app/private storage/app/public storage/framework/cache/data \
    storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

run() { su -s /bin/sh www-data -c "$*"; }

# Caches de configuration, routes, vues et événements (APP_KEY et DB_* requis).
run "php artisan optimize"
run "php artisan storage:link --force >/dev/null 2>&1 || true"

# Migrations et matrice des permissions à chaque déploiement (CLAUDE.md : relancer
# RolesAndPermissionsSeeder après déploiement). Désactivable : RUN_MIGRATIONS=false.
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    run "php artisan migrate --force"
    run "php artisan db:seed --class=RolesAndPermissionsSeeder --force"
fi

exec "$@"
