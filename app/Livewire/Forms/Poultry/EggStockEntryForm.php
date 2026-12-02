<?php

namespace App\Livewire\Forms\Poultry;

use App\Enums\EggMovementType;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * Mouvement manuel du stock vrac : sortie (casse, autoconsommation) ou ajustement d'inventaire.
 *
 * La quantité est toujours saisie positive (clavier numérique du téléphone) ; le sens d'un
 * ajustement est un choix explicite (entrée / sortie), converti en quantité signée ici.
 */
class EggStockEntryForm extends Form
{
    public int|string|null $species_id = null;

    public string $date = '';

    public string $type = 'breakage';

    /** Sens d'un ajustement : 'in' (+) ou 'out' (−). */
    public string $direction = 'out';

    public int|string|null $quantity = null;

    public string $reason = '';

    /** 'loss' ou 'adjustment'. Non public : fixé par le composant avant validation. */
    protected string $kind = 'loss';

    public function forKind(string $kind): static
    {
        $this->kind = $kind;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $rules = [
            'species_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
        ];

        if ($this->kind === 'adjustment') {
            $rules['direction'] = ['required', Rule::in(['in', 'out'])];
            $rules['reason'] = ['required', 'string', 'max:255'];
        } else {
            $rules['type'] = ['required', Rule::in([EggMovementType::Breakage->value, EggMovementType::SelfConsumption->value])];
            $rules['reason'] = ['nullable', 'string', 'max:255'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'species_id' => 'espèce',
            'date' => 'date',
            'type' => 'type de sortie',
            'direction' => 'sens',
            'quantity' => 'nombre d\'œufs',
            'reason' => 'motif',
        ];
    }

    public function parsedDate(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $this->date) ?: CarbonImmutable::today();
    }

    public function lossType(): EggMovementType
    {
        return EggMovementType::from($this->type);
    }

    /**
     * Quantité signée d'un ajustement.
     */
    public function signedQuantity(): int
    {
        return $this->direction === 'in' ? (int) $this->quantity : -(int) $this->quantity;
    }

    public function reasonOrNull(): ?string
    {
        $reason = trim($this->reason);

        return $reason === '' ? null : $reason;
    }
}
