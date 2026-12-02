<?php

use App\Enums\BuildingType;
use App\Exceptions\Domain\EntityInUseException;
use App\Models\Building;
use App\Repositories\Contracts\BuildingRepositoryInterface;
use App\Repositories\Eloquent\EloquentBuildingRepository;
use App\Services\BuildingService;

test('crée un bâtiment, nom nettoyé', function () {
    $building = app(BuildingService::class)->create([
        'name' => '  Poulailler A  ',
        'type' => BuildingType::PoultryHouse,
        'capacity' => 800,
    ]);

    expect($building->name)->toBe('Poulailler A')
        ->and($building->type)->toBe(BuildingType::PoultryHouse)
        ->and($building->capacity)->toBe(800);
});

test('archive un bâtiment inutilisé', function () {
    $building = Building::factory()->create();

    app(BuildingService::class)->archive($building);

    expect($building->fresh()->trashed())->toBeTrue();
});

test('refuse d\'archiver un bâtiment utilisé', function () {
    $building = Building::factory()->create(['name' => 'Bergerie']);

    $repository = Mockery::mock(EloquentBuildingRepository::class)->makePartial();
    $repository->shouldReceive('isInUse')->andReturnTrue();
    app()->instance(BuildingRepositoryInterface::class, $repository);

    expect(fn () => app(BuildingService::class)->archive($building))->toThrow(EntityInUseException::class);
    expect($building->fresh()->trashed())->toBeFalse();
});
