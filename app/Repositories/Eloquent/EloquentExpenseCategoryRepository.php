<?php

namespace App\Repositories\Eloquent;

use App\Models\ExpenseCategory;
use App\Repositories\Contracts\ExpenseCategoryRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentExpenseCategoryRepository implements ExpenseCategoryRepositoryInterface
{
    public function all(): Collection
    {
        return ExpenseCategory::query()->orderBy('name')->get();
    }

    public function findOrFail(int $id): ExpenseCategory
    {
        return ExpenseCategory::query()->findOrFail($id);
    }

    public function create(array $attributes): ExpenseCategory
    {
        return ExpenseCategory::query()->create($attributes);
    }

    public function update(ExpenseCategory $category, array $attributes): ExpenseCategory
    {
        $category->update($attributes);

        return $category;
    }

    public function delete(ExpenseCategory $category): void
    {
        $category->delete();
    }

    public function isInUse(ExpenseCategory $category): bool
    {
        // Aucune table liée à ce stade (dépenses : sprint 8).
        return false;
    }
}
