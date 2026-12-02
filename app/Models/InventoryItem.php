<?php

namespace App\Models;

use App\Models\Concerns\HasCreator;
use App\Models\Concerns\LogsBusinessActivity;
use App\Support\Quantity;
use Database\Factories\InventoryItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Intrant (aliment, vaccin, matériel…). Stock et valeur = sommes des mouvements.
 *
 * @property int $id
 * @property string $name
 * @property string $unit
 * @property string|null $alert_threshold DECIMAL(14,3)
 * @property int $expense_category_id
 * @property bool $is_active
 * @property-read ExpenseCategory $category
 */
class InventoryItem extends Model
{
    /** @use HasFactory<InventoryItemFactory> */
    use HasCreator, HasFactory, LogsBusinessActivity, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'unit',
        'alert_threshold',
        'expense_category_id',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'alert_threshold' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<ExpenseCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id')->withTrashed();
    }

    /**
     * @return HasMany<InventoryMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function thresholdMilli(): ?int
    {
        return $this->alert_threshold === null ? null : Quantity::toMilli($this->alert_threshold);
    }

    /**
     * Sous le seuil d'alerte (seuil atteint compris) ?
     */
    public function isBelowThreshold(int $stockMilli): bool
    {
        $threshold = $this->thresholdMilli();

        return $threshold !== null && $stockMilli <= $threshold;
    }
}
