<?php

namespace App\Services;

use App\Exceptions\Domain\EntityInUseException;
use App\Exceptions\Domain\LockedAttributeException;
use App\Models\Packaging;
use App\Repositories\Contracts\PackagingRepositoryInterface;
use Illuminate\Support\Facades\DB;

/**
 * Règles métier des conditionnements.
 */
class PackagingService
{
    public function __construct(
        private readonly PackagingRepositoryInterface $packagings,
    ) {}

    /**
     * @param  array{name: string, unit_quantity: int}  $data
     */
    public function create(array $data): Packaging
    {
        return $this->packagings->create(['name' => trim($data['name'])] + $data);
    }

    /**
     * Le nombre d'unités est figé dès que le conditionnement est utilisé : le modifier
     * fausserait les conversions de stock passées (N conditionnements × unit_quantity).
     *
     * @param  array{name: string, unit_quantity: int}  $data
     *
     * @throws LockedAttributeException
     */
    public function update(Packaging $packaging, array $data): Packaging
    {
        return DB::transaction(function () use ($packaging, $data): Packaging {
            if ($data['unit_quantity'] !== $packaging->unit_quantity && $this->packagings->isInUse($packaging)) {
                throw LockedAttributeException::packagingQuantity($packaging->name);
            }

            return $this->packagings->update($packaging, ['name' => trim($data['name'])] + $data);
        });
    }

    /**
     * @throws EntityInUseException
     */
    public function archive(Packaging $packaging): void
    {
        DB::transaction(function () use ($packaging): void {
            if ($this->packagings->isInUse($packaging)) {
                throw EntityInUseException::for($packaging->name);
            }

            $this->packagings->delete($packaging);
        });
    }
}
