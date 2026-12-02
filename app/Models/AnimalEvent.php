<?php

namespace App\Models;

use App\Enums\AnimalEventType;
use App\Models\Concerns\HasCreator;
use App\Models\Concerns\LogsBusinessActivity;
use Carbon\CarbonImmutable;
use Database\Factories\AnimalEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Événement de la vie d'un animal.
 *
 * @property int $id
 * @property int $animal_id
 * @property CarbonImmutable $date
 * @property AnimalEventType $type
 * @property float|null $value Poids en kg (pesée)
 * @property string|null $details
 * @property int|null $offspring_id Petit créé (naissance)
 * @property int|null $from_herd_id Cheptel de départ (transfert)
 * @property int|null $to_herd_id Cheptel d'arrivée (transfert)
 * @property CarbonImmutable $created_at
 * @property-read Animal $animal
 * @property-read Animal|null $offspring
 * @property-read Herd|null $fromHerd
 * @property-read Herd|null $toHerd
 */
class AnimalEvent extends Model
{
    /** @use HasFactory<AnimalEventFactory> */
    use HasCreator, HasFactory, LogsBusinessActivity, SoftDeletes;

    /**
     * Le type et les liens (petit, cheptels) sont fixés par AnimalService à la création
     * et ne changent plus : seuls date, valeur et détails se corrigent.
     *
     * @var list<string>
     */
    protected $fillable = [
        'date',
        'value',
        'details',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'type' => AnimalEventType::class,
            'value' => 'float',
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Animal, $this>
     */
    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Animal, $this>
     */
    public function offspring(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'offspring_id')->withTrashed();
    }

    /**
     * @return BelongsTo<Herd, $this>
     */
    public function fromHerd(): BelongsTo
    {
        return $this->belongsTo(Herd::class, 'from_herd_id')->withTrashed();
    }

    /**
     * @return BelongsTo<Herd, $this>
     */
    public function toHerd(): BelongsTo
    {
        return $this->belongsTo(Herd::class, 'to_herd_id')->withTrashed();
    }
}
