<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Incubation;
use App\Models\User;

/**
 * Incubations (administrateurs) :
 * - mise en couveuse, mirage, éclosion, déclaration d'échec : incubation.record ;
 * - correction du mirage ou de l'éclosion : incubation.manage.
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
        return $user->can(Permission::IncubationManage->value);
    }

    public function updateHatch(User $user, Incubation $incubation): bool
    {
        return $user->can(Permission::IncubationManage->value);
    }
}
