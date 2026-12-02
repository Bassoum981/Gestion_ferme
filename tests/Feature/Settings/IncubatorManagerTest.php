<?php

use App\Livewire\Settings\IncubatorManager;
use App\Models\Incubator;
use App\Models\User;
use App\Policies\IncubatorPolicy;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

test('la policy des couveuses est enregistrée', function () {
    expect(Gate::getPolicyFor(Incubator::class))->toBeInstanceOf(IncubatorPolicy::class);
});

test('accès aux couveuses : admin oui, ouvrier et vendeur non', function () {
    $this->actingAs(User::factory()->admin()->create())->get(route('settings.incubators'))->assertOk();
    $this->actingAs(User::factory()->worker()->create())->get(route('settings.incubators'))->assertForbidden();
    $this->actingAs(User::factory()->seller()->create())->get(route('settings.incubators'))->assertForbidden();
});

test('l\'admin crée, modifie puis archive une couveuse', function () {
    $this->actingAs(User::factory()->admin()->create());

    $component = Livewire::test(IncubatorManager::class)
        ->call('create')
        ->set('form.name', 'Couveuse principale')
        ->set('form.capacity_eggs', '528')
        ->call('save')
        ->assertHasNoErrors();

    $incubator = Incubator::where('name', 'Couveuse principale')->sole();
    expect($incubator->capacity_eggs)->toBe(528);

    $component->call('edit', $incubator->id)->set('form.capacity_eggs', '600')->call('save')->assertHasNoErrors();
    expect($incubator->fresh()->capacity_eggs)->toBe(600);

    $component->call('archive', $incubator->id);
    expect($incubator->fresh()->trashed())->toBeTrue();
});

test('la capacité est obligatoire et positive', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(IncubatorManager::class)
        ->call('create')
        ->set('form.name', 'Couveuse')
        ->call('save')
        ->assertHasErrors(['form.capacity_eggs' => 'required'])
        ->set('form.capacity_eggs', '-5')
        ->call('save')
        ->assertHasErrors(['form.capacity_eggs' => 'min']);
});

test('chaque action vérifie l\'autorisation', function (string $action, bool $withId) {
    $incubator = Incubator::factory()->create();
    $this->actingAs(User::factory()->admin()->create());
    $component = Livewire::test(IncubatorManager::class);

    $this->actingAs(User::factory()->seller()->create());
    $component->call($action, ...($withId ? [$incubator->id] : []))->assertForbidden();
})->with([
    'create' => ['create', false],
    'edit' => ['edit', true],
    'save' => ['save', false],
    'archive' => ['archive', true],
]);
