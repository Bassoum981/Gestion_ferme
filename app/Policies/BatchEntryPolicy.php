<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\BatchMortality;
use App\Models\BatchOutput;
use App\Models\User;

/**
 * Correction des saisies d'un lot (mortalités, sorties).
 *
 * Réservée à poultry.manage (administrateurs). Chaque correction est journalisée.
 */
abstract class BatchEntryPolicy
{
    public function update(User $user, BatchMortality|BatchOutput $entry): bool
    {
        return $this->canCorrect($user, $entry);
    }

    public function delete(User $user, BatchMortality|BatchOutput $entry): bool
    {
        return $this->canCorrect($user, $entry);
    }

    private function canCorrect(User $user, BatchMortality|BatchOutput $entry): bool
    {
        return $user->can(Permission::PoultryManage->value);
    }
}
