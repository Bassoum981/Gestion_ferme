<?php

namespace App\Models;

use App\Enums\IncubationStatus;
use App\Models\Concerns\HasCreator;
use App\Models\Concerns\LogsBusinessActivity;
use Carbon\CarbonImmutable;
use Database\Factories\IncubationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Mise en couveuse d'œufs d'une espèce (CLAUDE.md, section 4.4).
 *
 * @property int $id
 * @property int $species_id
 * @property int $incubator_id
 * @property CarbonImmutable $set_date
 * @property int $eggs_set
 * @property CarbonImmutable $expected_hatch_date
 * @property CarbonImmutable|null $candling_date
 * @property int|null $fertile_count
 * @property int|null $candled_by
 * @property CarbonImmutable|null $candled_at
 * @property CarbonImmutable|null $hatch_date
 * @property int|null $hatched_count
 * @property int|null $hatched_by
 * @property CarbonImmutable|null $hatched_at
 * @property string|null $failure_reason
 * @property CarbonImmutable|null $failed_at
 * @property IncubationStatus $status
 * @property string|null $notes
 * @property CarbonImmutable $created_at
 * @property-read Species $species
 * @property-read Incubator $incubator
 * @property-read PoultryBatch|null $batch
 * @property-read User|null $candler
 * @property-read User|null $hatcher
 */
class Incubation extends Model
{
    /** @use HasFactory<IncubationFactory> */
    use HasCreator, HasFactory, LogsBusinessActivity, SoftDeletes;

    /**
     * Seules les données de la mise en couveuse sont fillables. Date d'éclosion prévue, statut,
     * mirage, éclosion et auteurs sont fixés par IncubationService (IncubationRepository::apply).
     *
     * @var list<string>
     */
    protected $fillable = [
        'species_id',
        'incubator_id',
        'set_date',
        'eggs_set',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'set_date' => 'immutable_date',
            'eggs_set' => 'integer',
            'expected_hatch_date' => 'immutable_date',
            'candling_date' => 'immutable_date',
            'fertile_count' => 'integer',
            'candled_at' => 'immutable_datetime',
            'hatch_date' => 'immutable_date',
            'hatched_count' => 'integer',
            'hatched_at' => 'immutable_datetime',
            'failed_at' => 'immutable_datetime',
            'status' => IncubationStatus::class,
            'created_at' => 'immutable_datetime',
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
     * @return BelongsTo<Incubator, $this>
     */
    public function incubator(): BelongsTo
    {
        return $this->belongsTo(Incubator::class)->withTrashed();
    }

    /**
     * Lot créé à l'éclosion.
     *
     * @return HasOne<PoultryBatch, $this>
     */
    public function batch(): HasOne
    {
        return $this->hasOne(PoultryBatch::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function candler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'candled_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function hatcher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hatched_by');
    }

    public function isRunning(): bool
    {
        return $this->status->isRunning();
    }

    /**
     * Plafond des éclos : les fertiles si le mirage a été fait, sinon les œufs mis.
     */
    public function hatchableCount(): int
    {
        return $this->fertile_count ?? $this->eggs_set;
    }

    /**
     * Place occupée dans la couveuse : après le mirage, les œufs clairs sont retirés.
     */
    public function occupiedSlots(): int
    {
        return $this->isRunning() ? $this->hatchableCount() : 0;
    }

    /**
     * Taux de fertilité (%) = fertiles / mis. Null sans mirage.
     */
    public function fertilityRate(): ?float
    {
        if ($this->fertile_count === null || $this->eggs_set === 0) {
            return null;
        }

        return round($this->fertile_count / $this->eggs_set * 100, 1);
    }

    /**
     * Taux d'éclosion (%) = éclos / fertiles (ou / mis sans mirage). Null avant l'éclosion.
     */
    public function hatchRate(): ?float
    {
        if ($this->hatched_count === null || $this->hatchableCount() === 0) {
            return null;
        }

        return round($this->hatched_count / $this->hatchableCount() * 100, 1);
    }

    /**
     * Jours restants avant l'éclosion prévue (négatif = en retard).
     */
    public function daysUntilHatch(): int
    {
        return (int) CarbonImmutable::today()->diffInDays($this->expected_hatch_date, false);
    }
}
