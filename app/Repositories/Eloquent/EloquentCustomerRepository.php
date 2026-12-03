<?php

namespace App\Repositories\Eloquent;

use App\Models\Customer;
use App\Models\Revenue;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentCustomerRepository implements CustomerRepositoryInterface
{
    public function list(?string $search = null): Collection
    {
        $search = $search === null ? '' : trim($search);

        return Customer::query()
            ->withSum(['revenues as receivable' => fn ($query) => $query->whereNull('cancelled_at')], 'amount')
            ->withSum(['revenues as received' => fn ($query) => $query->whereNull('cancelled_at')], 'paid_amount')
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('name', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('phone', 'like', '%'.addcslashes($search, '%_\\').'%')))
            ->orderBy('name')
            ->get()
            ->each(function (Customer $customer): void {
                // Créance = Σ dû − Σ encaissé des recettes non annulées.
                $customer->setAttribute('receivable', max(0, (int) $customer->getAttribute('receivable') - (int) $customer->getAttribute('received')));
            });
    }

    public function findOrFail(int $id): Customer
    {
        return Customer::query()->findOrFail($id);
    }

    public function create(array $attributes): Customer
    {
        return Customer::query()->create($attributes);
    }

    public function update(Customer $customer, array $attributes): Customer
    {
        $customer->update($attributes);

        return $customer;
    }

    public function delete(Customer $customer): void
    {
        $customer->delete();
    }

    public function isInUse(Customer $customer): bool
    {
        return Revenue::query()->where('customer_id', $customer->id)->exists();
    }
}
