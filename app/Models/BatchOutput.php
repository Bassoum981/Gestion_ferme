<?php

namespace App\Models;

use App\Enums\BatchOutputType;
use App\Models\Concerns\HasCreator;
use App\Models\Concerns\LogsBusinessActivity;
use Carbon\CarbonImmutable;
use Database\Factories\BatchOutputFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Sortie d'oiseaux d'un lot (abattage, vente sur pied, transfert, réforme).
 *
 * @property int $id
 * @property int $poultry_batch_id
 * @property CarbonImmutable $date
 * @property BatchOutputType $type
 * @property int $quantity
 * @property string|null $notes
 * @property CarbonImmutable $created_at
 * @property-read PoultryBatch $batch
 */
class BatchOutput extends Model
{
    /** @use HasFactory<BatchOutputFactory> */
    use HasCreator, HasFactory, LogsBusinessActivity, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'poultry_batch_id',
        'date',
        'type',
        'quantity',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'type' => BatchOutputType::class,
            'quantity' => 'integer',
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
}
