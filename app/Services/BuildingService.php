<?php

namespace App\Services;

use App\Enums\BuildingType;
use App\Exceptions\Domain\EntityInUseException;
use App\Models\Building;
use App\Repositories\Contracts\BuildingRepositoryInterface;
use Illuminate\Support\Facades\DB;

/**
 * Règles métier des bâtiments.
 */
class BuildingService
{
    public function __construct(
        private readonly BuildingRepositoryInterface $buildings,
    ) {}

    /**
     * @param  array{name: string, type: BuildingType, capacity: ?int}  $data
     */
    public function create(array $data): Building
    {
        return $this->buildings->create($this->normalize($data));
    }

    /**
     * @param  array{name: string, type: BuildingType, capacity: ?int}  $data
     */
    public function update(Building $building, array $data): Building
    {
        return $this->buildings->update($building, $this->normalize($data));
    }

    /**
     * @throws EntityInUseException
     */
    public function archive(Building $building): void
    {
        DB::transaction(function () use ($building): void {
            if ($this->buildings->isInUse($building)) {
                throw EntityInUseException::for($building->name);
            }

            $this->buildings->delete($building);
        });
    }

    /**
     * @param  array{name: string, type: BuildingType, capacity: ?int}  $data
     * @return array{name: string, type: BuildingType, capacity: ?int}
     */
    private function normalize(array $data): array
    {
        $data['name'] = trim($data['name']);

        return $data;
    }
}
