<?php

namespace App\Repositories\Eloquent;

use App\Models\Expense;
use App\Models\Supplier;
use App\Repositories\Contracts\SupplierRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentSupplierRepository implements SupplierRepositoryInterface
{
    public function all(): Collection
    {
        return Supplier::query()->orderBy('name')->get();
    }

    public function findOrFail(int $id): Supplier
    {
        return Supplier::query()->findOrFail($id);
    }

    public function create(array $attributes): Supplier
    {
        return Supplier::query()->create($attributes);
    }

    public function update(Supplier $supplier, array $attributes): Supplier
    {
        $supplier->update($attributes);

        return $supplier;
    }

    public function delete(Supplier $supplier): void
    {
        $supplier->delete();
    }

    public function isInUse(Supplier $supplier): bool
    {
        return Expense::withTrashed()->where('supplier_id', $supplier->id)->exists();
    }
}
