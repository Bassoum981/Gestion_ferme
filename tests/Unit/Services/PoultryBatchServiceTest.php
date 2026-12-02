<?php

use App\Enums\BatchOutputType;
use App\Enums\BatchPurpose;
use App\Enums\BatchStatus;
use App\Exceptions\Domain\BatchRuleException;
use App\Exceptions\Domain\EntityInUseException;
use App\Models\BatchMortality;
use App\Models\Building;
use App\Models\PoultryBatch;
use App\Models\Species;
use App\Services\BuildingService;
use App\Services\PoultryBatchService;
use App\Services\SpeciesService;
use Carbon\CarbonImmutable;

function batchService(): PoultryBatchService
{
    return app(PoultryBatchService::class);
}

/**
 * @return array{species_id: int, building_id: int, purpose: BatchPurpose, start_date: CarbonImmutable, initial_count: int}
 */
function newBatchData(Species $species, array $overrides = []): array
{
    return array_merge([
        'species_id' => $species->id,
        'building_id' => Building::factory()->create()->id,
        'purpose' => BatchPurpose::Laying,
        'start_date' => CarbonImmutable::today()->subWeeks(3),
        'initial_count' => 100,
    ], $overrides);
}

function activeBatch(int $initial = 100): PoultryBatch
{
    return PoultryBatch::factory()->create([
        'initial_count' => $initial,
        'start_date' => CarbonImmutable::today()->subWeeks(5)->toDateString(),
    ]);
}

// --- Création et code ----------------------------------------------------------

test('génère un code séquentiel par abréviation et par année (règle 8)', function () {
    $quail = Species::factory()->create(['code' => 'CAI']);
    $guinea = Species::factory()->create(['code' => 'PIN']);
    $year = CarbonImmutable::today()->year;

    expect(batchService()->create(newBatchData($quail))->code)->toBe("CAI-{$year}-001")
        ->and(batchService()->create(newBatchData($quail))->code)->toBe("CAI-{$year}-002")
        ->and(batchService()->create(newBatchData($guinea))->code)->toBe("PIN-{$year}-001");
});

test('l\'année du code est celle de la date de début, la séquence repart à 1', function () {
    $quail = Species::factory()->create(['code' => 'CAI']);
    $lastYear = CarbonImmutable::today()->subYear()->startOfYear()->addDays(10);

    $batch = batchService()->create(newBatchData($quail, ['start_date' => $lastYear]));

    expect($batch->code)->toBe('CAI-'.$lastYear->year.'-001');
});

test('ne réutilise jamais le numéro d\'un lot archivé et trie numériquement au-delà de 999', function () {
    $quail = Species::factory()->create(['code' => 'CAI']);
    $year = CarbonImmutable::today()->year;
    PoultryBatch::factory()->for($quail)->create(['code' => "CAI-{$year}-999"]);
    PoultryBatch::factory()->for($quail)->create(['code' => "CAI-{$year}-1000"])->delete();

    expect(batchService()->create(newBatchData($quail))->code)->toBe("CAI-{$year}-1001");
});

test('un nouveau lot est actif, acheté, et l\'effectif courant vaut l\'effectif initial', function () {
    $batch = batchService()->create(newBatchData(Species::factory()->create(), ['initial_count' => 250]));

    expect($batch->status)->toBe(BatchStatus::Active)
        ->and(batchService()->currentCount($batch))->toBe(250);
});

test('refuse un ruminant, une volaille inactive ou sans abréviation', function (Closure $makeSpecies) {
    expect(fn () => batchService()->create(newBatchData($makeSpecies())))
        ->toThrow(BatchRuleException::class, 'ne peut pas recevoir de lot');
})->with([
    'ruminant' => fn () => Species::factory()->livestock()->create(),
    'inactive' => fn () => Species::factory()->inactive()->create(),
    'sans code' => fn () => Species::factory()->create(['code' => null]),
]);

test('refuse une date de début dans le futur', function () {
    expect(fn () => batchService()->create(newBatchData(Species::factory()->create(), ['start_date' => CarbonImmutable::tomorrow()])))
        ->toThrow(BatchRuleException::class, 'futur');
});

// --- Mortalités et sorties ---------------------------------------------------------

test('effectif courant = initial − mortalités − sorties', function () {
    $batch = activeBatch(100);

    batchService()->recordMortality($batch, ['date' => CarbonImmutable::today(), 'quantity' => 3, 'cause' => 'Chaleur', 'notes' => null]);
    batchService()->recordOutput($batch, ['date' => CarbonImmutable::today(), 'type' => BatchOutputType::LiveSale, 'quantity' => 20, 'notes' => null]);

    expect(batchService()->currentCount($batch))->toBe(77)
        ->and(batchService()->mortalityRate($batch))->toBe(3.0);
});

test('aucune saisie ne peut rendre l\'effectif négatif (règle 2)', function () {
    $batch = activeBatch(10);
    batchService()->recordMortality($batch, ['date' => CarbonImmutable::today(), 'quantity' => 8, 'cause' => null, 'notes' => null]);

    expect(fn () => batchService()->recordOutput($batch, ['date' => CarbonImmutable::today(), 'type' => BatchOutputType::LiveSale, 'quantity' => 3, 'notes' => null]))
        ->toThrow(BatchRuleException::class, '2 oiseau(x) disponible(s), 3 demandé(s)');

    expect(batchService()->currentCount($batch))->toBe(2);
});

test('une saisie est datée entre le début du lot et aujourd\'hui', function (Closure $date) {
    $batch = activeBatch();

    expect(fn () => batchService()->recordMortality($batch, ['date' => $date($batch), 'quantity' => 1, 'cause' => null, 'notes' => null]))
        ->toThrow(BatchRuleException::class, 'La date doit être comprise');
})->with([
    'avant le début' => fn (PoultryBatch $batch) => $batch->start_date->subDay(),
    'dans le futur' => fn () => CarbonImmutable::tomorrow(),
]);

test('un lot réformé ou clôturé ne reçoit plus de saisie', function (BatchStatus $status) {
    $batch = PoultryBatch::factory()->status($status)->create();

    expect(fn () => batchService()->recordMortality($batch, ['date' => CarbonImmutable::today(), 'quantity' => 1, 'cause' => null, 'notes' => null]))
        ->toThrow(BatchRuleException::class, 'n\'est plus actif');
})->with([BatchStatus::Culled, BatchStatus::Closed]);

test('corriger une saisie tient compte de l\'ancienne quantité', function () {
    $batch = activeBatch(10);
    $mortality = batchService()->recordMortality($batch, ['date' => CarbonImmutable::today(), 'quantity' => 4, 'cause' => null, 'notes' => null]);

    // Effectif courant 6 + ancienne quantité 4 = 10 au maximum.
    batchService()->updateEntry($mortality, ['date' => CarbonImmutable::today(), 'quantity' => 10, 'cause' => 'Maladie', 'notes' => null]);
    expect(batchService()->currentCount($batch))->toBe(0);

    expect(fn () => batchService()->updateEntry($mortality->fresh(), ['date' => CarbonImmutable::today(), 'quantity' => 11, 'cause' => null, 'notes' => null]))
        ->toThrow(BatchRuleException::class);
});

test('supprimer une saisie erronée rétablit l\'effectif (suppression douce)', function () {
    $batch = activeBatch(50);
    $mortality = batchService()->recordMortality($batch, ['date' => CarbonImmutable::today(), 'quantity' => 5, 'cause' => null, 'notes' => null]);

    batchService()->deleteEntry($mortality);

    expect(batchService()->currentCount($batch))->toBe(50)
        ->and(BatchMortality::withTrashed()->find($mortality->id)?->trashed())->toBeTrue();
});

// --- Modification, réforme, clôture -------------------------------------------------

test('l\'effectif initial ne peut pas descendre sous les oiseaux déjà retirés', function () {
    $batch = activeBatch(100);
    batchService()->recordMortality($batch, ['date' => CarbonImmutable::today(), 'quantity' => 30, 'cause' => null, 'notes' => null]);
    $data = ['building_id' => $batch->building_id, 'purpose' => BatchPurpose::Meat, 'start_date' => $batch->start_date];

    expect(fn () => batchService()->update($batch, $data + ['initial_count' => 29]))
        ->toThrow(BatchRuleException::class, '30 oiseau(x) déjà sorti(s)');

    batchService()->update($batch, $data + ['initial_count' => 30]);
    expect($batch->fresh()->purpose)->toBe(BatchPurpose::Meat)
        ->and(batchService()->currentCount($batch->fresh()))->toBe(0);
});

test('la date de début ne peut pas dépasser la première saisie', function () {
    $batch = activeBatch();
    batchService()->recordMortality($batch, ['date' => CarbonImmutable::today()->subDays(10), 'quantity' => 1, 'cause' => null, 'notes' => null]);

    expect(fn () => batchService()->update($batch, [
        'building_id' => $batch->building_id,
        'purpose' => $batch->purpose,
        'start_date' => CarbonImmutable::today()->subDays(5),
        'initial_count' => $batch->initial_count,
    ]))->toThrow(BatchRuleException::class, 'première saisie');
});

test('réformer sort tout l\'effectif restant et passe le lot en réformé', function () {
    $batch = activeBatch(100);
    batchService()->recordMortality($batch, ['date' => CarbonImmutable::today(), 'quantity' => 10, 'cause' => null, 'notes' => null]);

    batchService()->cull($batch, CarbonImmutable::today());

    $batch->refresh();
    expect($batch->status)->toBe(BatchStatus::Culled)
        ->and(batchService()->currentCount($batch))->toBe(0)
        ->and($batch->outputs()->sole()->only(['type', 'quantity']))->toBe(['type' => BatchOutputType::Cull, 'quantity' => 90]);
});

test('clôturer exige un effectif à 0', function () {
    $batch = activeBatch(5);

    expect(fn () => batchService()->close($batch))->toThrow(BatchRuleException::class, 'contient encore 5');

    batchService()->recordOutput($batch, ['date' => CarbonImmutable::today(), 'type' => BatchOutputType::Transfer, 'quantity' => 5, 'notes' => null]);
    batchService()->close($batch);

    expect($batch->fresh()->status)->toBe(BatchStatus::Closed);
});

test('une espèce ou un bâtiment portant un lot ne peut plus être archivé', function () {
    $batch = activeBatch();

    expect(fn () => app(SpeciesService::class)->archive($batch->species))->toThrow(EntityInUseException::class)
        ->and(fn () => app(BuildingService::class)->archive($batch->building))->toThrow(EntityInUseException::class);
});

test('l\'abattage ne se saisit pas comme une sortie manuelle, ni ne se corrige depuis le lot', function () {
    $batch = activeBatch(50);

    expect(fn () => batchService()->recordOutput($batch, ['date' => CarbonImmutable::today(), 'type' => BatchOutputType::Slaughter, 'quantity' => 5, 'notes' => null]))
        ->toThrow(BatchRuleException::class, 'mise en boîtes');

    $slaughter = batchService()->recordSlaughter($batch, CarbonImmutable::today(), 10, null);
    $sale = batchService()->recordOutput($batch, ['date' => CarbonImmutable::today(), 'type' => BatchOutputType::LiveSale, 'quantity' => 5, 'notes' => null]);

    expect(fn () => batchService()->deleteEntry($slaughter))->toThrow(BatchRuleException::class)
        ->and(fn () => batchService()->updateEntry($slaughter, ['date' => CarbonImmutable::today(), 'type' => BatchOutputType::Slaughter, 'quantity' => 9, 'notes' => null]))->toThrow(BatchRuleException::class)
        ->and(fn () => batchService()->updateEntry($sale, ['date' => CarbonImmutable::today(), 'type' => BatchOutputType::Slaughter, 'quantity' => 5, 'notes' => null]))->toThrow(BatchRuleException::class)
        ->and(batchService()->currentCount($batch))->toBe(35);
});
