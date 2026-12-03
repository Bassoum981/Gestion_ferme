<?php

namespace App\Livewire\Forms\Inventory;

use App\Models\InventoryItem;
use App\Support\Quantity;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * Fiche d'un intrant (catalogue, admin). Unité figée après usage : InventoryItemService.
 */
class InventoryItemForm extends Form
{
    public string $name = '';

    public string $unit = '';

    public string $alert_threshold = '';

    public int|string|null $expense_category_id = null;

    public bool $is_active = true;

    /** Identifiant à ignorer pour l'unicité (édition). Non public : jamais envoyé au client. */
    protected ?int $ignoreId = null;

    public function ignoring(?int $id): static
    {
        $this->ignoreId = $id;

        return $this;
    }

    public function fillFrom(InventoryItem $item): void
    {
        $this->name = $item->name;
        $this->unit = $item->unit;
        $threshold = $item->thresholdMilli();
        $this->alert_threshold = $threshold === null ? '' : Quantity::format($threshold);
        $this->expense_category_id = $item->expense_category_id;
        $this->is_active = $item->is_active;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('inventory_items', 'name')->ignore($this->ignoreId)],
            'unit' => ['required', 'string', 'max:20'],
            'alert_threshold' => ['nullable', 'regex:/^\d{1,11}([.,]\d{1,3})?$/'],
            'expense_category_id' => ['required', 'integer', Rule::exists('expense_categories', 'id')->whereNull('deleted_at')],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return ['name' => 'nom', 'unit' => 'unité', 'alert_threshold' => "seuil d'alerte", 'expense_category_id' => 'catégorie de dépense'];
    }

    /**
     * @return array{name: string, unit: string, alert_threshold: ?int, expense_category_id: int, is_active: bool}
     */
    public function toData(): array
    {
        return [
            'name' => $this->name,
            'unit' => $this->unit,
            'alert_threshold' => trim($this->alert_threshold) === '' ? null : Quantity::toMilli($this->alert_threshold),
            'expense_category_id' => (int) $this->expense_category_id,
            'is_active' => $this->is_active,
        ];
    }
}
