<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

/**
 * Stock d'œufs en vrac (CLAUDE.md, sections 4.3, 5 et 7).
 * - lecture : admin, ouvrier, vendeur (quantités uniquement, aucun montant) ;
 * - sortie de casse ou d'autoconsommation : saisie terrain (poultry.record) ;
 * - ajustement d'inventaire : correction au-delà de la saisie du jour, réservée à l'admin
 *   (poultry.manage), motif obligatoire.
 * Aucune méthode update/delete : les mouvements sont append-only.
 */
class EggStockMovementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::PoultryView->value);
    }

    /**
     * Enregistrer une casse en stock ou une autoconsommation.
     */
    public function recordLoss(User $user): bool
    {
        return $user->can(Permission::PoultryRecord->value);
    }

    public function adjust(User $user): bool
    {
        return $user->can(Permission::PoultryManage->value);
    }
}
