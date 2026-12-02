<?php

namespace App\Repositories\Contracts;

use App\Models\Packaging;
use Illuminate\Database\Eloquent\Collection;

/**
 * Accès aux conditionnements. Toute requête métier sur `packagings` passe par ici.
 */
interface PackagingRepositoryInterface
{
    /**
     * Conditionnements non archivés, par nombre d'unités puis par nom.
     *
     * @return Collection<int, Packaging>
     */
    public function all(): Collection;

    public function findOrFail(int $id): Packaging;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Packaging;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Packaging $packaging, array $attributes): Packaging;

    public function delete(Packaging $packaging): void;

    /**
     * Le conditionnement est-il utilisé par un produit (même archivé) ?
     */
    public function isInUse(Packaging $packaging): bool;
}
