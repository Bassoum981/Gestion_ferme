<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Animal;
use App\Models\User;

/**
 * Animaux (CLAUDE.md, section 7) :
 * - lecture : admin, ouvrier, vendeur (livestock.view) ;
 * - événements (pesée, soins, naissance, transfert, sorties) : admin, ouvrier (livestock.record) ;
 * - fiche (création, modification, archivage) : admin (livestock.manage) ;
 * - prix d'achat : donnée financière, finance.view uniquement.
 */
class AnimalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::LivestockView->value);
    }

    public function view(User $user, Animal $animal): bool
    {
        return $user->can(Permission::LivestockView->value);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::LivestockManage->value);
    }

    public function update(User $user, Animal $animal): bool
    {
        return $user->can(Permission::LivestockManage->value);
    }

    public function delete(User $user, Animal $animal): bool
    {
        return $user->can(Permission::LivestockManage->value);
    }

    /**
     * Saisir un événement sur l'animal.
     */
    public function record(User $user, Animal $animal): bool
    {
        return $user->can(Permission::LivestockRecord->value);
    }

    public function viewPurchasePrice(User $user, Animal $animal): bool
    {
        return $user->can(Permission::FinanceView->value);
    }
}
