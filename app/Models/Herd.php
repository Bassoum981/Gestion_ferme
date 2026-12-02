<?php

namespace App\Models;

use App\Models\Concerns\HasCreator;
use App\Models\Concerns\LogsBusinessActivity;
use Database\Factories\HerdFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Cheptel de ruminants d'une espèce (CLAUDE.md, section 4.5).
 *
 * @property int $id
 * @property string $name
 * @property int $species_id
 * @property int $building_id
 * @property string|null $notes
 * @property int|null $active_males_count Chargé par withCount() (repository)
 * @property int|null $active_females_count Chargé par withCount() (repository)
 * @property-read Species $species
 * @property-read Building $building
 */
class Herd extends Model
{
    /** @use HasFactory<HerdFactory> */
    use HasCreator, HasFactory, LogsBusinessActivity, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'species_id',
        'building_id',
        'notes',
    ];

    /**
     * @return BelongsTo<Species, $this>
     */
    public function species(): BelongsTo
    {
        return $this->belongsTo(Species::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Building, $this>
     */
    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class)->withTrashed();
    }

    /**
     * @return HasMany<Animal, $this>
     */
    public function animals(): HasMany
    {
        return $this->hasMany(Animal::class);
    }

    /**
     * Effectif présent (chargé par withCount), mâles + femelles.
     */
    public function activeCount(): int
    {
        return (int) $this->active_males_count + (int) $this->active_females_count;
    }
}
