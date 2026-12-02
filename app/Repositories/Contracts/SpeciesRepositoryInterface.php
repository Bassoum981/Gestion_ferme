<?php

namespace App\Repositories\Contracts;

use App\Enums\SpeciesCategory;
use App\Models\Species;
use Illuminate\Database\Eloquent\Collection;

/**
 * Accès aux espèces. Toute requête métier sur `species` passe par ici.
 */
interface SpeciesRepositoryInterface
{
    /**
     * Toutes les espèces non archivées (actives et inactives), volailles puis ruminants, par nom.
     *
     * @return Collection<int, Species>
     */
    public function all(): Collection;

    /**
     * Espèces actives, éventuellement filtrées par famille : alimente les listes de saisie.
     *
     * @return Collection<int, Species>
     */
    public function active(?SpeciesCategory $category = null): Collection;

    public function findOrFail(int $id): Species;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Species;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Species $species, array $attributes): Species;

    /**
     * Archive (soft delete).
     */
    public function delete(Species $species): void;

    /**
     * L'espèce est-elle référencée par d'autres données (produits, lots, cheptels, incubations…) ?
     * Complété à chaque sprint qui ajoute une table liée.
     */
    public function isInUse(Species $species): bool;
}
