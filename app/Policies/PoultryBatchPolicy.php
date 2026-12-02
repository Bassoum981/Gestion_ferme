<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\PoultryBatch;
use App\Models\User;

/**
 * Lots de volailles (CLAUDE.md, section 7) :
 * - lecture : admin, ouvrier, vendeur (poultry.view) ;
 * - création d'un lot et saisie des mortalités / sorties : admin, ouvrier (poultry.record) ;
 * - modification du lot, réforme, clôture : admin (poultry.manage), décision de gestion.
 */
class PoultryBatchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::PoultryView->value);
    }

    public function view(User $user, PoultryBatch $batch): bool
    {
        return $user->can(Permission::PoultryView->value);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::PoultryRecord->value);
    }

    /**
     * Saisir une mortalité ou une sortie dans le lot.
     */
    public function record(User $user, PoultryBatch $batch): bool
    {
        return $user->can(Permission::PoultryRecord->value);
    }

    public function update(User $user, PoultryBatch $batch): bool
    {
        return $user->can(Permission::PoultryManage->value);
    }

    /**
     * Réformer ou clôturer le lot.
     */
    public function changeStatus(User $user, PoultryBatch $batch): bool
    {
        return $user->can(Permission::PoultryManage->value);
    }
}
