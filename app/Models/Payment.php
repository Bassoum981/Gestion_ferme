<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\HasCreator;
use App\Models\Concerns\LogsBusinessActivity;
use Carbon\CarbonImmutable;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Paiement d'une vente confirmée. Suppression douce et journalisée (admin).
 *
 * @property int $id
 * @property int $sale_id
 * @property CarbonImmutable $date
 * @property int $amount
 * @property PaymentMethod $method
 * @property string|null $reference
 * @property-read Sale $sale
 */
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasCreator, HasFactory, LogsBusinessActivity, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'date',
        'amount',
        'method',
        'reference',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['date' => 'immutable_date', 'amount' => 'integer', 'method' => PaymentMethod::class];
    }

    /**
     * @return BelongsTo<Sale, $this>
     */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class)->withTrashed();
    }
}
