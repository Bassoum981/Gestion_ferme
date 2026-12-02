<?php

namespace App\Models;

use App\Models\Concerns\HasCreator;
use App\Models\Concerns\LogsBusinessActivity;
use Carbon\CarbonImmutable;
use Database\Factories\EggCollectionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Collecte d'œufs d'un lot pour une journée.
 *
 * @property int $id
 * @property int $poultry_batch_id
 * @property CarbonImmutable $date
 * @property int $collected Total ramassé, cassés inclus
 * @property int $broken Cassés parmi les collectés
 * @property string|null $notes
 * @property CarbonImmutable $created_at
 * @property-read PoultryBatch $batch
 */
class EggCollection extends Model
{
    /** @use HasFactory<EggCollectionFactory> */
    use HasCreator, HasFactory, LogsBusinessActivity;

    /** @var list<string> */
    protected $fillable = [
        'poultry_batch_id',
        'date',
        'collected',
        'broken',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'collected' => 'integer',
            'broken' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<PoultryBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(PoultryBatch::class, 'poultry_batch_id');
    }

    /**
     * Mouvements de stock générés par cette collecte (et ses corrections).
     *
     * @return MorphMany<EggStockMovement, $this>
     */
    public function stockMovements(): MorphMany
    {
        return $this->morphMany(EggStockMovement::class, 'source');
    }

    /**
     * Œufs entrés en stock : collectés moins cassés.
     */
    public function goodEggs(): int
    {
        return $this->collected - $this->broken;
    }
}
