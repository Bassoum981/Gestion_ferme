<?php

use App\Enums\BatchOutputType;
use App\Enums\BatchStatus;
use App\Livewire\Poultry\BatchShow;
use App\Models\BatchMortality;
use App\Models\BatchOutput;
use App\Models\PoultryBatch;
use App\Models\User;
use App\Policies\BatchMortalityPolicy;
use App\Policies\BatchOutputPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

function showBatch(int $initial = 100): PoultryBatch
{
    return PoultryBatch::factory()->create([
        'initial_count' => $initial,
        'start_date' => CarbonImmutable::today()->subWeeks(4)->toDateString(),
    ]);
}

test('les policies des saisies sont enregistrées', function () {
    expect(Gate::getPolicyFor(BatchMortality::class))->toBeInstanceOf(BatchMortalityPolicy::class)
        ->and(Gate::getPolicyFor(BatchOutput::class))->toBeInstanceOf(BatchOutputPolicy::class);
});

test('la fiche est visible de l\'admin, introuvable pour un lot inexistant', function () {
    $batch = showBatch();
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('poultry.batches.show', $batch))->assertOk()->assertSee($batch->code);
    $this->get(route('poultry.batches.show', ['batch' => 999999]))->assertNotFound();
});

test('l\'admin saisit une mortalité puis une sortie : l\'effectif est recalculé', function () {
    $batch = showBatch(100);
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(BatchShow::class, ['batch' => $batch->id])
        ->call('newEntry', 'mortality')
        ->set('entry.quantity', '4')
        ->set('entry.cause', 'Chaleur')
        ->call('saveEntry')
        ->assertHasNoErrors()
        ->call('newEntry', 'output')
        ->set('entry.quantity', '16')
        ->set('entry.type', 'live_sale')
        ->call('saveEntry')
        ->assertHasNoErrors()
        ->assertSet('showEntryForm', false);

    expect($batch->mortalities()->sole()->cause)->toBe('Chaleur')
        ->and($batch->outputs()->sole()->type)->toBe(BatchOutputType::LiveSale)
        ->and(Livewire::test(BatchShow::class, ['batch' => $batch->id])->get('currentCount'))->toBe(80);
});

test('une saisie qui rendrait l\'effectif négatif est refusée sous le champ nombre', function () {
    $batch = showBatch(5);
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(BatchShow::class, ['batch' => $batch->id])
        ->call('newEntry', 'mortality')
        ->set('entry.quantity', '6')
        ->call('saveEntry')
        ->assertHasErrors(['entry.quantity'])
        ->assertSet('showEntryForm', true);

    expect($batch->mortalities()->count())->toBe(0);
});

test('un compte sans rôle ne peut pas saisir', function () {
    $batch = showBatch();

    mountedThenStranger(BatchShow::class, ['batch' => $batch->id])->call('newEntry', 'mortality')->assertForbidden();
});

test('l\'admin corrige et supprime une saisie', function () {
    $batch = showBatch();
    $this->actingAs(User::factory()->admin()->create());
    $mortality = BatchMortality::factory()->for($batch, 'batch')->create(['quantity' => 3]);

    Livewire::test(BatchShow::class, ['batch' => $batch->id])
        ->call('editEntry', 'mortality', $mortality->id)
        ->assertSet('entry.quantity', 3)
        ->set('entry.quantity', '2')
        ->call('saveEntry')
        ->assertHasNoErrors()
        ->call('deleteEntry', 'mortality', $mortality->id);

    expect(BatchMortality::withTrashed()->find($mortality->id))
        ->quantity->toBe(2)
        ->trashed()->toBeTrue();
});

test('correction refusée sans rôle ; l\'admin corrige toute saisie, même ancienne et d\'un autre', function () {
    $batch = showBatch();
    $old = BatchMortality::factory()->for($batch, 'batch')->create(['created_by' => User::factory()->admin()->create()->id]);
    $old->forceFill(['created_at' => now()->subDay()])->save();

    mountedThenStranger(BatchShow::class, ['batch' => $batch->id])->call('editEntry', 'mortality', $old->id)->assertForbidden();
    mountedThenStranger(BatchShow::class, ['batch' => $batch->id])->call('deleteEntry', 'mortality', $old->id)->assertForbidden();

    $this->actingAs(User::factory()->admin()->create());
    Livewire::test(BatchShow::class, ['batch' => $batch->id])
        ->call('deleteEntry', 'mortality', $old->id)
        ->assertOk();
    expect($old->fresh()->trashed())->toBeTrue();
});

test('une saisie d\'un autre lot ou un type inconnu renvoie 404', function () {
    $batch = showBatch();
    $foreign = BatchOutput::factory()->create();
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(BatchShow::class, ['batch' => $batch->id])
        ->call('editEntry', 'output', $foreign->id)
        ->assertNotFound();
    Livewire::test(BatchShow::class, ['batch' => $batch->id])
        ->call('newEntry', 'egg')
        ->assertNotFound();
});

test('l\'admin modifie le lot, le réforme ; le lot réformé est verrouillé', function () {
    $batch = showBatch(100);
    $this->actingAs(User::factory()->admin()->create());

    $component = Livewire::test(BatchShow::class, ['batch' => $batch->id])
        ->call('editBatch')
        ->set('form.initial_count', '120')
        ->call('saveBatch')
        ->assertHasNoErrors()
        ->call('openCull')
        ->call('cull')
        ->assertHasNoErrors();

    $batch->refresh();
    expect($batch->initial_count)->toBe(120)
        ->and($batch->status)->toBe(BatchStatus::Culled)
        ->and($batch->outputs()->sole()->quantity)->toBe(120);

    $component->call('newEntry', 'mortality')->set('entry.quantity', '1')->call('saveEntry')->assertHasErrors(['entry.quantity']);
});

test('clôturer un lot non vide affiche une erreur, le lot reste actif', function () {
    $batch = showBatch(10);
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(BatchShow::class, ['batch' => $batch->id])
        ->call('close')
        ->assertDispatched('notify', type: 'error');

    expect($batch->fresh()->status)->toBe(BatchStatus::Active);
});

test('un compte sans rôle ne modifie, ne réforme ni ne clôture un lot', function (string $action) {
    $batch = showBatch();

    mountedThenStranger(BatchShow::class, ['batch' => $batch->id])->call($action)->assertForbidden();
})->with(['editBatch', 'saveBatch', 'openCull', 'cull', 'close']);

test('l\'admin saisit un abattage comme une sortie manuelle', function () {
    $batch = showBatch();
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(BatchShow::class, ['batch' => $batch->id])
        ->call('newEntry', 'output')
        ->assertSee('<option value="slaughter">', false)
        ->set('entry.quantity', '5')
        ->set('entry.type', 'slaughter')
        ->call('saveEntry')
        ->assertHasNoErrors();

    expect($batch->outputs()->sole()->type)->toBe(BatchOutputType::Slaughter);
});
