<?php

namespace App\Livewire\Sales;

use App\Enums\AnimalStatus;
use App\Enums\PaymentMethod;
use App\Exceptions\Domain\BusinessRuleException;
use App\Livewire\Forms\Sales\PaymentForm;
use App\Livewire\Forms\Sales\SaleForm;
use App\Models\Animal;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Repositories\Contracts\AnimalRepositoryInterface;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Contracts\ProductStockRepositoryInterface;
use App\Repositories\Contracts\SaleRepositoryInterface;
use App\Services\SaleService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Fiche d'une vente. Brouillon : en-tête, lignes, remise, confirmation, suppression.
 * Confirmée : paiements, facture PDF, annulation (admin). Annulée : lecture seule.
 *
 * Les prix ne viennent jamais du client, sauf celui d'une ligne animal, saisi par l'admin
 * (sales.supervise) et revérifié par SaleService.
 *
 * @property-read Sale $sale
 * @property-read Collection<int, Product> $products
 * @property-read array<int, int> $stock
 * @property-read Collection<int, Animal> $animals
 * @property-read Collection<int, Customer> $customers
 */
#[Layout('layouts.app')]
#[Title('Vente')]
class SaleShow extends Component
{
    #[Locked]
    public int $saleId;

    public SaleForm $header;

    public bool $showHeader = false;

    public int|string|null $productId = null;

    public int|string|null $productQuantity = 1;

    public int|string|null $animalId = null;

    public int|string|null $animalPrice = null;

    /**
     * Valeurs saisies par ligne (quantité, ou prix d'une ligne animal), indexées par id.
     *
     * @var array<int, int|string|null>
     */
    public array $lineValues = [];

    public int|string|null $discountAmount = 0;

    public string $discountReason = '';

    public PaymentForm $payment;

    public bool $showPayment = false;

    public bool $showCancel = false;

    public string $cancelReason = '';

    public function mount(int $sale): void
    {
        $this->saleId = $sale;
        $this->authorize('view', $this->sale);
        $this->syncFromSale();
    }

    #[Computed]
    public function sale(): Sale
    {
        return app(SaleRepositoryInterface::class)->findOrFail($this->saleId);
    }

    /**
     * @return Collection<int, Product>
     */
    #[Computed]
    public function products(): Collection
    {
        return app(ProductRepositoryInterface::class)->active();
    }

    /**
     * @return array<int, int>
     */
    #[Computed]
    public function stock(): array
    {
        return app(ProductStockRepositoryInterface::class)->stockByProduct();
    }

    /**
     * Animaux présents, proposés à l'admin seulement.
     *
     * @return Collection<int, Animal>
     */
    #[Computed]
    public function animals(): Collection
    {
        return auth()->user()?->can('addAnimal', $this->sale)
            ? app(AnimalRepositoryInterface::class)->list(AnimalStatus::Active)
            : new Collection;
    }

    /**
     * @return Collection<int, Customer>
     */
    #[Computed]
    public function customers(): Collection
    {
        return app(CustomerRepositoryInterface::class)->list();
    }

    public function editHeader(): void
    {
        $this->authorize('update', $this->sale);

        $this->resetValidation();
        $this->header->fillFrom($this->sale);
        $this->showHeader = true;
    }

    public function saveHeader(SaleService $service): void
    {
        $this->authorize('update', $this->sale);
        $this->header->validate();

        $this->attempt(fn () => $service->updateDraft($this->sale, $this->header->customerId(), $this->header->parsedDate(), $this->header->notes), 'header.date', function (): void {
            $this->showHeader = false;
        });
    }

    public function addProduct(SaleService $service): void
    {
        $this->authorize('update', $this->sale);
        $this->validate([
            'productId' => ['required', 'integer'],
            'productQuantity' => ['required', 'integer', 'min:1', 'max:100000'],
        ], attributes: ['productId' => 'produit', 'productQuantity' => 'quantité']);

        $this->attempt(fn () => $service->addProduct($this->sale, (int) $this->productId, (int) $this->productQuantity), 'productQuantity', function (): void {
            $this->productQuantity = 1;
        });
    }

    public function addAnimal(SaleService $service): void
    {
        $this->authorize('addAnimal', $this->sale);
        $this->validate([
            'animalId' => ['required', 'integer'],
            'animalPrice' => ['required', 'integer', 'min:1', 'max:1000000000'],
        ], attributes: ['animalId' => 'animal', 'animalPrice' => 'prix']);

        $this->attempt(fn () => $service->addAnimal($this->sale, (int) $this->animalId, (int) $this->animalPrice), 'animalPrice', function (): void {
            $this->animalId = null;
            $this->animalPrice = null;
        });
    }

    public function updateItem(int $itemId, SaleService $service): void
    {
        $item = $this->ownItem($itemId);
        $this->authorize($item->isAnimal() ? 'addAnimal' : 'update', $this->sale);

        $this->validate(["lineValues.{$itemId}" => ['required', 'integer', 'min:1', 'max:1000000000']], attributes: ["lineValues.{$itemId}" => $item->isAnimal() ? 'prix' : 'quantité']);

        $this->attempt(fn () => $service->updateItem($item, (int) $this->lineValues[$itemId]), "lineValues.{$itemId}");
    }

    public function removeItem(int $itemId, SaleService $service): void
    {
        $item = $this->ownItem($itemId);
        $this->authorize('update', $this->sale);

        $this->attempt(fn () => $service->removeItem($item), 'productQuantity');
    }

    public function saveDiscount(SaleService $service): void
    {
        $this->authorize('update', $this->sale);
        $this->validate([
            'discountAmount' => ['required', 'integer', 'min:0', 'max:1000000000000'],
            'discountReason' => [(int) $this->discountAmount > 0 ? 'required' : 'nullable', 'string', 'max:255'],
        ], attributes: ['discountAmount' => 'remise', 'discountReason' => 'motif de la remise']);

        $this->attempt(fn () => $service->setDiscount($this->sale, (int) $this->discountAmount, $this->discountReason), 'discountAmount');
    }

    public function confirm(SaleService $service): void
    {
        $this->authorize('update', $this->sale);

        $this->attempt(fn () => $service->confirm($this->sale), 'confirm', function (): void {
            $this->dispatch('notify', message: "Vente {$this->sale->number} confirmée.");
        });
    }

    public function deleteDraft(SaleService $service): void
    {
        $this->authorize('update', $this->sale);

        try {
            $service->deleteDraft($this->sale);
        } catch (BusinessRuleException $exception) {
            $this->dispatch('notify', message: $exception->getMessage(), type: 'error');

            return;
        }

        $this->redirectRoute('sales.index', navigate: true);
    }

    public function openPayment(): void
    {
        $this->authorize('recordPayment', $this->sale);

        $this->payment->reset();
        $this->resetValidation();
        $this->payment->date = today()->toDateString();
        $this->payment->amount = $this->sale->remainingAmount() ?: null;
        $this->payment->method = PaymentMethod::Cash->value;
        $this->showPayment = true;
    }

    public function savePayment(SaleService $service): void
    {
        $this->authorize('recordPayment', $this->sale);
        $this->payment->validate();

        $this->attempt(fn () => $service->recordPayment(
            $this->sale,
            $this->payment->parsedDate(),
            (int) $this->payment->amount,
            PaymentMethod::from($this->payment->method),
            $this->payment->reference,
        ), 'payment.amount', function (): void {
            $this->showPayment = false;
            $this->dispatch('notify', message: 'Paiement enregistré.');
        });
    }

    public function deletePayment(int $paymentId, SaleService $service): void
    {
        $this->authorize('deletePayment', $this->sale);
        $payment = $this->sale->payments->firstWhere('id', $paymentId);
        abort_if($payment === null, 404);

        $service->deletePayment($payment);
        $this->refreshSale();
        $this->dispatch('notify', message: 'Paiement supprimé.');
    }

    public function openCancel(): void
    {
        $this->authorize('cancel', $this->sale);

        $this->resetValidation();
        $this->cancelReason = '';
        $this->showCancel = true;
    }

    public function cancel(SaleService $service): void
    {
        $this->authorize('cancel', $this->sale);
        $this->validate(['cancelReason' => ['required', 'string', 'max:255']], attributes: ['cancelReason' => 'motif']);

        $this->attempt(fn () => $service->cancel($this->sale, $this->cancelReason), 'cancelReason', function (): void {
            $this->showCancel = false;
            $this->dispatch('notify', message: 'Vente annulée : stocks et animaux rétablis.');
        });
    }

    public function render(): View
    {
        return view('livewire.sales.sale-show');
    }

    /**
     * Exécute une opération du service : erreur métier affichée sur le champ, sinon
     * rafraîchissement de la fiche et suite éventuelle.
     */
    private function attempt(callable $operation, string $errorKey, ?callable $then = null): void
    {
        try {
            $operation();
        } catch (BusinessRuleException $exception) {
            $this->addError($errorKey, $exception->getMessage());

            return;
        }

        $this->refreshSale();
        if ($then !== null) {
            $then();
        }
    }

    /**
     * La ligne doit appartenir à la vente affichée (l'identifiant vient du client).
     */
    private function ownItem(int $itemId): SaleItem
    {
        $item = $this->sale->items->firstWhere('id', $itemId);
        abort_if($item === null, 404);

        return $item;
    }

    private function refreshSale(): void
    {
        unset($this->sale, $this->stock, $this->animals);
        $this->syncFromSale();
    }

    private function syncFromSale(): void
    {
        $this->lineValues = $this->sale->items
            ->mapWithKeys(fn (SaleItem $item): array => [$item->id => $item->isAnimal() ? $item->unit_price : $item->quantity])
            ->all();
        $this->discountAmount = $this->sale->discount_amount;
        $this->discountReason = (string) $this->sale->discount_reason;
    }
}
