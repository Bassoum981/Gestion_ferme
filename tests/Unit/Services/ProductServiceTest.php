<?php

use App\Enums\ProductType;
use App\Exceptions\Domain\EntityInUseException;
use App\Exceptions\Domain\InvalidProductException;
use App\Exceptions\Domain\LockedAttributeException;
use App\Models\Packaging;
use App\Models\Product;
use App\Models\Species;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Eloquent\EloquentProductRepository;
use App\Services\PackagingService;
use App\Services\ProductService;
use App\Services\SpeciesService;

/**
 * @return array{species_id: int, type: ProductType, packaging_id: int, default_price: int, is_active: bool}
 */
function productData(Species $species, Packaging $packaging, array $overrides = []): array
{
    return array_merge([
        'species_id' => $species->id,
        'type' => ProductType::Eggs,
        'packaging_id' => $packaging->id,
        'default_price' => 1500,
        'is_active' => true,
    ], $overrides);
}

test('crée un produit et calcule son libellé', function () {
    $quail = Species::factory()->create(['name' => 'Caille']);
    $tray = Packaging::factory()->create(['name' => 'Barquette de 30', 'unit_quantity' => 30]);

    $product = app(ProductService::class)->create(productData($quail, $tray));

    expect($product->label())->toBe('Œufs de caille · Barquette de 30')
        ->and($product->default_price)->toBe(1500);
});

test('refuse un produit pour un ruminant', function () {
    $cattle = Species::factory()->livestock()->create(['name' => 'Bovin']);

    expect(fn () => app(ProductService::class)->create(productData($cattle, Packaging::factory()->create())))
        ->toThrow(InvalidProductException::class, 'Bovin');
});

test('refuse un doublon espèce + type + conditionnement, même archivé', function () {
    $product = Product::factory()->create();
    $product->delete();

    expect(fn () => app(ProductService::class)->create(productData($product->species, $product->packaging)))
        ->toThrow(InvalidProductException::class, 'existe déjà');
});

test('le même couple espèce + conditionnement est autorisé pour un autre type', function () {
    $product = Product::factory()->create(['type' => ProductType::Eggs]);

    $meat = app(ProductService::class)->create(productData($product->species, $product->packaging, ['type' => ProductType::Meat]));

    expect($meat->type)->toBe(ProductType::Meat);
});

test('le prix reste modifiable, l\'identité est figée une fois le produit utilisé', function () {
    $product = Product::factory()->create(['default_price' => 1500]);
    $repository = Mockery::mock(EloquentProductRepository::class)->makePartial();
    $repository->shouldReceive('isInUse')->andReturnTrue();
    app()->instance(ProductRepositoryInterface::class, $repository);
    $service = app(ProductService::class);

    $service->update($product, productData($product->species, $product->packaging, ['default_price' => 1750]));
    expect($product->fresh()->default_price)->toBe(1750);

    expect(fn () => $service->update($product, productData($product->species, $product->packaging, ['type' => ProductType::Meat])))
        ->toThrow(InvalidProductException::class, 'ne peuvent plus changer');
});

test('refuse d\'archiver un produit utilisé', function () {
    $product = Product::factory()->create();
    $repository = Mockery::mock(EloquentProductRepository::class)->makePartial();
    $repository->shouldReceive('isInUse')->andReturnTrue();
    app()->instance(ProductRepositoryInterface::class, $repository);

    expect(fn () => app(ProductService::class)->archive($product))->toThrow(EntityInUseException::class);
});

test('une espèce liée à un produit (même archivé) ne peut plus être archivée', function () {
    $product = Product::factory()->create();
    $product->delete();

    expect(fn () => app(SpeciesService::class)->archive($product->species))->toThrow(EntityInUseException::class);
});

test('un conditionnement lié à un produit ne peut plus être archivé ni changer de nombre d\'unités', function () {
    $product = Product::factory()->create();
    $packaging = $product->packaging;
    $service = app(PackagingService::class);

    expect(fn () => $service->archive($packaging))->toThrow(EntityInUseException::class);
    expect(fn () => $service->update($packaging, ['name' => $packaging->name, 'unit_quantity' => $packaging->unit_quantity + 1]))
        ->toThrow(LockedAttributeException::class);
});
