<?php

namespace App\Livewire\Forms\Settings;

use App\Models\ExpenseCategory;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * Formulaire catégorie de dépenses : validation centralisée.
 */
class ExpenseCategoryForm extends Form
{
    public string $name = '';

    /** Identifiant à ignorer pour l'unicité (édition). Non public : jamais envoyé au client. */
    protected ?int $ignoreId = null;

    public function ignoring(?int $id): static
    {
        $this->ignoreId = $id;

        return $this;
    }

    public function fillFrom(ExpenseCategory $category): void
    {
        $this->name = $category->name;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('expense_categories', 'name')->ignore($this->ignoreId)],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return ['name' => 'nom'];
    }

    /**
     * @return array{name: string}
     */
    public function toData(): array
    {
        return ['name' => $this->name];
    }
}
