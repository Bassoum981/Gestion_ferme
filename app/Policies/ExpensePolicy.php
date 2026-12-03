<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Expense;
use App\Models\User;

/**
 * Dépenses et justificatifs : admin uniquement (expenses.manage). L'ouvrier et le vendeur
 * n'ont aucun accès aux montants (CLAUDE.md, sections 7 et 8).
 */
class ExpensePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ExpensesManage->value);
    }

    public function view(User $user, Expense $expense): bool
    {
        return $user->can(Permission::ExpensesManage->value);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ExpensesManage->value);
    }

    public function update(User $user, Expense $expense): bool
    {
        return $user->can(Permission::ExpensesManage->value);
    }

    public function delete(User $user, Expense $expense): bool
    {
        return $user->can(Permission::ExpensesManage->value);
    }
}
