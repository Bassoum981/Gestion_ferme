<?php

namespace App\Models;

use App\Enums\BatchOrigin;
use App\Enums\BatchPurpose;
use App\Enums\BatchStatus;
use App\Models\Concerns\HasCreator;
use App\Models\Concerns\LogsBusinessActivity;
use Carbon\CarbonImmutable;
use Database\Factories\PoultryBatchFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Lot de volailles, suivi collectivement (CLAUDE.md, section 4.2).
 *
 * @property int $id
 * @property string $code
 * @property int $species_id
 * @property int $building_id
 * @property BatchPurpose $purpose
 * @property BatchOrigin $origin
 * @property int|null $incubation_id Incubation d'origine (lot issu d'une éclosion)
 * @property CarbonImmutable $start_date
 * @property int $initial_count
 * @property BatchStatus $status
 * @property int|null $mortalities_sum_quantity Chargé par withSum() (repository)
 * @property int|null $outputs_sum_quantity Chargé par withSum() (repository)
 * @property-read Species $species
 * @property-read Building $building
 */
class PoultryBatch extends Model
{
    /** @use HasFactory<PoultryBatchFactory> */
    use HasCreator, HasFactory, LogsBusinessActivity, SoftDeletes;

    /**
     * `code` et `status` ne sont pas fillables : ils ne sont jamais fournis par un formulaire,
     * le service les fixe explicitement (génération du code, transitions de statut).
     *
     * @var list<string>
     */
    protected $fillable = [
        'species_id',
        'building_id',
        'purpose',
        'origin',
        'incubation_id',
        'start_date',
        'initial_count',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'purpose' => BatchPurpose::class,
            'origin' => BatchOrigin::class,
            'status' => BatchStatus::class,
            'start_date' => 'immutable_date',
            'initial_count' => 'integer',
        ];
    }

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
     * Incubation dont le lot est issu (origine « éclosion »).
     *
     * @return BelongsTo<Incubation, $this>
     */
    public function incubation(): BelongsTo
    {
        return $this->belongsTo(Incubation::class)->withTrashed();
    }

    /**
     * @return HasMany<BatchMortality, $this>
     */
    public function mortalities(): HasMany
    {
        return $this->hasMany(BatchMortality::class);
    }

    /**
     * @return HasMany<BatchOutput, $this>
     */
    public function outputs(): HasMany
    {
        return $this->hasMany(BatchOutput::class);
    }

    /**
     * Effectif courant à partir des sommes chargées par le repository (withSum) :
     * évite une requête par lot dans les listes. Hors liste, passer par le service.
     */
    public function currentCountFromSums(): int
    {
        return $this->initial_count - (int) $this->mortalities_sum_quantity - (int) $this->outputs_sum_quantity;
    }

    /**
     * @return HasMany<EggCollection, $this>
     */
    public function eggCollections(): HasMany
    {
        return $this->hasMany(EggCollection::class);
    }

    /**
     * Seuls les lots de ponte et de reproduction reçoivent des collectes d'œufs.
     */
    public function laysEggs(): bool
    {
        return in_array($this->purpose, [BatchPurpose::Laying, BatchPurpose::Breeding], true);
    }

    public function isActive(): bool
    {
        return $this->status === BatchStatus::Active;
    }

    /**
     * Âge du lot en semaines révolues depuis la date de début.
     */
    public function ageInWeeks(?CarbonImmutable $at = null): int
    {
        return (int) floor($this->start_date->diffInDays($at ?? CarbonImmutable::today()) / 7);
    }
}
