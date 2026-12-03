<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\EggCollection;
use App\Models\User;

/**
 * Collectes d'œufs. La création passe par PoultryBatchPolicy::record (saisie dans un lot).
 *
 * Correction : poultry.manage (administrateurs). Pas de suppression : les mouvements de stock
 * générés sont append-only, une correction ajoute des différences.
 */
class EggCollectionPolicy
{
    public function update(User $user, EggCollection $collection): bool
    {
        return $user->can(Permission::PoultryManage->value);
    }
}
