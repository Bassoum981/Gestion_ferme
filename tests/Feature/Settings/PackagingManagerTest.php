<?php

use App\Livewire\Settings\PackagingManager;
use App\Models\Packaging;
use App\Models\User;
use App\Policies\PackagingPolicy;
use App\Repositories\Contracts\PackagingRepositoryInterface;
use App\Repositories\Eloquent\EloquentPackagingRepository;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

test('la policy des conditionnements est enregistrée', function () {
    expect(Gate::getPolicyFor(Packaging::class))->toBeInstanceOf(PackagingPolicy::class);
});

test('accès aux conditionnements : admin oui, ouvrier et vendeur non', function () {
    $this->actingAs(User::factory()->admin()->create())->get(route('settings.packagings'))->assertOk();
    $this->actingAs(User::factory()->worker()->create())->get(route('settings.packagings'))->assertForbidden();
    $this->actingAs(User::factory()->seller()->create())->get(route('settings.packagings'))->assertForbidden();
});

test('l\'admin crée, modifie puis archive un conditionnement', function () {
    $this->actingAs(User::factory()->admin()->create());

    $component = Livewire::test(PackagingManager::class)
        ->call('create')
        ->set('form.name', 'Boîte de 5 cailles')
        ->set('form.unit_quantity', '5')
        ->call('save')
        ->assertHasNoErrors();

    $packaging = Packaging::where('name', 'Boîte de 5 cailles')->sole();
    expect($packaging->unit_quantity)->toBe(5);

    $component->call('edit', $packaging->id)->set('form.name', 'Boîte de 5')->call('save')->assertHasNoErrors();
    expect($packaging->fresh()->name)->toBe('Boîte de 5');

    $component->call('archive', $packaging->id);
    expect($packaging->fresh()->trashed())->toBeTrue();
});

test('le refus de modifier un nombre d\'unités figé s\'affiche sous le champ', function () {
    $this->actingAs(User::factory()->admin()->create());
    $packaging = Packaging::factory()->create(['unit_quantity' => 30]);

    $repository = Mockery::mock(EloquentPackagingRepository::class)->makePartial();
    $repository->shouldReceive('isInUse')->andReturnTrue();
    app()->instance(PackagingRepositoryInterface::class, $repository);

    Livewire::test(PackagingManager::class)
        ->call('edit', $packaging->id)
        ->set('form.unit_quantity', '24')
        ->call('save')
        ->assertHasErrors(['form.unit_quantity'])
        ->assertSet('showForm', true);

    expect($packaging->fresh()->unit_quantity)->toBe(30);
});

test('le nombre d\'unités est obligatoire et positif', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(PackagingManager::class)
        ->call('create')
        ->set('form.name', 'Barquette')
        ->set('form.unit_quantity', '0')
        ->call('save')
        ->assertHasErrors(['form.unit_quantity' => 'min']);
});

test('chaque action vérifie l\'autorisation', function (string $action, bool $withId) {
    $packaging = Packaging::factory()->create();
    $this->actingAs(User::factory()->admin()->create());
    $component = Livewire::test(PackagingManager::class);

    $this->actingAs(User::factory()->worker()->create());
    $component->call($action, ...($withId ? [$packaging->id] : []))->assertForbidden();
})->with([
    'create' => ['create', false],
    'edit' => ['edit', true],
    'save' => ['save', false],
    'archive' => ['archive', true],
]);
