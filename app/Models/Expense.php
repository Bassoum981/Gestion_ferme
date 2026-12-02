<?php

namespace App\Models;

use App\Models\Concerns\HasCreator;
use App\Models\Concerns\LogsBusinessActivity;
use Carbon\CarbonImmutable;
use Database\Factories\ExpenseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Dépense en FCFA entiers. Une dépense issue d'un achat d'intrant est liée à son mouvement
 * d'achat : elle ne se modifie ni ne se supprime seule (annulation de l'achat).
 *
 * @property int $id
 * @property int $expense_category_id
 * @property int|null $supplier_id
 * @property CarbonImmutable $date
 * @property int $amount
 * @property string $description
 * @property string|null $target_type
 * @property int|null $target_id
 * @property string|null $attachment_path Chemin sur le disque privé « local »
 * @property-read ExpenseCategory $category
 * @property-read Supplier|null $supplier
 * @property-read InventoryMovement|null $purchase
 * @property-read Model|null $target
 */
class Expense extends Model
{
    /** @use HasFactory<ExpenseFactory> */
    use HasCreator, HasFactory, LogsBusinessActivity, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'expense_category_id',
        'supplier_id',
        'date',
        'amount',
        'description',
        'target_type',
        'target_id',
        'attachment_path',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'amount' => 'integer',
        ];
    }

    public function isPurchase(): bool
    {
        return $this->purchase !== null;
    }

    /**
     * @return BelongsTo<ExpenseCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id')->withTrashed();
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    /**
     * Mouvement d'achat d'intrant à l'origine de la dépense.
     *
     * @return HasOne<InventoryMovement, $this>
     */
    public function purchase(): HasOne
    {
        return $this->hasOne(InventoryMovement::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function target(): MorphTo
    {
        return $this->morphTo();
    }
}
