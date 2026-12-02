<?php

namespace App\Livewire\Settings;

use App\Enums\SpeciesCategory;
use App\Exceptions\Domain\BusinessRuleException;
use App\Livewire\Forms\Settings\ProductForm;
use App\Models\Packaging;
use App\Models\Product;
use App\Models\Species;
use App\Repositories\Contracts\PackagingRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Contracts\SpeciesRepositoryInterface;
use App\Services\ProductService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Paramétrage des produits finis : présentation uniquement, logique dans ProductService.
 * Affiche des prix : réservé à l'admin (settings.manage), aucun montant envoyé à un autre rôle.
 */
#[Layout('layouts.app')]
#[Title('Produits')]
class ProductManager extends Component
{
    public ProductForm $form;

    #[Locked]
    public ?int $editingId = null;

    public bool $showForm = false;

    public function mount(): void
    {
        $this->authorize('viewAny', Product::class);
    }

    /**
     * @return Collection<int, Product>
     */
    #[Computed]
    public function products(): Collection
    {
        return app(ProductRepositoryInterface::class)->all();
    }

    /**
     * Volailles actives proposées dans le formulaire.
     *
     * @return Collection<int, Species>
     */
    #[Computed]
    public function poultrySpecies(): Collection
    {
        return app(SpeciesRepositoryInterface::class)->active(SpeciesCategory::Poultry);
    }

    /**
     * @return Collection<int, Packaging>
     */
    #[Computed]
    public function packagings(): Collection
    {
        return app(PackagingRepositoryInterface::class)->all();
    }

    public function create(): void
    {
        $this->authorize('create', Product::class);

        $this->form->reset();
        $this->resetValidation();
        $this->editingId = null;
        $this->showForm = true;
    }

    public function edit(int $id, ProductRepositoryInterface $repository): void
    {
        $product = $repository->findOrFail($id);
        $this->authorize('update', $product);

        $this->resetValidation();
        $this->form->fillFrom($product);
        $this->editingId = $product->id;
        $this->showForm = true;
    }

    public function save(ProductService $service, ProductRepositoryInterface $repository): void
    {
        $product = $this->editingId !== null ? $repository->findOrFail($this->editingId) : null;
        $this->authorize($product ? 'update' : 'create', $product ?? Product::class);

        $this->form->validate();

        try {
            if ($product) {
                $service->update($product, $this->form->toData());
            } else {
                $service->create($this->form->toData());
            }
        } catch (BusinessRuleException $exception) {
            $this->addError('form.species_id', $exception->getMessage());

            return;
        }

        $this->showForm = false;
        unset($this->products);
        $this->dispatch('notify', message: $product ? 'Produit modifié.' : 'Produit ajouté.');
    }

    public function archive(int $id, ProductService $service, ProductRepositoryInterface $repository): void
    {
        $product = $repository->findOrFail($id);
        $this->authorize('delete', $product);

        try {
            $service->archive($product);
            unset($this->products);
            $this->dispatch('notify', message: "Produit « {$product->label()} » archivé.");
        } catch (BusinessRuleException $exception) {
            $this->dispatch('notify', message: $exception->getMessage(), type: 'error');
        }
    }

    public function render(): View
    {
        return view('livewire.settings.product-manager');
    }
}
