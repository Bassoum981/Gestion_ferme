<?php

namespace App\Repositories\Contracts;

use App\Models\Herd;
use Illuminate\Database\Eloquent\Collection;

/**
 * Accès aux cheptels.
 */
interface HerdRepositoryInterface
{
    /**
     * Cheptels non archivés, avec espèce, bâtiment et effectif présent par sexe.
     *
     * @return Collection<int, Herd>
     */
    public function all(): Collection;

    /**
     * @return Collection<int, Herd>
     */
    public function forSpecies(int $speciesId): Collection;

    public function findOrFail(int $id): Herd;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Herd;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Herd $herd, array $attributes): Herd;

    public function delete(Herd $herd): void;

    /**
     * Le cheptel a-t-il (ou a-t-il eu) des animaux, ou figure-t-il dans un transfert ?
     */
    public function isInUse(Herd $herd): bool;
}
