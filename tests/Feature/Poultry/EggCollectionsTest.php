<?php

use App\Enums\BatchPurpose;
use App\Livewire\Poultry\EggCollections;
use App\Models\EggCollection;
use App\Models\EggStockMovement;
use App\Models\PoultryBatch;
use App\Models\User;
use App\Policies\EggCollectionPolicy;
use App\Policies\EggStockMovementPolicy;
use App\Services\EggStockService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

function collectingBatch(BatchPurpose $purpose = BatchPurpose::Laying): PoultryBatch
{
    return PoultryBatch::factory()->create([
        'purpose' => $purpose,
        'start_date' => CarbonImmutable::today()->subWeeks(10)->toDateString(),
    ]);
}

test('les policies des œufs sont enregistrées', function () {
    expect(Gate::getPolicyFor(EggCollection::class))->toBeInstanceOf(EggCollectionPolicy::class)
        ->and(Gate::getPolicyFor(EggStockMovement::class))->toBeInstanceOf(EggStockMovementPolicy::class);
});

test('l\'écran de collecte est visible des trois rôles, pas des invités', function (string $role) {
    $batch = collectingBatch();
    $this->actingAs(User::factory()->{$role}()->create());

    $this->get(route('poultry.eggs.collections'))->assertOk()->assertSee($batch->code);
})->with(['admin', 'worker', 'seller']);

test('un invité est renvoyé vers la connexion', function () {
    $this->get(route('poultry.eggs.collections'))->assertRedirect(route('login'));
});

test('seuls les lots de ponte et de reproduction actifs sont listés', function () {
    $laying = collectingBatch();
    $breeding = collectingBatch(BatchPurpose::Breeding);
    $meat = collectingBatch(BatchPurpose::Meat);
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(EggCollections::class)
        ->assertSee($laying->code)
        ->assertSee($breeding->code)
        ->assertDontSee($meat->code);
});

test('l\'ouvrier saisit la collecte du jour : le stock de l\'espèce augmente des œufs bons', function () {
    $batch = collectingBatch();
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(EggCollections::class)
        ->call('open', $batch->id)
        ->assertSet('editingId', null)
        ->set('form.collected', '120')
        ->set('form.broken', '4')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('showForm', false);

    $collection = $batch->eggCollections()->sole();
    expect($collection->collected)->toBe(120)
        ->and($collection->date->isToday())->toBeTrue()
        ->and(app(EggStockService::class)->stock($batch->species_id))->toBe(116);
});

test('rouvrir un lot déjà saisi ouvre la correction, qui ajoute la différence au stock', function () {
    $batch = collectingBatch();
    $this->actingAs(User::factory()->worker()->create());
    app(EggStockService::class)->recordCollection($batch, ['date' => CarbonImmutable::today(), 'collected' => 100, 'broken' => 0, 'notes' => null]);
    $collection = $batch->eggCollections()->sole();

    Livewire::test(EggCollections::class)
        ->call('open', $batch->id)
        ->assertSet('editingId', $collection->id)
        ->assertSet('form.collected', 100)
        ->set('form.collected', '90')
        ->set('form.broken', '2')
        ->call('save')
        ->assertHasNoErrors();

    expect($batch->eggCollections()->count())->toBe(1)
        ->and($collection->fresh()->collected)->toBe(90)
        ->and(app(EggStockService::class)->stock($batch->species_id))->toBe(88);
});

test('plus de cassés que de collectés est refusé', function () {
    $batch = collectingBatch();
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(EggCollections::class)
        ->call('open', $batch->id)
        ->set('form.collected', '10')
        ->set('form.broken', '11')
        ->call('save')
        ->assertHasErrors(['form.collected'])
        ->assertSet('showForm', true);

    expect($batch->eggCollections()->count())->toBe(0);
});

test('les nombres sont validés', function () {
    $batch = collectingBatch();
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(EggCollections::class)
        ->call('open', $batch->id)
        ->set('form.collected', '')
        ->set('form.broken', '-1')
        ->call('save')
        ->assertHasErrors(['form.collected' => 'required', 'form.broken' => 'min']);
});

test('un lot de chair ne reçoit pas de collecte', function () {
    $batch = collectingBatch(BatchPurpose::Meat);
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(EggCollections::class)
        ->call('open', $batch->id)
        ->set('form.collected', '10')
        ->call('save')
        ->assertHasErrors(['form.collected']);

    expect(EggCollection::count())->toBe(0);
});

test('la collecte d\'un jour passé est enregistrée à ce jour', function () {
    $batch = collectingBatch();
    $day = CarbonImmutable::today()->subDays(3);
    $this->actingAs(User::factory()->worker()->create());

    Livewire::withQueryParams(['jour' => $day->toDateString()])
        ->test(EggCollections::class)
        ->assertSet('date', $day->toDateString())
        ->call('open', $batch->id)
        ->set('form.collected', '50')
        ->call('save')
        ->assertHasNoErrors();

    expect($batch->eggCollections()->sole()->date->toDateString())->toBe($day->toDateString());
});

test('une date invalide ou future dans l\'URL ramène à aujourd\'hui', function (string $value) {
    $this->actingAs(User::factory()->worker()->create());

    Livewire::withQueryParams(['jour' => $value])
        ->test(EggCollections::class)
        ->assertSet('date', CarbonImmutable::today()->toDateString());
})->with(['n-importe-quoi', '2026-02-31', fn () => CarbonImmutable::today()->addDay()->toDateString()]);

test('changer de jour pendant la saisie ne change pas la date enregistrée', function () {
    $batch = collectingBatch();
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(EggCollections::class)
        ->call('open', $batch->id)
        ->call('previousDay')
        ->set('form.collected', '30')
        ->call('save')
        ->assertHasNoErrors();

    expect($batch->eggCollections()->sole()->date->isToday())->toBeTrue();
});

test('le lot et la saisie en cours ne sont pas modifiables par le client', function () {
    $batch = collectingBatch();
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(EggCollections::class)->set('batchId', $batch->id);
})->throws(CannotUpdateLockedPropertyException::class);

test('le vendeur ne peut pas saisir', function () {
    $batch = collectingBatch();
    $this->actingAs(User::factory()->seller()->create());

    Livewire::test(EggCollections::class)->call('open', $batch->id)->assertForbidden();
});

test('l\'ouvrier ne corrige ni la collecte d\'un autre ni une collecte d\'un jour précédent ; l\'admin oui', function () {
    $batch = collectingBatch();
    $other = User::factory()->worker()->create();
    $worker = User::factory()->worker()->create();

    $this->actingAs($other);
    app(EggStockService::class)->recordCollection($batch, ['date' => CarbonImmutable::today(), 'collected' => 100, 'broken' => 0, 'notes' => null]);

    $this->actingAs($worker);
    Livewire::test(EggCollections::class)->call('open', $batch->id)->assertForbidden();

    $this->actingAs($worker);
    $this->travelTo(CarbonImmutable::today()->subDays(2));
    app(EggStockService::class)->recordCollection($batch, ['date' => CarbonImmutable::today(), 'collected' => 40, 'broken' => 0, 'notes' => null]);
    $this->travelBack();

    Livewire::withQueryParams(['jour' => CarbonImmutable::today()->subDays(2)->toDateString()])
        ->test(EggCollections::class)
        ->call('open', $batch->id)
        ->assertForbidden();

    // L'admin corrige la collecte d'un autre ouvrier (aujourd'hui) et l'ancienne (J-2).
    $this->actingAs(User::factory()->admin()->create());
    Livewire::withQueryParams(['jour' => CarbonImmutable::today()->toDateString()])
        ->test(EggCollections::class)
        ->call('open', $batch->id)
        ->set('form.collected', '110')
        ->call('save')
        ->assertHasNoErrors();
    Livewire::withQueryParams(['jour' => CarbonImmutable::today()->subDays(2)->toDateString()])
        ->test(EggCollections::class)
        ->call('open', $batch->id)
        ->set('form.collected', '45')
        ->call('save')
        ->assertHasNoErrors();

    expect(app(EggStockService::class)->stock($batch->species_id))->toBe(155);
});
