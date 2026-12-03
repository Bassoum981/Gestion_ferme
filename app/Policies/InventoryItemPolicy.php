<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\InventoryItem;
use App\Models\User;

/**
 * Intrants (CLAUDE.md, section 7) : stock en quantités lisible par qui consomme (inventory.consume) ;
 * catalogue (création, modification, archivage) réservé à l'admin (expenses.manage).
 */
class InventoryItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::InventoryConsume->value) || $user->can(Permission::ExpensesManage->value);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ExpensesManage->value);
    }

    public function update(User $user, InventoryItem $item): bool
    {
        return $user->can(Permission::ExpensesManage->value);
    }

    public function delete(User $user, InventoryItem $item): bool
    {
        return $user->can(Permission::ExpensesManage->value);
    }
}
