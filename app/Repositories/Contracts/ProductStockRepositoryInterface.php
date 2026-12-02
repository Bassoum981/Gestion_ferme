<?php

namespace App\Repositories\Contracts;

use App\Models\Product;
use App\Models\ProductionRun;
use App\Models\ProductStockMovement;
use Illuminate\Database\Eloquent\Collection;

/**
 * Stock de produits finis (mouvements append-only) et opérations de production.
 */
interface ProductStockRepositoryInterface
{
    public function stock(int $productId): int;

    /**
     * @return array<int, int> Stock indexé par identifiant de produit
     */
    public function stockByProduct(): array;

    /**
     * Relit le produit en verrouillant sa ligne : sert de verrou au stock de ce produit.
     */
    public function lockProduct(int $productId): Product;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function record(array $attributes): ProductStockMovement;

    /**
     * @return Collection<int, ProductStockMovement>
     */
    public function recent(?int $productId = null, int $limit = 100): Collection;

    /**
     * @param  array<string, mixed>  $attributes  Champs fixés par le service
     */
    public function createRun(array $attributes): ProductionRun;

    public function findRunOrFail(int $id): ProductionRun;

    public function lockRun(int $id): ProductionRun;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function applyToRun(ProductionRun $run, array $attributes): void;

    /**
     * @return Collection<int, ProductionRun>
     */
    public function recentRuns(int $limit = 50): Collection;
}
