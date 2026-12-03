<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\InventoryMovement;
use App\Models\User;

/**
 * Mouvements d'intrants : consommation et perte par l'ouvrier (inventory.consume) ; achat,
 * ajustement, annulation d'achat et valeurs en FCFA par l'admin (expenses.manage).
 * Aucune méthode update/delete : les mouvements sont append-only.
 */
class InventoryMovementPolicy
{
    public function consume(User $user): bool
    {
        return $user->can(Permission::InventoryConsume->value);
    }

    public function recordLoss(User $user): bool
    {
        return $user->can(Permission::InventoryConsume->value);
    }

    public function purchase(User $user): bool
    {
        return $user->can(Permission::ExpensesManage->value);
    }

    public function adjust(User $user): bool
    {
        return $user->can(Permission::ExpensesManage->value);
    }

    public function viewValues(User $user): bool
    {
        return $user->can(Permission::ExpensesManage->value);
    }

    public function cancel(User $user, InventoryMovement $movement): bool
    {
        return $user->can(Permission::ExpensesManage->value);
    }
}
