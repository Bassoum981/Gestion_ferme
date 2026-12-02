<?php

namespace App\Models;

use App\Enums\AnimalOrigin;
use App\Enums\AnimalStatus;
use App\Enums\Sex;
use App\Models\Concerns\HasCreator;
use App\Models\Concerns\LogsBusinessActivity;
use Carbon\CarbonImmutable;
use Database\Factories\AnimalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Ruminant suivi individuellement (CLAUDE.md, section 4.5).
 *
 * `purchase_price` est une donnée financière : masquée à la sérialisation ($hidden) et
 * affichée uniquement aux détenteurs de finance.view.
 *
 * @property int $id
 * @property string $tag_number
 * @property string|null $name
 * @property int $species_id
 * @property int $herd_id
 * @property Sex $sex
 * @property string|null $breed
 * @property CarbonImmutable|null $birth_date
 * @property AnimalOrigin $origin
 * @property CarbonImmutable|null $purchase_date Date d'achat (animal acheté)
 * @property int|null $purchase_price FCFA
 * @property int|null $mother_id
 * @property int|null $father_id
 * @property AnimalStatus $status
 * @property CarbonImmutable|null $exit_date
 * @property-read Species $species
 * @property-read Herd $herd
 * @property-read Animal|null $mother
 * @property-read Animal|null $father
 */
class Animal extends Model
{
    /** @use HasFactory<AnimalFactory> */
    use HasCreator, HasFactory, LogsBusinessActivity, SoftDeletes;

    /**
     * `herd_id` change par un transfert ; `status` et `exit_date` par les événements de sortie
     * (ou la vente) : le service les fixe explicitement, ils ne sont pas fillables.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tag_number',
        'name',
        'species_id',
        'sex',
        'breed',
        'birth_date',
        'origin',
        'purchase_date',
        'purchase_price',
        'mother_id',
        'father_id',
    ];

    /** @var list<string> */
    protected $hidden = ['purchase_price'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sex' => Sex::class,
            'origin' => AnimalOrigin::class,
            'status' => AnimalStatus::class,
            'birth_date' => 'immutable_date',
            'purchase_date' => 'immutable_date',
            'exit_date' => 'immutable_date',
            'purchase_price' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Species, $this>
     */
    public function species(): BelongsTo
    {
        return $this->belongsTo(Species::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Herd, $this>
     */
    public function herd(): BelongsTo
    {
        return $this->belongsTo(Herd::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Animal, $this>
     */
    public function mother(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'mother_id')->withTrashed();
    }

    /**
     * @return BelongsTo<Animal, $this>
     */
    public function father(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'father_id')->withTrashed();
    }

    /**
     * @return HasMany<AnimalEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(AnimalEvent::class);
    }

    public function isActive(): bool
    {
        return $this->status === AnimalStatus::Active;
    }

    /**
     * Libellé court : n° de boucle, et nom s'il existe.
     */
    public function label(): string
    {
        return $this->name ? "{$this->tag_number} · {$this->name}" : $this->tag_number;
    }

    /**
     * Date à partir de laquelle l'animal est à la ferme : achat pour un animal acheté,
     * sinon naissance. Aucun événement ne peut la précéder.
     */
    public function arrivalDate(): ?CarbonImmutable
    {
        return $this->purchase_date ?? $this->birth_date;
    }

    /**
     * Âge lisible (« 2 ans 3 mois », « 5 mois », « 12 j »), null si la date de naissance est inconnue.
     */
    public function age(): ?string
    {
        if ($this->birth_date === null) {
            return null;
        }

        $end = $this->exit_date ?? CarbonImmutable::today();
        $diff = $this->birth_date->diff($end);

        return match (true) {
            $diff->y > 0 => $diff->y.' an'.($diff->y > 1 ? 's' : '').($diff->m > 0 ? ' '.$diff->m.' mois' : ''),
            $diff->m > 0 => $diff->m.' mois',
            default => $diff->d.' j',
        };
    }
}
