<?php

use App\Enums\AnimalEventType;
use App\Enums\AnimalStatus;
use App\Livewire\Livestock\AnimalShow;
use App\Models\Animal;
use App\Models\AnimalEvent;
use App\Models\Herd;
use App\Models\User;
use App\Policies\AnimalEventPolicy;
use App\Policies\AnimalPolicy;
use App\Policies\HerdPolicy;
use App\Services\AnimalService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

test('les policies des ruminants sont enregistrées', function () {
    expect(Gate::getPolicyFor(Herd::class))->toBeInstanceOf(HerdPolicy::class)
        ->and(Gate::getPolicyFor(Animal::class))->toBeInstanceOf(AnimalPolicy::class)
        ->and(Gate::getPolicyFor(AnimalEvent::class))->toBeInstanceOf(AnimalEventPolicy::class);
});

test('la fiche est visible des trois rôles ; le prix d\'achat seulement de l\'admin', function () {
    $animal = Animal::factory()->create(['tag_number' => 'ML-0001', 'purchase_price' => 987654]);

    $this->actingAs(User::factory()->admin()->create());
    $this->get(route('livestock.animals.show', $animal))->assertOk()->assertSee('987 654');

    foreach (['worker', 'seller'] as $role) {
        $this->actingAs(User::factory()->{$role}()->create());
        $this->get(route('livestock.animals.show', $animal))->assertOk()->assertSee($animal->tag_number)->assertDontSee('987 654')->assertDontSee('987654');
    }

    $this->get(route('livestock.animals.show', ['animal' => 999999]))->assertNotFound();
});

test('l\'ouvrier saisit une pesée puis un soin', function () {
    $animal = Animal::factory()->create();
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(AnimalShow::class, ['animal' => $animal->id])
        ->call('newEvent', 'weighing')
        ->set('event.value', '312.5')
        ->call('saveEvent')
        ->assertHasNoErrors()
        ->call('newEvent', 'care')
        ->set('event.type', 'treatment')
        ->call('saveEvent')
        ->assertHasErrors(['event.details' => 'required'])
        ->set('event.details', 'Ivermectine')
        ->call('saveEvent')
        ->assertHasNoErrors()
        ->assertSet('showEventForm', false);

    expect($animal->events()->orderBy('id')->pluck('type')->all())->toBe([AnimalEventType::Weighing, AnimalEventType::Treatment])
        ->and($animal->events()->first()->value)->toBe(312.5);
});

test('le type d\'une pesée ou d\'une note est imposé côté serveur', function () {
    $animal = Animal::factory()->create();
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(AnimalShow::class, ['animal' => $animal->id])
        ->call('newEvent', 'note')
        ->set('event.type', 'death')
        ->set('event.details', 'RAS')
        ->call('saveEvent')
        ->assertHasNoErrors();

    expect($animal->fresh()->status)->toBe(AnimalStatus::Active)
        ->and($animal->events()->sole()->type)->toBe(AnimalEventType::Note);
});

test('naissance sur une femelle : fiche du petit créée', function () {
    $mother = Animal::factory()->create();
    $father = Animal::factory()->male()->create(['herd_id' => $mother->herd_id]);
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(AnimalShow::class, ['animal' => $mother->id])
        ->call('newEvent', 'birth')
        ->set('event.tag_number', 'veau-1')
        ->set('event.sex', 'male')
        ->set('event.father_id', $father->id)
        ->call('saveEvent')
        ->assertHasNoErrors();

    $calf = Animal::where('tag_number', 'VEAU-1')->sole();
    expect($calf->mother_id)->toBe($mother->id)
        ->and($calf->father_id)->toBe($father->id);
});

test('transfert et sortie depuis la fiche', function () {
    $herd = Herd::factory()->create();
    $other = Herd::factory()->create(['species_id' => $herd->species_id]);
    $animal = Animal::factory()->for($herd)->create();
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(AnimalShow::class, ['animal' => $animal->id])
        ->call('newEvent', 'transfer')
        ->assertSet('event.to_herd_id', $other->id)
        ->call('saveEvent')
        ->assertHasNoErrors()
        ->call('newEvent', 'exit')
        ->set('event.type', 'slaughter')
        ->call('saveEvent')
        ->assertHasNoErrors();

    $animal->refresh();
    expect($animal->herd_id)->toBe($other->id)
        ->and($animal->status)->toBe(AnimalStatus::Slaughtered);

    Livewire::test(AnimalShow::class, ['animal' => $animal->id])
        ->call('newEvent', 'weighing')
        ->set('event.value', '300')
        ->call('saveEvent')
        ->assertHasErrors(['event.base']);
});

test('le vendeur ne saisit rien', function () {
    $animal = Animal::factory()->create();
    $this->actingAs(User::factory()->seller()->create());

    Livewire::test(AnimalShow::class, ['animal' => $animal->id])->call('newEvent', 'weighing')->assertForbidden();
});

test('correction : l\'ouvrier sur sa saisie du jour seulement ; annuler une mort est réservé à l\'admin', function () {
    $animal = Animal::factory()->create();
    $worker = User::factory()->worker()->create();
    $this->actingAs($worker);
    $weighing = app(AnimalService::class)->recordEvent($animal, ['type' => AnimalEventType::Weighing, 'date' => CarbonImmutable::today(), 'value' => 300.0, 'details' => null]);

    Livewire::test(AnimalShow::class, ['animal' => $animal->id])
        ->call('editEvent', $weighing->id)
        ->set('event.value', '305')
        ->call('saveEvent')
        ->assertHasNoErrors();
    expect($weighing->fresh()->value)->toBe(305.0);

    $this->actingAs(User::factory()->worker()->create());
    Livewire::test(AnimalShow::class, ['animal' => $animal->id])->call('editEvent', $weighing->id)->assertForbidden();

    $this->actingAs($worker);
    $death = app(AnimalService::class)->recordEvent($animal, ['type' => AnimalEventType::Death, 'date' => CarbonImmutable::today(), 'value' => null, 'details' => null]);
    Livewire::test(AnimalShow::class, ['animal' => $animal->id])->call('deleteEvent', $death->id)->assertForbidden();

    $this->actingAs(User::factory()->admin()->create());
    Livewire::test(AnimalShow::class, ['animal' => $animal->id])->call('deleteEvent', $death->id);
    expect($animal->fresh()->status)->toBe(AnimalStatus::Active);
});

test('un événement d\'un autre animal renvoie 404', function () {
    $animal = Animal::factory()->create();
    $foreign = AnimalEvent::factory()->create();
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(AnimalShow::class, ['animal' => $animal->id])->call('editEvent', $foreign->id)->assertNotFound();
    Livewire::test(AnimalShow::class, ['animal' => $animal->id])->call('deleteEvent', $foreign->id)->assertNotFound();
});

test('un geste inconnu renvoie 404 ; geste et identifiants sont verrouillés', function () {
    $animal = Animal::factory()->create();
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(AnimalShow::class, ['animal' => $animal->id])->call('newEvent', 'edit')->assertNotFound();

    expect(fn () => Livewire::test(AnimalShow::class, ['animal' => $animal->id])->set('eventKind', 'birth'))
        ->toThrow(CannotUpdateLockedPropertyException::class)
        ->and(fn () => Livewire::test(AnimalShow::class, ['animal' => $animal->id])->set('animalId', 1))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});

test('l\'admin modifie la fiche ; ouvrier et vendeur ne le peuvent pas', function () {
    $animal = Animal::factory()->create(['purchase_price' => 1000]);

    foreach (['worker', 'seller'] as $role) {
        $this->actingAs(User::factory()->{$role}()->create());
        Livewire::test(AnimalShow::class, ['animal' => $animal->id])->call('editAnimal')->assertForbidden();
        Livewire::test(AnimalShow::class, ['animal' => $animal->id])->call('saveAnimal')->assertForbidden();
        Livewire::test(AnimalShow::class, ['animal' => $animal->id])->call('archiveAnimal')->assertForbidden();
    }

    $this->actingAs(User::factory()->admin()->create());
    Livewire::test(AnimalShow::class, ['animal' => $animal->id])
        ->call('editAnimal')
        ->assertSet('form.purchase_price', 1000)
        ->set('form.name', 'Bella')
        ->set('form.purchase_price', '2000')
        ->call('saveAnimal')
        ->assertHasNoErrors();

    expect($animal->fresh()->name)->toBe('Bella')
        ->and($animal->fresh()->purchase_price)->toBe(2000);
});

test('l\'admin archive une fiche vierge', function () {
    $animal = Animal::factory()->create();
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(AnimalShow::class, ['animal' => $animal->id])
        ->call('archiveAnimal')
        ->assertRedirect(route('livestock.animals.index'));

    expect($animal->fresh()->trashed())->toBeTrue();
});
