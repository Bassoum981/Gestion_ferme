<?php

use App\Enums\BatchOrigin;
use App\Enums\BatchPurpose;
use App\Enums\EggMovementType;
use App\Enums\IncubationStatus;
use App\Exceptions\Domain\BatchRuleException;
use App\Exceptions\Domain\EggRuleException;
use App\Exceptions\Domain\EntityInUseException;
use App\Exceptions\Domain\IncubationRuleException;
use App\Models\Building;
use App\Models\Incubation;
use App\Models\Incubator;
use App\Models\PoultryBatch;
use App\Models\Species;
use App\Models\User;
use App\Services\EggStockService;
use App\Services\IncubationService;
use App\Services\IncubatorService;
use App\Services\PoultryBatchService;
use App\Services\SpeciesService;
use Carbon\CarbonImmutable;

function incubations(): IncubationService
{
    return app(IncubationService::class);
}

/**
 * Espèce couvable (17 jours) avec $eggs œufs en stock vrac, issus d'une vraie collecte.
 */
function quailWithEggs(int $eggs = 300): Species
{
    $species = Species::factory()->create(['incubation_days' => 17]);
    $batch = PoultryBatch::factory()->for($species)->create(['start_date' => CarbonImmutable::today()->subWeeks(10)->toDateString()]);
    app(EggStockService::class)->recordCollection($batch, ['date' => CarbonImmutable::today()->subDays(30), 'collected' => $eggs, 'broken' => 0, 'notes' => null]);

    return $species;
}

/**
 * @param  array<string, mixed>  $overrides
 */
function setEggs(Species $species, int $eggs = 100, ?Incubator $incubator = null, array $overrides = []): Incubation
{
    return incubations()->setEggs($overrides + [
        'species_id' => $species->id,
        'incubator_id' => ($incubator ?? Incubator::factory()->create(['capacity_eggs' => 500]))->id,
        'set_date' => CarbonImmutable::today()->subDays(18),
        'eggs_set' => $eggs,
        'notes' => null,
    ]);
}

/**
 * @return array{hatch_date: CarbonImmutable, hatched_count: int, building_id: int, purpose: BatchPurpose}
 */
function hatchData(int $hatched, ?CarbonImmutable $date = null): array
{
    return [
        'hatch_date' => $date ?? CarbonImmutable::today(),
        'hatched_count' => $hatched,
        'building_id' => Building::factory()->create()->id,
        'purpose' => BatchPurpose::Laying,
    ];
}

beforeEach(function () {
    $this->actingAs(User::factory()->worker()->create());
});

test('la mise en couveuse retire les œufs du stock et fixe la date d\'éclosion prévue', function () {
    $species = quailWithEggs(300);

    $incubation = setEggs($species, 120);

    expect(app(EggStockService::class)->stock($species->id))->toBe(180)
        ->and($incubation->status)->toBe(IncubationStatus::Incubating)
        ->and($incubation->fresh()->expected_hatch_date->toDateString())->toBe(CarbonImmutable::today()->subDay()->toDateString());

    $movement = $species->eggStockMovements()->where('type', EggMovementType::Incubation)->sole();
    expect($movement->quantity)->toBe(-120)
        ->and($movement->source->is($incubation))->toBeTrue();
});

test('la mise en couveuse est refusée si le stock d\'œufs est insuffisant', function () {
    $species = quailWithEggs(50);

    expect(fn () => setEggs($species, 51))->toThrow(EggRuleException::class);
    expect(Incubation::count())->toBe(0)
        ->and(app(EggStockService::class)->stock($species->id))->toBe(50);
});

test('une espèce sans durée d\'incubation, inactive ou non volaille ne va pas en couveuse', function (Closure $make) {
    $species = $make();

    expect(fn () => setEggs($species, 10))->toThrow(IncubationRuleException::class);
})->with([
    'sans durée' => fn () => Species::factory()->create(['incubation_days' => null]),
    'inactive' => fn () => Species::factory()->inactive()->create(),
    'ruminant' => fn () => Species::factory()->livestock()->create(),
]);

test('la capacité de la couveuse est contrôlée, places libérées par le mirage et la fin d\'incubation', function () {
    $species = quailWithEggs(1000);
    $incubator = Incubator::factory()->create(['capacity_eggs' => 200]);

    $first = setEggs($species, 150, $incubator);
    expect(fn () => setEggs($species, 51, $incubator))->toThrow(IncubationRuleException::class, '50 place(s) libre(s)');

    // Mirage : 100 fertiles → 100 places occupées, 100 libres.
    incubations()->recordCandling($first, CarbonImmutable::today()->subDays(10), 100);
    $second = setEggs($species, 100, $incubator);
    expect(fn () => setEggs($species, 1, $incubator))->toThrow(IncubationRuleException::class);

    // Échec : les places sont libérées.
    incubations()->fail($second, 'Coupure de courant');
    setEggs($species, 100, $incubator);

    expect(incubations()->occupiedSlotsByIncubator())->toBe([$incubator->id => 200]);
});

test('un nombre d\'œufs nul ou une date future est refusé', function () {
    $species = quailWithEggs();

    expect(fn () => setEggs($species, 0))->toThrow(IncubationRuleException::class)
        ->and(fn () => setEggs($species, 10, null, ['set_date' => CarbonImmutable::tomorrow()]))->toThrow(IncubationRuleException::class);
});

test('mirage : fertiles ≤ mis, date entre la mise en couveuse et aujourd\'hui, une seule fois puis correction', function () {
    $incubation = setEggs(quailWithEggs(), 100);
    $date = CarbonImmutable::today()->subDays(10);

    expect(fn () => incubations()->recordCandling($incubation, $date, 101))->toThrow(IncubationRuleException::class)
        ->and(fn () => incubations()->recordCandling($incubation, CarbonImmutable::today()->subDays(19), 90))->toThrow(IncubationRuleException::class)
        ->and(fn () => incubations()->updateCandling($incubation, $date, 90))->toThrow(IncubationRuleException::class);

    incubations()->recordCandling($incubation, $date, 90);
    $incubation->refresh();
    expect($incubation->status)->toBe(IncubationStatus::Candled)
        ->and($incubation->fertilityRate())->toBe(90.0)
        ->and($incubation->candled_by)->toBe(auth()->id());

    expect(fn () => incubations()->recordCandling($incubation, $date, 80))->toThrow(IncubationRuleException::class);

    incubations()->updateCandling($incubation, $date, 85);
    expect($incubation->fresh()->fertile_count)->toBe(85);
});

test('l\'éclosion crée un lot issu de l\'incubation', function () {
    $incubation = setEggs(quailWithEggs(), 100);
    incubations()->recordCandling($incubation, CarbonImmutable::today()->subDays(10), 90);

    $batch = incubations()->recordHatch($incubation, hatchData(72));

    $incubation->refresh();
    expect($incubation->status)->toBe(IncubationStatus::Hatched)
        ->and($incubation->hatchRate())->toBe(80.0)
        ->and($batch)->not->toBeNull()
        ->and($batch->origin)->toBe(BatchOrigin::Hatch)
        ->and($batch->incubation_id)->toBe($incubation->id)
        ->and($batch->initial_count)->toBe(72)
        ->and($batch->start_date->isToday())->toBeTrue()
        ->and($batch->species_id)->toBe($incubation->species_id)
        ->and($batch->code)->toStartWith($incubation->species->code.'-');
});

test('sans mirage, les éclos sont plafonnés aux œufs mis ; avec mirage, aux fertiles', function () {
    $species = quailWithEggs(500);
    $withoutCandling = setEggs($species, 100);
    $withCandling = setEggs($species, 100);
    incubations()->recordCandling($withCandling, CarbonImmutable::today()->subDays(10), 60);

    expect(fn () => incubations()->recordHatch($withCandling, hatchData(61)))->toThrow(IncubationRuleException::class);

    incubations()->recordHatch($withoutCandling, hatchData(100));
    expect($withoutCandling->fresh()->hatchRate())->toBe(100.0)
        ->and($withoutCandling->fresh()->fertilityRate())->toBeNull();
});

test('zéro éclos : échec, aucun lot', function () {
    $incubation = setEggs(quailWithEggs(), 100);

    expect(incubations()->recordHatch($incubation, hatchData(0)))->toBeNull();
    expect($incubation->fresh()->status)->toBe(IncubationStatus::Failed)
        ->and(PoultryBatch::where('incubation_id', $incubation->id)->exists())->toBeFalse();
});

test('la date d\'éclosion ne précède ni la mise en couveuse ni le mirage', function () {
    $incubation = setEggs(quailWithEggs(), 100);
    incubations()->recordCandling($incubation, CarbonImmutable::today()->subDays(5), 90);

    expect(fn () => incubations()->recordHatch($incubation, hatchData(50, CarbonImmutable::today()->subDays(6))))
        ->toThrow(IncubationRuleException::class);
});

test('une incubation terminée ne reçoit plus de saisie', function () {
    $incubation = setEggs(quailWithEggs(), 100);
    incubations()->fail($incubation, 'Coupure de courant');

    expect(fn () => incubations()->recordCandling($incubation, CarbonImmutable::today(), 50))->toThrow(IncubationRuleException::class)
        ->and(fn () => incubations()->recordHatch($incubation, hatchData(10)))->toThrow(IncubationRuleException::class)
        ->and(fn () => incubations()->fail($incubation, 'Encore'))->toThrow(IncubationRuleException::class)
        ->and($incubation->fresh()->failure_reason)->toBe('Coupure de courant');
});

test('l\'échec exige un motif', function () {
    $incubation = setEggs(quailWithEggs(), 100);

    expect(fn () => incubations()->fail($incubation, '   '))->toThrow(IncubationRuleException::class);
});

test('corriger les éclos aligne l\'effectif initial du lot, sans passer sous les oiseaux sortis', function () {
    $incubation = setEggs(quailWithEggs(), 100);
    $batch = incubations()->recordHatch($incubation, hatchData(70));
    app(PoultryBatchService::class)->recordMortality($batch, ['date' => CarbonImmutable::today(), 'quantity' => 10, 'cause' => null, 'notes' => null]);

    incubations()->updateHatch($incubation, 75);
    expect($batch->fresh()->initial_count)->toBe(75)
        ->and($incubation->fresh()->hatched_count)->toBe(75);

    expect(fn () => incubations()->updateHatch($incubation, 9))->toThrow(BatchRuleException::class)
        ->and(fn () => incubations()->updateHatch($incubation, 0))->toThrow(IncubationRuleException::class)
        ->and(fn () => incubations()->updateHatch($incubation, 101))->toThrow(IncubationRuleException::class)
        ->and($batch->fresh()->initial_count)->toBe(75);
});

test('l\'effectif initial d\'un lot éclos ne se modifie pas depuis le lot', function () {
    $incubation = setEggs(quailWithEggs(), 100);
    $batch = incubations()->recordHatch($incubation, hatchData(70));

    expect(fn () => app(PoultryBatchService::class)->update($batch, [
        'building_id' => $batch->building_id,
        'purpose' => BatchPurpose::Meat,
        'start_date' => $batch->start_date,
        'initial_count' => 80,
    ]))->toThrow(BatchRuleException::class);

    app(PoultryBatchService::class)->update($batch, [
        'building_id' => $batch->building_id,
        'purpose' => BatchPurpose::Meat,
        'start_date' => $batch->start_date,
        'initial_count' => 70,
    ]);
    expect($batch->fresh()->purpose)->toBe(BatchPurpose::Meat);
});

test('une couveuse ou une espèce utilisée par une incubation ne s\'archive pas', function () {
    $species = quailWithEggs();
    $incubator = Incubator::factory()->create();
    setEggs($species, 10, $incubator);

    expect(fn () => app(IncubatorService::class)->archive($incubator))->toThrow(EntityInUseException::class)
        ->and(fn () => app(SpeciesService::class)->archive($species))->toThrow(EntityInUseException::class);
});
