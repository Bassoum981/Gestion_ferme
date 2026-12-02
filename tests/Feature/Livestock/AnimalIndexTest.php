<?php

use App\Enums\AnimalStatus;
use App\Livewire\Livestock\AnimalIndex;
use App\Models\Animal;
use App\Models\Herd;
use App\Models\User;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

test('la liste est visible des trois rôles, refusée aux invités', function (string $role) {
    $animal = Animal::factory()->create();
    $this->actingAs(User::factory()->{$role}()->create());

    $this->get(route('livestock.animals.index'))->assertOk()->assertSee($animal->tag_number);
})->with(['admin', 'worker', 'seller']);

test('un invité est renvoyé vers la connexion', function () {
    $this->get(route('livestock.animals.index'))->assertRedirect(route('login'));
});

test('filtres : statut, cheptel, recherche', function () {
    $herd = Herd::factory()->create();
    $present = Animal::factory()->for($herd)->create(['tag_number' => 'ML-100', 'name' => 'Fanta']);
    $dead = Animal::factory()->for($herd)->status(AnimalStatus::Dead)->create(['tag_number' => 'ML-200']);
    $elsewhere = Animal::factory()->create(['tag_number' => 'ML-300']);
    $this->actingAs(User::factory()->worker()->create());

    $ids = fn ($component) => $component->instance()->animals->modelKeys();
    $component = Livewire::test(AnimalIndex::class);

    expect($ids($component))->toEqualCanonicalizing([$present->id, $elsewhere->id]);
    expect($ids($component->set('status', '')->set('herdFilter', $herd->id)))->toEqualCanonicalizing([$present->id, $dead->id]);
    expect($ids($component->set('search', 'fanta')))->toBe([$present->id]);
    expect($ids($component->set('search', '%')))->toBe([]);
});

test('l\'admin crée une fiche : espèce du cheptel, redirection vers la fiche', function () {
    $herd = Herd::factory()->create();
    $this->actingAs(User::factory()->admin()->create());

    $component = Livewire::test(AnimalIndex::class)
        ->call('create')
        ->set('form.herd_id', $herd->id)
        ->set('form.tag_number', 'ml-501')
        ->set('form.sex', 'male')
        ->set('form.origin', 'purchase')
        ->set('form.purchase_date', CarbonImmutable::today()->subMonth()->toDateString())
        ->set('form.purchase_price', '350000')
        ->call('save')
        ->assertHasNoErrors();

    $animal = Animal::sole();
    $component->assertRedirect(route('livestock.animals.show', $animal));
    expect($animal->tag_number)->toBe('ML-501')
        ->and($animal->birth_date)->toBeNull()
        ->and($animal->purchase_date->toDateString())->toBe(CarbonImmutable::today()->subMonth()->toDateString())
        ->and($animal->species_id)->toBe($herd->species_id)
        ->and($animal->purchase_price)->toBe(350000);
});

test('le formulaire demande la date d\'achat pour un achat, la naissance pour un animal né à la ferme', function () {
    $herd = Herd::factory()->create();
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(AnimalIndex::class)
        ->call('create')
        ->assertSee("Date d'achat")
        ->assertSee('Date de naissance (si connue)')
        ->set('form.herd_id', $herd->id)
        ->set('form.tag_number', 'ML-777')
        ->call('save')
        ->assertHasErrors(['form.purchase_date' => 'required'])
        ->assertHasNoErrors(['form.birth_date'])
        ->set('form.origin', 'born_on_farm')
        ->assertDontSee("Date d'achat")
        ->call('save')
        ->assertHasErrors(['form.birth_date' => 'required']);

    expect(Animal::count())->toBe(0);
});

test('n° de boucle déjà pris ou invalide : erreur', function () {
    $existing = Animal::factory()->create(['tag_number' => 'ML-1']);
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(AnimalIndex::class)
        ->call('create')
        ->set('form.herd_id', $existing->herd_id)
        ->set('form.purchase_date', CarbonImmutable::today()->toDateString())
        ->set('form.tag_number', 'ml-1')
        ->call('save')
        ->assertHasErrors(['form.tag_number'])
        ->set('form.tag_number', '<script>')
        ->call('save')
        ->assertHasErrors(['form.tag_number' => 'regex']);

    expect(Animal::count())->toBe(1);
});

test('ouvrier et vendeur ne créent pas de fiche', function (string $role) {
    $this->actingAs(User::factory()->{$role}()->create());

    Livewire::test(AnimalIndex::class)->call('create')->assertForbidden();
})->with(['worker', 'seller']);
