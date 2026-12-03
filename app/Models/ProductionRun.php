<?php

namespace App\Models;

use App\Enums\ProductionRunType;
use App\Models\Concerns\HasCreator;
use App\Models\Concerns\LogsBusinessActivity;
use Carbon\CarbonImmutable;
use Database\Factories\ProductionRunFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Opération de production : N barquettes d'œufs, ou N boîtes de viande issues d'un lot.
 * Tous les champs sont fixés par ProductStockService (aucun n'est fillable).
 *
 * @property int $id
 * @property ProductionRunType $type
 * @property int $product_id
 * @property int $species_id
 * @property int|null $poultry_batch_id
 * @property int|null $batch_output_id
 * @property CarbonImmutable $date
 * @property int $units
 * @property int $unit_quantity
 * @property CarbonImmutable|null $cancelled_at
 * @property int|null $cancelled_by
 * @property string|null $cancel_reason
 * @property CarbonImmutable $created_at
 * @property-read Product $product
 * @property-read Species $species
 * @property-read PoultryBatch|null $batch
 * @property-read User|null $canceller
 */
class ProductionRun extends Model
{
    /** @use HasFactory<ProductionRunFactory> */
    use HasCreator, HasFactory, LogsBusinessActivity;

    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ProductionRunType::class,
            'date' => 'immutable_date',
            'units' => 'integer',
            'unit_quantity' => 'integer',
            'cancelled_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Species, $this>
     */
    public function species(): BelongsTo
    {
        return $this->belongsTo(Species::class)->withTrashed();
    }

    /**
     * @return BelongsTo<PoultryBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(PoultryBatch::class, 'poultry_batch_id')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    /**
     * Œufs ou oiseaux consommés : unités × contenance.
     */
    public function rawQuantity(): int
    {
        return $this->units * $this->unit_quantity;
    }

    /**
     * @return list<string>
     */
    protected function activityLogExtra(): array
    {
        return ['type', 'product_id', 'poultry_batch_id', 'date', 'units', 'cancelled_at', 'cancel_reason'];
    }
}
