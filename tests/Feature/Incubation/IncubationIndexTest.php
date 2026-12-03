<?php

use App\Livewire\Incubation\IncubationIndex;
use App\Models\Incubation;
use App\Models\Incubator;
use App\Models\PoultryBatch;
use App\Models\Species;
use App\Models\User;
use App\Policies\IncubationPolicy;
use App\Services\EggStockService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

function speciesInStock(int $eggs = 300): Species
{
    $species = Species::factory()->create(['incubation_days' => 17]);
    $batch = PoultryBatch::factory()->for($species)->create(['start_date' => CarbonImmutable::today()->subWeeks(10)->toDateString()]);
    app(EggStockService::class)->recordCollection($batch, ['date' => CarbonImmutable::today()->subDays(2), 'collected' => $eggs, 'broken' => 0, 'notes' => null]);

    return $species;
}

test('la policy des incubations est enregistrée', function () {
    expect(Gate::getPolicyFor(Incubation::class))->toBeInstanceOf(IncubationPolicy::class);
});

test('la liste est accessible à l\'admin, interdite sans rôle', function () {
    $incubation = Incubation::factory()->create();

    foreach (['admin'] as $role) {
        $this->actingAs(User::factory()->{$role}()->create());
        $this->get(route('incubation.index'))->assertOk()->assertSee($incubation->species->name);
    }

    $this->actingAs(User::factory()->create());
    $this->get(route('incubation.index'))->assertForbidden();
});

test('le filtre sépare incubations en cours et terminées', function () {
    $running = Incubation::factory()->create();
    $failed = Incubation::factory()->create(['status' => 'failed', 'failure_reason' => 'Panne']);
    $this->actingAs(User::factory()->admin()->create());

    $component = Livewire::test(IncubationIndex::class);
    expect($component->instance()->incubations->modelKeys())->toBe([$running->id]);

    $component->set('filter', 'terminees');
    expect($component->instance()->incubations->modelKeys())->toBe([$failed->id]);

    $component->set('filter', 'toutes');
    expect($component->instance()->incubations->modelKeys())->toEqualCanonicalizing([$running->id, $failed->id]);
});

test('l\'admin met des œufs en couveuse : redirection vers la fiche, stock diminué', function () {
    $species = speciesInStock(300);
    $incubator = Incubator::factory()->create(['capacity_eggs' => 500]);
    $this->actingAs(User::factory()->admin()->create());

    $component = Livewire::test(IncubationIndex::class)
        ->call('create')
        ->set('form.species_id', $species->id)
        ->set('form.incubator_id', $incubator->id)
        ->set('form.eggs_set', '120')
        ->call('save')
        ->assertHasNoErrors();

    $incubation = Incubation::sole();
    $component->assertRedirect(route('incubation.show', $incubation));
    expect($incubation->eggs_set)->toBe(120)
        ->and($incubation->expected_hatch_date->toDateString())->toBe(CarbonImmutable::today()->addDays(17)->toDateString())
        ->and(app(EggStockService::class)->stock($species->id))->toBe(180);
});

test('stock insuffisant ou couveuse pleine : erreur sous le nombre d\'œufs', function () {
    $species = speciesInStock(100);
    $small = Incubator::factory()->create(['capacity_eggs' => 50]);
    $big = Incubator::factory()->create(['capacity_eggs' => 500]);
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(IncubationIndex::class)
        ->call('create')
        ->set('form.species_id', $species->id)
        ->set('form.incubator_id', $small->id)
        ->set('form.eggs_set', '60')
        ->call('save')
        ->assertHasErrors(['form.eggs_set'])
        ->set('form.incubator_id', $big->id)
        ->set('form.eggs_set', '101')
        ->call('save')
        ->assertHasErrors(['form.eggs_set']);

    expect(Incubation::count())->toBe(0);
});

test('une espèce sans durée d\'incubation est refusée à la validation', function () {
    $species = Species::factory()->create(['incubation_days' => null]);
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(IncubationIndex::class)
        ->call('create')
        ->set('form.species_id', $species->id)
        ->set('form.incubator_id', Incubator::factory()->create()->id)
        ->set('form.eggs_set', '10')
        ->call('save')
        ->assertHasErrors(['form.species_id' => 'exists']);
});

test('un compte sans rôle n\'ouvre pas l\'incubation et ne met pas en couveuse', function () {
    $this->actingAs(User::factory()->create());
    Livewire::test(IncubationIndex::class)->assertForbidden();

    mountedThenStranger(IncubationIndex::class)->call('save')->assertForbidden();
});
