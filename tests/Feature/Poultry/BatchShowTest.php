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

test('la fiche est visible des trois rôles, introuvable pour un lot inexistant', function (string $role) {
    $batch = showBatch();
    $this->actingAs(User::factory()->{$role}()->create());

    $this->get(route('poultry.batches.show', $batch))->assertOk()->assertSee($batch->code);
    $this->get(route('poultry.batches.show', ['batch' => 999999]))->assertNotFound();
})->with(['admin', 'worker', 'seller']);

test('l\'ouvrier saisit une mortalité puis une sortie : l\'effectif est recalculé', function () {
    $batch = showBatch(100);
    $this->actingAs(User::factory()->worker()->create());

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
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(BatchShow::class, ['batch' => $batch->id])
        ->call('newEntry', 'mortality')
        ->set('entry.quantity', '6')
        ->call('saveEntry')
        ->assertHasErrors(['entry.quantity'])
        ->assertSet('showEntryForm', true);

    expect($batch->mortalities()->count())->toBe(0);
});

test('le vendeur ne peut pas saisir', function () {
    $batch = showBatch();
    $this->actingAs(User::factory()->seller()->create());

    Livewire::test(BatchShow::class, ['batch' => $batch->id])->call('newEntry', 'mortality')->assertForbidden();
});

test('l\'ouvrier corrige et supprime sa propre saisie du jour', function () {
    $batch = showBatch();
    $worker = User::factory()->worker()->create();
    $this->actingAs($worker);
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

test('l\'ouvrier ne corrige ni la saisie d\'un autre ni une saisie d\'un jour passé ; l\'admin oui', function () {
    $batch = showBatch();
    $worker = User::factory()->worker()->create();
    $other = BatchMortality::factory()->for($batch, 'batch')->create(['created_by' => User::factory()->worker()->create()->id]);
    $old = BatchMortality::factory()->for($batch, 'batch')->create(['created_by' => $worker->id]);
    $old->forceFill(['created_at' => now()->subDay()])->save();

    $this->actingAs($worker);
    Livewire::test(BatchShow::class, ['batch' => $batch->id])->call('editEntry', 'mortality', $other->id)->assertForbidden();
    Livewire::test(BatchShow::class, ['batch' => $batch->id])->call('deleteEntry', 'mortality', $old->id)->assertForbidden();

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

test('l\'ouvrier ne modifie, ne réforme ni ne clôture un lot', function (string $action) {
    $batch = showBatch();
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(BatchShow::class, ['batch' => $batch->id])->call($action)->assertForbidden();
})->with(['editBatch', 'saveBatch', 'openCull', 'cull', 'close']);

test('l\'ouvrier saisit un abattage comme une sortie manuelle', function () {
    $batch = showBatch();
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(BatchShow::class, ['batch' => $batch->id])
        ->call('newEntry', 'output')
        ->assertSee('<option value="slaughter">', false)
        ->set('entry.quantity', '5')
        ->set('entry.type', 'slaughter')
        ->call('saveEntry')
        ->assertHasNoErrors();

    expect($batch->outputs()->sole()->type)->toBe(BatchOutputType::Slaughter);
});
