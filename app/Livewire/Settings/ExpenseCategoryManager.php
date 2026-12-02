<?php

namespace App\Livewire\Settings;

use App\Exceptions\Domain\BusinessRuleException;
use App\Livewire\Forms\Settings\ExpenseCategoryForm;
use App\Models\ExpenseCategory;
use App\Repositories\Contracts\ExpenseCategoryRepositoryInterface;
use App\Services\ExpenseCategoryService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Paramétrage des catégories de dépenses : présentation uniquement, logique dans ExpenseCategoryService.
 */
#[Layout('layouts.app')]
#[Title('Catégories de dépenses')]
class ExpenseCategoryManager extends Component
{
    public ExpenseCategoryForm $form;

    #[Locked]
    public ?int $editingId = null;

    public bool $showForm = false;

    public function mount(): void
    {
        $this->authorize('viewAny', ExpenseCategory::class);
    }

    /**
     * @return Collection<int, ExpenseCategory>
     */
    #[Computed]
    public function categories(): Collection
    {
        return app(ExpenseCategoryRepositoryInterface::class)->all();
    }

    public function create(): void
    {
        $this->authorize('create', ExpenseCategory::class);

        $this->form->reset();
        $this->resetValidation();
        $this->editingId = null;
        $this->showForm = true;
    }

    public function edit(int $id, ExpenseCategoryRepositoryInterface $repository): void
    {
        $category = $repository->findOrFail($id);
        $this->authorize('update', $category);

        $this->resetValidation();
        $this->form->fillFrom($category);
        $this->editingId = $category->id;
        $this->showForm = true;
    }

    public function save(ExpenseCategoryService $service, ExpenseCategoryRepositoryInterface $repository): void
    {
        $category = $this->editingId !== null ? $repository->findOrFail($this->editingId) : null;
        $this->authorize($category ? 'update' : 'create', $category ?? ExpenseCategory::class);

        $this->form->ignoring($this->editingId)->validate();

        if ($category) {
            $service->update($category, $this->form->toData());
        } else {
            $service->create($this->form->toData());
        }

        $this->showForm = false;
        unset($this->categories);
        $this->dispatch('notify', message: $category ? 'Catégorie modifiée.' : 'Catégorie ajoutée.');
    }

    public function archive(int $id, ExpenseCategoryService $service, ExpenseCategoryRepositoryInterface $repository): void
    {
        $category = $repository->findOrFail($id);
        $this->authorize('delete', $category);

        try {
            $service->archive($category);
            unset($this->categories);
            $this->dispatch('notify', message: "Catégorie « {$category->name} » archivée.");
        } catch (BusinessRuleException $exception) {
            $this->dispatch('notify', message: $exception->getMessage(), type: 'error');
        }
    }

    public function render(): View
    {
        return view('livewire.settings.expense-category-manager');
    }
}
