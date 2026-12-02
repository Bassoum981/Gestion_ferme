<?php

namespace App\Services;

use App\Enums\SpeciesCategory;
use App\Exceptions\Domain\EntityInUseException;
use App\Exceptions\Domain\LivestockRuleException;
use App\Models\Herd;
use App\Repositories\Contracts\HerdRepositoryInterface;
use App\Repositories\Contracts\SpeciesRepositoryInterface;
use Illuminate\Support\Facades\DB;

/**
 * Cheptels de ruminants : une espèce de ruminant active, un bâtiment / parc.
 */
class HerdService
{
    public function __construct(
        private readonly HerdRepositoryInterface $herds,
        private readonly SpeciesRepositoryInterface $species,
    ) {}

    /**
     * @param  array{name: string, species_id: int, building_id: int, notes: ?string}  $data
     *
     * @throws LivestockRuleException
     */
    public function create(array $data): Herd
    {
        $this->assertLivestock($data['species_id']);

        return $this->herds->create($this->normalize($data));
    }

    /**
     * L'espèce d'un cheptel déjà utilisé est figée : ses animaux sont de cette espèce.
     *
     * @param  array{name: string, species_id: int, building_id: int, notes: ?string}  $data
     *
     * @throws LivestockRuleException
     */
    public function update(Herd $herd, array $data): Herd
    {
        return DB::transaction(function () use ($herd, $data): Herd {
            if ($data['species_id'] !== $herd->species_id) {
                if ($this->herds->isInUse($herd)) {
                    throw LivestockRuleException::herdSpeciesLocked();
                }

                $this->assertLivestock($data['species_id']);
            }

            return $this->herds->update($herd, $this->normalize($data));
        });
    }

    /**
     * @throws EntityInUseException
     */
    public function archive(Herd $herd): void
    {
        DB::transaction(function () use ($herd): void {
            if ($this->herds->isInUse($herd)) {
                throw EntityInUseException::for($herd->name);
            }

            $this->herds->delete($herd);
        });
    }

    /**
     * @throws LivestockRuleException
     */
    private function assertLivestock(int $speciesId): void
    {
        $species = $this->species->findOrFail($speciesId);

        if ($species->category !== SpeciesCategory::Livestock || ! $species->is_active) {
            throw LivestockRuleException::speciesNotLivestock($species->name);
        }
    }

    /**
     * @param  array{name: string, species_id: int, building_id: int, notes: ?string}  $data
     * @return array{name: string, species_id: int, building_id: int, notes: ?string}
     */
    private function normalize(array $data): array
    {
        $data['name'] = trim($data['name']);

        return $data;
    }
}
