<?php

namespace App\Services;

use App\Exceptions\Domain\EntityInUseException;
use App\Models\Incubator;
use App\Repositories\Contracts\IncubatorRepositoryInterface;
use Illuminate\Support\Facades\DB;

/**
 * Règles métier des couveuses.
 */
class IncubatorService
{
    public function __construct(
        private readonly IncubatorRepositoryInterface $incubators,
    ) {}

    /**
     * @param  array{name: string, capacity_eggs: int}  $data
     */
    public function create(array $data): Incubator
    {
        return $this->incubators->create(['name' => trim($data['name'])] + $data);
    }

    /**
     * @param  array{name: string, capacity_eggs: int}  $data
     */
    public function update(Incubator $incubator, array $data): Incubator
    {
        return $this->incubators->update($incubator, ['name' => trim($data['name'])] + $data);
    }

    /**
     * @throws EntityInUseException
     */
    public function archive(Incubator $incubator): void
    {
        DB::transaction(function () use ($incubator): void {
            if ($this->incubators->isInUse($incubator)) {
                throw EntityInUseException::for($incubator->name);
            }

            $this->incubators->delete($incubator);
        });
    }
}
