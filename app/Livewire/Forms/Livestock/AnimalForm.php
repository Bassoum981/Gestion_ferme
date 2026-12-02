<?php

namespace App\Livewire\Forms\Livestock;

use App\Enums\AnimalOrigin;
use App\Enums\Sex;
use App\Models\Animal;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * Fiche animal (admin). Le cheptel n'est choisi qu'à la création (ensuite : transfert).
 * Unicité du n° de boucle (archives comprises) et cohérence des parents : AnimalService.
 */
class AnimalForm extends Form
{
    public string $tag_number = '';

    public string $name = '';

    public int|string|null $herd_id = null;

    public string $sex = 'female';

    public string $breed = '';

    public string $birth_date = '';

    public string $origin = 'purchase';

    public string $purchase_date = '';

    public int|string|null $purchase_price = null;

    public int|string|null $mother_id = null;

    public int|string|null $father_id = null;

    /** Création (cheptel requis) ou modification. Non public : fixé par le composant. */
    protected bool $creating = true;

    public function creating(bool $creating = true): static
    {
        $this->creating = $creating;

        return $this;
    }

    public function fillFrom(Animal $animal): void
    {
        $this->tag_number = $animal->tag_number;
        $this->name = $animal->name ?? '';
        $this->herd_id = $animal->herd_id;
        $this->sex = $animal->sex->value;
        $this->breed = $animal->breed ?? '';
        $this->birth_date = $animal->birth_date?->toDateString() ?? '';
        $this->origin = $animal->origin->value;
        $this->purchase_date = $animal->purchase_date?->toDateString() ?? '';
        $this->purchase_price = $animal->purchase_price;
        $this->mother_id = $animal->mother_id;
        $this->father_id = $animal->father_id;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $rules = [
            'tag_number' => ['required', 'string', 'max:30', 'regex:/^[\pL\pN][\pL\pN \-\/.]*$/u'],
            'name' => ['nullable', 'string', 'max:100'],
            'sex' => ['required', Rule::enum(Sex::class)],
            'breed' => ['nullable', 'string', 'max:100'],
            // Né à la ferme : naissance obligatoire ; acheté : date d'achat obligatoire, naissance si connue.
            'birth_date' => [Rule::requiredIf(fn (): bool => $this->origin === AnimalOrigin::BornOnFarm->value), 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'origin' => ['required', Rule::enum(AnimalOrigin::class)],
            'purchase_date' => [Rule::requiredIf(fn (): bool => $this->origin === AnimalOrigin::Purchase->value), 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'purchase_price' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'mother_id' => ['nullable', 'integer'],
            'father_id' => ['nullable', 'integer'],
        ];

        if ($this->creating) {
            $rules['herd_id'] = ['required', 'integer', Rule::exists('herds', 'id')->whereNull('deleted_at')];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'tag_number' => 'n° de boucle',
            'name' => 'nom',
            'herd_id' => 'cheptel',
            'sex' => 'sexe',
            'breed' => 'race',
            'birth_date' => 'date de naissance',
            'origin' => 'origine',
            'purchase_date' => 'date d\'achat',
            'purchase_price' => 'prix d\'achat',
            'mother_id' => 'mère',
            'father_id' => 'père',
        ];
    }

    /**
     * @return array{tag_number: string, name: ?string, sex: Sex, breed: ?string, birth_date: ?CarbonImmutable, origin: AnimalOrigin, purchase_date: ?CarbonImmutable, purchase_price: ?int, mother_id: ?int, father_id: ?int}
     */
    public function toData(): array
    {
        return [
            'tag_number' => $this->tag_number,
            'name' => $this->name,
            'sex' => Sex::from($this->sex),
            'breed' => $this->breed,
            'birth_date' => $this->parseDate($this->birth_date),
            'origin' => AnimalOrigin::from($this->origin),
            'purchase_date' => $this->parseDate($this->purchase_date),
            'purchase_price' => $this->nullableInt($this->purchase_price),
            'mother_id' => $this->nullableInt($this->mother_id),
            'father_id' => $this->nullableInt($this->father_id),
        ];
    }

    private function parseDate(string $value): ?CarbonImmutable
    {
        return $value === '' ? null : (CarbonImmutable::createFromFormat('!Y-m-d', $value) ?: null);
    }

    private function nullableInt(int|string|null $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
