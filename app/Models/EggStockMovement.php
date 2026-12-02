<?php

namespace App\Models;

use App\Enums\EggMovementType;
use App\Exceptions\Domain\EggRuleException;
use App\Models\Concerns\HasCreator;
use App\Models\Concerns\LogsBusinessActivity;
use Carbon\CarbonImmutable;
use Database\Factories\EggStockMovementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Mouvement du stock d'œufs en vrac d'une espèce. Append-only : toute tentative de modification
 * ou de suppression lève une exception, même en dehors des services (défense en profondeur).
 *
 * @property int $id
 * @property int $species_id
 * @property CarbonImmutable $date
 * @property EggMovementType $type
 * @property int $quantity Signée : + entrée, − sortie
 * @property string|null $reason
 * @property string|null $source_type
 * @property int|null $source_id
 * @property CarbonImmutable $created_at
 * @property-read Species $species
 */
class EggStockMovement extends Model
{
    /** @use HasFactory<EggStockMovementFactory> */
    use HasCreator, HasFactory, LogsBusinessActivity;

    /** @var list<string> */
    protected $fillable = [
        'species_id',
        'date',
        'type',
        'quantity',
        'reason',
        'source_type',
        'source_id',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw EggRuleException::appendOnly());
        static::deleting(fn () => throw EggRuleException::appendOnly());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'type' => EggMovementType::class,
            'quantity' => 'integer',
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
     * Origine du mouvement (collecte, puis incubation et conditionnement aux sprints 5 et 7).
     *
     * @return MorphTo<Model, $this>
     */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }
}
