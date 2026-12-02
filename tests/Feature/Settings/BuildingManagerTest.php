<?php

use App\Enums\BuildingType;
use App\Livewire\Settings\BuildingManager;
use App\Models\Building;
use App\Models\User;
use App\Policies\BuildingPolicy;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

test('la policy des bâtiments est enregistrée', function () {
    expect(Gate::getPolicyFor(Building::class))->toBeInstanceOf(BuildingPolicy::class);
});

test('l\'admin accède à la page des bâtiments', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('settings.buildings'))
        ->assertOk()
        ->assertSeeLivewire(BuildingManager::class);
});

test('ouvriers et vendeurs n\'ont pas accès aux bâtiments', function (string $role) {
    $this->actingAs(User::factory()->{$role}()->create())
        ->get(route('settings.buildings'))
        ->assertForbidden();
})->with(['worker', 'seller']);

test('l\'admin crée, modifie puis archive un bâtiment', function () {
    $this->actingAs(User::factory()->admin()->create());

    $component = Livewire::test(BuildingManager::class)
        ->call('create')
        ->set('form.name', 'Bergerie Nord')
        ->set('form.type', 'sheepfold')
        ->set('form.capacity', '60')
        ->call('save')
        ->assertHasNoErrors();

    $building = Building::where('name', 'Bergerie Nord')->sole();
    expect($building->type)->toBe(BuildingType::Sheepfold)->and($building->capacity)->toBe(60);

    $component->call('edit', $building->id)
        ->set('form.capacity', '')
        ->call('save')
        ->assertHasNoErrors();
    expect($building->fresh()->capacity)->toBeNull();

    $component->call('archive', $building->id);
    expect($building->fresh()->trashed())->toBeTrue();
});

test('valide nom unique, type connu et capacité positive', function () {
    $this->actingAs(User::factory()->admin()->create());
    Building::factory()->create(['name' => 'Étable']);

    Livewire::test(BuildingManager::class)
        ->call('create')
        ->set('form.name', 'Étable')
        ->set('form.type', 'garage')
        ->set('form.capacity', '0')
        ->call('save')
        ->assertHasErrors(['form.name' => 'unique', 'form.type', 'form.capacity' => 'min']);
});

test('chaque action vérifie l\'autorisation', function (string $action, bool $withId) {
    $building = Building::factory()->create();
    $this->actingAs(User::factory()->admin()->create());
    $component = Livewire::test(BuildingManager::class);

    $this->actingAs(User::factory()->worker()->create());
    $component->call($action, ...($withId ? [$building->id] : []))->assertForbidden();
})->with([
    'create' => ['create', false],
    'edit' => ['edit', true],
    'save' => ['save', false],
    'archive' => ['archive', true],
]);
