<?php

namespace App\Repositories\Contracts;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Collection;

/**
 * Accès aux clients. Toute requête métier sur `customers` passe par ici.
 */
interface CustomerRepositoryInterface
{
    /**
     * Clients non archivés, avec leur créance (somme des restes à payer des ventes confirmées)
     * dans l'attribut `receivable`, éventuellement filtrés par nom ou téléphone.
     *
     * @return Collection<int, Customer>
     */
    public function list(?string $search = null): Collection;

    public function findOrFail(int $id): Customer;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Customer;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Customer $customer, array $attributes): Customer;

    public function delete(Customer $customer): void;

    /**
     * Le client a-t-il des ventes (brouillons supprimés compris) ?
     */
    public function isInUse(Customer $customer): bool;
}
