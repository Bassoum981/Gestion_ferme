<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Herd;
use App\Models\User;

/**
 * Cheptels : lecture pour les trois rôles (livestock.view), gestion par l'admin (livestock.manage).
 */
class HerdPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::LivestockView->value);
    }

    public function view(User $user, Herd $herd): bool
    {
        return $user->can(Permission::LivestockView->value);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::LivestockManage->value);
    }

    public function update(User $user, Herd $herd): bool
    {
        return $user->can(Permission::LivestockManage->value);
    }

    public function delete(User $user, Herd $herd): bool
    {
        return $user->can(Permission::LivestockManage->value);
    }
}
