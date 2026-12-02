<?php

namespace App\Policies;

use App\Enums\AnimalEventType;
use App\Enums\Permission;
use App\Models\AnimalEvent;
use App\Models\User;

/**
 * Correction et annulation des événements (CLAUDE.md, section 7) : l'ouvrier sur ses propres
 * saisies du jour, l'admin (livestock.manage) toujours.
 * Annuler une sortie (mort, abattage) ou une naissance a des effets sur les fiches
 * (réactivation, archivage du petit) : réservé à l'admin.
 */
class AnimalEventPolicy
{
    public function update(User $user, AnimalEvent $event): bool
    {
        return $this->canCorrect($user, $event);
    }

    public function delete(User $user, AnimalEvent $event): bool
    {
        if ($event->type->isExit() || $event->type === AnimalEventType::Birth) {
            return $user->can(Permission::LivestockManage->value);
        }

        return $this->canCorrect($user, $event);
    }

    private function canCorrect(User $user, AnimalEvent $event): bool
    {
        if ($user->can(Permission::LivestockManage->value)) {
            return true;
        }

        return $user->can(Permission::LivestockRecord->value)
            && $event->created_by === $user->id
            && $event->created_at->isToday();
    }
}
