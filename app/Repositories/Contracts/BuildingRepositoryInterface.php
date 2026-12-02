<?php

namespace App\Repositories\Contracts;

use App\Models\Building;
use Illuminate\Database\Eloquent\Collection;

/**
 * Accès aux bâtiments. Toute requête métier sur `buildings` passe par ici.
 */
interface BuildingRepositoryInterface
{
    /**
     * Bâtiments non archivés, par nom.
     *
     * @return Collection<int, Building>
     */
    public function all(): Collection;

    public function findOrFail(int $id): Building;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Building;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Building $building, array $attributes): Building;

    public function delete(Building $building): void;

    /**
     * Le bâtiment accueille-t-il des lots ou des cheptels ? Complété aux sprints 3 et 6.
     */
    public function isInUse(Building $building): bool;
}
