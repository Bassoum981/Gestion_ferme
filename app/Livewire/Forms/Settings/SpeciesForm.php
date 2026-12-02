<?php

namespace App\Livewire\Forms\Settings;

use App\Enums\SpeciesCategory;
use App\Models\Species;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * Formulaire espèce : validation centralisée (CLAUDE.md, section 8).
 * Les champs numériques arrivent du navigateur sous forme de chaînes ; toData() les type.
 */
class SpeciesForm extends Form
{
    public string $name = '';

    public string $category = 'poultry';

    public int|string|null $incubation_days = null;

    public int|string|null $laying_start_weeks = null;

    public bool $is_active = true;

    /**
     * Identifiant à ignorer pour la règle d'unicité (édition). Non public : jamais envoyé au client.
     */
    protected ?int $ignoreId = null;

    public function ignoring(?int $id): static
    {
        $this->ignoreId = $id;

        return $this;
    }

    public function fillFrom(Species $species): void
    {
        $this->name = $species->name;
        $this->category = $species->category->value;
        $this->incubation_days = $species->incubation_days;
        $this->laying_start_weeks = $species->laying_start_weeks;
        $this->is_active = $species->is_active;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $isLivestock = fn (): bool => $this->category === SpeciesCategory::Livestock->value;

        return [
            // Unicité vérifiée y compris parmi les espèces archivées (contrainte en base).
            'name' => ['required', 'string', 'max:100', Rule::unique('species', 'name')->ignore($this->ignoreId)],
            'category' => ['required', Rule::enum(SpeciesCategory::class)],
            'incubation_days' => ['nullable', 'integer', 'min:1', 'max:60', Rule::prohibitedIf($isLivestock)],
            'laying_start_weeks' => ['nullable', 'integer', 'min:1', 'max:104', Rule::prohibitedIf($isLivestock)],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'incubation_days.prohibited' => 'La durée d\'incubation est réservée aux volailles.',
            'laying_start_weeks.prohibited' => 'L\'âge d\'entrée en ponte est réservé aux volailles.',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'name' => 'nom',
            'category' => 'famille',
            'incubation_days' => 'durée d\'incubation',
            'laying_start_weeks' => 'âge d\'entrée en ponte',
        ];
    }

    /**
     * Données typées pour SpeciesService (après validation).
     *
     * @return array{name: string, category: SpeciesCategory, incubation_days: ?int, laying_start_weeks: ?int, is_active: bool}
     */
    public function toData(): array
    {
        return [
            'name' => $this->name,
            'category' => SpeciesCategory::from($this->category),
            'incubation_days' => self::toNullableInt($this->incubation_days),
            'laying_start_weeks' => self::toNullableInt($this->laying_start_weeks),
            'is_active' => $this->is_active,
        ];
    }

    private static function toNullableInt(int|string|null $value): ?int
    {
        return ($value === null || $value === '') ? null : (int) $value;
    }
}
