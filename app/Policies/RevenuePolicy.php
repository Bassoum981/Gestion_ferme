<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\RevenueKind;
use App\Models\Revenue;
use App\Models\User;

/**
 * Recettes (CLAUDE.md, section 7) : admin et vendeur saisissent, corrigent et encaissent
 * (sales.manage). Réservé à l'admin (sales.supervise) : vente d'un animal (et son montant),
 * annulation d'une recette, suppression d'un encaissement. L'ouvrier n'y a pas accès.
 */
class RevenuePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::SalesManage->value);
    }

    public function view(User $user, Revenue $revenue): bool
    {
        return $user->can(Permission::SalesManage->value);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::SalesManage->value);
    }

    public function createAnimal(User $user): bool
    {
        return $user->can(Permission::SalesSupervise->value);
    }

    /**
     * Le montant de la vente d'un animal reste l'affaire de l'admin.
     */
    public function update(User $user, Revenue $revenue): bool
    {
        if ($revenue->isCancelled()) {
            return false;
        }

        return $user->can(($revenue->kind === RevenueKind::Animal ? Permission::SalesSupervise : Permission::SalesManage)->value);
    }

    public function recordPayment(User $user, Revenue $revenue): bool
    {
        return ! $revenue->isCancelled() && $user->can(Permission::SalesManage->value);
    }

    public function deletePayment(User $user, Revenue $revenue): bool
    {
        return ! $revenue->isCancelled() && $user->can(Permission::SalesSupervise->value);
    }

    public function cancel(User $user, Revenue $revenue): bool
    {
        return ! $revenue->isCancelled() && $user->can(Permission::SalesSupervise->value);
    }
}
