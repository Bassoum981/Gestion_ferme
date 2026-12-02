<?php

use App\Enums\EggMovementType;
use App\Livewire\Poultry\EggStock;
use App\Models\EggStockMovement;
use App\Models\PoultryBatch;
use App\Models\Species;
use App\Models\User;
use App\Services\EggStockService;
use Carbon\CarbonImmutable;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

/**
 * Espèce avec un stock initial de $eggs œufs, constitué par une vraie collecte.
 */
function stockedSpecies(int $eggs = 100): Species
{
    $batch = PoultryBatch::factory()->create(['start_date' => CarbonImmutable::today()->subWeeks(10)->toDateString()]);
    app(EggStockService::class)->recordCollection($batch, ['date' => CarbonImmutable::today(), 'collected' => $eggs, 'broken' => 0, 'notes' => null]);

    return $batch->species;
}

test('le stock vrac est visible des trois rôles', function (string $role) {
    $species = stockedSpecies(75);
    $this->actingAs(User::factory()->{$role}()->create());

    $this->get(route('poultry.eggs.stock'))->assertOk()->assertSee($species->name)->assertSee('75');
})->with(['admin', 'worker', 'seller']);

test('l\'ouvrier enregistre une casse en stock', function () {
    $species = stockedSpecies(100);
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(EggStock::class)
        ->call('newEntry', 'loss')
        ->set('form.species_id', $species->id)
        ->set('form.type', 'self_consumption')
        ->set('form.quantity', '12')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('showForm', false);

    expect(app(EggStockService::class)->stock($species->id))->toBe(88)
        ->and(EggStockMovement::latest('id')->first()->type)->toBe(EggMovementType::SelfConsumption);
});

test('une sortie au-delà du stock est refusée', function () {
    $species = stockedSpecies(10);
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(EggStock::class)
        ->call('newEntry', 'loss')
        ->set('form.species_id', $species->id)
        ->set('form.quantity', '11')
        ->call('save')
        ->assertHasErrors(['form.quantity'])
        ->assertSet('showForm', true);

    expect(app(EggStockService::class)->stock($species->id))->toBe(10);
});

test('un type de sortie hors casse / autoconsommation est refusé', function () {
    $species = stockedSpecies();
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(EggStock::class)
        ->call('newEntry', 'loss')
        ->set('form.species_id', $species->id)
        ->set('form.type', 'adjustment')
        ->set('form.quantity', '5')
        ->call('save')
        ->assertHasErrors(['form.type']);
});

test('l\'admin ajuste le stock, motif obligatoire, sans le rendre négatif', function () {
    $species = stockedSpecies(20);
    $this->actingAs(User::factory()->admin()->create());

    $component = Livewire::test(EggStock::class)
        ->call('newEntry', 'adjustment')
        ->set('form.species_id', $species->id)
        ->set('form.direction', 'out')
        ->set('form.quantity', '5')
        ->call('save')
        ->assertHasErrors(['form.reason' => 'required']);

    $component->set('form.quantity', '25')->set('form.reason', 'Inventaire')->call('save')->assertHasErrors(['form.quantity']);
    $component->set('form.quantity', '5')->call('save')->assertHasNoErrors();

    Livewire::test(EggStock::class)
        ->call('newEntry', 'adjustment')
        ->set('form.species_id', $species->id)
        ->set('form.direction', 'in')
        ->set('form.quantity', '3')
        ->set('form.reason', 'Plateau oublié')
        ->call('save')
        ->assertHasNoErrors();

    expect(app(EggStockService::class)->stock($species->id))->toBe(18)
        ->and(EggStockMovement::where('type', EggMovementType::Adjustment)->pluck('reason')->all())->toBe(['Inventaire', 'Plateau oublié']);
});

test('l\'ouvrier ne peut pas ajuster ; le vendeur ne peut rien saisir', function () {
    $this->actingAs(User::factory()->worker()->create());
    Livewire::test(EggStock::class)->call('newEntry', 'adjustment')->assertForbidden();

    $this->actingAs(User::factory()->seller()->create());
    Livewire::test(EggStock::class)->call('newEntry', 'loss')->assertForbidden();
});

test('l\'ouvrier ne peut pas enregistrer un ajustement en forçant l\'action save', function () {
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(EggStock::class)->set('entryKind', 'adjustment');
})->throws(CannotUpdateLockedPropertyException::class);

test('un type de saisie inconnu renvoie 404', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(EggStock::class)->call('newEntry', 'autre')->assertNotFound();
});

test('une espèce non volaille est refusée', function () {
    $cattle = Species::factory()->livestock()->create();
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(EggStock::class)
        ->call('newEntry', 'adjustment')
        ->set('form.species_id', $cattle->id)
        ->set('form.direction', 'in')
        ->set('form.quantity', '5')
        ->set('form.reason', 'Test')
        ->call('save')
        ->assertHasErrors(['form.quantity']);

    expect(EggStockMovement::count())->toBe(0);
});
