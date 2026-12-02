<?php

namespace App\Services;

use App\Enums\AnimalEventType;
use App\Enums\AnimalOrigin;
use App\Enums\AnimalStatus;
use App\Enums\Sex;
use App\Exceptions\Domain\EntityInUseException;
use App\Exceptions\Domain\LivestockRuleException;
use App\Models\Animal;
use App\Models\AnimalEvent;
use App\Repositories\Contracts\AnimalRepositoryInterface;
use App\Repositories\Contracts\HerdRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Ruminants suivis individuellement (CLAUDE.md, sections 4.5 et 5).
 *
 * - Fiche : n° de boucle unique (archives comprises), espèce = celle du cheptel, parents de la
 *   même espèce et du bon sexe ; né à la ferme → date de naissance obligatoire ; acheté → date
 *   d'achat obligatoire (naissance si connue) et prix d'achat.
 * - Événements : seul un animal présent en reçoit (règle 6) ; date entre l'arrivée à la ferme
 *   (achat, sinon naissance) et aujourd'hui.
 *   Naissance (sur la mère) → fiche du petit ; transfert → changement de cheptel ;
 *   mort / abattage → fiche close.
 * - Annulation (suppression douce journalisée) : une sortie réactive l'animal, un transfert
 *   ramène au cheptel de départ, une naissance archive la fiche du petit encore « vierge ».
 * Chaque écriture verrouille la ligne de l'animal (saisies concurrentes).
 */
class AnimalService
{
    public function __construct(
        private readonly AnimalRepositoryInterface $animals,
        private readonly HerdRepositoryInterface $herds,
    ) {}

    /**
     * @param  array{tag_number: string, name: ?string, herd_id: int, sex: Sex, breed: ?string, birth_date: ?CarbonImmutable, origin: AnimalOrigin, purchase_date: ?CarbonImmutable, purchase_price: ?int, mother_id: ?int, father_id: ?int}  $data
     *
     * @throws LivestockRuleException
     */
    public function create(array $data): Animal
    {
        $herd = $this->herds->findOrFail($data['herd_id']);
        $data = $this->normalize($data);

        $this->assertDates($data['origin'], $data['birth_date'], $data['purchase_date']);
        $this->assertParents($herd->species_id, $data['mother_id'], $data['father_id'], null);

        return $this->guardTag($data['tag_number'], function () use ($data, $herd): Animal {
            return DB::transaction(function () use ($data, $herd): Animal {
                if ($this->animals->tagExists($data['tag_number'])) {
                    throw LivestockRuleException::tagTaken($data['tag_number']);
                }

                return $this->animals->create($this->fiche($data) + ['species_id' => $herd->species_id], $herd->id);
            });
        });
    }

    /**
     * Modification de la fiche. Le cheptel change par un transfert, le statut par un événement.
     *
     * @param  array{tag_number: string, name: ?string, sex: Sex, breed: ?string, birth_date: ?CarbonImmutable, origin: AnimalOrigin, purchase_date: ?CarbonImmutable, purchase_price: ?int, mother_id: ?int, father_id: ?int}  $data
     *
     * @throws LivestockRuleException
     */
    public function update(Animal $animal, array $data): void
    {
        $data = $this->normalize($data);

        $this->guardTag($data['tag_number'], function () use ($animal, $data): void {
            DB::transaction(function () use ($animal, $data): void {
                $animal = $this->animals->lockForUpdate($animal->id);

                if ($this->animals->tagExists($data['tag_number'], $animal->id)) {
                    throw LivestockRuleException::tagTaken($data['tag_number']);
                }

                if ($data['sex'] !== $animal->sex && $this->animals->hasOffspring($animal)) {
                    throw LivestockRuleException::sexLocked();
                }

                $this->assertDates($data['origin'], $data['birth_date'], $data['purchase_date']);
                $this->assertParents($animal->species_id, $data['mother_id'], $data['father_id'], $animal);

                $this->animals->update($animal, $this->fiche($data));
            });
        });
    }

    /**
     * Archivage d'une fiche saisie par erreur : seulement sans événement ni petit.
     *
     * @throws EntityInUseException
     */
    public function archive(Animal $animal): void
    {
        DB::transaction(function () use ($animal): void {
            $animal = $this->animals->lockForUpdate($animal->id);

            if ($this->animals->hasEvents($animal) || $this->animals->hasOffspring($animal) || $this->animals->hasCosts($animal)) {
                throw EntityInUseException::for($animal->tag_number);
            }

            $this->animals->delete($animal);
        });
    }

    /**
     * Événement simple ou de sortie : pesée, vaccination, traitement, note, mort, abattage.
     *
     * @param  array{type: AnimalEventType, date: CarbonImmutable, value: ?float, details: ?string}  $data
     *
     * @throws LivestockRuleException
     */
    public function recordEvent(Animal $animal, array $data): AnimalEvent
    {
        if (in_array($data['type'], [AnimalEventType::Birth, AnimalEventType::Transfer], true)) {
            throw LivestockRuleException::eventTypeNotAllowed($data['type']->label());
        }

        return DB::transaction(function () use ($animal, $data): AnimalEvent {
            $animal = $this->lockActive($animal);
            $this->assertEventDate($animal, $data['date']);
            $this->assertEventContent($data['type'], $data['value'], $data['details']);

            $event = $this->animals->createEvent($animal, [
                'type' => $data['type'],
                'date' => $data['date'],
                'value' => $data['type'] === AnimalEventType::Weighing ? $data['value'] : null,
                'details' => $this->clean($data['details']),
            ]);

            if ($status = $data['type']->exitStatus()) {
                $this->animals->apply($animal, ['status' => $status, 'exit_date' => $data['date']]);
            }

            return $event;
        });
    }

    /**
     * Transfert vers un autre cheptel de la même espèce.
     *
     * @throws LivestockRuleException
     */
    public function transfer(Animal $animal, int $toHerdId, CarbonImmutable $date, ?string $details): AnimalEvent
    {
        return DB::transaction(function () use ($animal, $toHerdId, $date, $details): AnimalEvent {
            $animal = $this->lockActive($animal);
            $this->assertEventDate($animal, $date);

            $to = $this->herds->findOrFail($toHerdId);
            if ($to->id === $animal->herd_id || $to->species_id !== $animal->species_id) {
                throw LivestockRuleException::invalidTransfer();
            }

            $event = $this->animals->createEvent($animal, [
                'type' => AnimalEventType::Transfer,
                'date' => $date,
                'details' => $this->clean($details),
                'from_herd_id' => $animal->herd_id,
                'to_herd_id' => $to->id,
            ]);

            $this->animals->apply($animal, ['herd_id' => $to->id]);

            return $event;
        });
    }

    /**
     * Naissance sur la mère : crée la fiche du petit (même espèce et cheptel, né à la ferme).
     *
     * @param  array{date: CarbonImmutable, tag_number: string, name: ?string, sex: Sex, breed: ?string, father_id: ?int, details: ?string}  $data
     *
     * @throws LivestockRuleException
     */
    public function recordBirth(Animal $mother, array $data): Animal
    {
        $tag = $this->normalizeTag($data['tag_number']);

        return $this->guardTag($tag, function () use ($mother, $data, $tag): Animal {
            return DB::transaction(function () use ($mother, $data, $tag): Animal {
                $mother = $this->lockActive($mother);

                if ($mother->sex !== Sex::Female) {
                    throw LivestockRuleException::birthNeedsFemale();
                }

                $this->assertEventDate($mother, $data['date']);
                $this->assertParents($mother->species_id, $mother->id, $data['father_id'], null);

                if ($this->animals->tagExists($tag)) {
                    throw LivestockRuleException::tagTaken($tag);
                }

                $calf = $this->animals->create([
                    'tag_number' => $tag,
                    'name' => $this->clean($data['name']),
                    'species_id' => $mother->species_id,
                    'sex' => $data['sex'],
                    'breed' => $this->clean($data['breed']) ?? $mother->breed,
                    'birth_date' => $data['date'],
                    'origin' => AnimalOrigin::BornOnFarm,
                    'purchase_date' => null,
                    'purchase_price' => null,
                    'mother_id' => $mother->id,
                    'father_id' => $data['father_id'],
                ], $mother->herd_id);

                $this->animals->createEvent($mother, [
                    'type' => AnimalEventType::Birth,
                    'date' => $data['date'],
                    'details' => $this->clean($data['details']),
                    'offspring_id' => $calf->id,
                ]);

                return $calf;
            });
        });
    }

    /**
     * Correction d'un événement : date, poids, détails. Le type et les liens ne changent pas ;
     * la date d'une sortie ou d'une naissance est répercutée sur la fiche concernée.
     *
     * @param  array{date: CarbonImmutable, value: ?float, details: ?string}  $data
     *
     * @throws LivestockRuleException
     */
    public function updateEvent(AnimalEvent $event, array $data): void
    {
        DB::transaction(function () use ($event, $data): void {
            $animal = $this->animals->lockForUpdate($event->animal_id);
            $this->assertEventDate($animal, $data['date']);
            $this->assertEventContent($event->type, $data['value'], $data['details']);

            $this->animals->updateEvent($event, [
                'date' => $data['date'],
                'value' => $event->type === AnimalEventType::Weighing ? $data['value'] : null,
                'details' => $this->clean($data['details']),
            ]);

            if ($event->type->isExit() && $animal->status === $event->type->exitStatus()) {
                $this->animals->apply($animal, ['exit_date' => $data['date']]);
            }

            if ($event->type === AnimalEventType::Birth && $event->offspring_id !== null) {
                $this->animals->apply($this->animals->lockForUpdate($event->offspring_id), ['birth_date' => $data['date']]);
            }
        });
    }

    /**
     * Annulation d'un événement saisi par erreur (suppression douce, journalisée), avec ses effets.
     *
     * @throws LivestockRuleException
     */
    public function deleteEvent(AnimalEvent $event): void
    {
        DB::transaction(function () use ($event): void {
            $animal = $this->animals->lockForUpdate($event->animal_id);

            match (true) {
                $event->type->isExit() => $this->undoExit($animal, $event),
                $event->type === AnimalEventType::Transfer => $this->undoTransfer($animal, $event),
                $event->type === AnimalEventType::Birth => $this->undoBirth($event),
                default => null,
            };

            $this->animals->deleteEvent($event);
        });
    }

    /**
     * Gain moyen quotidien (kg/j) entre la première et la dernière pesée ; null avec moins
     * de deux pesées à des dates différentes.
     *
     * @param  iterable<AnimalEvent>  $events
     */
    public function averageDailyGain(iterable $events): ?float
    {
        $weighings = collect($events)
            ->filter(fn (AnimalEvent $event): bool => $event->type === AnimalEventType::Weighing && $event->value !== null)
            ->sortBy(fn (AnimalEvent $event): string => $event->date->toDateString().sprintf('%010d', $event->id))
            ->values();

        if ($weighings->count() < 2) {
            return null;
        }

        $first = $weighings->first();
        $last = $weighings->last();
        $days = (int) $first->date->diffInDays($last->date);

        return $days > 0 ? round(((float) $last->value - (float) $first->value) / $days, 3) : null;
    }

    private function undoExit(Animal $animal, AnimalEvent $event): void
    {
        if ($animal->status !== $event->type->exitStatus()) {
            throw LivestockRuleException::cannotUndoExit();
        }

        $this->animals->apply($animal, ['status' => AnimalStatus::Active, 'exit_date' => null]);
    }

    private function undoTransfer(Animal $animal, AnimalEvent $event): void
    {
        if (! $animal->isActive()
            || $animal->herd_id !== $event->to_herd_id
            || $event->from_herd_id === null
            || $this->animals->hasLaterEvent($event, AnimalEventType::Transfer)) {
            throw LivestockRuleException::cannotUndoTransfer();
        }

        $this->animals->apply($animal, ['herd_id' => $event->from_herd_id]);
    }

    private function undoBirth(AnimalEvent $event): void
    {
        if ($event->offspring_id === null) {
            return;
        }

        $calf = $this->animals->lockForUpdate($event->offspring_id);

        if (! $calf->isActive() || $this->animals->events($calf)->isNotEmpty() || $this->animals->hasOffspring($calf)) {
            throw LivestockRuleException::cannotUndoBirth();
        }

        $this->animals->delete($calf);
    }

    /**
     * @throws LivestockRuleException
     */
    private function lockActive(Animal $animal): Animal
    {
        $locked = $this->animals->lockForUpdate($animal->id);

        if (! $locked->isActive()) {
            throw LivestockRuleException::notActive($locked->tag_number);
        }

        return $locked;
    }

    /**
     * @throws LivestockRuleException
     */
    private function assertEventDate(Animal $animal, CarbonImmutable $date): void
    {
        $arrival = $animal->arrivalDate();

        if ($date->isAfter(CarbonImmutable::today()) || ($arrival !== null && $date->lt($arrival))) {
            throw LivestockRuleException::dateOutOfRange($arrival);
        }
    }

    /**
     * @throws LivestockRuleException
     */
    private function assertEventContent(AnimalEventType $type, ?float $value, ?string $details): void
    {
        if ($type === AnimalEventType::Weighing && ($value === null || $value <= 0)) {
            throw LivestockRuleException::weightRequired();
        }

        if ($type->requiresDetails() && $this->clean($details) === null) {
            throw LivestockRuleException::detailsRequired($type->label());
        }
    }

    /**
     * Né à la ferme : date de naissance obligatoire. Acheté : date d'achat obligatoire,
     * date de naissance facultative (souvent inconnue) mais antérieure à l'achat si connue.
     *
     * @throws LivestockRuleException
     */
    private function assertDates(AnimalOrigin $origin, ?CarbonImmutable $birthDate, ?CarbonImmutable $purchaseDate): void
    {
        if ($birthDate !== null && $birthDate->isAfter(CarbonImmutable::today())) {
            throw LivestockRuleException::birthDateInFuture();
        }

        if ($origin === AnimalOrigin::BornOnFarm) {
            if ($birthDate === null) {
                throw LivestockRuleException::birthDateRequired();
            }

            return;
        }

        if ($purchaseDate === null) {
            throw LivestockRuleException::purchaseDateRequired();
        }

        if ($purchaseDate->isAfter(CarbonImmutable::today()) || ($birthDate !== null && $purchaseDate->lt($birthDate))) {
            throw LivestockRuleException::purchaseDateInvalid();
        }
    }

    /**
     * Parents : même espèce, bon sexe, pas l'animal lui-même ni un de ses petits directs.
     *
     * @throws LivestockRuleException
     */
    private function assertParents(int $speciesId, ?int $motherId, ?int $fatherId, ?Animal $self): void
    {
        foreach ([[$motherId, Sex::Female, 'mère'], [$fatherId, Sex::Male, 'père']] as [$parentId, $sex, $role]) {
            if ($parentId === null) {
                continue;
            }

            $parent = $this->animals->findOrFail($parentId);

            if ($parent->species_id !== $speciesId || $parent->sex !== $sex || $parent->id === $self?->id) {
                throw LivestockRuleException::invalidParent($role);
            }

            if ($self !== null && ($parent->mother_id === $self->id || $parent->father_id === $self->id)) {
                throw LivestockRuleException::parentIsOffspring();
            }
        }
    }

    /**
     * La contrainte unique tranche une course entre deux saisies du même n° de boucle.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     *
     * @throws LivestockRuleException
     */
    private function guardTag(string $tag, callable $callback): mixed
    {
        try {
            return $callback();
        } catch (UniqueConstraintViolationException) {
            throw LivestockRuleException::tagTaken($tag);
        }
    }

    /**
     * @template TData of array<string, mixed>
     *
     * @param  TData  $data
     * @return TData
     */
    private function normalize(array $data): array
    {
        $data['tag_number'] = $this->normalizeTag($data['tag_number']);
        $data['name'] = $this->clean($data['name']);
        $data['breed'] = $this->clean($data['breed']);

        // Date et prix d'achat n'ont de sens que pour un animal acheté.
        if ($data['origin'] !== AnimalOrigin::Purchase) {
            $data['purchase_date'] = null;
            $data['purchase_price'] = null;
        }

        return $data;
    }

    /**
     * Champs de la fiche transmis au repository (jamais herd_id, status, exit_date).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function fiche(array $data): array
    {
        return array_intersect_key($data, array_flip([
            'tag_number', 'name', 'sex', 'breed', 'birth_date', 'origin', 'purchase_date', 'purchase_price', 'mother_id', 'father_id',
        ]));
    }

    /**
     * N° de boucle : sans espaces superflus, en majuscules (saisie terrain homogène).
     */
    private function normalizeTag(string $tag): string
    {
        return mb_strtoupper(trim($tag));
    }

    private function clean(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' ? null : $value;
    }
}
