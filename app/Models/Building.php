<?php

namespace App\Models;

use App\Enums\BuildingType;
use App\Models\Concerns\HasCreator;
use App\Models\Concerns\LogsBusinessActivity;
use Database\Factories\BuildingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Bâtiment, enclos ou parc de la ferme.
 *
 * @property int $id
 * @property string $name
 * @property BuildingType $type
 * @property int|null $capacity
 */
class Building extends Model
{
    /** @use HasFactory<BuildingFactory> */
    use HasCreator, HasFactory, LogsBusinessActivity, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'type',
        'capacity',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => BuildingType::class,
            'capacity' => 'integer',
        ];
    }

    /**
     * @return HasMany<PoultryBatch, $this>
     */
    public function poultryBatches(): HasMany
    {
        return $this->hasMany(PoultryBatch::class);
    }

    /**
     * @return HasMany<Herd, $this>
     */
    public function herds(): HasMany
    {
        return $this->hasMany(Herd::class);
    }
}
