<?php

namespace App\Models;

use App\Models\Concerns\HasCreator;
use App\Models\Concerns\LogsBusinessActivity;
use Carbon\CarbonImmutable;
use Database\Factories\BatchMortalityFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Mortalité constatée dans un lot.
 *
 * @property int $id
 * @property int $poultry_batch_id
 * @property CarbonImmutable $date
 * @property int $quantity
 * @property string|null $cause
 * @property string|null $notes
 * @property CarbonImmutable $created_at
 * @property-read PoultryBatch $batch
 */
class BatchMortality extends Model
{
    /** @use HasFactory<BatchMortalityFactory> */
    use HasCreator, HasFactory, LogsBusinessActivity, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'poultry_batch_id',
        'date',
        'quantity',
        'cause',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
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
