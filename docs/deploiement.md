# Déploiement en production (Coolify)

Application : `https://app.ferme.bassoum.tech` — build pack **Dockerfile** (racine du dépôt), port **80**.

## 1. Base de données

Instance MySQL 8 existante du projet Coolify « BD mysql » (`mysql-database`), réseau interne Docker.
Créer une base et un utilisateur dédiés (droits limités à cette base) :

```sql
CREATE DATABASE gestion_ferme CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'gestion_ferme'@'%' IDENTIFIED BY '<mot de passe fort>';
GRANT ALL PRIVILEGES ON gestion_ferme.* TO 'gestion_ferme'@'%';
-- mysqldump en transaction unique : lecture des métadonnées nécessaires à la sauvegarde
GRANT PROCESS ON *.* TO 'gestion_ferme'@'%';
FLUSH PRIVILEGES;
```

`DB_HOST` = nom d'hôte interne de la base dans Coolify (UUID de la ressource), l'application devant
être sur le même réseau Docker (destination commune ou « Connect to predefined network »).

## 2. Variables d'environnement (Coolify → Environment Variables)

| Variable | Valeur |
|---|---|
| `APP_NAME` | `Ferme Bassoum` |
| `APP_ENV` | `production` |
| `APP_KEY` | `base64:…` (`php artisan key:generate --show`) — **ne jamais la changer** (sessions, données chiffrées) |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://app.ferme.bassoum.tech` |
| `APP_LOCALE` | `fr` |
| `LOG_CHANNEL` | `stderr` |
| `LOG_LEVEL` | `warning` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` / `DB_PORT` | hôte interne / `3306` |
| `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | `gestion_ferme` / `gestion_ferme` / secret |
| `SESSION_DRIVER` | `database` |
| `SESSION_SECURE_COOKIE` | `true` |
| `SESSION_ENCRYPT` | `true` |
| `CACHE_STORE` | `database` |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | SMTP d'envoi (alertes de sauvegarde, mot de passe oublié) |
| `BACKUP_NOTIFICATION_EMAIL` | adresse qui reçoit les alertes de sauvegarde |
| `BACKUP_S3_KEY` / `BACKUP_S3_SECRET` | clé d'API limitée au seul bucket de sauvegarde |
| `BACKUP_S3_BUCKET` | nom du bucket |
| `BACKUP_S3_ENDPOINT` | ex. R2 : `https://<account_id>.r2.cloudflarestorage.com` ; B2 : `https://s3.<region>.backblazeb2.com` |
| `BACKUP_S3_REGION` | `auto` (R2) ou la région du fournisseur |
| `BACKUP_ARCHIVE_PASSWORD` | mot de passe de chiffrement AES-256 des archives (à conserver hors du VPS : sans lui, pas de restauration) |
| `BACKUP_MYSQLDUMP_OPTIONS` | facultatif, ex. `--skip-ssl-verify-server-cert` si le client MariaDB refuse le certificat auto-signé de MySQL 8 |
| `ADMIN_NAME` / `ADMIN_EMAIL` / `ADMIN_PASSWORD` | premier admin (`AdminUserSeeder`), au premier déploiement seulement, puis à supprimer |
| `RUN_MIGRATIONS` | `true` (défaut) : `migrate --force` + `RolesAndPermissionsSeeder` à chaque démarrage |

Aucune de ces valeurs n'est versionnée : seul Coolify les détient.

## 3. Stockage persistant

Volume Coolify monté sur **`/var/www/html/storage`** (justificatifs dans `storage/app/private`,
journaux, cache de vues). Sans ce volume, les justificatifs sont perdus à chaque déploiement.

## 4. Premier déploiement

1. Créer l'application (dépôt `Bassoum981/Gestion_ferme`, branche `main`, build pack Dockerfile, port 80,
   domaine `https://app.ferme.bassoum.tech`), le volume, les variables.
2. DNS : enregistrement `A` (ou `CNAME`) `app.ferme` → IP du VPS ; Coolify obtient le certificat Let's Encrypt.
3. Déployer. Le conteneur applique les migrations et la matrice des permissions au démarrage.
4. Créer le premier admin : terminal Coolify → `php artisan db:seed --class=AdminUserSeeder --force`,
   puis éventuellement `php artisan db:seed --class=SettingsSeeder --force` (données de référence).
5. Vérifier `https://app.ferme.bassoum.tech/up` (200) et lancer une sauvegarde de contrôle :
   `php artisan backup:run` puis `php artisan backup:list`.

## 5. Sauvegardes

- Chaque nuit (UTC = heure de Bamako) : `backup:clean` 01:00, `backup:run` 01:30, `backup:monitor` 07:00,
  exécutées par `schedule:work` dans le conteneur (supervisord).
- Contenu : dump MySQL compressé (transaction unique) + `storage/app/private` (justificatifs),
  archive ZIP chiffrée, vérifiée, envoyée sur le bucket S3 (disque `backups`).
- Rotation : tout sur 7 jours, une par jour 16 jours, une par semaine 8 semaines, une par mois 4 mois,
  une par an 2 ans.
- Alerte e-mail en cas d'échec ou si la dernière sauvegarde a plus d'un jour.

### Restauration

1. Télécharger l'archive depuis le bucket, l'ouvrir avec `BACKUP_ARCHIVE_PASSWORD`.
2. Base : `gunzip -c db-dumps/<dump>.sql.gz | mysql -h … -u … -p gestion_ferme`.
3. Justificatifs : copier `private/` dans `storage/app/private` du volume.
4. **Tester une restauration au moins une fois par trimestre** sur une base vide.

## 6. Monitoring

- Contrôle de santé : `GET /up` (HEALTHCHECK de l'image, 30 s) — échoue si la base ne répond pas.
- Logs applicatifs, nginx et planificateur : onglet Logs de l'application dans Coolify (sortie standard).
- Notifications Coolify (e-mail / Telegram / Discord) à activer pour : échec de déploiement,
  conteneur arrêté ou malade, espace disque du serveur.
