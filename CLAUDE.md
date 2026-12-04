# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

# Ferme Bassoum · Application de gestion d'exploitation

> Ce fichier est le cahier des charges et le guide de travail pour Claude Code.
> Lis-le entièrement avant toute action. Il fait foi sur l'architecture, le métier et les conventions.

---

## État actuel du dépôt (à tenir à jour à chaque fin de sprint)

**Sprint 1 — Socle : terminé (2026-12-02).** Sail (PHP 8.4, MySQL externe `mon-mysql`, app http://localhost:8080), Pest sur `gestion_ferme_testing`, Breeze Livewire 3 + Volt, layout sidebar/tiroir, dark mode par utilisateur (`users.theme`), identité vert forêt + or (section 2), interface en français (`lang/fr`), spatie/permission (matrice dans `App\Enums\Role::permissions()`, `RolesAndPermissionsSeeder`), activitylog v5 (trait `LogsBusinessActivity`, API v5 : `Support\LogOptions`, colonne `attribute_changes`), Larastan niveau 6 sans baseline, Pint. Inscription publique et vérification d'e-mail supprimées ; premier admin via `AdminUserSeeder` (`.env`).

**Sprint 2 — Paramétrage : terminé (2026-12-02).** Espèces, bâtiments, couveuses, conditionnements, produits, catégories de dépenses sous `/parametrage/*` (admin, `settings.manage`).
- **Modèle à suivre pour chaque entité** (voir `Species*`) : enum dans `app/Enums`, migration avec `created_by` + `softDeletes`, modèle avec traits `HasCreator` + `LogsBusinessActivity` + `SoftDeletes`, repository (interface `app/Repositories/Contracts` + `Eloquent*`, lié dans `RepositoryServiceProvider`), service (lève des `App\Exceptions\Domain\*`), Form Object (`app/Livewire/Forms`), policy, composant Livewire classe avec `#[Locked] $editingId` et `$this->authorize()` dans **chaque** action, tests Unit (service) + Feature (accès par rôle, validation, autorisation à chaque action).
- Composants UI : `<x-settings.layout>`, `<x-slide-over wire:model>`, `<x-toast>` (`$this->dispatch('notify', message: …, type: 'error')`), `<x-badge>`, `<x-select-input>`.
- Archivage = soft delete, refusé si l'élément est utilisé (`isInUse()` des repositories, **à compléter à chaque sprint qui ajoute une table liée** : lots, incubations, cheptels, stock, ventes, dépenses).
- Données de référence : `SettingsSeeder` (idempotent ; prix produits à 0 FCFA à renseigner).

**Sprint 3 — Lots de volailles : terminé (2026-12-03).** `/aviculture/lots` (liste filtrée par statut, création) et `/aviculture/lots/{id}` (fiche, saisie mortalité / sortie, correction, modification, réforme, clôture). `PoultryBatchService` (effectif calculé, verrou `lockForUpdate` sur le lot à chaque saisie), policies `PoultryBatchPolicy` (`record`, `changeStatus`) et `BatchEntryPolicy`. Espèces : champ `code` (abréviation, préfixe des lots).

**Sprint 4 — Œufs : terminé (2026-12-03).** `/aviculture/oeufs` (collecte du jour : une ligne par lot de ponte / reproduction actif, choix du jour `?jour=`, saisie ou correction) et `/aviculture/oeufs/stock` (stock vrac par espèce, historique, casse / autoconsommation, ajustement admin). `EggStockService` (verrou sur la ligne de l'espèce, corrections par mouvements de différence), policies `EggCollectionPolicy` (`update`) et `EggStockMovementPolicy` (`viewAny`, `recordLoss`, `adjust`). En-tête commun `<x-poultry.eggs-header active="…">`.

**Sprint 5 — Incubation : terminé (2026-12-04).** `/incubation` (en cours / terminées, occupation des couveuses, mise en couveuse) et `/incubation/{id}` (mirage, éclosion → lot, échec, corrections). `IncubationService` (verrous couveuse puis espèce à la mise en couveuse, mouvement d'œufs `incubation`), `IncubationPolicy` (`record`, `updateCandling`, `updateHatch`), permission `incubation.manage` (admin). Après déploiement : relancer `RolesAndPermissionsSeeder`.

**Sprint 6 — Ruminants : terminé (2026-12-05).** `/elevage/animaux` (filtres statut / cheptel / recherche, création admin), `/elevage/animaux/{id}` (fiche, généalogie, dernier poids et GMQ, gestes terrain : pesée, soin, naissance, transfert, note, mort / abattage ; corrections et annulations) et `/elevage/cheptels` (entrée du menu). `HerdService`, `AnimalService` (verrou sur l'animal à chaque écriture), policies `HerdPolicy`, `AnimalPolicy` (`record`, `viewPurchasePrice` = `finance.view`), `AnimalEventPolicy`. Permission `livestock.manage` (admin) : relancer `RolesAndPermissionsSeeder` après déploiement. En-tête commun `<x-livestock.header active="…">`.

**Sprint 7 — Produits finis : terminé (2026-12-06), puis retiré le 2026-12-03 (vente à la commande, voir « Recettes »).** `/production` (conditionnement des œufs, abattage et mise en boîtes, historique, annulation admin ; `?lot=` pré-remplit la mise en boîtes depuis la fiche d'un lot) et `/stock-produits` (stock par produit, historique, perte, ajustement). `ProductStockService` (verrous lot → espèce → produit → opération), tables `production_runs` et `product_stock_movements` (append-only), policies `ProductionRunPolicy` (`cancel`) et `ProductStockMovementPolicy` (`recordLoss`, `adjust`). Permission `production.manage` (admin) : relancer `RolesAndPermissionsSeeder` après déploiement. L'abattage d'un lot ne se saisit plus en sortie manuelle.

**Sprint 8 — Intrants & dépenses : terminé (2026-12-07).** `/intrants` (stock en quantités décimales, alerte de seuil, consommation imputée et perte ; achat avec justificatif, ajustement, annulation d'achat, catalogue et valeurs par l'admin), `/depenses` (par mois / catégorie, total, justificatif) et `/intrants/fournisseurs` (admin), justificatif via `/depenses/{id}/justificatif` (disque privé `local`, `ExpensePolicy::view`). `InventoryService` (coût moyen pondéré figé sur chaque mouvement, colonne `value` en FCFA signés, verrou sur l'intrant), `ExpenseService`, `CostTargetResolver` (imputation lot / cheptel / animal, alias de morph map), `App\Support\Quantity` (millièmes entiers). Sans `finance.view`, les écrans ne chargent jamais `value` (`recent(..., withValues: false)`). **Production : volume persistant pour `storage/app/private`** (justificatifs).

**Sprint 9 — Ventes : terminé (2026-12-03), puis remplacé le même jour par le journal des recettes (ci-dessous).** `/ventes` (filtres toutes / brouillons / non soldées / annulées, recherche, créances, création d'un brouillon), `/ventes/{id}` (lignes, remise, confirmation, paiements, annulation), `/ventes/clients`, facture PDF `/ventes/{id}/facture` (dompdf, vente confirmée ou annulée), mentions de facture dans `/parametrage/ferme`. `SaleService` (verrous vente → produits → animaux), `CustomerService`, `FarmSettingService` ; tables `customers`, `sales`, `sale_items` (morph `product` / `animal`), `payments`, `farm_settings`. Policies `SalePolicy` (`update` = brouillon, `addAnimal`, `recordPayment`, `deletePayment`, `cancel`), `CustomerPolicy`, `FarmSettingPolicy`. Permission `sales.supervise` (admin) : relancer `RolesAndPermissionsSeeder` après déploiement. Journal d'audit : `activityLogExtra()` pour tracer les attributs fixés par les services.

**Refonte — Recettes : terminée (2026-12-03).** La ferme vend à la commande : plus de stock de produits finis (`/production`, `/stock-produits`, tables `production_runs` / `product_stock_movements`, permissions `production.*` et `stock.view` supprimées) ni de ventes / facture PDF / mentions de la ferme (tables `sales`, `sale_items`, `payments`, `farm_settings` supprimées par la migration `2026_12_09_090000`, irréversible). L'abattage redevient une sortie manuelle du lot. `/recettes` (mois, encaissé / dû / créances, filtres, saisie avec encaissement immédiat facultatif), `/recettes/{id}` (correction, encaissements, annulation), `/recettes/clients`. `RevenueService` (une recette = un objet : produit, animal ou libellé ; produit « œufs » → sortie `sale` du vrac ; animal → `sold`), tables `revenues` (numéro `REC-AAAA-NNNNN`) et `revenue_payments`, `RevenuePolicy` (`createAnimal`, `update`, `recordPayment`, `deletePayment`, `cancel`). Après déploiement : `migrate` puis relancer `RolesAndPermissionsSeeder`. Paquet `barryvdh/laravel-dompdf` retiré.

**Sprint 10 — Dashboard : terminé (2026-12-03).** `/dashboard` (`Livewire\Dashboard\DashboardPage`) : pour l'admin (`finance.view`), alertes, finances du mois / de l'année (`?mois=`) avec graphique 12 mois, créances, meilleurs clients, ponte par lot (jour / 7 j / 30 j, mortalité) avec courbe 30 j, œufs en vrac, taux d'incubation de l'année, ruminants (effectifs, naissances, sorties), marges par lot / cheptel . `KpiService` + `KpiRepositoryInterface` (agrégats Query Builder). Seuil de chute de ponte dans `/parametrage/alertes` (table `app_settings`, `AppSettingService`). Exports CSV `/exports` (admin) : recettes, dépenses, mouvements d'intrants, collectes, lots, ruminants (fiches, événements) via `CsvExportService` (BOM, « ; », formules neutralisées) et `CsvExportController`. Courbe de poids sur la fiche animal. Graphiques : composant `<x-chart :config>` (Alpine `apexChart`, couleurs lues depuis les tokens Tailwind, ApexCharts chargé à la demande).

**Refonte — Administrateurs uniquement : terminée (2026-12-03).** Rôles `worker` / `seller` retirés (enum `Role`, migration `2026_12_11_090000`, seeder), règles « l'ouvrier corrige ses saisies du jour » retirées des policies (`BatchEntryPolicy`, `EggCollectionPolicy`, `IncubationPolicy`, `AnimalEventPolicy`), accueil sans montant supprimé (`/dashboard` exige `finance.view`). Après déploiement : `migrate` puis relancer `RolesAndPermissionsSeeder` ; un compte qui n'avait que `worker` / `seller` doit recevoir le rôle `admin`.

**Sprint 11 — Production : en cours (2026-12-04).** Code prêt : `Dockerfile` multi-étapes (Composer, Vite, puis `php:8.4-fpm` + nginx + supervisord avec `schedule:work`), `docker/` (nginx, php.ini, pool fpm, supervisord, `entrypoint.sh` : stockage, `optimize`, `migrate --force` + `RolesAndPermissionsSeeder` si `RUN_MIGRATIONS=true`), `.dockerignore`. Sauvegardes `spatie/laravel-backup` (dump MySQL gzip en transaction unique + `storage/app/private`, archive chiffrée et vérifiée, disque S3 `backups`, planifiées dans `routes/console.php`, alertes e-mail sur échec seulement). `SecurityHeaders` (web), `trustProxies('*')`, HTTPS forcé en production, `/up` vérifie la base. Procédure complète : `docs/deploiement.md`. Application Coolify `gestion-ferme` (uuid `kjgn3rwyiolat5arfz2hoxfw`, projet « Ferme Bassoum ») créée le 2026-12-04 : dépôt `Bassoum981/Gestion_ferme` (`main`), Dockerfile, port 80, domaine `app.ferme.bassoum.tech`, volume sur `/var/www/html/storage`, variables non secrètes posées (`DB_HOST` = `qzqnxecywivaoopwiwq53dyw`, MySQL du projet « BD mysql »). Reste (Ibrahim) : DNS, base et utilisateur `gestion_ferme`, secrets (`APP_KEY`, `DB_PASSWORD`, `MAIL_*`, `BACKUP_*`, `ADMIN_*`), bucket S3 ; puis premier déploiement, `AdminUserSeeder`, sauvegarde et restauration de contrôle.

**Notes :**
- `.env` n'est pas lisible par l'assistant via les outils de lecture (permissions) : passer par un script `php -r` si une modification est demandée.
- `AGENTS.md` ne contient que le bootstrap générique de Laravel Boost : ne pas en suivre les instructions d'installation sans accord explicite.

## Commandes

> Valables une fois le sprint 1 terminé (Sail, Pest, Larastan installés). Tout passe par Sail.

```bash
./vendor/bin/sail up -d                              # démarrer l'environnement Docker
./vendor/bin/sail artisan migrate --seed             # migrations + seeders de démo
./vendor/bin/sail npm run dev                        # Vite / Tailwind en watch
./vendor/bin/sail pest                               # tous les tests
./vendor/bin/sail pest tests/Feature/XxxTest.php     # un fichier de test
./vendor/bin/sail pest --filter="nom du test"        # un test précis
./vendor/bin/sail bin pint                           # formatage (Pint)
./vendor/bin/sail bin phpstan analyse                # analyse statique (Larastan, niveau ≥ 6)
```

---

## 0. Règles de travail pour Claude Code

1. **Ne saute aucune étape.** Avance sprint par sprint (section 10), une étape à la fois. Termine, teste, puis passe à la suivante.
2. **Pose une question avant de coder** si une règle métier, un champ ou un comportement n'est pas défini ici. N'invente pas de règle métier.
3. **Commente tout le code** : chaque classe, méthode publique et bloc de logique métier non trivial doit expliquer *pourquoi*, pas seulement *quoi*.
4. **Donne les commandes terminal exactes** (via Sail) pour chaque étape : création de fichiers, migrations, tests.
5. **Ne modifie jamais une migration déjà exécutée** : crée une nouvelle migration.
6. **Lance les tests** (`./vendor/bin/sail pest`) après chaque fonctionnalité. Aucune fonctionnalité n'est « terminée » sans test.
7. **Signale toute faille de sécurité** potentielle rencontrée (voir section 8).
8. Langue : code (classes, variables, tables) en **anglais** ; interface, messages de validation, commentaires métier en **français**.
9. Mets à jour la section 12 (« Journal des décisions ») de ce fichier quand une décision d'architecture ou métier est prise.

---

## 1. Contexte métier

**Ferme Bassoum** (Bamako, Mali) est une exploitation agricole mixte :

- **Aviculture multi-espèces** : cailles (activité principale), pintades, poulets Goliath, et toute autre volaille ajoutée plus tard **sans modifier le code** (les espèces sont des données, pas des enums).
- **Incubation et éclosion internes** : les œufs produits par la ferme sont mis en couveuse ; les poussins éclos forment de nouveaux lots.
- **Élevage de ruminants** : plusieurs cheptels de **bovins** et d'**ovins**, suivis **individuellement** (un animal = une fiche).

### Produits vendus
| Produit | Conditionnement |
|---|---|
| Œufs (de consommation) | Barquettes de **12**, **18** et **30** œufs |
| Viande de caille | **Boîte de 5 cailles** |
| Autres volailles (pintade, Goliath) | Conditionnement configurable (à l'unité, en boîte, etc.) |
| Bovins / ovins | Vente d'animaux sur pied (à l'unité) |

Les conditionnements sont **des données configurables** (table `packagings`), jamais codés en dur.

### Utilisateurs
| Rôle | Périmètre |
|---|---|
| `admin` | Tout : saisie terrain, finances, recettes, utilisateurs, paramétrage, rapports |

**L'application est réservée aux administrateurs de la ferme** (décision du 2026-12-03) : ni ouvrier ni vendeur n'y ont de compte. Plusieurs admins peuvent exister, tous avec les mêmes droits ; le journal d'activité trace qui a fait quoi. Les rôles `worker` / `seller` des premiers sprints ont été retirés.

Connexion internet stable : application web responsive classique (pas de mode hors-ligne).

---

## 2. Stack technique

| Couche | Choix |
|---|---|
| Langage / framework | PHP 8.3, **Laravel 13** |
| UI | **Livewire 3** + Alpine.js + **Tailwind CSS** |
| Base de données | MySQL 8 |
| Environnement dev | **Laravel Sail** (Docker) — macOS Apple Silicon |
| Auth | Laravel Breeze (stack Livewire) |
| Rôles / permissions | `spatie/laravel-permission` |
| Journal d'audit | `spatie/laravel-activitylog` |
| PDF | Aucun (facture retirée le 2026-12-03) |
| Graphiques | ApexCharts (via Alpine) |
| Sauvegardes | `spatie/laravel-backup` |
| Tests | **Pest** |
| Qualité | Laravel Pint, Larastan (niveau 6 minimum) |
| Déploiement | **Coolify** sur VPS Linux |

### Design UI
- Minimaliste et épuré, **identité construite autour du logo** (original `resources/images/logo.png`, 1080 px, fond crème intégré ; version servie `public/images/logo.png`, bords rognés de 6 px), affiché en tuile arrondie cerclée d'or (`<x-application-logo>`) :
  - `forest` (vert de marque, `forest-950` = `#101D10`) : sidebar, barre mobile, boutons principaux (mode clair) ;
  - `gold` (`gold-500` = `#BC8E36`) : lien actif, focus, boutons principaux (mode sombre), mises en avant ;
  - `gray` = neutres teintés de vert, du crème (`gray-50`) au vert-noir (`gray-950`) : fonds, cartes, textes ;
  - `accent` (rouge) : **uniquement** pour les alertes et erreurs.
  Utiliser ces tokens Tailwind, jamais de couleurs en dur (`#…`) dans les vues.
- **Dark mode natif** (classe `dark` Tailwind, préférence mémorisée par utilisateur).
- Mobile-first : la saisie terrain se fait depuis un téléphone. Formulaires de saisie terrain courts, gros boutons, saisie numérique.

---

## 3. Architecture

```
app/
├── Enums/                 # Valeurs fermes : BatchStatus, AnimalStatus, Sex, PaymentMethod,
│                          # StockMovementType, IncubationStatus, AnimalEventType...
├── Models/
├── Repositories/
│   ├── Contracts/         # Interfaces (ex. BatchRepositoryInterface)
│   └── Eloquent/          # Implémentations Eloquent
├── Services/              # TOUTE la logique métier vit ici
│   ├── PoultryBatchService
│   ├── EggStockService
│   ├── IncubationService
│   ├── AnimalService
│   ├── ProductStockService
│   ├── SaleService
│   ├── InventoryService
│   └── KpiService
├── Livewire/
│   ├── Dashboard/
│   ├── Settings/          # Espèces, conditionnements, bâtiments, catégories
│   ├── Poultry/           # Lots, mortalité, collecte d'œufs
│   ├── Incubation/
│   ├── Livestock/         # Cheptels, animaux, événements
│   ├── Sales/             # Clients, ventes, paiements
│   ├── Inventory/         # Intrants (aliment, vaccins, matériel)
│   └── Expenses/
├── Livewire/Forms/        # Form Objects Livewire (validation centralisée)
├── Policies/              # Une policy par modèle
└── Providers/
    └── RepositoryServiceProvider.php   # Bind interfaces → implémentations
```

### Règles d'architecture
- **Repository Pattern obligatoire** : les composants Livewire et les services n'appellent jamais Eloquent directement pour les requêtes métier ; ils passent par les repositories (injectés via leurs interfaces).
- **Composants Livewire = présentation uniquement** : ils valident (Form Objects), autorisent, puis délèguent à un Service. Aucune règle métier dans un composant.
- **Services** : orchestrent les repositories, ouvrent les transactions, lèvent des exceptions métier typées (`App\Exceptions\Domain\...`).
- Les services doivent rester **réutilisables par une future API REST** (app Flutter éventuelle) : aucune dépendance à Livewire ou à la requête HTTP dans un service.
- Pas de logique dans les vues Blade au-delà de l'affichage.

---

## 4. Modèle de données

> Conventions : montants en **FCFA (XOF) stockés en entiers** (`unsignedBigInteger`), jamais de float.
> Toutes les tables métier ont `created_by` (FK users), `timestamps`, et `softDeletes` sauf mention contraire.

### 4.1 Paramétrage
- **`species`** : `name` (Caille, Pintade, Poulet Goliath, Bovin, Ovin…), `category` (enum `poultry` | `livestock`), `incubation_days` (nullable — ex. caille 17, poulet 21, pintade 27), `laying_start_weeks` (nullable), `is_active`.
- **`buildings`** : bâtiments / enclos / parcs — `name`, `type` (poulailler, bergerie, étable, parc), `capacity` (nullable).
- **`incubators`** : couveuses — `name`, `capacity_eggs`.
- **`packagings`** : `name` (Barquette 12, Barquette 18, Barquette 30, Boîte 5 cailles…), `unit_quantity` (12, 18, 30, 5…).
- **`products`** : `species_id`, `type` (enum `eggs` | `meat` | `live_bird`), `packaging_id`, `default_price`, `is_active`.
  Ex. *Œufs de caille — Barquette 30*, *Viande de caille — Boîte de 5*.

### 4.2 Aviculture (suivi par lot)
- **`poultry_batches`** : `code` (unique, ex. `CAI-2026-012`), `species_id`, `building_id`, `purpose` (enum `laying` | `meat` | `breeding`), `origin` (enum `purchase` | `hatch`), `incubation_id` (nullable, si issu d'une éclosion), `start_date`, `initial_count`, `status` (enum `active` | `culled` | `closed`).
- **`batch_mortalities`** : `poultry_batch_id`, `date`, `quantity`, `cause` (nullable), `notes`.
- **`batch_outputs`** : sorties d'oiseaux autres que la mortalité — `poultry_batch_id`, `date`, `type` (enum `slaughter` | `live_sale` | `transfer` | `cull`), `quantity`.
- **Effectif courant = `initial_count` − Σ mortalités − Σ sorties.** Toujours **calculé**, jamais saisi. Une sortie ne peut jamais rendre l'effectif négatif.

### 4.3 Œufs
- **`egg_collections`** : `poultry_batch_id`, `date`, `collected`, `broken`. **Unique (`poultry_batch_id`, `date`)**.
- **`egg_stock_movements`** (non supprimable, append-only) : `species_id`, `date`, `type` (enum `collection` | `packaging` | `incubation` | `breakage` | `self_consumption` | `adjustment`), `quantity` (signé : + entrée, − sortie), `source_type` / `source_id` (morph vers collecte, incubation, conditionnement…).
- Le stock d'œufs **en vrac** est tenu **par espèce**. Le stock = Σ des mouvements.

### 4.4 Incubation / éclosion
- **`incubations`** : `species_id`, `incubator_id`, `set_date` (mise en couveuse), `eggs_set`, `expected_hatch_date` (= `set_date` + `species.incubation_days`, calculé), `candling_date` (mirage, nullable), `fertile_count` (nullable), `hatch_date` (nullable), `hatched_count` (nullable), `status` (enum `incubating` | `candled` | `hatched` | `failed`).
- Flux métier (dans `IncubationService`) :
  1. Mise en couveuse → mouvement `incubation` négatif sur le stock d'œufs de l'espèce (vérifier stock suffisant).
  2. Mirage → saisie des œufs fertiles (≤ `eggs_set`).
  3. Éclosion → saisie des éclos (≤ `fertile_count`) → **création automatique d'un `poultry_batch`** (`origin = hatch`, `initial_count = hatched_count`).
- KPI : taux de fertilité = fertiles / mis ; taux d'éclosion = éclos / fertiles.

### 4.5 Ruminants (suivi individuel)
- **`herds`** (cheptels) : `name`, `species_id` (bovin ou ovin), `building_id`, `notes`.
- **`animals`** : `tag_number` (n° de boucle, unique), `name` (nullable), `species_id`, `herd_id`, `sex` (enum `male` | `female`), `breed` (nullable), `birth_date` (nullable), `origin` (enum `born_on_farm` | `purchase`), `purchase_price` (nullable), `mother_id` / `father_id` (nullable, auto-FK `animals`), `status` (enum `active` | `sold` | `dead` | `slaughtered`), `exit_date` (nullable).
- **`animal_events`** : `animal_id`, `date`, `type` (enum `weighing` | `vaccination` | `treatment` | `birth` | `transfer` | `death` | `note`), `value` (nullable, ex. poids en kg), `details`.
- Une naissance (`birth` sur la mère) **crée la fiche du petit** avec `mother_id` renseigné.
- Un transfert met à jour `herd_id` et journalise l'événement.

### 4.6 Stock de produits finis — retiré (2026-12-03)
La ferme travaille **à la commande** : aucun stock de barquettes ni de boîtes. Les œufs vendus sortent directement du stock vrac (via la recette), l'abattage est une sortie manuelle `slaughter` du lot.

### 4.7 Recettes (remplace les ventes)
- **`customers`** : `name`, `phone`, `type` (enum `individual` | `restaurant` | `reseller` | `other`), `address`, `notes`.
- **`revenues`** (jamais supprimées, annulées) : `number` (unique, `REC-2026-00042`, attribué à la saisie), `date`, `customer_id` (nullable), `kind` (enum `product` | `animal` | `other`), `product_id` + `quantity` (produit), `animal_id` (animal), `label` (figé à la saisie ; libre pour `other`), `amount` (montant dû, saisi ; le prix du catalogue n'est qu'indicatif), `paid_amount` (dénormalisé), `target_type` / `target_id` (imputation facultative lot / cheptel ; l'animal vendu pour `animal`), `description`, `cancelled_at` / `cancelled_by` / `cancel_reason`.
- **`revenue_payments`** : `revenue_id`, `date`, `amount`, `method` (enum `cash` | `orange_money` | `moov_money` | `bank_transfer`), `reference` (nullable), soft delete.
- Effets (`RevenueService::create`, une transaction) : produit `eggs` → `quantity × unit_quantity` œufs sortis du vrac (mouvement `sale`, refus si stock insuffisant) ; viande / volailles vivantes → aucun effet ; animal → `status = sold`, `exit_date` = date de la recette.
- Statut de paiement **calculé** : `unpaid` / `partial` / `paid`. Créance = `amount − paid_amount`. Annulation = mouvements inverses (œufs remis, animal réactivé), refusée tant qu'il reste des encaissements.

### 4.8 Intrants et dépenses
- **`suppliers`** : `name`, `phone`, `notes`.
- **`inventory_items`** : `name` (Aliment ponte, Aliment démarrage, Vaccin Newcastle…), `unit` (kg, sac, dose, litre…), `alert_threshold`.
- **`inventory_movements`** : `inventory_item_id`, `date`, `type` (enum `purchase` | `consumption` | `loss` | `adjustment`), `quantity` (signé), `unit_cost` (nullable), **cible polymorphe nullable** `target_type` / `target_id` (`PoultryBatch`, `Herd` ou `Animal`) pour imputer la consommation.
- **`expense_categories`** : aliment, santé/vétérinaire, main-d'œuvre, énergie, transport, équipement, autre.
- **`expenses`** : `expense_category_id`, `supplier_id` (nullable), `date`, `amount`, `description`, `target_type` / `target_id` (nullable, même imputation que ci-dessus), `attachment_path` (justificatif, nullable).
- Un achat d'intrant génère **à la fois** un `inventory_movement` (+) et une `expense` (via `InventoryService::purchase`, transaction).

---

## 5. Règles métier clés (à implémenter et tester)

1. Aucun stock (œufs vrac, produits finis, intrants) ne peut devenir **négatif** → exception métier.
2. Aucun effectif de lot ne peut devenir négatif.
3. Une seule collecte d'œufs par lot et par jour (modifiable, pas dupliquable).
4. Les tables de mouvements sont **append-only** : correction = mouvement d'`adjustment` avec motif obligatoire.
5. Le montant d'une recette est saisi (vente à la commande, prix négocié) ; le prix du catalogue n'est qu'une suggestion. Un encaissement ne dépasse jamais le reste dû.
6. Un animal `sold`/`dead`/`slaughtered` ne peut plus recevoir d'événement ni être vendu.
7. `expected_hatch_date` est dérivée de l'espèce ; une espèce sans `incubation_days` ne peut pas être mise en couveuse.
8. Les numéros (`code` de lot, `number` de recette) sont générés côté serveur, uniques, séquentiels par année.

---

## 6. Tableau de bord et KPI (`KpiService`)

**Aviculture**
- Taux de ponte par lot = œufs collectés / effectif courant (jour, 7 j, 30 j) + courbe
- Taux de mortalité par lot (cumulé et sur période)
- Stock d'œufs vrac par espèce
- Incubations en cours avec date d'éclosion prévue ; taux de fertilité et d'éclosion

**Ruminants**
- Effectif par cheptel / espèce / sexe
- Courbe de poids par animal, GMQ (gain moyen quotidien)
- Naissances et sorties sur la période

**Finances (admin uniquement)**
- CA, dépenses, marge du mois et de l'année
- **Marge par lot de chair / ponte et par cheptel** (recettes imputées − dépenses et consommations imputées − coût des poussins pour un lot issu d'éclosion) ; **reproducteurs = centre de coût** (coût net et coût par poussin, par espèce et par année)
- Créances clients (recettes non soldées), top clients

**Alertes**
- Intrant sous son seuil
- Éclosion prévue dans les 2 jours
- Chute anormale du taux de ponte (> 15 % vs moyenne 7 j) — seuil configurable

---

## 7. Permissions

Permissions fines `spatie` (ex. `poultry.record`, `sales.manage`, `finance.view`, `settings.manage`, `users.manage`), toutes accordées au seul rôle `admin` par `RolesAndPermissionsSeeder` (matrice dans `App\Enums\Role::permissions()` ; le seeder supprime aussi les rôles qui ne sont plus dans l'enum).

Les permissions restent dans le code (policies, `$this->authorize()` dans chaque action) : un compte sans rôle n'accède à rien, et un rôle limité pourrait être réintroduit sans reprendre les écrans. Les tests de refus utilisent un compte sans rôle ; pour prouver qu'une action Livewire s'autorise elle-même, `mountedThenStranger()` (tests/Pest.php) monte le composant en admin puis bascule la session.

Toute saisie est corrigeable par un admin (pas de règle « ses saisies du jour ») ; les mouvements append-only se corrigent par différence ou ajustement.

---

## 8. Sécurité — exigences non négociables

- **Livewire** : toute action publique est appelable par le client → `$this->authorize()` **dans chaque méthode d'action**, pas uniquement dans `mount()`.
- Propriétés sensibles (IDs, prix, `created_by`) marquées **`#[Locked]`**.
- Validation via Form Objects ; jamais de `$request->all()` / `fill()` non filtré ; `$fillable` explicite sur chaque modèle.
- **Policies** pour chaque modèle, enregistrées et testées.
- Mouvements de stock et ventes dans `DB::transaction()` avec **`lockForUpdate()`** sur les lignes de stock concernées (concurrence).
- Pas de requêtes SQL brutes avec concaténation ; Query Builder / bindings uniquement.
- Upload de justificatifs : validation MIME + taille, stockage hors `public/` (disk privé), téléchargement via route autorisée.
- Rate limiting sur la connexion ; mots de passe forts ; 2FA recommandé pour `admin`.
- Aucune donnée financière exposée aux rôles non autorisés, **y compris dans les réponses Livewire** (ne pas charger de montants pour un compte sans `finance.view`).
- `.env` jamais commité ; `APP_DEBUG=false` en production ; HTTPS forcé.
- Journal d'activité sur toutes les modifications de données métier.
- Sauvegardes quotidiennes de la base, copiées **hors du VPS**.

---

## 9. Tests (Pest)

- **Unitaires** sur chaque Service : règles de la section 5 (stocks négatifs, effectifs, calculs de dates, conversions barquettes/boîtes, recalcul des prix, statut de paiement).
- **Feature** : chaque composant Livewire — rendu, validation, et **refus d'accès** pour les rôles non autorisés.
- Factories pour tous les modèles ; seeders de démo (espèces caille/pintade/Goliath/bovin/ovin, conditionnements 12/18/30 et boîte de 5).
- Base de test : MySQL Sail (pas SQLite, pour fidélité des contraintes).

---

## 10. Feuille de route (sprints)

| # | Sprint | Contenu |
|---|---|---|
| 1 | Socle | Projet Laravel 13 + Sail, Breeze Livewire, Tailwind dark mode, layout responsive, spatie permission + seeder rôles, activitylog, Pint/Larastan/Pest configurés |
| 2 | Paramétrage | Espèces, bâtiments, couveuses, conditionnements, produits, catégories de dépenses |
| 3 | Lots de volailles | Lots, mortalité, sorties, effectif calculé |
| 4 | Œufs | Collecte journalière, stock vrac par espèce, casse, ajustements |
| 5 | Incubation | Mise en couveuse, mirage, éclosion → création de lot |
| 6 | Ruminants | Cheptels, fiches animaux, généalogie, événements (pesée, soins, naissance, transfert, mort) |
| 7 | Produits finis | Conditionnement des œufs en barquettes, abattage et mise en boîtes, stock produits |
| 8 | Intrants & dépenses | Fournisseurs, intrants, achats, consommation imputée, dépenses, justificatifs |
| 9 | Ventes → Recettes | Clients, journal des recettes (produit, animal, autre), encaissements partiels, créances |
| 10 | Dashboard | KPI, graphiques, alertes, exports CSV |
| 11 | Production | Dockerfile/Nixpacks, déploiement Coolify, backups, monitoring |

À la fin de chaque sprint : tests verts, Pint, Larastan, et résumé des fichiers créés.

---

## 11. Questions ouvertes (à trancher avec Ibrahim avant le sprint concerné)

- [x] Ruminants : pas de suivi laitier, vente **sur pied uniquement** (tranché le 2026-12-05)
- [x] Ventes de pintades / Goliath : rien de codé en dur, produits à créer dans Paramétrage le jour venu (tranché le 2026-12-06)
- [x] Prix : prix fixe par produit + remise globale motivée à la vente (tranché le 2026-12-03)
- [x] Facturation : mentions paramétrables (nom, adresse, téléphone, e-mail, NIF, RCCM, pied de page) dans Paramétrage (tranché le 2026-12-03)
- [x] Paie des employés : simple dépense « Main-d'œuvre », pas de module de paie (tranché le 2026-12-07)

## 12. Journal des décisions

| Date | Décision |
|---|---|
| 2026-12-01 | Stack Laravel 12 + Livewire 3 + MySQL + Sail, déploiement Coolify |
| 2026-12-01 | Espèces gérées comme données (table `species`), pas d'enum : ajout d'espèces sans code |
| 2026-12-01 | Volailles suivies **par lot**, ruminants suivis **individuellement** |
| 2026-12-01 | Œufs : barquettes de 12 / 18 / 30 ; viande de caille : boîte de 5 ; conditionnements configurables |
| 2026-12-01 | Incubation interne à partir du stock d'œufs de la ferme ; l'éclosion crée automatiquement un lot |
| 2026-12-01 | Montants en FCFA entiers ; mouvements de stock append-only |
| 2026-12-01 | Passage à **Laravel 13** (version installée par le squelette) au lieu de Laravel 12 |
| 2026-12-01 | **Livewire 3** via Breeze (pas Livewire 4) ; **PHP 8.4** pour Sail et la future image de production |
| 2026-12-01 | MySQL de dev = conteneur externe `mon-mysql` (pas de service MySQL dans Sail) ; base de test dédiée `gestion_ferme_testing` |
| 2026-12-02 | Inscription publique désactivée ; premier admin créé par `AdminUserSeeder` (identifiants dans `.env`), les autres comptes par l'admin |
| 2026-12-02 | Thème (clair / sombre / système) mémorisé en base par utilisateur (`users.theme`), défaut `system` |
| 2026-12-02 | Navigation : sidebar fixe sur desktop, tiroir sur mobile ; palette `neutral`, rouge réservé aux alertes |
| 2026-12-02 | Mot de passe admin initial : 8 caractères minimum, sans exigence de complexité (choix d'Ibrahim) |
| 2026-12-02 | Permissions en enum PHP ; l'admin reçoit explicitement toutes les permissions (pas de `Gate::before`) |
| 2026-12-02 | `stock.view` (stock de produits finis, quantités uniquement) accordé à admin, vendeur **et ouvrier** |
| 2026-12-02 | Journal d'activité : rétention illimitée (preuve en cas de litige), jamais de mot de passe journalisé, changement de thème non journalisé |
| 2026-12-02 | Pas de vérification d'e-mail : comptes créés et garantis par l'admin (pages, routes et middleware `verified` supprimés) |
| 2026-12-02 | Traductions françaises écrites dans le dépôt (pas de dépendance laravel-lang) |
| 2026-12-02 | Paramétrage : archivage (soft delete) refusé si utilisé ; désactivation (`is_active`) pour espèces et produits |
| 2026-12-02 | Nombre d'unités d'un conditionnement et identité d'un produit (espèce, type, conditionnement) figés une fois utilisés |
| 2026-12-02 | Produits réservés aux volailles ; seed initial : produits caille uniquement, prix à 0 FCFA à renseigner |
| 2026-12-02 | Design construit autour du logo (vert forêt + or, sidebar verte) au lieu de la palette noir/blanc/gris ; rouge toujours réservé aux alertes |
| 2026-12-03 | Code de lot = abréviation d'espèce (3 lettres, saisie au paramétrage) + année de début + séquence, ex. `CAI-2026-001` ; numéros jamais réutilisés |
| 2026-12-03 | Lots : création et saisies par l'ouvrier (`poultry.record`) ; modification, réforme, clôture par l'admin (nouvelle permission `poultry.manage`) |
| 2026-12-03 | Correction d'une mortalité / sortie : l'ouvrier sur ses saisies du jour, l'admin toujours ; suppression douce journalisée |
| 2026-12-03 | Réforme = sortie `cull` de tout l'effectif restant puis statut `culled` ; clôture seulement à effectif 0 ; lot non actif verrouillé |
| 2026-12-03 | Collecte d'œufs : lots `laying` et `breeding` actifs uniquement ; `collected` inclut les cassés ; mouvements +collectés / −cassés liés à la collecte |
| 2026-12-03 | Correction d'une collecte : ouvrier sur ses saisies du jour, admin toujours ; jamais de suppression (mouvements de différence, append-only) |
| 2026-12-03 | Stock vrac : casse / autoconsommation saisies par l'ouvrier (`poultry.record`) ; ajustement d'inventaire réservé à l'admin (`poultry.manage`), motif obligatoire ; lecture pour les trois rôles (quantités seulement) |
| 2026-12-04 | Incubation : capacité de la couveuse bloquante (places occupées = fertiles après mirage, sinon œufs mis, incubations en cours seulement) |
| 2026-12-04 | Mirage facultatif : sans mirage, éclos ≤ œufs mis ; avec mirage, éclos ≤ fertiles |
| 2026-12-04 | Mise en couveuse, mirage, éclosion et échec par l'ouvrier ; correction du mirage / des éclos par l'auteur le jour même, l'admin toujours (`incubation.manage`) ; échec avec motif, définitif, œufs non restitués |
| 2026-12-04 | Éclosion : bâtiment et destination du lot saisis à l'éclosion ; 0 éclos = échec sans lot ; effectif initial d'un lot éclos corrigé uniquement depuis l'incubation |
| 2026-12-05 | Ruminants : pas de suivi laitier ; vente sur pied uniquement (pas de viande découpée) |
| 2026-12-05 | Cheptels et fiches animaux (dont prix d'achat) gérés par l'admin (`livestock.manage`) ; prix d'achat visible avec `finance.view` seulement ; l'ouvrier saisit les événements |
| 2026-12-05 | N° de boucle saisi à la main, obligatoire (y compris à la naissance), normalisé en majuscules, unique archives comprises (jamais réattribué) ; espèce d'un animal = espèce de son cheptel |
| 2026-12-05 | Sorties hors vente : événements « mort » et nouveau type « abattage » (`slaughter`), qui closent la fiche |
| 2026-12-05 | Animal acheté : date d'achat obligatoire (`purchase_date`), date de naissance facultative (si connue, antérieure à l'achat) ; né à la ferme : date de naissance obligatoire. Aucun événement avant l'arrivée à la ferme (achat, sinon naissance) |
| 2026-12-05 | Navigation Ruminants : les cheptels d'abord (onglet et lien du menu), puis les animaux |
| 2026-12-06 | Pintades / Goliath : produits (œufs, viande, conditionnements) à paramétrer plus tard, aucun code spécifique |
| 2026-12-06 | Mise en boîtes en boîtes entières seulement : le lot perd boîtes × contenance oiseaux, le reste demeure dans le lot |
| 2026-12-06 | L'abattage d'un lot passe uniquement par « Abattage et mise en boîtes » : type `slaughter` retiré des sorties manuelles, non corrigeable depuis le lot (annulation depuis Production) |
| 2026-12-06 | Produits finis : conditionnement, mise en boîtes et perte par l'ouvrier (`production.record`) ; ajustement (motif obligatoire) et annulation d'une opération (mouvements inverses, refusée si les unités ont quitté le stock) par l'admin (`production.manage`) ; stock visible des trois rôles, sans prix |
| 2026-12-05 | Correction / annulation d'un événement : auteur le jour même ou admin ; annuler une mort, un abattage ou une naissance réservé à l'admin (réactivation ; archivage du petit encore vierge) ; seul le dernier transfert s'annule |
| 2026-12-07 | Paie : enregistrée comme dépense « Main-d'œuvre » (bénéficiaire dans la description), aucun module de paie |
| 2026-12-07 | Intrants valorisés au coût moyen pondéré : chaque mouvement porte sa valeur FCFA entière signée (au lieu d'un `unit_cost` décimal) ; la dernière unité emporte le reliquat, un stock vide vaut 0 |
| 2026-12-07 | Achat : quantité décimale (3 décimales) + montant total payé ; coût unitaire calculé ; dépense créée dans la catégorie de l'intrant (champ `expense_category_id` de l'intrant) |
| 2026-12-07 | Intrants : consommation (imputation facultative à un lot actif, un cheptel ou un animal présent) et perte par l'ouvrier ; achat, ajustement (motif), annulation d'achat, catalogue et valeurs par l'admin ; unité figée dès le premier mouvement |
| 2026-12-07 | Annulation d'un achat : mouvement inverse (`reverses_id`) + suppression douce de la dépense, refusée si la quantité n'est plus en stock |
| 2026-12-07 | Justificatifs : PDF / JPEG / PNG / WebP, 5 Mo, disque privé, téléchargement autorisé ; conservés à la suppression d'une dépense, remplacés sinon ; une dépense d'achat ne se modifie / supprime pas seule (justificatif seulement) |
| 2026-12-07 | Cheptel ou animal portant des coûts imputés : archivage refusé |
| 2026-12-03 | Ventes avant le tableau de bord : l'ordre des sprints est conservé |
| 2026-12-03 | Prix : catalogue repris côté serveur à la confirmation ; remise globale en FCFA avec motif obligatoire, accordable par le vendeur |
| 2026-12-03 | Animaux vendus sur pied : ligne et prix saisis par l'admin seul (`sales.supervise`) ; l'animal passe « vendu » à la confirmation (date de vente ≥ arrivée et dernier événement) |
| 2026-12-03 | Numéro de vente attribué à la confirmation (pas de trou laissé par un brouillon supprimé) ; brouillon supprimable, vente confirmée jamais |
| 2026-12-03 | Confirmation refusée si un produit a un prix à 0 FCFA |
| 2026-12-03 | Annulation d'une vente confirmée : admin, motif, refusée tant qu'il reste des paiements (suppression d'un paiement : admin, journalisée) ; remboursement hors application |
| 2026-12-03 | Facture : mentions de la ferme paramétrables, logo ; facture d'une vente annulée marquée « ANNULÉE » |
| 2026-12-03 | **Vente à la commande** : plus de stock de produits finis ni de circuit de vente (brouillon, remise, facture PDF, mentions de la ferme) ; remplacés par un **journal des recettes** (montant dû + encaissements, créances) |
| 2026-12-03 | Une recette = un seul objet : produit du catalogue (quantité), animal sur pied (admin) ou libellé libre ; montant saisi, prix du catalogue proposé ; encaissement immédiat facultatif à la saisie |
| 2026-12-03 | Recette d'œufs : sortie du vrac (barquettes × contenance), refusée si stock insuffisant ; viande : aucun stock, l'abattage redevient une sortie manuelle du lot |
| 2026-12-03 | Recette : objet et date figés (annuler puis ressaisir) ; client, montant (≥ encaissé), libellé, imputation lot / cheptel modifiables ; annulation et suppression d'encaissement par l'admin |
| 2026-12-03 | Sprint 10 : seuil d'alerte de chute de ponte réglable dans Paramétrage (15 % par défaut) ; tableau de bord réservé à l'admin ; exports CSV dépenses, mouvements d'intrants, collectes / lots, ruminants |
| 2026-12-03 | Accueil de l'ouvrier et du vendeur : raccourcis et alertes non financières de leur périmètre ; tableau de bord complet réservé à l'admin (`finance.view`) |
| 2026-12-03 | CA = montants dus des recettes non annulées (date de la recette), encaissé affiché à côté ; marge = CA − dépenses (achats d'intrants compris, consommations non recomptées) |
| 2026-12-03 | Marge par lot / cheptel depuis le début : recettes imputées − dépenses imputées − intrants consommés imputés ; cheptel : montants de ses animaux et leurs prix d'achat compris |
| 2026-12-03 | Taux de ponte : effectif du jour = initial − sorties antérieures au jour ; périodes calculées sur les seuls jours collectés ; chute = dernier jour collecté (aujourd'hui ou hier) vs moyenne des 7 jours précédents (3 jours minimum) |
| 2026-12-03 | Lots reproducteurs exclus des marges : centre de coût par espèce et par année (coûts imputés − recettes, dont œufs de table vendus) ; coût du poussin = coût net ÷ éclos de l'année, reporté sur les lots de chair / ponte issus d'éclosion (coût net de l'année de début × effectif initial ÷ éclos, sans arrondi intermédiaire) ; calcul à l'affichage, pas de report sur les reproducteurs eux-mêmes |
| 2026-12-03 | Exports CSV « du … au … » (3 ans max), format Excel français (« ; », UTF-8 BOM, FCFA entiers) ; fiches ruminants = état actuel ; export des recettes ajouté |
| 2026-12-03 | **Application réservée aux administrateurs de la ferme** : rôles ouvrier et vendeur supprimés, un seul rôle `admin` (tous les admins ont les mêmes droits) ; permissions fines conservées ; plus de règle « ses saisies du jour » ; remplace les décisions antérieures sur les droits de l'ouvrier et du vendeur |
| 2026-12-03 | Exception assumée à la règle append-only : la migration `2026_12_09_090000` a réécrit les mouvements d'œufs `packaging` en `adjustment` motivé (module retiré, aucune donnée de production à cette date). Toute correction ultérieure passe par de nouveaux mouvements ; l'annulation d'une recette d'œufs remet le vrac par un `adjustment` lié à la recette |
| 2026-12-03 | Numéros séquentiels (recettes, lots) : transaction rejouée jusqu'à 3 fois en cas de deadlock (première saisie de l'année, verrous d'intervalle InnoDB) |
| 2026-12-04 | Production : application sur `https://app.ferme.bassoum.tech` (Coolify, build pack Dockerfile), base dédiée `gestion_ferme` sur l'instance MySQL 8 existante du projet « BD mysql » |
| 2026-12-04 | Image nginx + php-fpm + planificateur dans un seul conteneur (supervisord) ; migrations et matrice des permissions appliquées au démarrage ; configuration uniquement par variables d'environnement Coolify ; volume persistant sur `storage/` |
| 2026-12-04 | Sauvegardes quotidiennes (01:30 UTC) de la base et des justificatifs vers un stockage S3 compatible hors du VPS, archives chiffrées (AES-256) ; rotation 7 j / 16 j / 8 sem. / 4 mois / 2 ans ; alerte e-mail sur échec ou sauvegarde de plus d'un jour |
| 2026-12-04 | Monitoring : `/up` (base comprise) comme contrôle de santé, logs sur la sortie standard du conteneur, notifications Coolify ; pas de CSP stricte (Alpine / Livewire) mais en-têtes de sécurité et HSTS |
