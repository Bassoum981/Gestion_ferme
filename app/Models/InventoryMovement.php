<?php

namespace App\Models;

use App\Enums\InventoryMovementType;
use App\Exceptions\Domain\InventoryRuleException;
use App\Models\Concerns\HasCreator;
use App\Models\Concerns\LogsBusinessActivity;
use App\Support\Quantity;
use Carbon\CarbonImmutable;
use Database\Factories\InventoryMovementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Mouvement de stock d'un intrant, valorisé en FCFA. Append-only : modification et
 * suppression lèvent une exception, même hors des services.
 *
 * `value` est une donnée financière : ne jamais la charger dans un écran d'ouvrier.
 *
 * @property int $id
 * @property int $inventory_item_id
 * @property CarbonImmutable $date
 * @property InventoryMovementType $type
 * @property string $quantity DECIMAL(14,3), signée
 * @property int $value FCFA, signé
 * @property string|null $reason
 * @property string|null $target_type
 * @property int|null $target_id
 * @property int|null $expense_id
 * @property int|null $reverses_id
 * @property CarbonImmutable $created_at
 * @property-read InventoryItem $item
 * @property-read Expense|null $expense
 * @property-read Model|null $target
 * @property-read InventoryMovement|null $reversal
 */
class InventoryMovement extends Model
{
    /** @use HasFactory<InventoryMovementFactory> */
    use HasCreator, HasFactory, LogsBusinessActivity;

    /** Tout est fixé par InventoryService (valorisation, liens) : rien d'assignable en masse. */
    protected $fillable = [];

    protected static function booted(): void
    {
        static::updating(fn () => throw InventoryRuleException::appendOnly());
        static::deleting(fn () => throw InventoryRuleException::appendOnly());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'type' => InventoryMovementType::class,
            'quantity' => 'decimal:3',
            'value' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function quantityMilli(): int
    {
        return Quantity::toMilli($this->quantity);
    }

    /**
     * Achat encore valable (ni annulé, ni lui-même une annulation) ?
     */
    public function isCancellablePurchase(): bool
    {
        return $this->type === InventoryMovementType::Purchase
            && $this->reverses_id === null
            && $this->reversal === null;
    }

    /**
     * @return BelongsTo<InventoryItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id')->withTrashed();
    }

    /**
     * @return BelongsTo<Expense, $this>
     */
    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class)->withTrashed();
    }

    /**
     * Mouvement d'annulation de cet achat, s'il existe.
     *
     * @return HasOne<InventoryMovement, $this>
     */
    public function reversal(): HasOne
    {
        return $this->hasOne(self::class, 'reverses_id');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function target(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return list<string>
     */
    protected function activityLogExtra(): array
    {
        return ['inventory_item_id', 'date', 'type', 'quantity', 'value', 'reason', 'target_type', 'target_id', 'reverses_id'];
    }
}
