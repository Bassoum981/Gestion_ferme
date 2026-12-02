<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Incubation;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Incubations (CLAUDE.md, section 7) : admin et ouvrier (incubation.record), jamais le vendeur.
 *
 * - mise en couveuse, mirage, éclosion, déclaration d'échec : incubation.record ;
 * - correction du mirage ou de l'éclosion : l'ouvrier sur sa propre saisie du jour,
 *   l'admin (incubation.manage) toujours.
 * L'état de l'incubation (en cours, mirée, éclose) est contrôlé par IncubationService.
 */
class IncubationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::IncubationRecord->value);
    }

    public function view(User $user, Incubation $incubation): bool
    {
        return $user->can(Permission::IncubationRecord->value);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::IncubationRecord->value);
    }

    /**
     * Saisir le mirage, l'éclosion ou déclarer l'échec.
     */
    public function record(User $user, Incubation $incubation): bool
    {
        return $user->can(Permission::IncubationRecord->value);
    }

    public function updateCandling(User $user, Incubation $incubation): bool
    {
        return $this->canCorrect($user, $incubation->candled_by, $incubation->candled_at);
    }

    public function updateHatch(User $user, Incubation $incubation): bool
    {
        return $this->canCorrect($user, $incubation->hatched_by, $incubation->hatched_at);
    }

    private function canCorrect(User $user, ?int $authorId, ?CarbonImmutable $recordedAt): bool
    {
        if ($user->can(Permission::IncubationManage->value)) {
            return true;
        }

        return $user->can(Permission::IncubationRecord->value)
            && $authorId === $user->id
            && $recordedAt !== null
            && $recordedAt->isToday();
    }
}
