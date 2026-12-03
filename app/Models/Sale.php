<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\SaleStatus;
use App\Models\Concerns\HasCreator;
use App\Models\Concerns\LogsBusinessActivity;
use Carbon\CarbonImmutable;
use Database\Factories\SaleFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Vente. Montants, numéro, statut et horodatages sont fixés par SaleService (forceFill) :
 * seuls client, date et notes sont assignables.
 *
 * @property int $id
 * @property string|null $number
 * @property int|null $customer_id
 * @property CarbonImmutable $date
 * @property SaleStatus $status
 * @property int $subtotal_amount
 * @property int $discount_amount
 * @property string|null $discount_reason
 * @property int $total_amount
 * @property int $paid_amount
 * @property string|null $notes
 * @property CarbonImmutable|null $confirmed_at
 * @property CarbonImmutable|null $cancelled_at
 * @property string|null $cancel_reason
 * @property-read Customer|null $customer
 * @property-read Collection<int, SaleItem> $items
 * @property-read Collection<int, Payment> $payments
 * @property-read User|null $canceller
 */
class Sale extends Model
{
    /** @use HasFactory<SaleFactory> */
    use HasCreator, HasFactory, LogsBusinessActivity, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'customer_id',
        'date',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'status' => SaleStatus::class,
            'subtotal_amount' => 'integer',
            'discount_amount' => 'integer',
            'total_amount' => 'integer',
            'paid_amount' => 'integer',
            'confirmed_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
        ];
    }

    public function isDraft(): bool
    {
        return $this->status === SaleStatus::Draft;
    }

    public function isConfirmed(): bool
    {
        return $this->status === SaleStatus::Confirmed;
    }

    /**
     * Créance : reste à payer d'une vente confirmée.
     */
    public function remainingAmount(): int
    {
        return $this->isConfirmed() ? max(0, $this->total_amount - $this->paid_amount) : 0;
    }

    public function paymentStatus(): PaymentStatus
    {
        return PaymentStatus::for($this->total_amount, $this->paid_amount);
    }

    /**
     * Libellé : numéro, ou « Brouillon n° id » avant confirmation.
     */
    public function reference(): string
    {
        return $this->number ?? "Brouillon n° {$this->id}";
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /**
     * @return HasMany<SaleItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class)->orderBy('id');
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('date')->orderBy('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * @return list<string>
     */
    protected function activityLogExtra(): array
    {
        return ['number', 'status', 'subtotal_amount', 'discount_amount', 'discount_reason', 'total_amount', 'paid_amount', 'cancel_reason'];
    }
}
