<?php

namespace App\Repositories\Contracts;

use App\Models\Animal;
use App\Models\AnimalEvent;
use App\Models\EggCollection;
use App\Models\Expense;
use App\Models\InventoryMovement;
use App\Models\PoultryBatch;
use App\Models\Revenue;
use Carbon\CarbonImmutable;
use Illuminate\Support\LazyCollection;

/**
 * Données des exports CSV, lues par paquets (LazyCollection) pour ne pas charger
 * toute une table en mémoire. Périodes inclusives.
 */
interface ExportRepositoryInterface
{
    /**
     * @return LazyCollection<int, Revenue>
     */
    public function revenues(CarbonImmutable $from, CarbonImmutable $to): LazyCollection;

    /**
     * @return LazyCollection<int, Expense>
     */
    public function expenses(CarbonImmutable $from, CarbonImmutable $to): LazyCollection;

    /**
     * @return LazyCollection<int, InventoryMovement>
     */
    public function inventoryMovements(CarbonImmutable $from, CarbonImmutable $to): LazyCollection;

    /**
     * @return LazyCollection<int, EggCollection>
     */
    public function eggCollections(CarbonImmutable $from, CarbonImmutable $to): LazyCollection;

    /**
     * Lots actifs pendant la période (commencés avant sa fin), avec mortalités, sorties et
     * œufs collectés de la période, et oiseaux sortis jusqu'à sa fin (attributs calculés).
     *
     * @return LazyCollection<int, PoultryBatch>
     */
    public function batches(CarbonImmutable $from, CarbonImmutable $to): LazyCollection;

    /**
     * @return LazyCollection<int, Animal>
     */
    public function animals(): LazyCollection;

    /**
     * Dernière pesée de chaque animal : animal → [date, poids].
     *
     * @return array<int, array{date: string, value: string}>
     */
    public function lastWeighings(): array;

    /**
     * @return LazyCollection<int, AnimalEvent>
     */
    public function animalEvents(CarbonImmutable $from, CarbonImmutable $to): LazyCollection;
}
