<?php

use App\Enums\AnimalEventType;
use App\Enums\AnimalOrigin;
use App\Enums\AnimalStatus;
use App\Enums\Sex;
use App\Exceptions\Domain\EntityInUseException;
use App\Exceptions\Domain\LivestockRuleException;
use App\Models\Animal;
use App\Models\AnimalEvent;
use App\Models\Herd;
use App\Models\Species;
use App\Models\User;
use App\Services\AnimalService;
use App\Services\BuildingService;
use App\Services\HerdService;
use App\Services\SpeciesService;
use Carbon\CarbonImmutable;

function animals(): AnimalService
{
    return app(AnimalService::class);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array{tag_number: string, name: ?string, herd_id: int, sex: Sex, breed: ?string, birth_date: ?CarbonImmutable, origin: AnimalOrigin, purchase_date: ?CarbonImmutable, purchase_price: ?int, mother_id: ?int, father_id: ?int}
 */
function animalData(Herd $herd, array $overrides = []): array
{
    return $overrides + [
        'tag_number' => 'ml-'.fake()->unique()->numerify('####'),
        'name' => null,
        'herd_id' => $herd->id,
        'sex' => Sex::Female,
        'breed' => 'Zébu',
        'birth_date' => CarbonImmutable::today()->subYears(3),
        'origin' => AnimalOrigin::Purchase,
        'purchase_date' => CarbonImmutable::today()->subYear(),
        'purchase_price' => 300000,
        'mother_id' => null,
        'father_id' => null,
    ];
}

/**
 * @return array{type: AnimalEventType, date: CarbonImmutable, value: ?float, details: ?string}
 */
function eventData(AnimalEventType $type, ?float $value = null, ?string $details = null, ?CarbonImmutable $date = null): array
{
    return ['type' => $type, 'date' => $date ?? CarbonImmutable::today(), 'value' => $value, 'details' => $details];
}

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

test('une fiche prend l\'espèce du cheptel, un n° de boucle normalisé et unique (archives comprises)', function () {
    $herd = Herd::factory()->create();

    $cow = animals()->create(animalData($herd, ['tag_number' => '  ml-0001 ']));

    expect($cow->tag_number)->toBe('ML-0001')
        ->and($cow->species_id)->toBe($herd->species_id)
        ->and($cow->herd_id)->toBe($herd->id)
        ->and($cow->status)->toBe(AnimalStatus::Active);

    animals()->archive($cow);
    expect(fn () => animals()->create(animalData($herd, ['tag_number' => 'ML-0001'])))->toThrow(LivestockRuleException::class);
});

test('date et prix d\'achat sont effacés pour un animal né à la ferme', function () {
    $animal = animals()->create(animalData(Herd::factory()->create(), ['origin' => AnimalOrigin::BornOnFarm, 'purchase_price' => 1000]));

    expect($animal->purchase_price)->toBeNull()
        ->and($animal->purchase_date)->toBeNull()
        ->and($animal->toArray())->not->toHaveKey('purchase_price');
});

test('acheté : date d\'achat obligatoire, naissance facultative mais antérieure à l\'achat', function () {
    $herd = Herd::factory()->create();

    $animal = animals()->create(animalData($herd, ['birth_date' => null]));
    expect($animal->birth_date)->toBeNull()
        ->and($animal->purchase_date->toDateString())->toBe(CarbonImmutable::today()->subYear()->toDateString());

    expect(fn () => animals()->create(animalData($herd, ['purchase_date' => null])))->toThrow(LivestockRuleException::class, "date d'achat est obligatoire")
        ->and(fn () => animals()->create(animalData($herd, ['purchase_date' => CarbonImmutable::tomorrow()])))->toThrow(LivestockRuleException::class)
        ->and(fn () => animals()->create(animalData($herd, ['birth_date' => CarbonImmutable::today(), 'purchase_date' => CarbonImmutable::yesterday()])))->toThrow(LivestockRuleException::class);
});

test('né à la ferme : date de naissance obligatoire', function () {
    expect(fn () => animals()->create(animalData(Herd::factory()->create(), ['origin' => AnimalOrigin::BornOnFarm, 'birth_date' => null])))
        ->toThrow(LivestockRuleException::class, 'naissance est obligatoire');
});

test('aucun événement avant la date d\'achat', function () {
    $animal = Animal::factory()->create(['birth_date' => null, 'purchase_date' => CarbonImmutable::today()->subMonth()->toDateString()]);

    expect(fn () => animals()->recordEvent($animal, eventData(AnimalEventType::Weighing, 250, null, CarbonImmutable::today()->subMonths(2))))
        ->toThrow(LivestockRuleException::class, "l'arrivée de l'animal");

    animals()->recordEvent($animal, eventData(AnimalEventType::Weighing, 250, null, CarbonImmutable::today()->subWeek()));
    expect($animal->events()->count())->toBe(1);
});

test('les parents doivent être de la même espèce et du bon sexe', function () {
    $herd = Herd::factory()->create();
    $mother = Animal::factory()->for($herd)->create();
    $father = Animal::factory()->for($herd)->male()->create();
    $otherSpecies = Animal::factory()->create();

    $calf = animals()->create(animalData($herd, ['mother_id' => $mother->id, 'father_id' => $father->id]));
    expect($calf->mother_id)->toBe($mother->id);

    expect(fn () => animals()->create(animalData($herd, ['mother_id' => $father->id])))->toThrow(LivestockRuleException::class)
        ->and(fn () => animals()->create(animalData($herd, ['father_id' => $mother->id])))->toThrow(LivestockRuleException::class)
        ->and(fn () => animals()->create(animalData($herd, ['mother_id' => $otherSpecies->id])))->toThrow(LivestockRuleException::class);
});

test('modification : pas de parent issu de l\'animal, sexe figé s\'il a des petits', function () {
    $herd = Herd::factory()->create();
    $mother = Animal::factory()->for($herd)->create();
    $calf = Animal::factory()->for($herd)->create(['mother_id' => $mother->id]);

    $data = fn (array $overrides) => array_diff_key(animalData($herd, $overrides + ['tag_number' => $mother->tag_number]), ['herd_id' => 1]);

    expect(fn () => animals()->update($mother, $data(['mother_id' => $calf->id])))->toThrow(LivestockRuleException::class)
        ->and(fn () => animals()->update($mother, $data(['sex' => Sex::Male])))->toThrow(LivestockRuleException::class)
        ->and(fn () => animals()->update($mother, $data(['tag_number' => $calf->tag_number])))->toThrow(LivestockRuleException::class);

    animals()->update($mother, $data(['name' => 'Fanta']));
    expect($mother->fresh()->name)->toBe('Fanta');
});

test('pesée, vaccination, traitement, note : contenu obligatoire', function () {
    $animal = Animal::factory()->create();

    expect(fn () => animals()->recordEvent($animal, eventData(AnimalEventType::Weighing)))->toThrow(LivestockRuleException::class)
        ->and(fn () => animals()->recordEvent($animal, eventData(AnimalEventType::Weighing, 0)))->toThrow(LivestockRuleException::class)
        ->and(fn () => animals()->recordEvent($animal, eventData(AnimalEventType::Vaccination, null, ' ')))->toThrow(LivestockRuleException::class);

    $weighing = animals()->recordEvent($animal, eventData(AnimalEventType::Weighing, 312.5));
    $vaccine = animals()->recordEvent($animal, eventData(AnimalEventType::Vaccination, 99, 'Pasteurellose'));

    expect($weighing->value)->toBe(312.5)
        ->and($vaccine->value)->toBeNull()
        ->and($animal->events()->count())->toBe(2);
});

test('la date d\'un événement est entre la naissance et aujourd\'hui', function () {
    $animal = Animal::factory()->create([
        'origin' => AnimalOrigin::BornOnFarm,
        'purchase_date' => null,
        'birth_date' => CarbonImmutable::today()->subMonth()->toDateString(),
    ]);

    expect(fn () => animals()->recordEvent($animal, eventData(AnimalEventType::Note, null, 'x', CarbonImmutable::today()->subMonths(2))))->toThrow(LivestockRuleException::class)
        ->and(fn () => animals()->recordEvent($animal, eventData(AnimalEventType::Note, null, 'x', CarbonImmutable::tomorrow())))->toThrow(LivestockRuleException::class);
});

test('mort et abattage closent la fiche ; un animal sorti ne reçoit plus d\'événement (règle 6)', function (AnimalEventType $type, AnimalStatus $status) {
    $animal = Animal::factory()->create();
    $date = CarbonImmutable::today()->subDay();

    animals()->recordEvent($animal, eventData($type, null, null, $date));

    $animal->refresh();
    expect($animal->status)->toBe($status)
        ->and($animal->exit_date->toDateString())->toBe($date->toDateString())
        ->and(fn () => animals()->recordEvent($animal, eventData(AnimalEventType::Weighing, 300)))->toThrow(LivestockRuleException::class);
})->with([
    'mort' => [AnimalEventType::Death, AnimalStatus::Dead],
    'abattage' => [AnimalEventType::Slaughter, AnimalStatus::Slaughtered],
]);

test('un animal vendu ne reçoit plus d\'événement', function () {
    $animal = Animal::factory()->status(AnimalStatus::Sold)->create();

    expect(fn () => animals()->recordEvent($animal, eventData(AnimalEventType::Note, null, 'x')))->toThrow(LivestockRuleException::class);
});

test('naissance et transfert ne passent pas par recordEvent', function (AnimalEventType $type) {
    expect(fn () => animals()->recordEvent(Animal::factory()->create(), eventData($type, null, 'x')))->toThrow(LivestockRuleException::class);
})->with([AnimalEventType::Birth, AnimalEventType::Transfer]);

test('la naissance crée la fiche du petit dans le cheptel de la mère', function () {
    $herd = Herd::factory()->create();
    $mother = Animal::factory()->for($herd)->create(['breed' => 'Zébu']);
    $father = Animal::factory()->for($herd)->male()->create();
    $date = CarbonImmutable::today()->subDays(2);

    $calf = animals()->recordBirth($mother, [
        'date' => $date, 'tag_number' => 'ml-9001', 'name' => null, 'sex' => Sex::Male,
        'breed' => null, 'father_id' => $father->id, 'details' => 'Mise bas sans aide',
    ]);

    $event = $mother->events()->sole();
    expect($calf->tag_number)->toBe('ML-9001')
        ->and($calf->mother_id)->toBe($mother->id)
        ->and($calf->father_id)->toBe($father->id)
        ->and($calf->herd_id)->toBe($herd->id)
        ->and($calf->species_id)->toBe($mother->species_id)
        ->and($calf->breed)->toBe('Zébu')
        ->and($calf->origin)->toBe(AnimalOrigin::BornOnFarm)
        ->and($calf->birth_date->toDateString())->toBe($date->toDateString())
        ->and($event->type)->toBe(AnimalEventType::Birth)
        ->and($event->offspring_id)->toBe($calf->id);
});

test('seule une femelle présente peut avoir une naissance, avec un n° de boucle libre', function () {
    $herd = Herd::factory()->create();
    $male = Animal::factory()->for($herd)->male()->create();
    $female = Animal::factory()->for($herd)->create();
    $birth = fn (Animal $mother, string $tag) => animals()->recordBirth($mother, [
        'date' => CarbonImmutable::today(), 'tag_number' => $tag, 'name' => null, 'sex' => Sex::Female,
        'breed' => null, 'father_id' => null, 'details' => null,
    ]);

    expect(fn () => $birth($male, 'NEW-1'))->toThrow(LivestockRuleException::class)
        ->and(fn () => $birth($female, $male->tag_number))->toThrow(LivestockRuleException::class)
        ->and(Animal::count())->toBe(2);
});

test('le transfert change le cheptel (même espèce, autre cheptel) ; son annulation le rétablit', function () {
    $from = Herd::factory()->create();
    $to = Herd::factory()->create(['species_id' => $from->species_id]);
    $otherSpecies = Herd::factory()->create();
    $animal = Animal::factory()->for($from)->create();

    expect(fn () => animals()->transfer($animal, $from->id, CarbonImmutable::today(), null))->toThrow(LivestockRuleException::class)
        ->and(fn () => animals()->transfer($animal, $otherSpecies->id, CarbonImmutable::today(), null))->toThrow(LivestockRuleException::class);

    $event = animals()->transfer($animal, $to->id, CarbonImmutable::today(), 'Pâturage');
    expect($animal->fresh()->herd_id)->toBe($to->id)
        ->and($event->from_herd_id)->toBe($from->id);

    animals()->deleteEvent($event);
    expect($animal->fresh()->herd_id)->toBe($from->id)
        ->and(AnimalEvent::find($event->id))->toBeNull();
});

test('seul le dernier transfert s\'annule', function () {
    $a = Herd::factory()->create();
    $b = Herd::factory()->create(['species_id' => $a->species_id]);
    $animal = Animal::factory()->for($a)->create();

    $first = animals()->transfer($animal, $b->id, CarbonImmutable::today()->subDay(), null);
    animals()->transfer($animal, $a->id, CarbonImmutable::today(), null);

    expect(fn () => animals()->deleteEvent($first))->toThrow(LivestockRuleException::class);
});

test('annuler une mort réactive l\'animal', function () {
    $animal = Animal::factory()->create();
    $event = animals()->recordEvent($animal, eventData(AnimalEventType::Death, null, 'Maladie'));

    animals()->deleteEvent($event);

    $animal->refresh();
    expect($animal->status)->toBe(AnimalStatus::Active)
        ->and($animal->exit_date)->toBeNull();
});

test('annuler une naissance archive la fiche vierge du petit, refusé s\'il a des événements', function () {
    $mother = Animal::factory()->create();
    $birth = fn (string $tag) => animals()->recordBirth($mother, [
        'date' => CarbonImmutable::today(), 'tag_number' => $tag, 'name' => null, 'sex' => Sex::Female,
        'breed' => null, 'father_id' => null, 'details' => null,
    ]);

    $calf = $birth('C-1');
    animals()->deleteEvent($mother->events()->sole());
    expect(Animal::find($calf->id))->toBeNull()
        ->and(Animal::withTrashed()->find($calf->id))->not->toBeNull();

    $calf2 = $birth('C-2');
    animals()->recordEvent($calf2, eventData(AnimalEventType::Weighing, 25));
    expect(fn () => animals()->deleteEvent($mother->events()->sole()))->toThrow(LivestockRuleException::class);
});

test('corriger la date d\'une sortie ou d\'une naissance met la fiche à jour', function () {
    $animal = Animal::factory()->create();
    $death = animals()->recordEvent($animal, eventData(AnimalEventType::Death, null, null));
    animals()->updateEvent($death, ['date' => CarbonImmutable::today()->subDays(3), 'value' => null, 'details' => 'Météorisation']);

    expect($animal->fresh()->exit_date->toDateString())->toBe(CarbonImmutable::today()->subDays(3)->toDateString())
        ->and($death->fresh()->details)->toBe('Météorisation');

    $mother = Animal::factory()->create();
    $calf = animals()->recordBirth($mother, [
        'date' => CarbonImmutable::today(), 'tag_number' => 'C-9', 'name' => null, 'sex' => Sex::Male,
        'breed' => null, 'father_id' => null, 'details' => null,
    ]);
    animals()->updateEvent($mother->events()->sole(), ['date' => CarbonImmutable::today()->subDay(), 'value' => null, 'details' => null]);
    expect($calf->fresh()->birth_date->toDateString())->toBe(CarbonImmutable::today()->subDay()->toDateString());
});

test('GMQ entre la première et la dernière pesée', function () {
    $animal = Animal::factory()->create();
    animals()->recordEvent($animal, eventData(AnimalEventType::Weighing, 200, null, CarbonImmutable::today()->subDays(100)));
    animals()->recordEvent($animal, eventData(AnimalEventType::Weighing, 230, null, CarbonImmutable::today()->subDays(50)));
    animals()->recordEvent($animal, eventData(AnimalEventType::Weighing, 280, null, CarbonImmutable::today()));

    expect(animals()->averageDailyGain($animal->events()->get()))->toBe(0.8)
        ->and(animals()->averageDailyGain([]))->toBeNull();
});

test('archivage : animal avec événements ou cheptel / bâtiment / espèce utilisés refusés', function () {
    $herd = Herd::factory()->create();
    $animal = Animal::factory()->for($herd)->create();
    animals()->recordEvent($animal, eventData(AnimalEventType::Note, null, 'x'));

    expect(fn () => animals()->archive($animal))->toThrow(EntityInUseException::class)
        ->and(fn () => app(HerdService::class)->archive($herd))->toThrow(EntityInUseException::class)
        ->and(fn () => app(BuildingService::class)->archive($herd->building))->toThrow(EntityInUseException::class)
        ->and(fn () => app(SpeciesService::class)->archive($herd->species))->toThrow(EntityInUseException::class);
});

test('cheptel : espèce de ruminant active, figée une fois utilisé', function () {
    $poultry = Species::factory()->create();
    $herd = Herd::factory()->create();
    $otherCattle = Species::factory()->livestock()->create();
    $data = fn (int $speciesId) => ['name' => ' Parc nord ', 'species_id' => $speciesId, 'building_id' => $herd->building_id, 'notes' => null];

    expect(fn () => app(HerdService::class)->create($data($poultry->id)))->toThrow(LivestockRuleException::class);

    app(HerdService::class)->update($herd, $data($otherCattle->id));
    expect($herd->fresh()->name)->toBe('Parc nord');

    Animal::factory()->for($herd)->create();
    expect(fn () => app(HerdService::class)->update($herd->fresh(), $data(Species::factory()->livestock()->create()->id)))
        ->toThrow(LivestockRuleException::class);
});
