<?php

namespace App\Models;

use App\Enums\ProductType;
use App\Models\Concerns\HasCreator;
use App\Models\Concerns\LogsBusinessActivity;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Produit fini : une espèce de volaille, un type (œufs, viande, vif) et un conditionnement.
 *
 * @property int $id
 * @property int $species_id
 * @property ProductType $type
 * @property int $packaging_id
 * @property int $default_price Prix par défaut en FCFA
 * @property bool $is_active
 * @property-read Species $species
 * @property-read Packaging $packaging
 */
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasCreator, HasFactory, LogsBusinessActivity, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'species_id',
        'type',
        'packaging_id',
        'default_price',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'default_price' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Espèce, y compris archivée : un produit ancien doit rester lisible.
     *
     * @return BelongsTo<Species, $this>
     */
    public function species(): BelongsTo
    {
        return $this->belongsTo(Species::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Packaging, $this>
     */
    public function packaging(): BelongsTo
    {
        return $this->belongsTo(Packaging::class)->withTrashed();
    }

    /**
     * Libellé calculé (pas de colonne `name`) : « Œufs de caille · Barquette de 30 ».
     */
    public function label(): string
    {
        return sprintf('%s de %s · %s', $this->type->label(), Str::lower($this->species->name), $this->packaging->name);
    }
}
