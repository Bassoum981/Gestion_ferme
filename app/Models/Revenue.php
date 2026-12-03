<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\RevenueKind;
use App\Models\Concerns\HasCreator;
use App\Models\Concerns\LogsBusinessActivity;
use Carbon\CarbonImmutable;
use Database\Factories\RevenueFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Recette : entrée d'argent attendue sur un seul objet (produit, animal ou libellé libre).
 *
 * Tous les attributs sont fixés par RevenueService (forceFill) : rien n'est assignable en masse.
 * Jamais supprimée : une recette erronée s'annule, son numéro reste dans le journal.
 *
 * @property int $id
 * @property string $number
 * @property CarbonImmutable $date
 * @property int|null $customer_id
 * @property RevenueKind $kind
 * @property int|null $product_id
 * @property int|null $animal_id
 * @property int|null $quantity
 * @property string $label
 * @property int $amount
 * @property int $paid_amount
 * @property string|null $target_type
 * @property int|null $target_id
 * @property string|null $description
 * @property CarbonImmutable|null $cancelled_at
 * @property string|null $cancel_reason
 * @property-read Customer|null $customer
 * @property-read Product|null $product
 * @property-read Animal|null $animal
 * @property-read Model|null $target
 * @property-read Collection<int, RevenuePayment> $payments
 * @property-read User|null $canceller
 */
class Revenue extends Model
{
    /** @use HasFactory<RevenueFactory> */
    use HasCreator, HasFactory, LogsBusinessActivity;

    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'kind' => RevenueKind::class,
            'quantity' => 'integer',
            'amount' => 'integer',
            'paid_amount' => 'integer',
            'cancelled_at' => 'immutable_datetime',
        ];
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    /**
     * Créance : reste dû d'une recette non annulée.
     */
    public function remainingAmount(): int
    {
        return $this->isCancelled() ? 0 : max(0, $this->amount - $this->paid_amount);
    }

    public function paymentStatus(): PaymentStatus
    {
        return PaymentStatus::for($this->amount, $this->paid_amount);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Animal, $this>
     */
    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class)->withTrashed();
    }

    /**
     * Imputation (lot, cheptel, ou l'animal vendu) : sert à la marge par lot / cheptel.
     *
     * @return MorphTo<Model, $this>
     */
    public function target(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return HasMany<RevenuePayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(RevenuePayment::class)->orderBy('date')->orderBy('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * Attributs fixés par le service (hors $fillable) à tracer dans le journal d'audit.
     *
     * @return list<string>
     */
    protected function activityLogExtra(): array
    {
        return ['number', 'date', 'customer_id', 'kind', 'product_id', 'animal_id', 'quantity', 'label', 'amount', 'paid_amount', 'target_type', 'target_id', 'description', 'cancel_reason'];
    }
}
