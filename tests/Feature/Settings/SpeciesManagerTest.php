<?php

use App\Enums\SpeciesCategory;
use App\Livewire\Settings\SpeciesManager;
use App\Models\Species;
use App\Models\User;
use App\Policies\SpeciesPolicy;
use Illuminate\Support\Facades\Gate;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

/*
 * Paramétrage des espèces : accès réservé à l'admin (settings.manage), à la route ET à chaque action.
 */
test('la policy des espèces est enregistrée', function () {
    expect(Gate::getPolicyFor(Species::class))->toBeInstanceOf(SpeciesPolicy::class);
});

test('l\'admin accède à la page des espèces', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('settings.species'))
        ->assertOk()
        ->assertSeeLivewire(SpeciesManager::class);
});

test('ouvriers et vendeurs n\'ont pas accès au paramétrage', function (string $role) {
    $this->actingAs(User::factory()->{$role}()->create())
        ->get(route('settings.species'))
        ->assertForbidden();
})->with(['worker', 'seller']);

test('un invité est renvoyé vers la connexion', function () {
    $this->get(route('settings.species'))->assertRedirect(route('login'));
});

test('le lien Paramétrage n\'apparaît que pour l\'admin', function () {
    $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertSee('Paramétrage');
    $this->actingAs(User::factory()->worker()->create())->get('/dashboard')->assertDontSee('Paramétrage');
});

test('l\'admin crée une volaille', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(SpeciesManager::class)
        ->call('create')
        ->set('form.name', 'Caille')
        ->set('form.code', 'cai')
        ->set('form.category', 'poultry')
        ->set('form.incubation_days', '17')
        ->set('form.laying_start_weeks', '6')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('showForm', false)
        ->assertDispatched('notify');

    $species = Species::where('name', 'Caille')->sole();
    expect($species->category)->toBe(SpeciesCategory::Poultry)
        ->and($species->code)->toBe('CAI')
        ->and($species->incubation_days)->toBe(17);
});

test('valide le nom obligatoire et unique, y compris parmi les espèces archivées', function () {
    $this->actingAs(User::factory()->admin()->create());
    Species::factory()->create(['name' => 'Pintade'])->delete();

    Livewire::test(SpeciesManager::class)
        ->call('create')
        ->set('form.name', '')
        ->call('save')
        ->assertHasErrors(['form.name' => 'required'])
        ->set('form.name', 'Pintade')
        ->call('save')
        ->assertHasErrors(['form.name' => 'unique']);
});

test('refuse une durée d\'incubation pour un ruminant', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(SpeciesManager::class)
        ->call('create')
        ->set('form.name', 'Ovin')
        ->set('form.category', 'livestock')
        ->set('form.incubation_days', '21')
        ->call('save')
        ->assertHasErrors(['form.incubation_days' => 'prohibited']);

    expect(Species::where('name', 'Ovin')->exists())->toBeFalse();
});

test('refuse une durée d\'incubation hors bornes', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(SpeciesManager::class)
        ->call('create')
        ->set('form.name', 'Caille')
        ->set('form.incubation_days', '0')
        ->call('save')
        ->assertHasErrors(['form.incubation_days' => 'min']);
});

test('l\'admin modifie une espèce en gardant son propre nom', function () {
    $this->actingAs(User::factory()->admin()->create());
    $species = Species::factory()->create(['name' => 'Goliath', 'incubation_days' => 21]);

    Livewire::test(SpeciesManager::class)
        ->call('edit', $species->id)
        ->assertSet('form.name', 'Goliath')
        ->set('form.incubation_days', '22')
        ->call('save')
        ->assertHasNoErrors();

    expect($species->fresh()->incubation_days)->toBe(22);
});

test('l\'admin archive une espèce', function () {
    $this->actingAs(User::factory()->admin()->create());
    $species = Species::factory()->create();

    Livewire::test(SpeciesManager::class)
        ->call('archive', $species->id)
        ->assertDispatched('notify');

    expect($species->fresh()->trashed())->toBeTrue();
});

test('l\'identifiant en cours d\'édition est verrouillé côté client', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(SpeciesManager::class)->set('editingId', 1);
})->throws(CannotUpdateLockedPropertyException::class);

test('chaque action vérifie l\'autorisation, pas seulement l\'ouverture de la page', function (string $action, array $params) {
    $admin = User::factory()->admin()->create();
    $worker = User::factory()->worker()->create();
    $species = Species::factory()->create();

    $this->actingAs($admin);
    $component = Livewire::test(SpeciesManager::class);

    // La session change en cours de route (ex. rôle retiré) : l'action doit être refusée.
    $this->actingAs($worker);
    $component->call($action, ...($params === ['id'] ? [$species->id] : []))->assertForbidden();
})->with([
    'create' => ['create', []],
    'edit' => ['edit', ['id']],
    'save' => ['save', []],
    'archive' => ['archive', ['id']],
]);

test('l\'abréviation est obligatoire pour une volaille : 3 lettres, unique', function () {
    $this->actingAs(User::factory()->admin()->create());
    Species::factory()->create(['code' => 'PIN']);

    Livewire::test(SpeciesManager::class)
        ->call('create')
        ->set('form.name', 'Dinde')
        ->set('form.category', 'poultry')
        ->call('save')
        ->assertHasErrors(['form.code' => 'required'])
        ->set('form.code', 'DI1')
        ->call('save')
        ->assertHasErrors(['form.code' => 'regex'])
        ->set('form.code', 'pin')
        ->call('save')
        ->assertHasErrors(['form.code' => 'unique']);
});

test('un ruminant n\'a pas d\'abréviation', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(SpeciesManager::class)
        ->call('create')
        ->set('form.name', 'Caprin')
        ->set('form.category', 'livestock')
        ->call('save')
        ->assertHasNoErrors()
        ->call('create')
        ->set('form.name', 'Porcin')
        ->set('form.category', 'livestock')
        ->set('form.code', 'POR')
        ->call('save')
        ->assertHasErrors(['form.code' => 'prohibited']);
});
