<?php

namespace App\Repositories\Contracts;

use App\Models\Expense;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Accès aux dépenses. Toute requête métier sur `expenses` passe par ici.
 */
interface ExpenseRepositoryInterface
{
    /**
     * Dépenses d'une période (bornes incluses), éventuellement d'une catégorie.
     *
     * @return Collection<int, Expense>
     */
    public function list(CarbonImmutable $from, CarbonImmutable $to, ?int $categoryId = null): Collection;

    public function total(CarbonImmutable $from, CarbonImmutable $to, ?int $categoryId = null): int;

    public function findOrFail(int $id): Expense;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes, ?Model $target = null): Expense;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Expense $expense, array $attributes, ?Model $target = null): Expense;

    public function delete(Expense $expense): void;
}
