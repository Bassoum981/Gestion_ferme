<?php

namespace App\Repositories\Eloquent;

use App\Enums\AnimalEventType;
use App\Enums\AnimalStatus;
use App\Enums\Sex;
use App\Models\Animal;
use App\Models\AnimalEvent;
use App\Models\SaleItem;
use App\Repositories\Contracts\AnimalRepositoryInterface;
use App\Support\CostImputation;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

class EloquentAnimalRepository implements AnimalRepositoryInterface
{
    public function list(?AnimalStatus $status = null, ?int $herdId = null, ?string $search = null): Collection
    {
        return Animal::query()
            ->with(['species', 'herd'])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($herdId, fn ($query) => $query->where('herd_id', $herdId))
            ->when($search, function ($query, string $search) {
                // Recherche par n° de boucle ou par nom ; LIKE paramétré (aucune concaténation SQL).
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($inner) => $inner->where('tag_number', 'like', $like)->orWhere('name', 'like', $like));
            })
            ->orderBy('tag_number')
            ->limit(500)
            ->get();
    }

    public function findOrFail(int $id): Animal
    {
        return Animal::query()->with(['species', 'herd.building', 'mother', 'father', 'creator'])->findOrFail($id);
    }

    public function lockForUpdate(int $id): Animal
    {
        return Animal::query()->with(['species', 'herd'])->lockForUpdate()->findOrFail($id);
    }

    public function tagExists(string $tag, ?int $exceptId = null): bool
    {
        return Animal::withTrashed()
            ->where('tag_number', $tag)
            ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))
            ->exists();
    }

    public function breeders(int $speciesId, Sex $sex, ?int $exceptId = null): Collection
    {
        return Animal::query()
            ->where('species_id', $speciesId)
            ->where('sex', $sex)
            ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))
            ->orderBy('tag_number')
            ->get();
    }

    public function offspring(Animal $animal): Collection
    {
        return Animal::query()
            ->where(fn ($query) => $query->where('mother_id', $animal->id)->orWhere('father_id', $animal->id))
            ->orderBy('birth_date')
            ->get();
    }

    public function hasCosts(Animal $animal): bool
    {
        // Coûts imputés, ou présence sur une ligne de vente : l'historique en dépend.
        return CostImputation::exists($animal)
            || SaleItem::query()->where('sellable_type', $animal->getMorphClass())->where('sellable_id', $animal->id)->exists();
    }

    public function lastEventDate(Animal $animal): ?CarbonImmutable
    {
        $date = AnimalEvent::query()->where('animal_id', $animal->id)->max('date');

        return $date === null ? null : CarbonImmutable::parse((string) $date)->startOfDay();
    }

    public function hasOffspring(Animal $animal): bool
    {
        return Animal::withTrashed()
            ->where(fn ($query) => $query->where('mother_id', $animal->id)->orWhere('father_id', $animal->id))
            ->exists();
    }

    public function create(array $attributes, int $herdId): Animal
    {
        $animal = new Animal($attributes);
        $animal->herd_id = $herdId;
        $animal->status = AnimalStatus::Active;
        $animal->save();

        return $animal;
    }

    public function update(Animal $animal, array $attributes): void
    {
        $animal->update($attributes);
    }

    public function apply(Animal $animal, array $attributes): void
    {
        $animal->forceFill($attributes)->save();
    }

    public function delete(Animal $animal): void
    {
        $animal->delete();
    }

    public function hasEvents(Animal $animal): bool
    {
        return $animal->events()->withTrashed()->exists()
            || AnimalEvent::withTrashed()->where('offspring_id', $animal->id)->whereNot('animal_id', $animal->id)->exists();
    }

    public function events(Animal $animal): Collection
    {
        return $animal->events()
            ->with(['creator', 'offspring', 'fromHerd', 'toHerd'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();
    }

    public function findEventOrFail(int $id): AnimalEvent
    {
        return AnimalEvent::query()->findOrFail($id);
    }

    public function createEvent(Animal $animal, array $attributes): AnimalEvent
    {
        $event = new AnimalEvent;
        $event->forceFill($attributes + ['animal_id' => $animal->id])->save();

        return $event;
    }

    public function updateEvent(AnimalEvent $event, array $attributes): void
    {
        $event->update($attributes);
    }

    public function deleteEvent(AnimalEvent $event): void
    {
        $event->delete();
    }

    public function hasLaterEvent(AnimalEvent $event, AnimalEventType $type): bool
    {
        return AnimalEvent::query()
            ->where('animal_id', $event->animal_id)
            ->where('type', $type)
            ->whereKeyNot($event->id)
            ->where(fn ($query) => $query
                ->where('date', '>', $event->date)
                ->orWhere(fn ($same) => $same->where('date', $event->date)->where('id', '>', $event->id)))
            ->exists();
    }
}
