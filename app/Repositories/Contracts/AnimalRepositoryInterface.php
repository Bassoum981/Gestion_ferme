<?php

namespace App\Repositories\Contracts;

use App\Enums\AnimalEventType;
use App\Enums\AnimalStatus;
use App\Enums\Sex;
use App\Models\Animal;
use App\Models\AnimalEvent;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Accès aux animaux et à leurs événements.
 */
interface AnimalRepositoryInterface
{
    /**
     * @return Collection<int, Animal>
     */
    public function list(?AnimalStatus $status = null, ?int $herdId = null, ?string $search = null): Collection;

    public function findOrFail(int $id): Animal;

    public function lockForUpdate(int $id): Animal;

    public function tagExists(string $tag, ?int $exceptId = null): bool;

    /**
     * Animaux présents d'une espèce et d'un sexe (choix des parents).
     *
     * @return Collection<int, Animal>
     */
    public function breeders(int $speciesId, Sex $sex, ?int $exceptId = null): Collection;

    /**
     * Petits enregistrés (comme mère ou comme père), archives exclues.
     *
     * @return Collection<int, Animal>
     */
    public function offspring(Animal $animal): Collection;

    public function hasOffspring(Animal $animal): bool;

    /**
     * Des consommations d'intrants ou des dépenses sont-elles imputées à l'animal ?
     */
    public function hasCosts(Animal $animal): bool;

    /**
     * Date du dernier événement de l'animal (null s'il n'en a aucun).
     */
    public function lastEventDate(Animal $animal): ?CarbonImmutable;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes, int $herdId): Animal;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Animal $animal, array $attributes): void;

    /**
     * Statut, date de sortie, cheptel : fixés par le service seulement.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function apply(Animal $animal, array $attributes): void;

    public function delete(Animal $animal): void;

    public function hasEvents(Animal $animal): bool;

    /**
     * @return Collection<int, AnimalEvent>
     */
    public function events(Animal $animal): Collection;

    public function findEventOrFail(int $id): AnimalEvent;

    /**
     * @param  array<string, mixed>  $attributes  Champs fixés par le service (type, liens compris)
     */
    public function createEvent(Animal $animal, array $attributes): AnimalEvent;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateEvent(AnimalEvent $event, array $attributes): void;

    public function deleteEvent(AnimalEvent $event): void;

    /**
     * Existe-t-il un événement de ce type postérieur (date puis ordre de saisie) à celui-ci ?
     */
    public function hasLaterEvent(AnimalEvent $event, AnimalEventType $type): bool;
}
