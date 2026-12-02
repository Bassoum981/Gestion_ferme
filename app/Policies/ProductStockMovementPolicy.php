<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

/**
 * Stock de produits finis : lecture pour les trois rôles (stock.view, quantités seulement),
 * perte saisie par l'ouvrier (production.record), ajustement par l'admin (production.manage).
 * Aucune méthode update/delete : les mouvements sont append-only.
 */
class ProductStockMovementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::StockView->value);
    }

    public function recordLoss(User $user): bool
    {
        return $user->can(Permission::ProductionRecord->value);
    }

    public function adjust(User $user): bool
    {
        return $user->can(Permission::ProductionManage->value);
    }
}
