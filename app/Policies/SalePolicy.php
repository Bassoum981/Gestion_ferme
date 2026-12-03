<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Sale;
use App\Models\User;

/**
 * Ventes (CLAUDE.md, section 7) : admin et vendeur créent, modifient les brouillons,
 * confirment et encaissent (sales.manage). Réservé à l'admin (sales.supervise) : lignes
 * « animal » et leur prix, annulation d'une vente confirmée, suppression d'un paiement.
 */
class SalePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::SalesManage->value);
    }

    public function view(User $user, Sale $sale): bool
    {
        return $user->can(Permission::SalesManage->value);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::SalesManage->value);
    }

    /**
     * Brouillon seulement : lignes, remise, client, confirmation, suppression.
     */
    public function update(User $user, Sale $sale): bool
    {
        return $sale->isDraft() && $user->can(Permission::SalesManage->value);
    }

    public function addAnimal(User $user, Sale $sale): bool
    {
        return $sale->isDraft() && $user->can(Permission::SalesSupervise->value);
    }

    public function recordPayment(User $user, Sale $sale): bool
    {
        return $sale->isConfirmed() && $user->can(Permission::SalesManage->value);
    }

    public function deletePayment(User $user, Sale $sale): bool
    {
        return $sale->isConfirmed() && $user->can(Permission::SalesSupervise->value);
    }

    public function cancel(User $user, Sale $sale): bool
    {
        return $sale->isConfirmed() && $user->can(Permission::SalesSupervise->value);
    }
}
