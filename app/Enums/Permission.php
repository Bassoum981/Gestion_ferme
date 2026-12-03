<?php

namespace App\Enums;

/**
 * Permissions fines de l'application (spatie/laravel-permission).
 *
 * Enum plutôt que chaînes libres : une faute de frappe dans `can('sales.manag')`
 * échouerait silencieusement (refus d'accès), alors qu'un cas d'enum inexistant
 * est une erreur détectée par PHP et Larastan.
 * Convention de nommage : `<domaine>.<action>`. Attribution aux rôles : voir Role::permissions().
 */
enum Permission: string
{
    // Paramétrage : espèces, bâtiments, couveuses, conditionnements, produits, catégories
    case SettingsManage = 'settings.manage';

    // Aviculture : lots, mortalité, sorties, collecte d'œufs
    case PoultryView = 'poultry.view';
    case PoultryRecord = 'poultry.record';

    // Aviculture, gestion : modifier un lot, le réformer ou le clôturer, corriger toute saisie
    case PoultryManage = 'poultry.manage';

    // Incubation : mise en couveuse, mirage, éclosion
    case IncubationRecord = 'incubation.record';

    // Incubation, gestion : corriger toute saisie (mirage, éclosion), au-delà du jour même
    case IncubationManage = 'incubation.manage';

    // Ruminants : cheptels, fiches animaux, événements
    case LivestockView = 'livestock.view';
    case LivestockRecord = 'livestock.record';

    // Ruminants, gestion : cheptels, fiches animaux (prix d'achat), annulation d'une sortie,
    // correction de tout événement
    case LivestockManage = 'livestock.manage';

    // Conditionnement des œufs, abattage et mise en boîtes
    case ProductionRecord = 'production.record';

    // Produits finis, gestion : ajustement d'inventaire, annulation d'une production erronée
    case ProductionManage = 'production.manage';

    // Stock de produits finis (quantités uniquement, jamais de montants)
    case StockView = 'stock.view';

    // Clients, ventes, paiements
    case SalesManage = 'sales.manage';

    // Ventes, gestion : vente d'animaux (prix), annulation d'une vente confirmée, suppression d'un paiement
    case SalesSupervise = 'sales.supervise';

    // Intrants : saisie des consommations
    case InventoryConsume = 'inventory.consume';

    // Achats d'intrants et dépenses
    case ExpensesManage = 'expenses.manage';

    // CA, marges, créances, KPI financiers
    case FinanceView = 'finance.view';

    // Comptes utilisateurs et rôles
    case UsersManage = 'users.manage';

    // Journal d'audit (spatie/laravel-activitylog)
    case ActivityView = 'activity.view';
}
