<?php

namespace App\Policies;

use App\Enums\BatchOutputType;
use App\Enums\Permission;
use App\Models\BatchMortality;
use App\Models\BatchOutput;
use App\Models\User;

/**
 * Correction des saisies d'un lot (mortalités, sorties).
 *
 * CLAUDE.md, section 7 : un ouvrier ne modifie que ses propres saisies du jour ;
 * au-delà, seul l'admin (poultry.manage) corrige. Chaque correction est journalisée.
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
        // Un abattage vient d'une mise en boîtes : il s'annule depuis Production, pas ici.
        if ($entry instanceof BatchOutput && $entry->type === BatchOutputType::Slaughter) {
            return false;
        }

        if ($user->can(Permission::PoultryManage->value)) {
            return true;
        }

        return $user->can(Permission::PoultryRecord->value)
            && $entry->created_by === $user->id
            && $entry->created_at->isToday();
    }
}
