<?php

namespace App\Repositories\Contracts;

use App\Enums\ProductType;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;

/**
 * Accès aux produits. Toute requête métier sur `products` passe par ici.
 */
interface ProductRepositoryInterface
{
    /**
     * Produits non archivés avec espèce et conditionnement, triés par espèce, type puis taille.
     *
     * @return Collection<int, Product>
     */
    public function all(): Collection;

    /**
     * Produits actifs (et non archivés), éventuellement d'un type, avec espèce et conditionnement.
     *
     * @return Collection<int, Product>
     */
    public function active(?ProductType $type = null): Collection;

    public function findOrFail(int $id): Product;

    /**
     * La combinaison espèce + type + conditionnement existe-t-elle déjà (archivés compris) ?
     */
    public function combinationExists(int $speciesId, ProductType $type, int $packagingId, ?int $ignoreId = null): bool;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Product;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Product $product, array $attributes): Product;

    public function delete(Product $product): void;

    /**
     * Le produit a-t-il du stock ou des ventes ? Complété aux sprints 7 et 9.
     */
    public function isInUse(Product $product): bool;
}
