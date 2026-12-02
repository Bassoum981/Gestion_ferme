<?php

use App\Enums\AnimalStatus;
use App\Livewire\Livestock\HerdIndex;
use App\Models\Animal;
use App\Models\Building;
use App\Models\Herd;
use App\Models\Species;
use App\Models\User;
use Livewire\Livewire;

test('les cheptels sont visibles des trois rôles avec l\'effectif présent', function (string $role) {
    $herd = Herd::factory()->create();
    Animal::factory()->for($herd)->count(2)->create();
    Animal::factory()->for($herd)->male()->create();
    Animal::factory()->for($herd)->status(AnimalStatus::Dead)->create();
    $this->actingAs(User::factory()->{$role}()->create());

    $this->get(route('livestock.herds.index'))
        ->assertOk()
        ->assertSee($herd->name)
        ->assertSee('2 femelle(s) · 1 mâle(s)');
})->with(['admin', 'worker', 'seller']);

test('l\'admin crée, modifie et archive un cheptel', function () {
    $cattle = Species::factory()->livestock()->create();
    $building = Building::factory()->create();
    $this->actingAs(User::factory()->admin()->create());

    $component = Livewire::test(HerdIndex::class)
        ->call('create')
        ->set('form.name', 'Bovins nord')
        ->set('form.species_id', $cattle->id)
        ->set('form.building_id', $building->id)
        ->call('save')
        ->assertHasNoErrors();

    $herd = Herd::sole();
    $component->call('edit', $herd->id)->set('form.name', 'Bovins sud')->call('save')->assertHasNoErrors();
    expect($herd->fresh()->name)->toBe('Bovins sud');

    $component->call('archive', $herd->id);
    expect(Herd::count())->toBe(0);
});

test('une volaille ne peut pas former un cheptel', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(HerdIndex::class)
        ->call('create')
        ->set('form.name', 'Erreur')
        ->set('form.species_id', Species::factory()->create()->id)
        ->set('form.building_id', Building::factory()->create()->id)
        ->call('save')
        ->assertHasErrors(['form.species_id' => 'exists']);
});

test('un cheptel avec des animaux ne s\'archive pas', function () {
    $herd = Herd::factory()->create();
    Animal::factory()->for($herd)->create();
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(HerdIndex::class)->call('archive', $herd->id)->assertDispatched('notify', type: 'error');
    expect($herd->fresh()->trashed())->toBeFalse();
});

test('ouvrier et vendeur ne gèrent pas les cheptels', function (string $role) {
    $herd = Herd::factory()->create();
    $this->actingAs(User::factory()->{$role}()->create());

    Livewire::test(HerdIndex::class)->call('create')->assertForbidden();
    Livewire::test(HerdIndex::class)->call('edit', $herd->id)->assertForbidden();
    Livewire::test(HerdIndex::class)->call('archive', $herd->id)->assertForbidden();
})->with(['worker', 'seller']);
