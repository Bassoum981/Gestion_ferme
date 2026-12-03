<?php

namespace App\Livewire\Forms\Expenses;

use App\Enums\CostTargetType;
use App\Models\Expense;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * Dépense (admin). Le justificatif est validé et stocké par le composant (fichier HTTP).
 */
class ExpenseForm extends Form
{
    public int|string|null $expense_category_id = null;

    public int|string|null $supplier_id = null;

    public string $date = '';

    public int|string|null $amount = null;

    public string $description = '';

    public string $target_type = '';

    public int|string|null $target_id = null;

    public function fillFrom(Expense $expense): void
    {
        $this->expense_category_id = $expense->expense_category_id;
        $this->supplier_id = $expense->supplier_id;
        $this->date = $expense->date->toDateString();
        $this->amount = $expense->amount;
        $this->description = $expense->description;
        $this->target_type = (string) $expense->target_type;
        $this->target_id = $expense->target_id;
    }

    /**
     * Catégorie et fournisseur existants ; un élément archivé reste accepté s'il était déjà
     * celui de la dépense (contrôle fin dans ExpenseService).
     *
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'expense_category_id' => ['required', 'integer', Rule::exists('expense_categories', 'id')],
            'supplier_id' => ['nullable', 'integer', Rule::exists('suppliers', 'id')],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000000'],
            'description' => ['required', 'string', 'max:255'],
            'target_type' => ['nullable', Rule::enum(CostTargetType::class)],
            'target_id' => ['nullable', 'required_with:target_type', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'expense_category_id' => 'catégorie', 'supplier_id' => 'fournisseur', 'date' => 'date',
            'amount' => 'montant', 'description' => 'description', 'target_type' => 'imputation', 'target_id' => 'cible',
        ];
    }

    /**
     * @return array{expense_category_id: int, supplier_id: ?int, date: CarbonImmutable, amount: int, description: string, target_type: ?CostTargetType, target_id: ?int}
     */
    public function toData(): array
    {
        $type = $this->target_type === '' ? null : CostTargetType::from($this->target_type);

        return [
            'expense_category_id' => (int) $this->expense_category_id,
            'supplier_id' => $this->supplier_id === null || $this->supplier_id === '' ? null : (int) $this->supplier_id,
            'date' => CarbonImmutable::createFromFormat('!Y-m-d', $this->date) ?: CarbonImmutable::today(),
            'amount' => (int) $this->amount,
            'description' => $this->description,
            'target_type' => $type,
            'target_id' => $type === null ? null : (int) $this->target_id,
        ];
    }
}
