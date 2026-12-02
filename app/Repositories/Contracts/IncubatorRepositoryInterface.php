<?php

namespace App\Repositories\Contracts;

use App\Models\Incubator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Accès aux couveuses. Toute requête métier sur `incubators` passe par ici.
 */
interface IncubatorRepositoryInterface
{
    /**
     * @return Collection<int, Incubator>
     */
    public function all(): Collection;

    public function findOrFail(int $id): Incubator;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Incubator;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Incubator $incubator, array $attributes): Incubator;

    public function delete(Incubator $incubator): void;

    /**
     * La couveuse a-t-elle des incubations (archivées comprises) ?
     */
    public function isInUse(Incubator $incubator): bool;
}
