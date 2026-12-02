<?php

namespace App\Livewire\Forms\Poultry;

use App\Models\EggCollection;
use Livewire\Form;

/**
 * Saisie terrain d'une collecte : œufs ramassés (cassés inclus) et cassés.
 * Le lot et la date ne sont pas des champs : ils viennent du composant (#[Locked]).
 * La règle « cassés ≤ collectés » est vérifiée par EggStockService (source unique).
 */
class EggCollectionForm extends Form
{
    public int|string|null $collected = null;

    public int|string|null $broken = 0;

    public string $notes = '';

    public function fillFrom(EggCollection $collection): void
    {
        $this->collected = $collection->collected;
        $this->broken = $collection->broken;
        $this->notes = $collection->notes ?? '';
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'collected' => ['required', 'integer', 'min:0', 'max:1000000'],
            'broken' => ['required', 'integer', 'min:0', 'max:1000000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'collected' => 'œufs collectés',
            'broken' => 'œufs cassés',
            'notes' => 'note',
        ];
    }

    /**
     * @return array{collected: int, broken: int, notes: ?string}
     */
    public function toData(): array
    {
        $notes = trim($this->notes);

        return [
            'collected' => (int) $this->collected,
            'broken' => (int) $this->broken,
            'notes' => $notes === '' ? null : $notes,
        ];
    }
}
