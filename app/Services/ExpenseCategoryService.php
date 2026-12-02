<?php

namespace App\Services;

use App\Exceptions\Domain\EntityInUseException;
use App\Models\ExpenseCategory;
use App\Repositories\Contracts\ExpenseCategoryRepositoryInterface;
use Illuminate\Support\Facades\DB;

/**
 * Règles métier des catégories de dépenses.
 */
class ExpenseCategoryService
{
    public function __construct(
        private readonly ExpenseCategoryRepositoryInterface $categories,
    ) {}

    /**
     * @param  array{name: string}  $data
     */
    public function create(array $data): ExpenseCategory
    {
        return $this->categories->create(['name' => trim($data['name'])]);
    }

    /**
     * @param  array{name: string}  $data
     */
    public function update(ExpenseCategory $category, array $data): ExpenseCategory
    {
        return $this->categories->update($category, ['name' => trim($data['name'])]);
    }

    /**
     * @throws EntityInUseException
     */
    public function archive(ExpenseCategory $category): void
    {
        DB::transaction(function () use ($category): void {
            if ($this->categories->isInUse($category)) {
                throw EntityInUseException::for($category->name);
            }

            $this->categories->delete($category);
        });
    }
}
