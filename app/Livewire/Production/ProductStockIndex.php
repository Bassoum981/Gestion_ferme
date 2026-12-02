<?php

namespace App\Livewire\Production;

use App\Exceptions\Domain\BusinessRuleException;
use App\Livewire\Forms\Production\ProductStockEntryForm;
use App\Models\Product;
use App\Models\ProductStockMovement;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Contracts\ProductStockRepositoryInterface;
use App\Services\ProductStockService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Stock de produits finis : niveaux par produit, historique, pertes (ouvrier) et ajustements (admin).
 * Visible des trois rôles : quantités uniquement, jamais de prix (CLAUDE.md, section 8).
 *
 * @property-read Collection<int, Product> $productList
 * @property-read array<int, int> $stockByProduct
 * @property-read Collection<int, ProductStockMovement> $movements
 */
#[Layout('layouts.app')]
#[Title('Stock de produits finis')]
class ProductStockIndex extends Component
{
    /** Filtre de l'historique ; 0 = tous les produits. */
    #[Url(as: 'produit')]
    public int $productFilter = 0;

    public ProductStockEntryForm $form;

    public bool $showForm = false;

    /** 'loss' ou 'adjustment'. */
    #[Locked]
    public string $entryKind = 'loss';

    public function mount(): void
    {
        $this->authorize('viewAny', ProductStockMovement::class);
    }

    /**
     * Produits actifs, plus ceux (inactifs) qui ont encore du stock.
     *
     * @return Collection<int, Product>
     */
    #[Computed]
    public function productList(): Collection
    {
        $stock = $this->stockByProduct;

        return app(ProductRepositoryInterface::class)->all()
            ->filter(fn (Product $product): bool => $product->is_active || ($stock[$product->id] ?? 0) !== 0)
            ->values();
    }

    /**
     * @return array<int, int>
     */
    #[Computed]
    public function stockByProduct(): array
    {
        return app(ProductStockService::class)->stockByProduct();
    }

    /**
     * @return Collection<int, ProductStockMovement>
     */
    #[Computed]
    public function movements(): Collection
    {
        return app(ProductStockRepositoryInterface::class)->recent($this->productFilter ?: null, 100);
    }

    public function newEntry(string $kind): void
    {
        $this->authorizeKind($kind);
        $this->entryKind = $kind;

        $this->form->reset();
        $this->resetValidation();
        $this->form->date = today()->toDateString();
        $this->form->product_id = $this->productFilter ?: $this->productList->first()?->id;
        $this->showForm = true;
    }

    public function save(ProductStockService $service): void
    {
        $this->authorizeKind($this->entryKind);

        $this->form->forKind($this->entryKind)->validate();

        try {
            if ($this->entryKind === 'adjustment') {
                $service->adjust((int) $this->form->product_id, $this->form->parsedDate(), $this->form->signedQuantity(), $this->form->reason);
            } else {
                $service->recordLoss((int) $this->form->product_id, $this->form->parsedDate(), (int) $this->form->quantity, $this->form->reason);
            }
        } catch (BusinessRuleException $exception) {
            $this->addError('form.quantity', $exception->getMessage());

            return;
        }

        $this->showForm = false;
        unset($this->stockByProduct, $this->productList, $this->movements);
        $this->dispatch('notify', message: $this->entryKind === 'adjustment' ? 'Ajustement enregistré.' : 'Perte enregistrée.');
    }

    public function render(): View
    {
        return view('livewire.production.product-stock-index');
    }

    /**
     * Le type vient du client : deux valeurs admises, chacune avec son autorisation.
     */
    private function authorizeKind(string $kind): void
    {
        abort_unless(in_array($kind, ['loss', 'adjustment'], true), 404);

        $this->authorize($kind === 'adjustment' ? 'adjust' : 'recordLoss', ProductStockMovement::class);
    }
}
