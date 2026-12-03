# Ferme Bassoum · Gestion d'exploitation

Application web de gestion de la **Ferme Bassoum** (Bamako, Mali), une exploitation mixte : aviculture multi-espèces (cailles, pintades, poulets Goliath…), incubation interne et élevage de ruminants (bovins, ovins).

L'application est **réservée aux administrateurs de la ferme**. Ils y font la saisie terrain, le suivi des recettes et des dépenses, le paramétrage et le pilotage.

> Le cahier des charges complet, les règles métier et le journal des décisions sont dans [`CLAUDE.md`](CLAUDE.md). Ce document fait foi.

---

## Fonctionnalités

| Domaine | Contenu |
|---|---|
| **Paramétrage** | Espèces (données, pas de code), bâtiments, couveuses, conditionnements, produits, catégories de dépenses, seuil d'alerte de ponte |
| **Lots de volailles** | Lots codés `CAI-2026-001`, mortalités, sorties (vente, abattage, transfert, réforme), effectif toujours calculé |
| **Œufs** | Collecte journalière par lot, stock vrac par espèce, casse, autoconsommation, ajustements motivés |
| **Incubation** | Mise en couveuse depuis le stock, mirage, éclosion avec création automatique du lot, taux de fertilité et d'éclosion |
| **Ruminants** | Cheptels, fiches individuelles, généalogie, pesées, GMQ et courbe de poids, soins, naissances, transferts, sorties |
| **Intrants et dépenses** | Stock en quantités décimales, coût moyen pondéré, consommations imputées à un lot, un cheptel ou un animal, achats avec justificatif |
| **Recettes** | Journal des entrées d'argent (vente à la commande) : produit, animal sur pied ou libellé libre, encaissements partiels, créances clients |
| **Tableau de bord** | CA, dépenses et marge du mois et de l'année, ponte par lot, incubations, ruminants, marge par lot et par cheptel, reproducteurs en centre de coût, alertes |
| **Exports CSV** | Recettes, dépenses, intrants, collectes, lots, ruminants : format Excel français (`;`, UTF-8 avec BOM) |

Toutes les modifications de données métier sont tracées dans un journal d'activité.

---

## Stack technique

- **PHP 8.4** et **Laravel 13**
- **Livewire 3** avec Volt, Alpine.js et **Tailwind CSS** (mode sombre natif, identité vert forêt et or)
- **MySQL 8**
- `spatie/laravel-permission` (permissions fines), `spatie/laravel-activitylog` (audit)
- **ApexCharts**, chargé seulement sur les pages qui affichent un graphique
- **Pest**, **Larastan** (niveau 6) et **Pint**
- Développement avec **Laravel Sail** (Docker) ; déploiement prévu sur **Coolify** (sprint 11)

---

## Installation (développement)

### Prérequis

- Docker Desktop (macOS Apple Silicon testé)
- Un serveur MySQL 8 joignable depuis les conteneurs. En développement, on utilise un conteneur MySQL **externe** à Sail (Sail n'a pas de service MySQL), avec deux bases :
  - `gestion_ferme` pour le développement ;
  - `gestion_ferme_testing` pour les tests.

### Étapes

```bash
# 1. Dépendances PHP (sans PHP local, via une image Composer)
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html \
    laravelsail/php84-composer:latest composer install --ignore-platform-reqs

# 2. Configuration
cp .env.example .env
#    → renseigner DB_HOST / DB_DATABASE / DB_USERNAME / DB_PASSWORD
#    → renseigner ADMIN_NAME / ADMIN_EMAIL / ADMIN_PASSWORD (premier administrateur)
#    → APP_PORT=8080 si le port 80 est déjà pris

# 3. Démarrage
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail npm install
./vendor/bin/sail npm run dev
```

L'application répond sur http://localhost:8080 (ou sur le port choisi dans `APP_PORT`).

Le `--seed` crée :
- les permissions et le rôle `admin` ;
- le premier administrateur, à partir des variables `ADMIN_*` ;
- les données de référence : espèces, conditionnements, produits, catégories de dépenses.

Les prix des produits sont créés à 0 FCFA et sont à renseigner dans **Paramétrage → Produits**.

L'inscription publique est désactivée. Il n'y a pas encore d'écran de gestion des utilisateurs : un administrateur supplémentaire se crée pour l'instant en ligne de commande (`sail artisan tinker`), avec le rôle `admin`.

---

## Commandes utiles

Tout passe par Sail :

```bash
./vendor/bin/sail up -d                              # démarrer l'environnement
./vendor/bin/sail artisan migrate                    # appliquer les migrations
./vendor/bin/sail npm run dev                        # Vite / Tailwind en watch
./vendor/bin/sail npm run build                      # assets de production
./vendor/bin/sail pest                               # tous les tests
./vendor/bin/sail pest tests/Feature/XxxTest.php     # un fichier de test
./vendor/bin/sail pest --filter="nom du test"        # un test précis
./vendor/bin/sail bin pint                           # formatage
./vendor/bin/sail bin phpstan analyse                # analyse statique (Larastan niveau 6)
```

> Lancer Pest **en série** : `--parallel` est incompatible avec la base de test dédiée.

Après un déploiement qui modifie les permissions, relancer le seeder des rôles :

```bash
./vendor/bin/sail artisan db:seed --class=RolesAndPermissionsSeeder
```

---

## Architecture

```
app/
├── Enums/                  # Valeurs fermes (statuts, types de mouvement, permissions, rôle)
├── Exceptions/Domain/      # Exceptions métier typées (messages en français)
├── Http/Controllers/       # Téléchargements uniquement (justificatifs, exports CSV)
├── Livewire/               # Écrans : présentation, validation, autorisation, délégation
│   └── Forms/              # Form Objects (validation centralisée)
├── Models/                 # Modèles Eloquent ($fillable explicite, journal d'activité)
├── Policies/               # Une policy par modèle
├── Repositories/
│   ├── Contracts/          # Interfaces
│   └── Eloquent/           # Implémentations (liées dans RepositoryServiceProvider)
├── Services/               # Toute la logique métier (transactions, verrous, règles)
└── Support/                # Utilitaires (quantités décimales, imputation des coûts…)
```

Principes :

- **Les composants Livewire ne contiennent aucune règle métier.** Ils valident, autorisent, puis délèguent à un service.
- **Les services sont indépendants de Livewire et de la requête HTTP**, donc réutilisables par une future API (application mobile).
- **Repository pattern** : aucune requête métier Eloquent n'est faite directement dans un composant ou un service.
- **Montants en FCFA**, toujours en entiers. Quantités d'intrants en millièmes entiers. Jamais de `float` pour l'argent.
- **Mouvements de stock append-only** : une correction est un nouveau mouvement (différence ou ajustement motivé), jamais une modification de l'historique.
- **Concurrence** : chaque écriture de stock ou d'effectif se fait dans `DB::transaction()` avec `lockForUpdate()`.

Conventions : le code (classes, variables, tables) est en **anglais** ; l'interface, les messages et les commentaires métier sont en **français**.

---

## Sécurité

- `$this->authorize()` dans **chaque** action Livewire, et propriétés sensibles marquées `#[Locked]`.
- Une policy par modèle, testée. Un compte sans rôle n'accède à aucun écran ni à aucune action.
- Justificatifs de dépenses stockés sur un disque privé et servis par une route autorisée (PDF, JPEG, PNG, WebP, 5 Mo maximum).
- Exports CSV protégés contre l'injection de formules (texte commençant par `=`, `+`, `-`, `@`).
- Aucun secret dans le code : tout passe par les variables d'environnement. Le fichier `.env` n'est jamais commité.

---

## Tests

La suite Pest couvre :

- **les services** : règles métier, stocks et effectifs jamais négatifs, calculs de KPI ;
- **chaque écran Livewire** : rendu, validation et refus d'accès.

Les tests tournent sur MySQL, pas sur SQLite, pour reproduire fidèlement les contraintes et les verrous de production.

```bash
./vendor/bin/sail pest
```

---

## Feuille de route

Les sprints 1 à 10 sont terminés : socle, paramétrage, lots, œufs, incubation, ruminants, intrants et dépenses, recettes, tableau de bord.

Prochaine étape, **sprint 11 — Production** :
- image Docker de production et déploiement Coolify sur VPS ;
- HTTPS ;
- sauvegardes quotidiennes copiées hors du VPS ;
- supervision.

Points à prévoir en production :
- un volume persistant pour `storage/app/private`, qui contient les justificatifs ;
- `APP_DEBUG=false`.

---

## Licence

Logiciel privé de la Ferme Bassoum. Tous droits réservés.
