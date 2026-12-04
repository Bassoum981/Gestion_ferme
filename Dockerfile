# syntax=docker/dockerfile:1
#
# Image de production de Ferme Bassoum (déployée par Coolify, build pack « Dockerfile »).
# Trois étapes : dépendances PHP (Composer), fichiers front (Vite), image finale
# nginx + php-fpm + planificateur sous supervisord. Aucun secret dans l'image :
# toute la configuration arrive par les variables d'environnement au démarrage.

# --- 1. Dépendances PHP de production --------------------------------------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
# Sans scripts ni autoloader : le code n'est pas encore copié (cache Docker de cette couche).
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative

# --- 2. Fichiers front (Tailwind, Alpine, ApexCharts) ----------------------
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js tailwind.config.js postcss.config.js ./
COPY resources ./resources
# Tailwind analyse aussi les vues de pagination de Laravel (tailwind.config.js).
COPY --from=vendor /app/vendor/laravel/framework/src/Illuminate/Pagination/resources/views ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views
RUN npm run build

# --- 3. Image d'exécution ---------------------------------------------------
FROM php:8.4-fpm AS app

# Extensions PHP : pdo_mysql (base), zip (archives de sauvegarde), intl, bcmath,
# pcntl (arrêt propre de schedule:work), opcache (performances).
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_mysql zip intl bcmath pcntl opcache

# nginx (HTTP), supervisor (processus), client MariaDB (mysqldump des sauvegardes),
# curl (HEALTHCHECK). « mysqldump » est le nom attendu par spatie/db-dumper.
RUN apt-get update \
    && apt-get install -y --no-install-recommends nginx supervisor mariadb-client curl \
    && (command -v mysqldump >/dev/null || ln -s "$(command -v mariadb-dump)" /usr/local/bin/mysqldump) \
    && rm -rf /var/lib/apt/lists/* /etc/nginx/sites-enabled/default

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-production.ini
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/zz-production.conf
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY docker/supervisord.conf /etc/supervisor/conf.d/app.conf
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/entrypoint

WORKDIR /var/www/html
COPY --chown=www-data:www-data . .
COPY --chown=www-data:www-data --from=vendor /app/vendor ./vendor
COPY --chown=www-data:www-data --from=assets /app/public/build ./public/build

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr

EXPOSE 80

# Coolify lit ce contrôle : /up vérifie aussi la connexion à la base (AppServiceProvider).
# Période de démarrage large : la première installation joue toutes les migrations.
HEALTHCHECK --interval=30s --timeout=5s --start-period=180s --retries=3 \
    CMD curl -fsS http://localhost/up >/dev/null || exit 1

ENTRYPOINT ["entrypoint"]
CMD ["supervisord", "-n", "-c", "/etc/supervisor/supervisord.conf"]
