<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\EggCollection;
use App\Models\User;

/**
 * Collectes d'œufs. La création passe par PoultryBatchPolicy::record (saisie dans un lot).
 *
 * Correction (CLAUDE.md, section 7) : un ouvrier ne corrige que ses propres collectes
 * saisies le jour même ; au-delà, seul l'admin (poultry.manage) corrige. Pas de suppression :
 * les mouvements de stock générés sont append-only, une correction ajoute des différences.
 */
class EggCollectionPolicy
{
    public function update(User $user, EggCollection $collection): bool
    {
        if ($user->can(Permission::PoultryManage->value)) {
            return true;
        }

        return $user->can(Permission::PoultryRecord->value)
            && $collection->created_by === $user->id
            && $collection->created_at->isToday();
    }
}
