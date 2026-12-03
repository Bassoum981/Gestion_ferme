<?php

namespace App\Livewire\Inventory;

use App\Exceptions\Domain\BusinessRuleException;
use App\Livewire\Forms\Inventory\SupplierForm;
use App\Models\Supplier;
use App\Repositories\Contracts\SupplierRepositoryInterface;
use App\Services\SupplierService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Fournisseurs (admin) : présentation uniquement, logique dans SupplierService.
 *
 * @property-read Collection<int, Supplier> $suppliers
 */
#[Layout('layouts.app')]
#[Title('Fournisseurs')]
class SupplierIndex extends Component
{
    public SupplierForm $form;

    #[Locked]
    public ?int $editingId = null;

    public bool $showForm = false;

    public function mount(): void
    {
        $this->authorize('viewAny', Supplier::class);
    }

    /**
     * @return Collection<int, Supplier>
     */
    #[Computed]
    public function suppliers(): Collection
    {
        return app(SupplierRepositoryInterface::class)->all();
    }

    public function create(): void
    {
        $this->authorize('create', Supplier::class);

        $this->form->reset();
        $this->resetValidation();
        $this->editingId = null;
        $this->showForm = true;
    }

    public function edit(int $id, SupplierRepositoryInterface $repository): void
    {
        $supplier = $repository->findOrFail($id);
        $this->authorize('update', $supplier);

        $this->resetValidation();
        $this->form->fillFrom($supplier);
        $this->editingId = $supplier->id;
        $this->showForm = true;
    }

    public function save(SupplierService $service, SupplierRepositoryInterface $repository): void
    {
        $supplier = $this->editingId !== null ? $repository->findOrFail($this->editingId) : null;
        $this->authorize($supplier ? 'update' : 'create', $supplier ?? Supplier::class);

        $this->form->ignoring($this->editingId)->validate();

        $supplier ? $service->update($supplier, $this->form->toData()) : $service->create($this->form->toData());

        $this->showForm = false;
        unset($this->suppliers);
        $this->dispatch('notify', message: $supplier ? 'Fournisseur modifié.' : 'Fournisseur ajouté.');
    }

    public function archive(int $id, SupplierService $service, SupplierRepositoryInterface $repository): void
    {
        $supplier = $repository->findOrFail($id);
        $this->authorize('delete', $supplier);

        try {
            $service->archive($supplier);
            unset($this->suppliers);
            $this->dispatch('notify', message: "Fournisseur « {$supplier->name} » archivé.");
        } catch (BusinessRuleException $exception) {
            $this->dispatch('notify', message: $exception->getMessage(), type: 'error');
        }
    }

    public function render(): View
    {
        return view('livewire.inventory.supplier-index');
    }
}
