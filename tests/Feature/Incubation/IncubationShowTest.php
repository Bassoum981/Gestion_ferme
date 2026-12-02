<?php

use App\Enums\BatchOrigin;
use App\Enums\BatchPurpose;
use App\Enums\IncubationStatus;
use App\Livewire\Incubation\IncubationShow;
use App\Livewire\Poultry\BatchShow;
use App\Models\Building;
use App\Models\Incubation;
use App\Models\Incubator;
use App\Models\PoultryBatch;
use App\Models\Species;
use App\Models\User;
use App\Services\EggStockService;
use App\Services\IncubationService;
use Carbon\CarbonImmutable;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

/**
 * Incubation réelle (via le service) de $eggs œufs, mise en couveuse il y a 18 jours.
 */
function runningIncubation(int $eggs = 100): Incubation
{
    $species = Species::factory()->create(['incubation_days' => 17]);
    $batch = PoultryBatch::factory()->for($species)->create(['start_date' => CarbonImmutable::today()->subWeeks(10)->toDateString()]);
    app(EggStockService::class)->recordCollection($batch, ['date' => CarbonImmutable::today()->subDays(20), 'collected' => $eggs, 'broken' => 0, 'notes' => null]);

    return app(IncubationService::class)->setEggs([
        'species_id' => $species->id,
        'incubator_id' => Incubator::factory()->create(['capacity_eggs' => 1000])->id,
        'set_date' => CarbonImmutable::today()->subDays(18),
        'eggs_set' => $eggs,
        'notes' => null,
    ]);
}

test('la fiche est visible de l\'admin et de l\'ouvrier, interdite au vendeur, 404 si inexistante', function () {
    $incubation = Incubation::factory()->create();

    $this->actingAs(User::factory()->worker()->create());
    $this->get(route('incubation.show', $incubation))->assertOk()->assertSee($incubation->incubator->name);
    $this->get(route('incubation.show', ['incubation' => 999999]))->assertNotFound();

    $this->actingAs(User::factory()->seller()->create());
    $this->get(route('incubation.show', $incubation))->assertForbidden();
});

test('l\'ouvrier saisit le mirage puis l\'éclosion : un lot est créé', function () {
    $incubation = runningIncubation(100);
    $building = Building::factory()->create();
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(IncubationShow::class, ['incubation' => $incubation->id])
        ->call('open', 'candling')
        ->set('step.date', CarbonImmutable::today()->subDays(10)->toDateString())
        ->set('step.count', '90')
        ->call('save')
        ->assertHasNoErrors()
        ->call('open', 'hatch')
        ->assertSet('step.count', 90)
        ->set('step.count', '81')
        ->set('step.building_id', $building->id)
        ->set('step.purpose', 'meat')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('showForm', false);

    $incubation->refresh();
    $batch = $incubation->batch;
    expect($incubation->status)->toBe(IncubationStatus::Hatched)
        ->and($incubation->fertile_count)->toBe(90)
        ->and($batch->initial_count)->toBe(81)
        ->and($batch->origin)->toBe(BatchOrigin::Hatch)
        ->and($batch->building_id)->toBe($building->id);
});

test('l\'éclosion valide bâtiment, destination et plafond d\'éclos', function () {
    $incubation = runningIncubation(100);
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(IncubationShow::class, ['incubation' => $incubation->id])
        ->call('open', 'hatch')
        ->set('step.building_id', 999999)
        ->set('step.purpose', 'autre')
        ->call('save')
        ->assertHasErrors(['step.building_id', 'step.purpose'])
        ->set('step.building_id', Building::factory()->create()->id)
        ->set('step.purpose', 'laying')
        ->set('step.count', '101')
        ->call('save')
        ->assertHasErrors(['step.count']);

    expect($incubation->fresh()->isRunning())->toBeTrue();
});

test('déclarer un échec exige un motif et clôt l\'incubation', function () {
    $incubation = runningIncubation();
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(IncubationShow::class, ['incubation' => $incubation->id])
        ->call('open', 'fail')
        ->call('save')
        ->assertHasErrors(['step.reason' => 'required'])
        ->set('step.reason', 'Coupure de courant')
        ->call('save')
        ->assertHasNoErrors();

    expect($incubation->fresh()->status)->toBe(IncubationStatus::Failed);
});

test('correction : l\'ouvrier sur son mirage du jour, pas sur celui d\'un autre ; l\'admin toujours', function () {
    $incubation = runningIncubation(100);
    $author = User::factory()->worker()->create();
    $this->actingAs($author);
    app(IncubationService::class)->recordCandling($incubation, CarbonImmutable::today(), 90);

    Livewire::test(IncubationShow::class, ['incubation' => $incubation->id])
        ->call('open', 'candling', true)
        ->assertSet('step.count', 90)
        ->set('step.count', '88')
        ->call('save')
        ->assertHasNoErrors();

    $this->actingAs(User::factory()->worker()->create());
    Livewire::test(IncubationShow::class, ['incubation' => $incubation->id])->call('open', 'candling', true)->assertForbidden();

    $this->actingAs(User::factory()->admin()->create());
    Livewire::test(IncubationShow::class, ['incubation' => $incubation->id])
        ->call('open', 'candling', true)
        ->set('step.count', '86')
        ->call('save')
        ->assertHasNoErrors();

    expect($incubation->fresh()->fertile_count)->toBe(86);
});

test('l\'ouvrier ne corrige pas une éclosion saisie un autre jour ; l\'admin corrige et le lot suit', function () {
    $incubation = runningIncubation(100);
    $worker = User::factory()->worker()->create();
    $this->actingAs($worker);

    $this->travelTo(CarbonImmutable::today()->subDay()->setTime(12, 0));
    $batch = app(IncubationService::class)->recordHatch($incubation, [
        'hatch_date' => CarbonImmutable::today(),
        'hatched_count' => 70,
        'building_id' => Building::factory()->create()->id,
        'purpose' => BatchPurpose::Laying,
    ]);
    $this->travelBack();

    Livewire::test(IncubationShow::class, ['incubation' => $incubation->id])->call('open', 'hatch_fix')->assertForbidden();

    $this->actingAs(User::factory()->admin()->create());
    Livewire::test(IncubationShow::class, ['incubation' => $incubation->id])
        ->call('open', 'hatch_fix')
        ->assertSet('step.count', 70)
        ->set('step.count', '72')
        ->call('save')
        ->assertHasNoErrors();

    expect($batch->fresh()->initial_count)->toBe(72);
});

test('une étape inconnue renvoie 404 ; l\'étape et l\'identifiant sont verrouillés', function () {
    $incubation = runningIncubation();
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(IncubationShow::class, ['incubation' => $incubation->id])->call('open', 'autre')->assertNotFound();

    expect(fn () => Livewire::test(IncubationShow::class, ['incubation' => $incubation->id])->set('stepKind', 'hatch_fix'))
        ->toThrow(CannotUpdateLockedPropertyException::class)
        ->and(fn () => Livewire::test(IncubationShow::class, ['incubation' => $incubation->id])->set('correcting', true))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});

test('une incubation terminée n\'affiche plus les boutons de saisie et refuse l\'éclosion', function () {
    $incubation = runningIncubation();
    $this->actingAs(User::factory()->worker()->create());
    app(IncubationService::class)->fail($incubation, 'Panne');

    Livewire::test(IncubationShow::class, ['incubation' => $incubation->id])
        ->assertDontSee('Déclarer un échec')
        ->call('open', 'hatch')
        ->set('step.building_id', Building::factory()->create()->id)
        ->call('save')
        ->assertHasErrors(['step.count']);
});

test('fiche d\'un lot éclos : lien vers l\'incubation, effectif initial non modifiable', function () {
    $incubation = runningIncubation();
    $this->actingAs(User::factory()->admin()->create());
    $batch = app(IncubationService::class)->recordHatch($incubation, [
        'hatch_date' => CarbonImmutable::today(),
        'hatched_count' => 50,
        'building_id' => Building::factory()->create()->id,
        'purpose' => BatchPurpose::Laying,
    ]);

    $this->get(route('poultry.batches.show', $batch))->assertOk()->assertSee(route('incubation.show', $incubation));

    Livewire::test(BatchShow::class, ['batch' => $batch->id])
        ->call('editBatch')
        ->set('form.initial_count', '60')
        ->call('saveBatch')
        ->assertHasErrors(['form.initial_count']);

    expect($batch->fresh()->initial_count)->toBe(50);
});
