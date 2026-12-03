<?php

namespace App\Models;

use App\Models\Concerns\LogsBusinessActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Ligne de vente : produit fini (quantité en unités de conditionnement) ou animal (quantité 1).
 * Prix et total fixés par SaleService, jamais repris du client (règle 5.5).
 *
 * @property int $id
 * @property int $sale_id
 * @property string $sellable_type
 * @property int $sellable_id
 * @property string $label
 * @property int $quantity
 * @property int $unit_price
 * @property int $line_total
 * @property-read Sale $sale
 * @property-read Product|Animal $sellable
 */
class SaleItem extends Model
{
    use LogsBusinessActivity;

    /** Tout est fixé par le service : rien d'assignable en masse. */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['quantity' => 'integer', 'unit_price' => 'integer', 'line_total' => 'integer'];
    }

    public function isAnimal(): bool
    {
        return $this->sellable_type === 'animal';
    }

    /**
     * @return BelongsTo<Sale, $this>
     */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function sellable(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    /**
     * @return list<string>
     */
    protected function activityLogExtra(): array
    {
        return ['sale_id', 'sellable_type', 'sellable_id', 'quantity', 'unit_price', 'line_total'];
    }
}
