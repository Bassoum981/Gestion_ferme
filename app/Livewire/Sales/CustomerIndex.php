<?php

namespace App\Livewire\Sales;

use App\Exceptions\Domain\BusinessRuleException;
use App\Livewire\Forms\Sales\CustomerForm;
use App\Models\Customer;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use App\Services\CustomerService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Clients (admin, vendeur) : liste avec créance, recherche, création, modification, archivage.
 *
 * @property-read Collection<int, Customer> $customers
 */
#[Layout('layouts.app')]
#[Title('Clients')]
class CustomerIndex extends Component
{
    #[Url(as: 'q')]
    public string $search = '';

    public CustomerForm $form;

    #[Locked]
    public ?int $editingId = null;

    public bool $showForm = false;

    public function mount(): void
    {
        $this->authorize('viewAny', Customer::class);
    }

    /**
     * @return Collection<int, Customer>
     */
    #[Computed]
    public function customers(): Collection
    {
        return app(CustomerRepositoryInterface::class)->list(mb_substr($this->search, 0, 100));
    }

    public function create(): void
    {
        $this->authorize('create', Customer::class);

        $this->form->reset();
        $this->resetValidation();
        $this->editingId = null;
        $this->showForm = true;
    }

    public function edit(int $id, CustomerRepositoryInterface $repository): void
    {
        $customer = $repository->findOrFail($id);
        $this->authorize('update', $customer);

        $this->resetValidation();
        $this->form->fillFrom($customer);
        $this->editingId = $customer->id;
        $this->showForm = true;
    }

    public function save(CustomerService $service, CustomerRepositoryInterface $repository): void
    {
        $customer = $this->editingId !== null ? $repository->findOrFail($this->editingId) : null;
        $this->authorize($customer ? 'update' : 'create', $customer ?? Customer::class);

        $this->form->validate();

        $customer ? $service->update($customer, $this->form->toData()) : $service->create($this->form->toData());

        $this->showForm = false;
        unset($this->customers);
        $this->dispatch('notify', message: $customer ? 'Client modifié.' : 'Client ajouté.');
    }

    public function archive(int $id, CustomerService $service, CustomerRepositoryInterface $repository): void
    {
        $customer = $repository->findOrFail($id);
        $this->authorize('delete', $customer);

        try {
            $service->archive($customer);
            unset($this->customers);
            $this->dispatch('notify', message: "Client « {$customer->name} » archivé.");
        } catch (BusinessRuleException $exception) {
            $this->dispatch('notify', message: $exception->getMessage(), type: 'error');
        }
    }

    public function render(): View
    {
        return view('livewire.sales.customer-index');
    }
}
