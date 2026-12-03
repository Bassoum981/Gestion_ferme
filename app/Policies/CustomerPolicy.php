<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Customer;
use App\Models\User;

/**
 * Clients : admin et vendeur (sales.manage). L'ouvrier n'y a pas accès.
 */
class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::SalesManage->value);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::SalesManage->value);
    }

    public function update(User $user, Customer $customer): bool
    {
        return $user->can(Permission::SalesManage->value);
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $user->can(Permission::SalesManage->value);
    }
}
