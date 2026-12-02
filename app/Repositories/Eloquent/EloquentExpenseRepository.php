<?php

namespace App\Repositories\Eloquent;

use App\Models\Expense;
use App\Repositories\Contracts\ExpenseRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class EloquentExpenseRepository implements ExpenseRepositoryInterface
{
    public function list(CarbonImmutable $from, CarbonImmutable $to, ?int $categoryId = null): Collection
    {
        return $this->period($from, $to, $categoryId)
            ->with(['category', 'supplier', 'target', 'purchase', 'creator'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();
    }

    public function total(CarbonImmutable $from, CarbonImmutable $to, ?int $categoryId = null): int
    {
        return (int) $this->period($from, $to, $categoryId)->sum('amount');
    }

    public function findOrFail(int $id): Expense
    {
        return Expense::query()->with(['category', 'supplier', 'target', 'purchase'])->findOrFail($id);
    }

    public function create(array $attributes, ?Model $target = null): Expense
    {
        $expense = new Expense($attributes);
        $expense->target()->associate($target);
        $expense->save();

        return $expense;
    }

    public function update(Expense $expense, array $attributes, ?Model $target = null): Expense
    {
        $expense->fill($attributes);
        $target === null ? $expense->target()->dissociate() : $expense->target()->associate($target);
        $expense->save();

        return $expense;
    }

    public function delete(Expense $expense): void
    {
        $expense->delete();
    }

    /**
     * @return Builder<Expense>
     */
    private function period(CarbonImmutable $from, CarbonImmutable $to, ?int $categoryId): Builder
    {
        return Expense::query()
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->when($categoryId, fn (Builder $query) => $query->where('expense_category_id', $categoryId));
    }
}
