<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\AnimalEvent;
use App\Models\User;

/**
 * Correction et annulation des événements : livestock.manage (administrateurs).
 * Annuler une sortie (mort, abattage) ou une naissance a des effets sur les fiches
 * (réactivation, archivage du petit), contrôlés par AnimalService.
 */
class AnimalEventPolicy
{
    public function update(User $user, AnimalEvent $event): bool
    {
        return $user->can(Permission::LivestockManage->value);
    }

    public function delete(User $user, AnimalEvent $event): bool
    {
        return $user->can(Permission::LivestockManage->value);
    }
}
