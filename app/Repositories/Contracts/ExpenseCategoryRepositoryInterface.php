<?php

namespace App\Repositories\Contracts;

use App\Models\ExpenseCategory;
use Illuminate\Database\Eloquent\Collection;

/**
 * Accès aux catégories de dépenses. Toute requête métier sur `expense_categories` passe par ici.
 */
interface ExpenseCategoryRepositoryInterface
{
    /**
     * @return Collection<int, ExpenseCategory>
     */
    public function all(): Collection;

    public function findOrFail(int $id): ExpenseCategory;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): ExpenseCategory;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(ExpenseCategory $category, array $attributes): ExpenseCategory;

    public function delete(ExpenseCategory $category): void;

    /**
     * La catégorie a-t-elle des dépenses ? Complété au sprint 8.
     */
    public function isInUse(ExpenseCategory $category): bool;
}
