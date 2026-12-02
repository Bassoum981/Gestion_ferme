<?php

namespace App\Services;

use App\Enums\SpeciesCategory;
use App\Exceptions\Domain\EntityInUseException;
use App\Models\Species;
use App\Repositories\Contracts\SpeciesRepositoryInterface;
use Illuminate\Support\Facades\DB;

/**
 * Règles métier des espèces. Indépendant de Livewire et de la requête HTTP
 * (réutilisable par une future API).
 */
class SpeciesService
{
    public function __construct(
        private readonly SpeciesRepositoryInterface $species,
    ) {}

    /**
     * @param  array{name: string, code: ?string, category: SpeciesCategory, incubation_days: ?int, laying_start_weeks: ?int, is_active: bool}  $data
     */
    public function create(array $data): Species
    {
        return $this->species->create($this->normalize($data));
    }

    /**
     * @param  array{name: string, code: ?string, category: SpeciesCategory, incubation_days: ?int, laying_start_weeks: ?int, is_active: bool}  $data
     */
    public function update(Species $species, array $data): Species
    {
        return $this->species->update($species, $this->normalize($data));
    }

    /**
     * Archive l'espèce si elle n'est utilisée nulle part.
     *
     * @throws EntityInUseException
     */
    public function archive(Species $species): void
    {
        DB::transaction(function () use ($species): void {
            if ($this->species->isInUse($species)) {
                throw EntityInUseException::for($species->name);
            }

            $this->species->delete($species);
        });
    }

    /**
     * Le code, les données d'incubation et de ponte n'ont de sens que pour les volailles :
     * on les efface pour un ruminant, même si la validation a été contournée.
     *
     * @param  array{name: string, code: ?string, category: SpeciesCategory, incubation_days: ?int, laying_start_weeks: ?int, is_active: bool}  $data
     * @return array{name: string, code: ?string, category: SpeciesCategory, incubation_days: ?int, laying_start_weeks: ?int, is_active: bool}
     */
    private function normalize(array $data): array
    {
        $data['name'] = trim($data['name']);
        $data['code'] = $data['code'] !== null ? strtoupper(trim($data['code'])) : null;

        // Les ruminants n'ont ni lots (donc pas de code), ni incubation, ni ponte.
        if ($data['category'] === SpeciesCategory::Livestock) {
            $data['code'] = null;
            $data['incubation_days'] = null;
            $data['laying_start_weeks'] = null;
        }

        return $data;
    }
}
