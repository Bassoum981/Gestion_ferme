#!/bin/sh
# Démarrage du conteneur de production : prépare le stockage persistant, met en cache
# la configuration (lue depuis les variables d'environnement de Coolify), attend la base,
# applique les migrations, puis lance la commande (supervisord).
# Chaque étape est journalisée : un démarrage bloqué se lit dans les logs Coolify.
set -e

cd /var/www/html

log() { echo "[entrypoint] $(date -u +%H:%M:%S) $*"; }
run() { su -s /bin/sh www-data -c "$*"; }

# Le volume persistant monté sur storage/ peut être vide au premier démarrage.
log "Préparation du stockage"
mkdir -p storage/app/private storage/app/public storage/framework/cache/data \
    storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Caches de configuration, routes, vues et événements (APP_KEY et DB_* requis).
log "Mise en cache de la configuration"
run "php artisan optimize"

log "Lien public/storage"
run "php artisan storage:link --force" || log "storage:link ignoré"

# Attente de la base (démarrage simultané, réseau) avec délai de connexion court :
# une base injoignable se voit en clair au lieu de bloquer le démarrage sans message.
log "Attente de la base ${DB_HOST:-?}:${DB_PORT:-3306}"
attempt=1
until php -r '
    try {
        new PDO(
            sprintf("mysql:host=%s;port=%s;dbname=%s", getenv("DB_HOST"), getenv("DB_PORT") ?: "3306", getenv("DB_DATABASE")),
            getenv("DB_USERNAME"), getenv("DB_PASSWORD"), [PDO::ATTR_TIMEOUT => 5]
        );
    } catch (Throwable $e) {
        fwrite(STDERR, "[entrypoint] base indisponible : ".$e->getMessage().PHP_EOL);
        exit(1);
    }'; do
    if [ "$attempt" -ge 30 ]; then
        log "Base injoignable après 30 tentatives : arrêt"
        exit 1
    fi
    attempt=$((attempt + 1))
    sleep 2
done
log "Base joignable"

# Migrations et matrice des permissions à chaque déploiement (CLAUDE.md : relancer
# RolesAndPermissionsSeeder après déploiement). Désactivable : RUN_MIGRATIONS=false.
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    log "Migrations"
    run "php artisan migrate --force"
    log "Matrice des permissions"
    run "php artisan db:seed --class=RolesAndPermissionsSeeder --force"
fi

log "Démarrage de nginx, php-fpm et du planificateur"
exec "$@"
