<?php

namespace App\Livewire\Sales;

use App\Enums\SaleStatus;
use App\Exceptions\Domain\BusinessRuleException;
use App\Livewire\Forms\Sales\SaleForm;
use App\Models\Customer;
use App\Models\Sale;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use App\Repositories\Contracts\SaleRepositoryInterface;
use App\Services\SaleService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Liste des ventes : filtres (toutes, brouillons, impayées, annulées), client, recherche,
 * total des créances ; création d'un brouillon puis ouverture de sa fiche.
 *
 * @property-read Collection<int, Sale> $sales
 * @property-read int $receivable
 * @property-read Collection<int, Customer> $customers
 */
#[Layout('layouts.app')]
#[Title('Ventes')]
class SaleIndex extends Component
{
    public const FILTERS = ['toutes' => 'Toutes', 'brouillons' => 'Brouillons', 'impayees' => 'Non soldées', 'annulees' => 'Annulées'];

    #[Url(as: 'filtre')]
    public string $filter = 'toutes';

    #[Url(as: 'client')]
    public int $customerFilter = 0;

    #[Url(as: 'q')]
    public string $search = '';

    public SaleForm $form;

    public bool $showForm = false;

    public function mount(): void
    {
        $this->authorize('viewAny', Sale::class);

        if (! array_key_exists($this->filter, self::FILTERS)) {
            $this->filter = 'toutes';
        }
    }

    /**
     * @return Collection<int, Sale>
     */
    #[Computed]
    public function sales(): Collection
    {
        return app(SaleRepositoryInterface::class)->list(
            match ($this->filter) {
                'brouillons' => SaleStatus::Draft,
                'annulees' => SaleStatus::Cancelled,
                default => null,
            },
            $this->filter === 'impayees',
            $this->customerFilter ?: null,
            mb_substr($this->search, 0, 100),
        );
    }

    #[Computed]
    public function receivable(): int
    {
        return app(SaleRepositoryInterface::class)->totalReceivable();
    }

    /**
     * @return Collection<int, Customer>
     */
    #[Computed]
    public function customers(): Collection
    {
        return app(CustomerRepositoryInterface::class)->list();
    }

    public function create(): void
    {
        $this->authorize('create', Sale::class);

        $this->form->reset();
        $this->resetValidation();
        $this->form->date = today()->toDateString();
        $this->form->customer_id = $this->customerFilter ?: null;
        $this->showForm = true;
    }

    public function store(SaleService $service): void
    {
        $this->authorize('create', Sale::class);

        $this->form->validate();

        try {
            $sale = $service->createDraft($this->form->customerId(), $this->form->parsedDate(), $this->form->notes);
        } catch (BusinessRuleException $exception) {
            $this->addError('form.date', $exception->getMessage());

            return;
        }

        $this->redirectRoute('sales.show', ['sale' => $sale->id], navigate: true);
    }

    public function render(): View
    {
        return view('livewire.sales.sale-index', [
            'filteredCustomer' => $this->customerFilter ? $this->customers->firstWhere('id', $this->customerFilter) : null,
        ]);
    }
}
