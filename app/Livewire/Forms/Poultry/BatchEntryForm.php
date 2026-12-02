<?php

namespace App\Livewire\Forms\Poultry;

use App\Enums\BatchOutputType;
use App\Models\BatchMortality;
use App\Models\BatchOutput;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * Formulaire de saisie dans un lot : mortalité (avec cause) ou sortie (avec type).
 * Un seul formulaire court pour le terrain : date, nombre, cause ou type, note.
 */
class BatchEntryForm extends Form
{
    public string $date = '';

    public int|string|null $quantity = null;

    public string $cause = '';

    public string $type = 'live_sale';

    public string $notes = '';

    /** 'mortality' ou 'output'. Non public : fixé par le composant avant validation. */
    protected string $kind = 'mortality';

    public function forKind(string $kind): static
    {
        $this->kind = $kind;

        return $this;
    }

    public function fillFrom(BatchMortality|BatchOutput $entry): void
    {
        $this->date = $entry->date->toDateString();
        $this->quantity = $entry->quantity;
        $this->notes = $entry->notes ?? '';

        if ($entry instanceof BatchMortality) {
            $this->cause = $entry->cause ?? '';
        } else {
            $this->type = $entry->type->value;
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $rules = [
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];

        if ($this->kind === 'mortality') {
            $rules['cause'] = ['nullable', 'string', 'max:255'];
        } else {
            // L'abattage passe par la mise en boîtes (Production) : pas de saisie manuelle.
            $rules['type'] = ['required', Rule::enum(BatchOutputType::class)->except([BatchOutputType::Slaughter])];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'date' => 'date',
            'quantity' => 'nombre',
            'cause' => 'cause',
            'type' => 'type de sortie',
            'notes' => 'note',
        ];
    }

    /**
     * @return array{date: CarbonImmutable, quantity: int, cause: ?string, notes: ?string}
     */
    public function toMortalityData(): array
    {
        return [
            'date' => $this->parsedDate(),
            'quantity' => (int) $this->quantity,
            'cause' => $this->nullable($this->cause),
            'notes' => $this->nullable($this->notes),
        ];
    }

    /**
     * @return array{date: CarbonImmutable, type: BatchOutputType, quantity: int, notes: ?string}
     */
    public function toOutputData(): array
    {
        return [
            'date' => $this->parsedDate(),
            'type' => BatchOutputType::from($this->type),
            'quantity' => (int) $this->quantity,
            'notes' => $this->nullable($this->notes),
        ];
    }

    private function parsedDate(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $this->date) ?: CarbonImmutable::today();
    }

    private function nullable(string $value): ?string
    {
        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
