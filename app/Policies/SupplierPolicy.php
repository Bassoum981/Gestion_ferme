<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Supplier;
use App\Models\User;

/**
 * Fournisseurs : admin uniquement (achats et dépenses).
 */
class SupplierPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ExpensesManage->value);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ExpensesManage->value);
    }

    public function update(User $user, Supplier $supplier): bool
    {
        return $user->can(Permission::ExpensesManage->value);
    }

    public function delete(User $user, Supplier $supplier): bool
    {
        return $user->can(Permission::ExpensesManage->value);
    }
}
