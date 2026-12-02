<?php

namespace App\Services;

use App\Enums\EggMovementType;
use App\Enums\SpeciesCategory;
use App\Exceptions\Domain\BatchRuleException;
use App\Exceptions\Domain\EggRuleException;
use App\Models\EggCollection;
use App\Models\PoultryBatch;
use App\Models\Species;
use App\Repositories\Contracts\EggCollectionRepositoryInterface;
use App\Repositories\Contracts\EggStockRepositoryInterface;
use App\Repositories\Contracts\PoultryBatchRepositoryInterface;
use App\Repositories\Contracts\SpeciesRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Collectes d'œufs et stock vrac par espèce (CLAUDE.md, sections 4.3 et 5).
 *
 * - Une collecte = +collectés (« collecte ») puis −cassés (« casse »), liés à la collecte.
 * - Corriger une collecte n'efface rien : on ajoute des mouvements de la différence.
 * - Le stock d'une espèce ne devient jamais négatif (règle 1) ; la ligne de l'espèce est
 *   verrouillée pendant chaque mouvement pour sérialiser les écritures concurrentes.
 */
class EggStockService
{
    public function __construct(
        private readonly EggCollectionRepositoryInterface $collections,
        private readonly EggStockRepositoryInterface $stock,
        private readonly PoultryBatchRepositoryInterface $batches,
        private readonly SpeciesRepositoryInterface $species,
    ) {}

    /**
     * @param  array{date: CarbonImmutable, collected: int, broken: int, notes: ?string}  $data
     *
     * @throws EggRuleException|BatchRuleException
     */
    public function recordCollection(PoultryBatch $batch, array $data): EggCollection
    {
        try {
            return DB::transaction(function () use ($batch, $data): EggCollection {
                $batch = $this->lockCollectableBatch($batch->id);
                $this->assertCounts($data['collected'], $data['broken']);

                if ($data['date']->lt($batch->start_date) || $data['date']->isAfter(CarbonImmutable::today())) {
                    throw BatchRuleException::dateOutOfRange($batch->start_date);
                }

                if ($this->collections->existsFor($batch->id, $data['date'])) {
                    throw EggRuleException::collectionExists($batch->code, $data['date']);
                }

                $this->stock->lockSpecies($batch->species_id);
                $collection = $this->collections->create($batch, $data);
                $this->recordCollectionMovements($collection, $batch->species_id, $data['collected'], $data['broken'], null);

                return $collection;
            });
        } catch (UniqueConstraintViolationException) {
            // Filet de sécurité : la contrainte unique (lot, date) a tranché une course.
            throw EggRuleException::collectionExists($batch->code, $data['date']);
        }
    }

    /**
     * Corrige les nombres d'une collecte (la date et le lot ne changent pas).
     *
     * @param  array{collected: int, broken: int, notes: ?string}  $data
     *
     * @throws EggRuleException|BatchRuleException
     */
    public function updateCollection(EggCollection $collection, array $data): void
    {
        DB::transaction(function () use ($collection, $data): void {
            $collection = $this->collections->lockForUpdate($collection->id);
            $batch = $this->lockCollectableBatch($collection->poultry_batch_id);
            $this->assertCounts($data['collected'], $data['broken']);
            $this->stock->lockSpecies($batch->species_id);

            $deltaCollected = $data['collected'] - $collection->collected;
            $deltaBroken = $data['broken'] - $collection->broken;
            $net = $deltaCollected - $deltaBroken;

            if ($net < 0) {
                $available = $this->stock->stock($batch->species_id);
                if ($available + $net < 0) {
                    throw EggRuleException::insufficientStock($batch->species->name, $available, -$net);
                }
            }

            $this->collections->update($collection, $data);
            $this->recordCollectionMovements(
                $collection,
                $batch->species_id,
                $deltaCollected,
                $deltaBroken,
                'Correction de la collecte du '.$collection->date->format('d/m/Y'),
            );
        });
    }

    /**
     * Sortie du stock vrac : casse en stock ou autoconsommation.
     *
     * @throws EggRuleException
     */
    public function recordLoss(int $speciesId, EggMovementType $type, CarbonImmutable $date, int $quantity, ?string $reason): void
    {
        if (! in_array($type, [EggMovementType::Breakage, EggMovementType::SelfConsumption], true)) {
            throw new InvalidArgumentException("Type de sortie non autorisé : {$type->value}.");
        }

        if ($quantity <= 0) {
            throw EggRuleException::zeroQuantity();
        }

        DB::transaction(function () use ($speciesId, $type, $date, $quantity, $reason): void {
            $species = $this->lockPoultrySpecies($speciesId, $date);
            $this->assertAvailable($species, $quantity);

            $this->stock->record([
                'species_id' => $species->id,
                'date' => $date,
                'type' => $type,
                'quantity' => -$quantity,
                'reason' => $reason,
            ]);
        });
    }

    /**
     * Ajustement d'inventaire (+ ou −), motif obligatoire (règle 5.4).
     *
     * @throws EggRuleException
     */
    public function adjust(int $speciesId, CarbonImmutable $date, int $quantity, string $reason): void
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw EggRuleException::reasonRequired();
        }

        if ($quantity === 0) {
            throw EggRuleException::zeroQuantity();
        }

        DB::transaction(function () use ($speciesId, $date, $quantity, $reason): void {
            $species = $this->lockPoultrySpecies($speciesId, $date);

            if ($quantity < 0) {
                $this->assertAvailable($species, -$quantity);
            }

            $this->stock->record([
                'species_id' => $species->id,
                'date' => $date,
                'type' => EggMovementType::Adjustment,
                'quantity' => $quantity,
                'reason' => $reason,
            ]);
        });
    }

    public function stock(int $speciesId): int
    {
        return $this->stock->stock($speciesId);
    }

    /**
     * @return array<int, int>
     */
    public function stockBySpecies(): array
    {
        return $this->stock->stockBySpecies();
    }

    /**
     * Mouvements d'une collecte : +collectés puis −cassés (ou leurs différences lors d'une correction).
     */
    private function recordCollectionMovements(EggCollection $collection, int $speciesId, int $collected, int $broken, ?string $reason): void
    {
        $base = [
            'species_id' => $speciesId,
            'date' => $collection->date,
            'reason' => $reason,
            'source_type' => $collection->getMorphClass(),
            'source_id' => $collection->id,
        ];

        if ($collected !== 0) {
            $this->stock->record($base + ['type' => EggMovementType::Collection, 'quantity' => $collected]);
        }

        if ($broken !== 0) {
            $this->stock->record($base + ['type' => EggMovementType::Breakage, 'quantity' => -$broken]);
        }
    }

    /**
     * @throws EggRuleException|BatchRuleException
     */
    private function lockCollectableBatch(int $batchId): PoultryBatch
    {
        $batch = $this->batches->lockForUpdate($batchId);

        if (! $batch->isActive()) {
            throw BatchRuleException::notActive($batch->code);
        }

        if (! $batch->laysEggs()) {
            throw EggRuleException::batchNotLaying($batch->code);
        }

        return $batch;
    }

    /**
     * @throws EggRuleException
     */
    private function lockPoultrySpecies(int $speciesId, CarbonImmutable $date): Species
    {
        if ($date->isAfter(CarbonImmutable::today())) {
            throw EggRuleException::dateInFuture();
        }

        $species = $this->species->findOrFail($speciesId);

        if ($species->category !== SpeciesCategory::Poultry) {
            throw EggRuleException::speciesNotPoultry($species->name);
        }

        $this->stock->lockSpecies($species->id);

        return $species;
    }

    /**
     * @throws EggRuleException
     */
    private function assertAvailable(Species $species, int $quantity): void
    {
        $available = $this->stock->stock($species->id);

        if ($quantity > $available) {
            throw EggRuleException::insufficientStock($species->name, $available, $quantity);
        }
    }

    /**
     * @throws EggRuleException
     */
    private function assertCounts(int $collected, int $broken): void
    {
        if ($broken > $collected) {
            throw EggRuleException::brokenExceedsCollected();
        }
    }
}
