<?php

use App\Enums\BatchOutputType;
use App\Enums\EggMovementType;
use App\Enums\ProductionRunType;
use App\Enums\ProductMovementType;
use App\Enums\ProductType;
use App\Exceptions\Domain\BatchRuleException;
use App\Exceptions\Domain\EggRuleException;
use App\Exceptions\Domain\EntityInUseException;
use App\Exceptions\Domain\ProductStockException;
use App\Models\BatchOutput;
use App\Models\Packaging;
use App\Models\PoultryBatch;
use App\Models\Product;
use App\Models\ProductStockMovement;
use App\Models\Species;
use App\Models\User;
use App\Services\EggStockService;
use App\Services\PoultryBatchService;
use App\Services\ProductService;
use App\Services\ProductStockService;
use Carbon\CarbonImmutable;

function products(): ProductStockService
{
    return app(ProductStockService::class);
}

/**
 * Produit œufs « barquette de 30 » d'une espèce disposant de $eggs œufs en vrac.
 */
function eggProduct(int $eggs = 300, int $unit = 30): Product
{
    $species = Species::factory()->create();
    $batch = PoultryBatch::factory()->for($species)->create(['start_date' => CarbonImmutable::today()->subWeeks(10)->toDateString()]);
    app(EggStockService::class)->recordCollection($batch, ['date' => CarbonImmutable::today(), 'collected' => $eggs, 'broken' => 0, 'notes' => null]);

    return Product::factory()->for($species)->create([
        'type' => ProductType::Eggs,
        'packaging_id' => Packaging::factory()->create(['unit_quantity' => $unit])->id,
    ]);
}

/**
 * Produit viande « boîte de 5 » et lot de chair de la même espèce.
 *
 * @return array{0: Product, 1: PoultryBatch}
 */
function meatSetup(int $birds = 100): array
{
    $species = Species::factory()->create();
    $batch = PoultryBatch::factory()->for($species)->create([
        'purpose' => 'meat',
        'initial_count' => $birds,
        'start_date' => CarbonImmutable::today()->subWeeks(6)->toDateString(),
    ]);
    $product = Product::factory()->for($species)->create([
        'type' => ProductType::Meat,
        'packaging_id' => Packaging::factory()->create(['unit_quantity' => 5])->id,
    ]);

    return [$product, $batch];
}

beforeEach(function () {
    $this->actingAs(User::factory()->worker()->create());
});

test('conditionner N barquettes retire N × contenance œufs du vrac et ajoute N unités', function () {
    $product = eggProduct(300, 30);

    $run = products()->packageEggs($product->id, CarbonImmutable::today(), 4);

    expect(app(EggStockService::class)->stock($product->species_id))->toBe(180)
        ->and(products()->stock($product->id))->toBe(4)
        ->and($run->type)->toBe(ProductionRunType::EggPackaging)
        ->and($run->rawQuantity())->toBe(120);

    $eggMovement = $product->species->eggStockMovements()->where('type', EggMovementType::Packaging)->sole();
    expect($eggMovement->quantity)->toBe(-120)
        ->and($eggMovement->source->is($run))->toBeTrue();
});

test('pas assez d\'œufs en vrac : rien n\'est conditionné', function () {
    $product = eggProduct(100, 30);

    expect(fn () => products()->packageEggs($product->id, CarbonImmutable::today(), 4))->toThrow(EggRuleException::class);
    expect(products()->stock($product->id))->toBe(0)
        ->and(app(EggStockService::class)->stock($product->species_id))->toBe(100);
});

test('seul un produit œufs actif se conditionne ; quantité et date contrôlées', function () {
    $product = eggProduct();
    [$meat] = meatSetup();
    $inactive = eggProduct();
    $inactive->update(['is_active' => false]);

    expect(fn () => products()->packageEggs($meat->id, CarbonImmutable::today(), 1))->toThrow(ProductStockException::class)
        ->and(fn () => products()->packageEggs($inactive->id, CarbonImmutable::today(), 1))->toThrow(ProductStockException::class)
        ->and(fn () => products()->packageEggs($product->id, CarbonImmutable::today(), 0))->toThrow(ProductStockException::class)
        ->and(fn () => products()->packageEggs($product->id, CarbonImmutable::tomorrow(), 1))->toThrow(ProductStockException::class);
});

test('mise en boîtes : boîtes × contenance oiseaux sortent du lot en abattage, les boîtes entrent en stock', function () {
    [$product, $batch] = meatSetup(100);

    $run = products()->boxMeat($batch, $product->id, CarbonImmutable::today(), 4);

    $output = BatchOutput::findOrFail($run->batch_output_id);
    expect($output->type)->toBe(BatchOutputType::Slaughter)
        ->and($output->quantity)->toBe(20)
        ->and(app(PoultryBatchService::class)->currentCount($batch))->toBe(80)
        ->and(products()->stock($product->id))->toBe(4);
});

test('mise en boîtes : effectif insuffisant, autre espèce ou lot inactif refusés', function () {
    [$product, $batch] = meatSetup(12);
    [$otherProduct] = meatSetup();

    expect(fn () => products()->boxMeat($batch, $product->id, CarbonImmutable::today(), 3))->toThrow(BatchRuleException::class)
        ->and(fn () => products()->boxMeat($batch, $otherProduct->id, CarbonImmutable::today(), 1))->toThrow(ProductStockException::class);

    app(PoultryBatchService::class)->cull($batch, CarbonImmutable::today());
    expect(fn () => products()->boxMeat($batch, $product->id, CarbonImmutable::today(), 1))->toThrow(BatchRuleException::class)
        ->and(products()->stock($product->id))->toBe(0);
});

test('perte : stock jamais négatif', function () {
    $product = eggProduct();
    products()->packageEggs($product->id, CarbonImmutable::today(), 3);

    expect(fn () => products()->recordLoss($product->id, CarbonImmutable::today(), 4, null))->toThrow(ProductStockException::class);

    products()->recordLoss($product->id, CarbonImmutable::today(), 1, 'Barquette tombée');
    expect(products()->stock($product->id))->toBe(2);
});

test('ajustement : motif obligatoire, pas de stock négatif', function () {
    $product = eggProduct();

    expect(fn () => products()->adjust($product->id, CarbonImmutable::today(), 5, ' '))->toThrow(ProductStockException::class)
        ->and(fn () => products()->adjust($product->id, CarbonImmutable::today(), -1, 'Inventaire'))->toThrow(ProductStockException::class);

    products()->adjust($product->id, CarbonImmutable::today(), 5, 'Stock initial');
    products()->adjust($product->id, CarbonImmutable::today(), -2, 'Inventaire');
    expect(products()->stock($product->id))->toBe(3);
});

test('annuler un conditionnement rend les œufs au vrac et retire les barquettes', function () {
    $product = eggProduct(300, 30);
    $run = products()->packageEggs($product->id, CarbonImmutable::today(), 4);

    products()->cancelRun($run, 'Mauvaise barquette');

    expect(app(EggStockService::class)->stock($product->species_id))->toBe(300)
        ->and(products()->stock($product->id))->toBe(0)
        ->and($run->fresh()->isCancelled())->toBeTrue()
        ->and($run->fresh()->cancel_reason)->toBe('Mauvaise barquette')
        ->and(fn () => products()->cancelRun($run, 'Encore'))->toThrow(ProductStockException::class);
});

test('annuler une mise en boîtes rend les oiseaux au lot', function () {
    [$product, $batch] = meatSetup(100);
    $run = products()->boxMeat($batch, $product->id, CarbonImmutable::today(), 4);

    products()->cancelRun($run, 'Erreur de lot');

    expect(app(PoultryBatchService::class)->currentCount($batch))->toBe(100)
        ->and(products()->stock($product->id))->toBe(0)
        ->and(BatchOutput::find($run->batch_output_id))->toBeNull();
});

test('annulation refusée si les unités ont quitté le stock, ou sans motif', function () {
    $product = eggProduct();
    $run = products()->packageEggs($product->id, CarbonImmutable::today(), 3);
    products()->recordLoss($product->id, CarbonImmutable::today(), 1, null);

    expect(fn () => products()->cancelRun($run, ''))->toThrow(ProductStockException::class)
        ->and(fn () => products()->cancelRun($run, 'Erreur'))->toThrow(ProductStockException::class, 'il ne reste que 2')
        ->and($run->fresh()->isCancelled())->toBeFalse();
});

test('les mouvements de produits sont append-only', function () {
    $product = eggProduct();
    products()->adjust($product->id, CarbonImmutable::today(), 5, 'Stock initial');
    $movement = ProductStockMovement::sole();

    expect(fn () => $movement->update(['quantity' => 50]))->toThrow(ProductStockException::class)
        ->and(fn () => $movement->delete())->toThrow(ProductStockException::class)
        ->and($movement->fresh()->type)->toBe(ProductMovementType::Adjustment);
});

test('un produit avec du stock ne s\'archive pas', function () {
    $product = eggProduct();
    products()->packageEggs($product->id, CarbonImmutable::today(), 1);

    expect(fn () => app(ProductService::class)->archive($product))->toThrow(EntityInUseException::class);
});
