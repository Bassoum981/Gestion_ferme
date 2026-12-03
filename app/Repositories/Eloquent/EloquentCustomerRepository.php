<?php

namespace App\Repositories\Eloquent;

use App\Enums\SaleStatus;
use App\Models\Customer;
use App\Models\Sale;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentCustomerRepository implements CustomerRepositoryInterface
{
    public function list(?string $search = null): Collection
    {
        $search = $search === null ? '' : trim($search);

        return Customer::query()
            ->withSum(['sales as receivable' => fn ($query) => $query->where('status', SaleStatus::Confirmed)], 'total_amount')
            ->withSum(['sales as received' => fn ($query) => $query->where('status', SaleStatus::Confirmed)], 'paid_amount')
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('name', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('phone', 'like', '%'.addcslashes($search, '%_\\').'%')))
            ->orderBy('name')
            ->get()
            ->each(function (Customer $customer): void {
                // Créance = Σ total − Σ payé des ventes confirmées.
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
        return Sale::withTrashed()->where('customer_id', $customer->id)->exists();
    }
}
