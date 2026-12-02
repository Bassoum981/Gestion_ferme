<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\ProductionRun;
use App\Models\User;

/**
 * Opérations de production (CLAUDE.md, section 7) : conditionnement et mise en boîtes par
 * l'admin et l'ouvrier (production.record) ; annulation d'une opération erronée par l'admin
 * (production.manage). Le vendeur n'y a pas accès.
 */
class ProductionRunPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ProductionRecord->value);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ProductionRecord->value);
    }

    public function cancel(User $user, ProductionRun $run): bool
    {
        return $user->can(Permission::ProductionManage->value);
    }
}
