<?php

namespace App\Models;

use App\Enums\SpeciesCategory;
use App\Models\Concerns\HasCreator;
use App\Models\Concerns\LogsBusinessActivity;
use Database\Factories\SpeciesFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Espèce élevée à la ferme (volaille ou ruminant).
 *
 * @property int $id
 * @property string $name
 * @property string|null $code Abréviation (3 lettres), préfixe des codes de lot
 * @property SpeciesCategory $category
 * @property int|null $incubation_days
 * @property int|null $laying_start_weeks
 * @property bool $is_active
 */
class Species extends Model
{
    /** @use HasFactory<SpeciesFactory> */
    use HasCreator, HasFactory, LogsBusinessActivity, SoftDeletes;

    /**
     * « species » est invariable : Laravel déduirait « species » de toute façon,
     * mais on l'explicite pour éviter toute ambiguïté.
     */
    protected $table = 'species';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'code',
        'category',
        'incubation_days',
        'laying_start_weeks',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => SpeciesCategory::class,
            'incubation_days' => 'integer',
            'laying_start_weeks' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * @return HasMany<PoultryBatch, $this>
     */
    public function poultryBatches(): HasMany
    {
        return $this->hasMany(PoultryBatch::class);
    }

    /**
     * @return HasMany<EggStockMovement, $this>
     */
    public function eggStockMovements(): HasMany
    {
        return $this->hasMany(EggStockMovement::class);
    }

    /**
     * @return HasMany<Incubation, $this>
     */
    public function incubations(): HasMany
    {
        return $this->hasMany(Incubation::class);
    }

    /**
     * @return HasMany<Herd, $this>
     */
    public function herds(): HasMany
    {
        return $this->hasMany(Herd::class);
    }

    /**
     * @return HasMany<Animal, $this>
     */
    public function animals(): HasMany
    {
        return $this->hasMany(Animal::class);
    }

    /**
     * Règle 7 (CLAUDE.md) : seule une volaille avec une durée d'incubation peut être mise en couveuse.
     */
    public function canBeIncubated(): bool
    {
        return $this->category === SpeciesCategory::Poultry && $this->incubation_days !== null;
    }
}
