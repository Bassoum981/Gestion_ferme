<?php

namespace App\Livewire\Forms\Sales;

use App\Enums\CostTargetType;
use App\Enums\RevenueKind;
use App\Models\Revenue;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * Recette : saisie (objet, montant dû) et correction (client, montant, libellé, imputation).
 * Les contrôles métier (stock d'œufs, animal présent, montant ≥ encaissé) sont dans RevenueService.
 */
class RevenueForm extends Form
{
    public string $date = '';

    public int|string|null $customer_id = null;

    public string $kind = 'product';

    public int|string|null $product_id = null;

    public int|string|null $quantity = 1;

    public int|string|null $animal_id = null;

    public string $label = '';

    public int|string|null $amount = null;

    public string $description = '';

    public string $target_type = '';

    public int|string|null $target_id = null;

    /** Correction : l'objet et la date sont figés, seuls les champs modifiables sont validés. */
    protected bool $editing = false;

    public function fillFrom(Revenue $revenue): void
    {
        $this->editing = true;
        $this->date = $revenue->date->toDateString();
        $this->customer_id = $revenue->customer_id;
        $this->kind = $revenue->kind->value;
        $this->label = $revenue->label;
        $this->amount = $revenue->amount;
        $this->description = (string) $revenue->description;
        $this->target_type = $revenue->kind === RevenueKind::Animal ? '' : (string) $revenue->target_type;
        $this->target_id = $revenue->kind === RevenueKind::Animal ? null : $revenue->target_id;
    }

    public function forCreation(): void
    {
        $this->editing = false;
    }

    public function forEditing(RevenueKind $kind): void
    {
        $this->editing = true;
        $this->kind = $kind->value;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $rules = [
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000000'],
            'description' => ['nullable', 'string', 'max:2000'],
            // Une recette s'impute à un lot ou à un cheptel ; l'animal, seulement par sa vente.
            'target_type' => ['nullable', Rule::in([CostTargetType::PoultryBatch->value, CostTargetType::Herd->value])],
            'target_id' => ['nullable', 'required_with:target_type', 'integer'],
            'label' => [$this->kind === RevenueKind::Other->value ? 'required' : 'nullable', 'string', 'max:255'],
        ];

        if ($this->editing) {
            return $rules;
        }

        return $rules + [
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'kind' => ['required', Rule::enum(RevenueKind::class)],
            'product_id' => [$this->kind === RevenueKind::Product->value ? 'required' : 'nullable', 'integer'],
            'quantity' => [$this->kind === RevenueKind::Product->value ? 'required' : 'nullable', 'integer', 'min:1', 'max:100000'],
            'animal_id' => [$this->kind === RevenueKind::Animal->value ? 'required' : 'nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'date' => 'date', 'customer_id' => 'client', 'kind' => 'objet', 'product_id' => 'produit',
            'quantity' => 'quantité', 'animal_id' => 'animal', 'label' => 'libellé', 'amount' => 'montant',
            'description' => 'description', 'target_type' => 'imputation', 'target_id' => 'cible',
        ];
    }

    /**
     * @return array{date: CarbonImmutable, customer_id: ?int, kind: RevenueKind, product_id: ?int, quantity: ?int, animal_id: ?int, label: ?string, amount: int, description: ?string, target_type: ?CostTargetType, target_id: ?int}
     */
    public function toData(): array
    {
        $kind = RevenueKind::from($this->kind);
        $type = $this->target_type === '' ? null : CostTargetType::from($this->target_type);

        return [
            'date' => CarbonImmutable::createFromFormat('!Y-m-d', $this->date) ?: CarbonImmutable::today(),
            'customer_id' => $this->customer_id === null || $this->customer_id === '' ? null : (int) $this->customer_id,
            'kind' => $kind,
            'product_id' => $kind === RevenueKind::Product ? (int) $this->product_id : null,
            'quantity' => $kind === RevenueKind::Product ? (int) $this->quantity : null,
            'animal_id' => $kind === RevenueKind::Animal ? (int) $this->animal_id : null,
            'label' => $kind === RevenueKind::Other ? $this->label : null,
            'amount' => (int) $this->amount,
            'description' => $this->description,
            'target_type' => $kind === RevenueKind::Animal ? null : $type,
            'target_id' => $kind === RevenueKind::Animal || $type === null ? null : (int) $this->target_id,
        ];
    }
}
