<?php

namespace App\Repositories\Contracts;

use App\Models\Incubation;
use App\Models\Incubator;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Accès aux incubations.
 */
interface IncubationRepositoryInterface
{
    /**
     * Incubations en cours (true), terminées (false) ou toutes (null), avec espèce, couveuse et lot.
     *
     * @return Collection<int, Incubation>
     */
    public function list(?bool $running = null): Collection;

    public function findOrFail(int $id): Incubation;

    public function lockForUpdate(int $id): Incubation;

    /**
     * Relit la couveuse (non archivée) en verrouillant sa ligne : sérialise les mises en
     * couveuse concurrentes sur une même couveuse (contrôle de capacité).
     */
    public function lockIncubator(int $incubatorId): Incubator;

    /**
     * Places occupées dans la couveuse par les incubations en cours.
     */
    public function occupiedSlots(int $incubatorId): int;

    /**
     * Places occupées par couveuse (incubations en cours), indexées par identifiant de couveuse.
     *
     * @return array<int, int>
     */
    public function occupiedSlotsByIncubator(): array;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes, CarbonImmutable $expectedHatchDate): Incubation;

    /**
     * Applique des attributs fixés par le service (statut, mirage, éclosion, auteurs) :
     * jamais de données brutes du client ici.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function apply(Incubation $incubation, array $attributes): void;
}
