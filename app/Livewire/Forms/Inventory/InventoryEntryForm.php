<?php

namespace App\Livewire\Forms\Inventory;

use App\Enums\CostTargetType;
use App\Support\Quantity;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * Mouvement d'intrant : consommation, perte (inventory.consume), achat ou ajustement (inventory.manage).
 * Quantité décimale (« 12,5 ») ; stock, coût moyen et cibles : InventoryService.
 */
class InventoryEntryForm extends Form
{
    public const KINDS = ['consumption', 'loss', 'purchase', 'adjustment'];

    public int|string|null $item_id = null;

    public string $date = '';

    public string $quantity = '';

    /** Ajustement : 'in' ou 'out'. */
    public string $direction = 'out';

    /** Achat : montant total payé, FCFA. */
    public int|string|null $amount = null;

    public int|string|null $supplier_id = null;

    public string $target_type = '';

    public int|string|null $target_id = null;

    public string $notes = '';

    /** Fixé par le composant avant validation, jamais par le client. */
    protected string $kind = 'consumption';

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
            'item_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'quantity' => ['required', 'regex:/^\d{1,11}([.,]\d{1,3})?$/'],
            'notes' => [$this->kind === 'adjustment' ? 'required' : 'nullable', 'string', 'max:255'],
        ];

        return match ($this->kind) {
            'consumption' => $rules + [
                'target_type' => ['nullable', Rule::enum(CostTargetType::class)],
                'target_id' => ['nullable', 'required_with:target_type', 'integer'],
            ],
            'purchase' => $rules + [
                'amount' => ['required', 'integer', 'min:1', 'max:1000000000000'],
                'supplier_id' => ['nullable', 'integer', Rule::exists('suppliers', 'id')->whereNull('deleted_at')],
            ],
            'adjustment' => $rules + ['direction' => ['required', Rule::in(['in', 'out'])]],
            default => $rules,
        };
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'item_id' => 'intrant', 'date' => 'date', 'quantity' => 'quantité', 'direction' => 'sens',
            'amount' => 'montant payé', 'supplier_id' => 'fournisseur', 'target_type' => 'imputation',
            'target_id' => 'cible', 'notes' => $this->kind === 'adjustment' ? 'motif' : 'note',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return ['quantity.regex' => 'La quantité doit être un nombre positif, trois décimales au plus (ex. 12,5).'];
    }

    public function parsedDate(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $this->date) ?: CarbonImmutable::today();
    }

    public function quantityMilli(): int
    {
        return Quantity::toMilli($this->quantity);
    }

    public function targetType(): ?CostTargetType
    {
        return $this->target_type === '' ? null : CostTargetType::from($this->target_type);
    }

    public function targetId(): ?int
    {
        return $this->target_type === '' || $this->target_id === null || $this->target_id === '' ? null : (int) $this->target_id;
    }

    public function cleanNotes(): ?string
    {
        return trim($this->notes) === '' ? null : trim($this->notes);
    }
}
