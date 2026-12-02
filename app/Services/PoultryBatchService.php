<?php

namespace App\Services;

use App\Enums\BatchOrigin;
use App\Enums\BatchOutputType;
use App\Enums\BatchPurpose;
use App\Enums\BatchStatus;
use App\Enums\SpeciesCategory;
use App\Exceptions\Domain\BatchRuleException;
use App\Models\BatchMortality;
use App\Models\BatchOutput;
use App\Models\PoultryBatch;
use App\Repositories\Contracts\PoultryBatchRepositoryInterface;
use App\Repositories\Contracts\SpeciesRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Règles métier des lots de volailles (CLAUDE.md, sections 4.2 et 5).
 *
 * - Effectif courant = initial − Σ mortalités − Σ sorties, jamais négatif (règle 2).
 * - Toute saisie verrouille la ligne du lot (lockForUpdate) dans une transaction :
 *   deux saisies simultanées ne peuvent pas faire passer l'effectif sous zéro.
 * - Seul un lot actif reçoit des saisies ; une saisie est datée entre le début du lot et aujourd'hui.
 * - Code généré côté serveur, séquentiel par abréviation d'espèce et par année (règle 8).
 */
class PoultryBatchService
{
    public function __construct(
        private readonly PoultryBatchRepositoryInterface $batches,
        private readonly SpeciesRepositoryInterface $species,
    ) {}

    /**
     * @param  array{species_id: int, building_id: int, purpose: BatchPurpose, start_date: CarbonImmutable, initial_count: int}  $data
     * @param  int|null  $incubationId  Incubation d'origine, fournie par IncubationService à l'éclosion
     *
     * @throws BatchRuleException
     */
    public function create(array $data, BatchOrigin $origin = BatchOrigin::Purchase, ?int $incubationId = null): PoultryBatch
    {
        $species = $this->species->findOrFail($data['species_id']);

        if ($species->category !== SpeciesCategory::Poultry || ! $species->is_active || $species->code === null) {
            throw BatchRuleException::speciesNotEligible($species->name);
        }

        if ($data['start_date']->isAfter(CarbonImmutable::today())) {
            throw BatchRuleException::startDateInFuture();
        }

        return DB::transaction(function () use ($data, $species, $origin, $incubationId): PoultryBatch {
            $year = $data['start_date']->year;
            $sequence = $this->batches->nextSequence($species->code, $year);
            $code = sprintf('%s-%d-%03d', $species->code, $year, $sequence);

            return $this->batches->create([
                'species_id' => $species->id,
                'building_id' => $data['building_id'],
                'purpose' => $data['purpose'],
                'origin' => $origin,
                'incubation_id' => $incubationId,
                'start_date' => $data['start_date'],
                'initial_count' => $data['initial_count'],
            ], $code);
        });
    }

    /**
     * Modification d'un lot actif (bâtiment, destination, date de début, effectif initial).
     * L'espèce n'est pas modifiable : elle fonde le code du lot.
     *
     * @param  array{building_id: int, purpose: BatchPurpose, start_date: CarbonImmutable, initial_count: int}  $data
     *
     * @throws BatchRuleException
     */
    public function update(PoultryBatch $batch, array $data): PoultryBatch
    {
        return DB::transaction(function () use ($batch, $data): PoultryBatch {
            $batch = $this->lockActive($batch);

            if ($data['start_date']->isAfter(CarbonImmutable::today())) {
                throw BatchRuleException::startDateInFuture();
            }

            $firstEntry = $this->batches->firstEntryDate($batch);
            if ($firstEntry !== null && $data['start_date']->isAfter($firstEntry)) {
                throw BatchRuleException::startDateAfterEntries($firstEntry);
            }

            // Lot issu d'une éclosion : l'effectif initial est le nombre d'éclos de l'incubation,
            // il se corrige depuis l'incubation (IncubationService::updateHatch), pas ici.
            if ($batch->incubation_id !== null && $data['initial_count'] !== $batch->initial_count) {
                throw BatchRuleException::initialCountFromHatch();
            }

            $this->assertInitialCount($batch, $data['initial_count']);

            return $this->batches->update($batch, $data);
        });
    }

    /**
     * Aligne l'effectif initial d'un lot issu d'une éclosion sur le nombre d'éclos corrigé.
     * Réservé à IncubationService (dans sa transaction).
     *
     * @throws BatchRuleException
     */
    public function syncHatchedCount(PoultryBatch $batch, int $hatched): void
    {
        DB::transaction(function () use ($batch, $hatched): void {
            $batch = $this->lockActive($batch);
            $this->assertInitialCount($batch, $hatched);
            $this->batches->update($batch, ['initial_count' => $hatched]);
        });
    }

    /**
     * @param  array{date: CarbonImmutable, quantity: int, cause: ?string, notes: ?string}  $data
     *
     * @throws BatchRuleException
     */
    public function recordMortality(PoultryBatch $batch, array $data): BatchMortality
    {
        return DB::transaction(function () use ($batch, $data): BatchMortality {
            $batch = $this->lockActive($batch);
            $this->assertEntryDate($batch, $data['date']);
            $this->assertAvailable($batch, $data['quantity']);

            return $this->batches->createMortality($batch, $data);
        });
    }

    /**
     * @param  array{date: CarbonImmutable, type: BatchOutputType, quantity: int, notes: ?string}  $data
     *
     * @throws BatchRuleException
     */
    public function recordOutput(PoultryBatch $batch, array $data): BatchOutput
    {
        // L'abattage passe par ProductStockService::boxMeat (stock de viande cohérent avec le lot).
        if ($data['type'] === BatchOutputType::Slaughter) {
            throw BatchRuleException::slaughterViaProduction();
        }

        return $this->createOutput($batch, $data);
    }

    /**
     * Sortie « abattage » créée par la mise en boîtes (ProductStockService), dans sa transaction.
     *
     * @throws BatchRuleException
     */
    public function recordSlaughter(PoultryBatch $batch, CarbonImmutable $date, int $quantity, ?string $notes): BatchOutput
    {
        return $this->createOutput($batch, ['date' => $date, 'type' => BatchOutputType::Slaughter, 'quantity' => $quantity, 'notes' => $notes]);
    }

    /**
     * Annulation d'une mise en boîtes : la sortie « abattage » est supprimée (douce, journalisée),
     * l'effectif du lot est rétabli. Le lot doit être encore actif.
     *
     * @throws BatchRuleException
     */
    public function removeSlaughter(BatchOutput $output): void
    {
        DB::transaction(function () use ($output): void {
            $this->lockActive($output->batch);
            $this->batches->deleteEntry($output);
        });
    }

    /**
     * @param  array{date: CarbonImmutable, type: BatchOutputType, quantity: int, notes: ?string}  $data
     *
     * @throws BatchRuleException
     */
    private function createOutput(PoultryBatch $batch, array $data): BatchOutput
    {
        return DB::transaction(function () use ($batch, $data): BatchOutput {
            $batch = $this->lockActive($batch);
            $this->assertEntryDate($batch, $data['date']);
            $this->assertAvailable($batch, $data['quantity']);

            return $this->batches->createOutput($batch, $data);
        });
    }

    /**
     * Correction d'une mortalité ou d'une sortie : la nouvelle quantité doit rester compatible
     * avec l'effectif (effectif courant + ancienne quantité).
     *
     * @param  array{date: CarbonImmutable, quantity: int, cause?: ?string, type?: BatchOutputType, notes: ?string}  $data
     *
     * @throws BatchRuleException
     */
    public function updateEntry(BatchMortality|BatchOutput $entry, array $data): void
    {
        if ($this->isSlaughter($entry) || ($data['type'] ?? null) === BatchOutputType::Slaughter) {
            throw BatchRuleException::slaughterViaProduction();
        }

        DB::transaction(function () use ($entry, $data): void {
            $batch = $this->lockActive($entry->batch);
            $this->assertEntryDate($batch, $data['date']);

            $available = $this->batches->currentCount($batch) + $entry->quantity;
            if ($data['quantity'] > $available) {
                throw BatchRuleException::insufficientCount($batch->code, $available, $data['quantity']);
            }

            $this->batches->updateEntry($entry, $data);
        });
    }

    /**
     * Suppression (douce, journalisée) d'une saisie erronée : l'effectif est rétabli.
     *
     * @throws BatchRuleException
     */
    public function deleteEntry(BatchMortality|BatchOutput $entry): void
    {
        if ($this->isSlaughter($entry)) {
            throw BatchRuleException::slaughterViaProduction();
        }

        DB::transaction(function () use ($entry): void {
            $this->lockActive($entry->batch);
            $this->batches->deleteEntry($entry);
        });
    }

    /**
     * Réforme : tout l'effectif restant sort en « réforme » à la date donnée, puis le lot passe en culled.
     *
     * @throws BatchRuleException
     */
    public function cull(PoultryBatch $batch, CarbonImmutable $date): void
    {
        DB::transaction(function () use ($batch, $date): void {
            $batch = $this->lockActive($batch);
            $this->assertEntryDate($batch, $date);

            $remaining = $this->batches->currentCount($batch);
            if ($remaining > 0) {
                $this->batches->createOutput($batch, [
                    'date' => $date,
                    'type' => BatchOutputType::Cull,
                    'quantity' => $remaining,
                    'notes' => 'Réforme du lot',
                ]);
            }

            $this->batches->setStatus($batch, BatchStatus::Culled);
        });
    }

    /**
     * Clôture : uniquement si l'effectif est à 0.
     *
     * @throws BatchRuleException
     */
    public function close(PoultryBatch $batch): void
    {
        DB::transaction(function () use ($batch): void {
            $batch = $this->lockActive($batch);

            $remaining = $this->batches->currentCount($batch);
            if ($remaining > 0) {
                throw BatchRuleException::notEmpty($batch->code, $remaining);
            }

            $this->batches->setStatus($batch, BatchStatus::Closed);
        });
    }

    public function currentCount(PoultryBatch $batch): int
    {
        return $this->batches->currentCount($batch);
    }

    /**
     * Taux de mortalité cumulé (en %) depuis le début du lot.
     */
    public function mortalityRate(PoultryBatch $batch): float
    {
        if ($batch->initial_count === 0) {
            return 0.0;
        }

        return round($this->batches->totalMortality($batch) / $batch->initial_count * 100, 2);
    }

    /**
     * Relit le lot avec verrou et vérifie qu'il est actif.
     *
     * @throws BatchRuleException
     */
    private function lockActive(PoultryBatch $batch): PoultryBatch
    {
        $locked = $this->batches->lockForUpdate($batch->id);

        if (! $locked->isActive()) {
            throw BatchRuleException::notActive($locked->code);
        }

        return $locked;
    }

    private function isSlaughter(BatchMortality|BatchOutput $entry): bool
    {
        return $entry instanceof BatchOutput && $entry->type === BatchOutputType::Slaughter;
    }

    /**
     * L'effectif initial ne descend jamais sous les oiseaux déjà morts ou sortis.
     *
     * @throws BatchRuleException
     */
    private function assertInitialCount(PoultryBatch $batch, int $initialCount): void
    {
        $removed = $this->batches->removedCount($batch);

        if ($initialCount < $removed) {
            throw BatchRuleException::initialCountBelowRemoved($removed);
        }
    }

    /**
     * @throws BatchRuleException
     */
    private function assertEntryDate(PoultryBatch $batch, CarbonImmutable $date): void
    {
        if ($date->lt($batch->start_date) || $date->isAfter(CarbonImmutable::today())) {
            throw BatchRuleException::dateOutOfRange($batch->start_date);
        }
    }

    /**
     * @throws BatchRuleException
     */
    private function assertAvailable(PoultryBatch $batch, int $quantity): void
    {
        $available = $this->batches->currentCount($batch);

        if ($quantity > $available) {
            throw BatchRuleException::insufficientCount($batch->code, $available, $quantity);
        }
    }
}
