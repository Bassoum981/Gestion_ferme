<?php

use App\Enums\BatchPurpose;
use App\Enums\BatchStatus;
use App\Enums\EggMovementType;
use App\Exceptions\Domain\BatchRuleException;
use App\Exceptions\Domain\EggRuleException;
use App\Exceptions\Domain\EntityInUseException;
use App\Models\EggStockMovement;
use App\Models\PoultryBatch;
use App\Models\Species;
use App\Services\EggStockService;
use App\Services\SpeciesService;
use Carbon\CarbonImmutable;

function eggs(): EggStockService
{
    return app(EggStockService::class);
}

function layingBatch(BatchPurpose $purpose = BatchPurpose::Laying): PoultryBatch
{
    return PoultryBatch::factory()->create([
        'purpose' => $purpose,
        'start_date' => CarbonImmutable::today()->subWeeks(10)->toDateString(),
    ]);
}

/**
 * @return array{date: CarbonImmutable, collected: int, broken: int, notes: ?string}
 */
function collectionData(int $collected, int $broken = 0, ?CarbonImmutable $date = null): array
{
    return ['date' => $date ?? CarbonImmutable::today(), 'collected' => $collected, 'broken' => $broken, 'notes' => null];
}

test('une collecte ajoute les collectés puis retire les cassés du stock de l\'espèce', function () {
    $batch = layingBatch();

    $collection = eggs()->recordCollection($batch, collectionData(120, 5));

    expect(eggs()->stock($batch->species_id))->toBe(115)
        ->and($collection->stockMovements()->orderBy('id')->get()->map->only(['type', 'quantity'])->all())->toBe([
            ['type' => EggMovementType::Collection, 'quantity' => 120],
            ['type' => EggMovementType::Breakage, 'quantity' => -5],
        ]);
});

test('le stock est tenu par espèce, tous lots confondus', function () {
    $quail = Species::factory()->create();
    $a = PoultryBatch::factory()->for($quail)->create(['start_date' => CarbonImmutable::today()->subWeek()->toDateString()]);
    $b = PoultryBatch::factory()->for($quail)->create(['start_date' => CarbonImmutable::today()->subWeek()->toDateString()]);
    $other = layingBatch();

    eggs()->recordCollection($a, collectionData(100));
    eggs()->recordCollection($b, collectionData(50, 10));
    eggs()->recordCollection($other, collectionData(30));

    expect(eggs()->stockBySpecies())->toEqual([$quail->id => 140, $other->species_id => 30]);
});

test('une collecte à zéro est acceptée (journée sans ponte)', function () {
    $batch = layingBatch();

    eggs()->recordCollection($batch, collectionData(0));

    expect($batch->eggCollections()->count())->toBe(1)
        ->and(EggStockMovement::count())->toBe(0);
});

test('lots de reproduction acceptés, lots de chair refusés', function () {
    eggs()->recordCollection(layingBatch(BatchPurpose::Breeding), collectionData(10));

    expect(fn () => eggs()->recordCollection(layingBatch(BatchPurpose::Meat), collectionData(10)))
        ->toThrow(EggRuleException::class, 'pas de collecte');
});

test('une seule collecte par lot et par jour (règle 3)', function () {
    $batch = layingBatch();
    eggs()->recordCollection($batch, collectionData(10));

    expect(fn () => eggs()->recordCollection($batch, collectionData(12)))
        ->toThrow(EggRuleException::class, 'déjà saisie');

    eggs()->recordCollection($batch, collectionData(12, 0, CarbonImmutable::yesterday()));
    expect($batch->eggCollections()->count())->toBe(2);
});

test('cassés ≤ collectés, lot actif, date dans la vie du lot', function () {
    $batch = layingBatch();

    expect(fn () => eggs()->recordCollection($batch, collectionData(5, 6)))->toThrow(EggRuleException::class, 'cassés')
        ->and(fn () => eggs()->recordCollection($batch, collectionData(5, 0, CarbonImmutable::tomorrow())))->toThrow(BatchRuleException::class)
        ->and(fn () => eggs()->recordCollection($batch, collectionData(5, 0, $batch->start_date->subDay())))->toThrow(BatchRuleException::class)
        ->and(fn () => eggs()->recordCollection(PoultryBatch::factory()->status(BatchStatus::Closed)->create(), collectionData(5)))
        ->toThrow(BatchRuleException::class, 'plus actif');
});

test('corriger une collecte ajoute des mouvements de différence, sans réécrire l\'historique', function () {
    $batch = layingBatch();
    $collection = eggs()->recordCollection($batch, collectionData(100, 4));

    eggs()->updateCollection($collection, ['collected' => 103, 'broken' => 2, 'notes' => 'Recompté']);

    expect(eggs()->stock($batch->species_id))->toBe(101)
        ->and($collection->fresh()->only(['collected', 'broken', 'notes']))->toBe(['collected' => 103, 'broken' => 2, 'notes' => 'Recompté'])
        ->and($collection->stockMovements()->orderBy('id')->get()->map->only(['type', 'quantity'])->all())->toBe([
            ['type' => EggMovementType::Collection, 'quantity' => 100],
            ['type' => EggMovementType::Breakage, 'quantity' => -4],
            ['type' => EggMovementType::Collection, 'quantity' => 3],
            ['type' => EggMovementType::Breakage, 'quantity' => 2],
        ]);
});

test('une correction à la baisse ne peut pas rendre le stock négatif', function () {
    $batch = layingBatch();
    $collection = eggs()->recordCollection($batch, collectionData(100));
    eggs()->recordLoss($batch->species_id, EggMovementType::SelfConsumption, CarbonImmutable::today(), 90, null);

    expect(fn () => eggs()->updateCollection($collection, ['collected' => 50, 'broken' => 0, 'notes' => null]))
        ->toThrow(EggRuleException::class, '10 disponible(s), 50 demandé(s)');

    expect(eggs()->stock($batch->species_id))->toBe(10);
});

test('casse et autoconsommation sortent du stock, jamais au-delà (règle 1)', function () {
    $batch = layingBatch();
    eggs()->recordCollection($batch, collectionData(30));

    eggs()->recordLoss($batch->species_id, EggMovementType::Breakage, CarbonImmutable::today(), 4, 'Plateau tombé');
    eggs()->recordLoss($batch->species_id, EggMovementType::SelfConsumption, CarbonImmutable::today(), 6, null);

    expect(eggs()->stock($batch->species_id))->toBe(20)
        ->and(fn () => eggs()->recordLoss($batch->species_id, EggMovementType::Breakage, CarbonImmutable::today(), 21, null))
        ->toThrow(EggRuleException::class, 'insuffisant');
});

test('une sortie ne peut être que casse ou autoconsommation', function () {
    expect(fn () => eggs()->recordLoss(Species::factory()->create()->id, EggMovementType::Adjustment, CarbonImmutable::today(), 1, null))
        ->toThrow(InvalidArgumentException::class);
});

test('ajustement : motif obligatoire, quantité non nulle, jamais sous zéro', function () {
    $species = Species::factory()->create();

    expect(fn () => eggs()->adjust($species->id, CarbonImmutable::today(), 10, '  '))->toThrow(EggRuleException::class, 'motif')
        ->and(fn () => eggs()->adjust($species->id, CarbonImmutable::today(), 0, 'Inventaire'))->toThrow(EggRuleException::class)
        ->and(fn () => eggs()->adjust($species->id, CarbonImmutable::today(), -1, 'Inventaire'))->toThrow(EggRuleException::class, 'insuffisant');

    eggs()->adjust($species->id, CarbonImmutable::today(), 50, 'Inventaire initial');
    eggs()->adjust($species->id, CarbonImmutable::today(), -8, 'Écart d\'inventaire');

    expect(eggs()->stock($species->id))->toBe(42);
});

test('pas de stock d\'œufs pour un ruminant ni de mouvement daté dans le futur', function () {
    expect(fn () => eggs()->adjust(Species::factory()->livestock()->create()->id, CarbonImmutable::today(), 5, 'Test'))
        ->toThrow(EggRuleException::class, 'pas une volaille')
        ->and(fn () => eggs()->adjust(Species::factory()->create()->id, CarbonImmutable::tomorrow(), 5, 'Test'))
        ->toThrow(EggRuleException::class, 'futur');
});

test('les mouvements sont append-only (règle 4)', function () {
    $movement = EggStockMovement::factory()->create();

    expect(fn () => $movement->update(['quantity' => 1]))->toThrow(EggRuleException::class)
        ->and(fn () => $movement->delete())->toThrow(EggRuleException::class)
        ->and(EggStockMovement::find($movement->id)?->quantity)->toBe(100);
});

test('une espèce avec des mouvements d\'œufs ne peut plus être archivée', function () {
    $movement = EggStockMovement::factory()->create();

    expect(fn () => app(SpeciesService::class)->archive($movement->species))->toThrow(EntityInUseException::class);
});
