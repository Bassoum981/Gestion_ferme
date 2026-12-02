<?php

namespace App\Services;

use App\Enums\ProductType;
use App\Enums\SpeciesCategory;
use App\Exceptions\Domain\EntityInUseException;
use App\Exceptions\Domain\InvalidProductException;
use App\Models\Product;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Contracts\SpeciesRepositoryInterface;
use Illuminate\Support\Facades\DB;

/**
 * Règles métier des produits finis.
 */
class ProductService
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly SpeciesRepositoryInterface $species,
    ) {}

    /**
     * @param  array{species_id: int, type: ProductType, packaging_id: int, default_price: int, is_active: bool}  $data
     *
     * @throws InvalidProductException
     */
    public function create(array $data): Product
    {
        return DB::transaction(function () use ($data): Product {
            $this->assertValid($data);

            return $this->products->create($data);
        });
    }

    /**
     * Prix et statut toujours modifiables ; l'identité (espèce, type, conditionnement)
     * est figée dès que le produit a du stock ou des ventes.
     *
     * @param  array{species_id: int, type: ProductType, packaging_id: int, default_price: int, is_active: bool}  $data
     *
     * @throws InvalidProductException
     */
    public function update(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data): Product {
            $identityChanged = $data['species_id'] !== $product->species_id
                || $data['type'] !== $product->type
                || $data['packaging_id'] !== $product->packaging_id;

            if ($identityChanged && $this->products->isInUse($product)) {
                throw InvalidProductException::identityLocked($product->label());
            }

            $this->assertValid($data, $product->id);

            return $this->products->update($product, $data);
        });
    }

    /**
     * @throws EntityInUseException
     */
    public function archive(Product $product): void
    {
        DB::transaction(function () use ($product): void {
            if ($this->products->isInUse($product)) {
                throw EntityInUseException::for($product->label());
            }

            $this->products->delete($product);
        });
    }

    /**
     * @param  array{species_id: int, type: ProductType, packaging_id: int, default_price: int, is_active: bool}  $data
     *
     * @throws InvalidProductException
     */
    private function assertValid(array $data, ?int $ignoreId = null): void
    {
        $species = $this->species->findOrFail($data['species_id']);

        if ($species->category !== SpeciesCategory::Poultry) {
            throw InvalidProductException::speciesMustBePoultry($species->name);
        }

        if ($this->products->combinationExists($data['species_id'], $data['type'], $data['packaging_id'], $ignoreId)) {
            throw InvalidProductException::duplicate();
        }
    }
}
