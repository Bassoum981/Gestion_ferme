<?php

namespace App\Services;

use App\Enums\BatchOrigin;
use App\Enums\BatchPurpose;
use App\Enums\EggMovementType;
use App\Enums\IncubationStatus;
use App\Exceptions\Domain\BatchRuleException;
use App\Exceptions\Domain\EggRuleException;
use App\Exceptions\Domain\IncubationRuleException;
use App\Models\Incubation;
use App\Models\PoultryBatch;
use App\Repositories\Contracts\EggStockRepositoryInterface;
use App\Repositories\Contracts\IncubationRepositoryInterface;
use App\Repositories\Contracts\SpeciesRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Incubation et éclosion (CLAUDE.md, sections 4.4 et 5).
 *
 * 1. Mise en couveuse : œufs pris dans le stock vrac de l'espèce (mouvement « incubation » négatif,
 *    stock jamais négatif), dans la limite des places libres de la couveuse.
 * 2. Mirage (facultatif) : œufs fertiles ≤ œufs mis.
 * 3. Éclosion : éclos ≤ fertiles (ou mis sans mirage) ; > 0 → création du lot (origine « éclosion »),
 *    0 → échec. Ou échec déclaré en cours de couvaison, avec motif.
 *
 * Verrous : la couveuse (capacité) puis l'espèce (stock d'œufs) à la mise en couveuse ;
 * la ligne de l'incubation à chaque étape suivante.
 */
class IncubationService
{
    /** Tentatives d'une transaction qui attribue un numéro séquentiel (deadlock possible). */
    private const SEQUENCE_ATTEMPTS = 3;

    public function __construct(
        private readonly IncubationRepositoryInterface $incubations,
        private readonly EggStockRepositoryInterface $eggStock,
        private readonly SpeciesRepositoryInterface $species,
        private readonly PoultryBatchService $batches,
    ) {}

    /**
     * @param  array{species_id: int, incubator_id: int, set_date: CarbonImmutable, eggs_set: int, notes: ?string}  $data
     *
     * @throws IncubationRuleException|EggRuleException
     */
    public function setEggs(array $data): Incubation
    {
        if ($data['eggs_set'] <= 0) {
            throw IncubationRuleException::zeroEggs();
        }

        if ($data['set_date']->isAfter(CarbonImmutable::today())) {
            throw IncubationRuleException::dateInFuture();
        }

        $species = $this->species->findOrFail($data['species_id']);

        // Règle 7, plus les conditions de création du lot à l'éclosion (espèce active, abréviation).
        if (! $species->canBeIncubated() || ! $species->is_active || $species->code === null) {
            throw IncubationRuleException::speciesNotIncubatable($species->name);
        }

        return DB::transaction(function () use ($data, $species): Incubation {
            $incubator = $this->incubations->lockIncubator($data['incubator_id']);
            $free = max(0, $incubator->capacity_eggs - $this->incubations->occupiedSlots($incubator->id));
            if ($data['eggs_set'] > $free) {
                throw IncubationRuleException::capacityExceeded($incubator->name, $free, $data['eggs_set']);
            }

            $this->eggStock->lockSpecies($species->id);
            $available = $this->eggStock->stock($species->id);
            if ($data['eggs_set'] > $available) {
                throw EggRuleException::insufficientStock($species->name, $available, $data['eggs_set']);
            }

            $incubation = $this->incubations->create(
                [
                    'species_id' => $species->id,
                    'incubator_id' => $incubator->id,
                    'set_date' => $data['set_date'],
                    'eggs_set' => $data['eggs_set'],
                    'notes' => $data['notes'],
                ],
                $data['set_date']->addDays((int) $species->incubation_days),
            );

            $this->eggStock->record([
                'species_id' => $species->id,
                'date' => $data['set_date'],
                'type' => EggMovementType::Incubation,
                'quantity' => -$data['eggs_set'],
                'reason' => null,
                'source_type' => $incubation->getMorphClass(),
                'source_id' => $incubation->id,
            ]);

            return $incubation;
        });
    }

    /**
     * Mirage : saisie des œufs fertiles.
     *
     * @throws IncubationRuleException
     */
    public function recordCandling(Incubation $incubation, CarbonImmutable $date, int $fertile): void
    {
        DB::transaction(function () use ($incubation, $date, $fertile): void {
            $incubation = $this->incubations->lockForUpdate($incubation->id);

            if (! $incubation->isRunning()) {
                throw IncubationRuleException::notRunning();
            }

            if ($incubation->status === IncubationStatus::Candled) {
                throw IncubationRuleException::alreadyCandled();
            }

            $this->assertCandling($incubation, $date, $fertile);

            $this->incubations->apply($incubation, [
                'candling_date' => $date,
                'fertile_count' => $fertile,
                'candled_by' => Auth::id(),
                'candled_at' => CarbonImmutable::now(),
                'status' => IncubationStatus::Candled,
            ]);
        });
    }

    /**
     * Correction du mirage, possible tant que l'incubation est en cours.
     * L'auteur et l'heure de saisie d'origine sont conservés (traçabilité de la saisie d'origine).
     *
     * @throws IncubationRuleException
     */
    public function updateCandling(Incubation $incubation, CarbonImmutable $date, int $fertile): void
    {
        DB::transaction(function () use ($incubation, $date, $fertile): void {
            $incubation = $this->incubations->lockForUpdate($incubation->id);

            if ($incubation->status !== IncubationStatus::Candled) {
                throw $incubation->isRunning() ? IncubationRuleException::notCandled() : IncubationRuleException::notRunning();
            }

            $this->assertCandling($incubation, $date, $fertile);

            $this->incubations->apply($incubation, ['candling_date' => $date, 'fertile_count' => $fertile]);
        });
    }

    /**
     * Éclosion. Retourne le lot créé, ou null si aucun poussin n'est éclos (échec).
     *
     * @param  array{hatch_date: CarbonImmutable, hatched_count: int, building_id: int, purpose: BatchPurpose}  $data
     *
     * @throws IncubationRuleException|BatchRuleException
     */
    public function recordHatch(Incubation $incubation, array $data): ?PoultryBatch
    {
        // Numéro séquentiel : la première saisie de l'année ne trouve aucune ligne à verrouiller
        // (verrous d'intervalle InnoDB, compatibles entre eux) ; deux saisies simultanées peuvent
        // alors se bloquer mutuellement. MySQL annule l'une (deadlock) : elle est rejouée.
        return DB::transaction(function () use ($incubation, $data): ?PoultryBatch {
            $incubation = $this->incubations->lockForUpdate($incubation->id);

            if (! $incubation->isRunning()) {
                throw IncubationRuleException::notRunning();
            }

            $from = $incubation->candling_date ?? $incubation->set_date;
            if ($data['hatch_date']->lt($from) || $data['hatch_date']->isAfter(CarbonImmutable::today())) {
                throw IncubationRuleException::dateOutOfRange($from);
            }

            $max = $incubation->hatchableCount();
            if ($data['hatched_count'] < 0 || $data['hatched_count'] > $max) {
                throw IncubationRuleException::hatchedExceedsHatchable($max);
            }

            $attributes = [
                'hatch_date' => $data['hatch_date'],
                'hatched_count' => $data['hatched_count'],
                'hatched_by' => Auth::id(),
                'hatched_at' => CarbonImmutable::now(),
            ];

            if ($data['hatched_count'] === 0) {
                $this->incubations->apply($incubation, $attributes + [
                    'status' => IncubationStatus::Failed,
                    'failure_reason' => 'Aucun poussin éclos',
                    'failed_at' => CarbonImmutable::now(),
                ]);

                return null;
            }

            $this->incubations->apply($incubation, $attributes + ['status' => IncubationStatus::Hatched]);

            return $this->batches->create([
                'species_id' => $incubation->species_id,
                'building_id' => $data['building_id'],
                'purpose' => $data['purpose'],
                'start_date' => $data['hatch_date'],
                'initial_count' => $data['hatched_count'],
            ], BatchOrigin::Hatch, $incubation->id);
        }, attempts: self::SEQUENCE_ATTEMPTS);
    }

    /**
     * Correction du nombre d'éclos : l'effectif initial du lot créé est aligné.
     *
     * @throws IncubationRuleException|BatchRuleException
     */
    public function updateHatch(Incubation $incubation, int $hatched): void
    {
        DB::transaction(function () use ($incubation, $hatched): void {
            $incubation = $this->incubations->lockForUpdate($incubation->id);

            if ($incubation->status !== IncubationStatus::Hatched || $incubation->batch === null) {
                throw IncubationRuleException::notHatched();
            }

            if ($hatched <= 0) {
                throw IncubationRuleException::hatchedCannotBeZero();
            }

            $max = $incubation->hatchableCount();
            if ($hatched > $max) {
                throw IncubationRuleException::hatchedExceedsHatchable($max);
            }

            $this->batches->syncHatchedCount($incubation->batch, $hatched);
            $this->incubations->apply($incubation, ['hatched_count' => $hatched]);
        });
    }

    /**
     * Échec déclaré en cours de couvaison (coupure de courant, couvée perdue…). Définitif.
     * Les œufs sont déjà sortis du stock à la mise en couveuse : aucun mouvement.
     *
     * @throws IncubationRuleException
     */
    public function fail(Incubation $incubation, string $reason): void
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw IncubationRuleException::reasonRequired();
        }

        DB::transaction(function () use ($incubation, $reason): void {
            $incubation = $this->incubations->lockForUpdate($incubation->id);

            if (! $incubation->isRunning()) {
                throw IncubationRuleException::notRunning();
            }

            $this->incubations->apply($incubation, [
                'status' => IncubationStatus::Failed,
                'failure_reason' => $reason,
                'failed_at' => CarbonImmutable::now(),
            ]);
        });
    }

    /**
     * @return array<int, int> Places occupées par couveuse
     */
    public function occupiedSlotsByIncubator(): array
    {
        return $this->incubations->occupiedSlotsByIncubator();
    }

    /**
     * @throws IncubationRuleException
     */
    private function assertCandling(Incubation $incubation, CarbonImmutable $date, int $fertile): void
    {
        if ($date->lt($incubation->set_date) || $date->isAfter(CarbonImmutable::today())) {
            throw IncubationRuleException::dateOutOfRange($incubation->set_date);
        }

        if ($fertile < 0 || $fertile > $incubation->eggs_set) {
            throw IncubationRuleException::fertileExceedsSet($incubation->eggs_set);
        }
    }
}
