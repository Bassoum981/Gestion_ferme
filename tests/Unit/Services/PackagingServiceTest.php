<?php

use App\Exceptions\Domain\EntityInUseException;
use App\Exceptions\Domain\LockedAttributeException;
use App\Models\Packaging;
use App\Repositories\Contracts\PackagingRepositoryInterface;
use App\Repositories\Eloquent\EloquentPackagingRepository;
use App\Services\PackagingService;

function packagingInUse(): void
{
    $repository = Mockery::mock(EloquentPackagingRepository::class)->makePartial();
    $repository->shouldReceive('isInUse')->andReturnTrue();
    app()->instance(PackagingRepositoryInterface::class, $repository);
}

test('crée un conditionnement, nom nettoyé', function () {
    $packaging = app(PackagingService::class)->create(['name' => ' Barquette de 30 ', 'unit_quantity' => 30]);

    expect($packaging->name)->toBe('Barquette de 30')->and($packaging->unit_quantity)->toBe(30);
});

test('le nombre d\'unités est modifiable tant que le conditionnement est inutilisé', function () {
    $packaging = Packaging::factory()->create(['unit_quantity' => 30]);

    app(PackagingService::class)->update($packaging, ['name' => $packaging->name, 'unit_quantity' => 24]);

    expect($packaging->fresh()->unit_quantity)->toBe(24);
});

test('le nombre d\'unités est figé une fois le conditionnement utilisé', function () {
    $packaging = Packaging::factory()->create(['name' => 'Barquette de 30', 'unit_quantity' => 30]);
    packagingInUse();

    expect(fn () => app(PackagingService::class)->update($packaging, ['name' => 'Barquette de 30', 'unit_quantity' => 24]))
        ->toThrow(LockedAttributeException::class);

    expect($packaging->fresh()->unit_quantity)->toBe(30);
});

test('le nom reste modifiable même si le conditionnement est utilisé', function () {
    $packaging = Packaging::factory()->create(['name' => 'Barquette 30', 'unit_quantity' => 30]);
    packagingInUse();

    app(PackagingService::class)->update($packaging, ['name' => 'Barquette de 30 œufs', 'unit_quantity' => 30]);

    expect($packaging->fresh()->name)->toBe('Barquette de 30 œufs');
});

test('refuse d\'archiver un conditionnement utilisé', function () {
    $packaging = Packaging::factory()->create();
    packagingInUse();

    expect(fn () => app(PackagingService::class)->archive($packaging))->toThrow(EntityInUseException::class);
});
