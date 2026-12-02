<?php

namespace App\Models;

use App\Enums\ProductMovementType;
use App\Exceptions\Domain\ProductStockException;
use App\Models\Concerns\HasCreator;
use App\Models\Concerns\LogsBusinessActivity;
use Carbon\CarbonImmutable;
use Database\Factories\ProductStockMovementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Mouvement du stock d'un produit fini. Append-only : modification et suppression lèvent
 * une exception, même hors des services (défense en profondeur).
 *
 * @property int $id
 * @property int $product_id
 * @property CarbonImmutable $date
 * @property ProductMovementType $type
 * @property int $quantity Signée, en unités de conditionnement
 * @property string|null $reason
 * @property string|null $source_type
 * @property int|null $source_id
 * @property CarbonImmutable $created_at
 * @property-read Product $product
 */
class ProductStockMovement extends Model
{
    /** @use HasFactory<ProductStockMovementFactory> */
    use HasCreator, HasFactory, LogsBusinessActivity;

    /** @var list<string> */
    protected $fillable = [
        'product_id',
        'date',
        'type',
        'quantity',
        'reason',
        'source_type',
        'source_id',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw ProductStockException::appendOnly());
        static::deleting(fn () => throw ProductStockException::appendOnly());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'type' => ProductMovementType::class,
            'quantity' => 'integer',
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
     * @return MorphTo<Model, $this>
     */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }
}
