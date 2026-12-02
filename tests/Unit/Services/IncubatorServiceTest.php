<?php

use App\Exceptions\Domain\EntityInUseException;
use App\Models\Incubator;
use App\Repositories\Contracts\IncubatorRepositoryInterface;
use App\Repositories\Eloquent\EloquentIncubatorRepository;
use App\Services\IncubatorService;

test('crée une couveuse, nom nettoyé', function () {
    $incubator = app(IncubatorService::class)->create(['name' => ' Couveuse 1 ', 'capacity_eggs' => 264]);

    expect($incubator->name)->toBe('Couveuse 1')->and($incubator->capacity_eggs)->toBe(264);
});

test('refuse d\'archiver une couveuse utilisée', function () {
    $incubator = Incubator::factory()->create();

    $repository = Mockery::mock(EloquentIncubatorRepository::class)->makePartial();
    $repository->shouldReceive('isInUse')->andReturnTrue();
    app()->instance(IncubatorRepositoryInterface::class, $repository);

    expect(fn () => app(IncubatorService::class)->archive($incubator))->toThrow(EntityInUseException::class);
    expect($incubator->fresh()->trashed())->toBeFalse();
});
