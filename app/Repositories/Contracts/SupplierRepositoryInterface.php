<?php

namespace App\Repositories\Contracts;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Collection;

/**
 * Accès aux fournisseurs. Toute requête métier sur `suppliers` passe par ici.
 */
interface SupplierRepositoryInterface
{
    /**
     * @return Collection<int, Supplier>
     */
    public function all(): Collection;

    public function findOrFail(int $id): Supplier;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Supplier;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Supplier $supplier, array $attributes): Supplier;

    public function delete(Supplier $supplier): void;

    /**
     * Le fournisseur a-t-il des dépenses (supprimées comprises) ?
     */
    public function isInUse(Supplier $supplier): bool;
}
