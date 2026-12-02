<?php

use App\Enums\SpeciesCategory;
use App\Exceptions\Domain\EntityInUseException;
use App\Models\Species;
use App\Models\User;
use App\Repositories\Contracts\SpeciesRepositoryInterface;
use App\Repositories\Eloquent\EloquentSpeciesRepository;
use App\Services\SpeciesService;

/**
 * @return array{name: string, code: ?string, category: SpeciesCategory, incubation_days: ?int, laying_start_weeks: ?int, is_active: bool}
 */
function speciesData(array $overrides = []): array
{
    return array_merge([
        'name' => 'Caille',
        'code' => 'cai',
        'category' => SpeciesCategory::Poultry,
        'incubation_days' => 17,
        'laying_start_weeks' => 6,
        'is_active' => true,
    ], $overrides);
}

test('crée une volaille avec ses données d\'incubation, nom nettoyé', function () {
    $species = app(SpeciesService::class)->create(speciesData(['name' => '  Caille  ']));

    expect($species->name)->toBe('Caille')
        ->and($species->code)->toBe('CAI')
        ->and($species->incubation_days)->toBe(17)
        ->and($species->canBeIncubated())->toBeTrue();
});

test('efface incubation et ponte pour un ruminant, même si elles sont fournies', function () {
    $species = app(SpeciesService::class)->create(speciesData([
        'name' => 'Bovin',
        'category' => SpeciesCategory::Livestock,
    ]));

    expect($species->code)->toBeNull()
        ->and($species->incubation_days)->toBeNull()
        ->and($species->laying_start_weeks)->toBeNull()
        ->and($species->canBeIncubated())->toBeFalse();
});

test('une volaille sans durée d\'incubation ne peut pas être mise en couveuse (règle 7)', function () {
    $species = app(SpeciesService::class)->create(speciesData(['incubation_days' => null]));

    expect($species->canBeIncubated())->toBeFalse();
});

test('renseigne created_by avec l\'utilisateur connecté', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $species = app(SpeciesService::class)->create(speciesData());

    expect($species->created_by)->toBe($admin->id);
});

test('archive une espèce inutilisée (soft delete)', function () {
    $species = Species::factory()->create();

    app(SpeciesService::class)->archive($species);

    expect(Species::find($species->id))->toBeNull()
        ->and(Species::withTrashed()->find($species->id))->not->toBeNull();
});

test('refuse d\'archiver une espèce utilisée', function () {
    $species = Species::factory()->create(['name' => 'Caille']);

    $repository = Mockery::mock(EloquentSpeciesRepository::class)->makePartial();
    $repository->shouldReceive('isInUse')->andReturnTrue();
    app()->instance(SpeciesRepositoryInterface::class, $repository);

    expect(fn () => app(SpeciesService::class)->archive($species))
        ->toThrow(EntityInUseException::class, '« Caille » est utilisé');

    expect(Species::find($species->id))->not->toBeNull();
});
