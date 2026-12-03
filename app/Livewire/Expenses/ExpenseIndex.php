<?php

namespace App\Livewire\Expenses;

use App\Exceptions\Domain\BusinessRuleException;
use App\Livewire\Concerns\WithCostTargets;
use App\Livewire\Forms\Expenses\ExpenseForm;
use App\Livewire\Inventory\InventoryIndex;
use App\Models\Expense;
use App\Repositories\Contracts\ExpenseCategoryRepositoryInterface;
use App\Repositories\Contracts\ExpenseRepositoryInterface;
use App\Repositories\Contracts\SupplierRepositoryInterface;
use App\Services\ExpenseService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Dépenses (admin) : liste par mois et catégorie avec total, saisie, modification, suppression,
 * justificatif (disque privé, téléchargement par route autorisée). Les dépenses d'achat
 * d'intrant se corrigent par l'annulation de l'achat (écran Intrants).
 *
 * @property-read CarbonImmutable $monthStart
 * @property-read Collection<int, Expense> $expenses
 * @property-read int $total
 */
#[Layout('layouts.app')]
#[Title('Dépenses')]
class ExpenseIndex extends Component
{
    use WithCostTargets, WithFileUploads;

    /** Mois affiché (AAAA-MM). Valeur invalide = mois courant. */
    #[Url(as: 'mois')]
    public string $month = '';

    #[Url(as: 'categorie')]
    public int $categoryFilter = 0;

    public ExpenseForm $form;

    public ?TemporaryUploadedFile $attachment = null;

    public bool $showForm = false;

    #[Locked]
    public ?int $editingId = null;

    /** Justificatif seul (dépense d'achat). */
    #[Locked]
    public bool $attachmentOnly = false;

    public function mount(): void
    {
        $this->authorize('viewAny', Expense::class);
        $this->month = $this->monthStart->format('Y-m');
    }

    #[Computed]
    public function monthStart(): CarbonImmutable
    {
        // La valeur vient de l'URL : format strict, sinon le mois courant.
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month) === 1
            ? CarbonImmutable::createFromFormat('!Y-m', $this->month)
            : null;

        return $month ?: CarbonImmutable::today()->startOfMonth();
    }

    /**
     * @return Collection<int, Expense>
     */
    #[Computed]
    public function expenses(): Collection
    {
        return app(ExpenseRepositoryInterface::class)->list($this->monthStart, $this->monthStart->endOfMonth(), $this->categoryFilter ?: null);
    }

    #[Computed]
    public function total(): int
    {
        return (int) $this->expenses->sum('amount');
    }

    public function previousMonth(): void
    {
        $this->goTo($this->monthStart->subMonth());
    }

    public function nextMonth(): void
    {
        $this->goTo($this->monthStart->addMonth());
    }

    public function updatedMonth(): void
    {
        unset($this->monthStart, $this->expenses, $this->total);
        $this->month = $this->monthStart->format('Y-m');
    }

    public function updatedCategoryFilter(): void
    {
        unset($this->expenses, $this->total);
    }

    public function create(): void
    {
        $this->authorize('create', Expense::class);

        $this->form->reset();
        $this->resetValidation();
        $this->attachment = null;
        $this->editingId = null;
        $this->attachmentOnly = false;
        $this->form->date = today()->toDateString();
        $this->form->expense_category_id = $this->categoryFilter ?: null;
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $expense = app(ExpenseRepositoryInterface::class)->findOrFail($id);
        $this->authorize('update', $expense);

        $this->resetValidation();
        $this->attachment = null;
        $this->form->fillFrom($expense);
        $this->editingId = $expense->id;
        $this->attachmentOnly = $expense->isPurchase();
        $this->showForm = true;
    }

    public function save(ExpenseService $service): void
    {
        $expense = $this->editingId !== null ? app(ExpenseRepositoryInterface::class)->findOrFail($this->editingId) : null;
        $this->authorize($expense ? 'update' : 'create', $expense ?? Expense::class);

        if (! $this->attachmentOnly) {
            $this->form->validate();
        }
        $this->validate(['attachment' => InventoryIndex::attachmentRules()], attributes: ['attachment' => 'justificatif']);

        $stored = $this->attachment?->store('expenses', ExpenseService::DISK);
        $path = is_string($stored) ? $stored : null;

        try {
            if ($expense === null) {
                $service->create($this->form->toData() + ['attachment_path' => $path]);
            } else {
                if (! $this->attachmentOnly) {
                    $service->update($expense, $this->form->toData());
                }
                if ($path !== null) {
                    $service->replaceAttachment($expense->fresh() ?? $expense, $path);
                }
            }
        } catch (BusinessRuleException $exception) {
            if ($path !== null) {
                Storage::disk(ExpenseService::DISK)->delete($path);
            }
            $this->addError('form.amount', $exception->getMessage());

            return;
        }

        $this->showForm = false;
        $this->attachment = null;
        unset($this->expenses, $this->total);
        $this->dispatch('notify', message: $expense ? 'Dépense modifiée.' : 'Dépense enregistrée.');
    }

    public function delete(int $id, ExpenseService $service): void
    {
        $expense = app(ExpenseRepositoryInterface::class)->findOrFail($id);
        $this->authorize('delete', $expense);

        try {
            $service->delete($expense);
            unset($this->expenses, $this->total);
            $this->dispatch('notify', message: 'Dépense supprimée.');
        } catch (BusinessRuleException $exception) {
            $this->dispatch('notify', message: $exception->getMessage(), type: 'error');
        }
    }

    public function render(): View
    {
        return view('livewire.expenses.expense-index', [
            'categories' => app(ExpenseCategoryRepositoryInterface::class)->all(),
            'suppliers' => $this->showForm ? app(SupplierRepositoryInterface::class)->all() : collect(),
            'editing' => $this->editingId !== null ? $this->expenses->firstWhere('id', $this->editingId) : null,
        ]);
    }

    private function goTo(CarbonImmutable $month): void
    {
        $this->month = $month->format('Y-m');
        unset($this->monthStart, $this->expenses, $this->total);
        $this->showForm = false;
    }
}
