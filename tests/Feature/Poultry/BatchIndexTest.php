<?php

use App\Enums\BatchStatus;
use App\Livewire\Poultry\BatchIndex;
use App\Models\Building;
use App\Models\PoultryBatch;
use App\Models\Species;
use App\Models\User;
use App\Policies\PoultryBatchPolicy;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

test('la policy des lots est enregistrée', function () {
    expect(Gate::getPolicyFor(PoultryBatch::class))->toBeInstanceOf(PoultryBatchPolicy::class);
});

test('admin, ouvrier et vendeur voient la liste des lots ; un compte sans rôle non', function (string $role) {
    $batch = PoultryBatch::factory()->create();

    $this->actingAs(User::factory()->{$role}()->create())
        ->get(route('poultry.batches.index'))
        ->assertOk()
        ->assertSee($batch->code);
})->with(['admin', 'worker', 'seller']);

test('un compte sans rôle n\'accède pas aux lots', function () {
    $this->actingAs(User::factory()->create())->get(route('poultry.batches.index'))->assertForbidden();
});

test('le filtre de statut masque les lots réformés par défaut', function () {
    $active = PoultryBatch::factory()->create();
    $culled = PoultryBatch::factory()->status(BatchStatus::Culled)->create();
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(BatchIndex::class)
        ->assertSee($active->code)
        ->assertDontSee($culled->code)
        ->set('status', '')
        ->assertSee($culled->code);
});

test('l\'ouvrier crée un lot : code généré, redirection vers la fiche', function () {
    $user = User::factory()->worker()->create();
    $this->actingAs($user);
    $quail = Species::factory()->create(['code' => 'CAI']);
    $building = Building::factory()->create();

    Livewire::test(BatchIndex::class)
        ->call('create')
        ->set('form.species_id', (string) $quail->id)
        ->set('form.building_id', (string) $building->id)
        ->set('form.purpose', 'laying')
        ->set('form.initial_count', '300')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('poultry.batches.show', PoultryBatch::sole()));

    $batch = PoultryBatch::sole();
    expect($batch->code)->toBe('CAI-'.now()->year.'-001')
        ->and($batch->initial_count)->toBe(300)
        ->and($batch->created_by)->toBe($user->id);
});

test('validation : volaille éligible, date passée, effectif entier positif', function () {
    $this->actingAs(User::factory()->worker()->create());
    $cattle = Species::factory()->livestock()->create();

    Livewire::test(BatchIndex::class)
        ->call('create')
        ->set('form.species_id', (string) $cattle->id)
        ->set('form.building_id', '')
        ->set('form.start_date', now()->addDay()->toDateString())
        ->set('form.initial_count', '0')
        ->call('save')
        ->assertHasErrors([
            'form.species_id' => 'exists',
            'form.building_id' => 'required',
            'form.start_date' => 'before_or_equal',
            'form.initial_count' => 'min',
        ]);

    expect(PoultryBatch::count())->toBe(0);
});

test('le vendeur ne peut pas créer de lot', function (string $action) {
    $this->actingAs(User::factory()->seller()->create());

    Livewire::test(BatchIndex::class)->call($action)->assertForbidden();
})->with(['create', 'save']);
