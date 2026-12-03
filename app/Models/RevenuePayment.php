<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\HasCreator;
use App\Models\Concerns\LogsBusinessActivity;
use Carbon\CarbonImmutable;
use Database\Factories\RevenuePaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Encaissement d'une recette. Suppression douce et journalisée (admin).
 *
 * @property int $id
 * @property int $revenue_id
 * @property CarbonImmutable $date
 * @property int $amount
 * @property PaymentMethod $method
 * @property string|null $reference
 * @property-read Revenue $revenue
 */
class RevenuePayment extends Model
{
    /** @use HasFactory<RevenuePaymentFactory> */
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
     * @return BelongsTo<Revenue, $this>
     */
    public function revenue(): BelongsTo
    {
        return $this->belongsTo(Revenue::class);
    }
}
