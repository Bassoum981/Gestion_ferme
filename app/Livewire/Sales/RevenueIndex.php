<?php

namespace App\Livewire\Sales;

use App\Enums\AnimalStatus;
use App\Enums\PaymentMethod;
use App\Enums\RevenueKind;
use App\Exceptions\Domain\BusinessRuleException;
use App\Livewire\Concerns\WithCostTargets;
use App\Livewire\Forms\Sales\RevenueForm;
use App\Models\Animal;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Revenue;
use App\Repositories\Contracts\AnimalRepositoryInterface;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use App\Repositories\Contracts\EggStockRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Contracts\RevenueRepositoryInterface;
use App\Services\RevenueService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Journal des recettes : mois choisi (dû, encaissé), créances, filtres, recherche, saisie
 * d'une recette avec encaissement immédiat facultatif.
 *
 * @property-read CarbonImmutable $monthStart
 * @property-read Collection<int, Revenue> $revenues
 * @property-read array{due: int, collected: int, receivable: int} $totals
 * @property-read Collection<int, Customer> $customers
 * @property-read Collection<int, Product> $products
 * @property-read array<int, int> $eggStock
 * @property-read Collection<int, Animal> $animals
 */
#[Layout('layouts.app')]
#[Title('Recettes')]
class RevenueIndex extends Component
{
    use WithCostTargets;

    public const FILTERS = ['toutes' => 'Toutes', 'non-soldees' => 'Non soldées', 'annulees' => 'Annulées'];

    #[Url(as: 'mois')]
    public string $month = '';

    #[Url(as: 'filtre')]
    public string $filter = 'toutes';

    #[Url(as: 'client')]
    public int $customerFilter = 0;

    #[Url(as: 'q')]
    public string $search = '';

    public RevenueForm $form;

    public bool $showForm = false;

    /** Encaissement reçu à la saisie (paiement à la livraison). */
    public bool $paidNow = true;

    public int|string|null $paidAmount = null;

    public string $paidMethod = 'cash';

    public string $paidReference = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Revenue::class);

        if (! array_key_exists($this->filter, self::FILTERS)) {
            $this->filter = 'toutes';
        }

        // Mois venu de l'URL : format AAAA-MM strict, sinon le mois courant.
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month) !== 1) {
            $this->month = today()->format('Y-m');
        }
    }

    #[Computed]
    public function monthStart(): CarbonImmutable
    {
        return (CarbonImmutable::createFromFormat('!Y-m', $this->month) ?: CarbonImmutable::today())->startOfMonth();
    }

    /**
     * @return Collection<int, Revenue>
     */
    #[Computed]
    public function revenues(): Collection
    {
        return app(RevenueRepositoryInterface::class)->list(
            $this->monthStart,
            match ($this->filter) {
                'non-soldees' => 'unpaid',
                'annulees' => 'cancelled',
                default => 'all',
            },
            $this->customerFilter ?: null,
            mb_substr($this->search, 0, 100),
        );
    }

    /**
     * @return array{due: int, collected: int, receivable: int}
     */
    #[Computed]
    public function totals(): array
    {
        $repository = app(RevenueRepositoryInterface::class);

        return [
            'due' => $repository->totalDue($this->monthStart),
            'collected' => $repository->totalCollected($this->monthStart),
            'receivable' => $repository->totalReceivable(),
        ];
    }

    /**
     * @return Collection<int, Customer>
     */
    #[Computed]
    public function customers(): Collection
    {
        return app(CustomerRepositoryInterface::class)->list();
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
     * Œufs en vrac par espèce (quantités seulement), pour prévenir avant la saisie.
     *
     * @return array<int, int>
     */
    #[Computed]
    public function eggStock(): array
    {
        return app(EggStockRepositoryInterface::class)->stockBySpecies();
    }

    /**
     * Animaux présents, proposés à l'admin seulement.
     *
     * @return Collection<int, Animal>
     */
    #[Computed]
    public function animals(): Collection
    {
        return auth()->user()?->can('createAnimal', Revenue::class)
            ? app(AnimalRepositoryInterface::class)->list(AnimalStatus::Active)
            : new Collection;
    }

    public function previousMonth(): void
    {
        $this->changeMonth($this->monthStart->subMonth());
    }

    public function nextMonth(): void
    {
        $this->changeMonth($this->monthStart->addMonth());
    }

    /**
     * Les propriétés calculées sont mémorisées pendant la requête : sans les oublier, la page
     * afficherait encore le mois précédent.
     */
    private function changeMonth(CarbonImmutable $month): void
    {
        $this->month = $month->format('Y-m');
        unset($this->monthStart, $this->revenues, $this->totals);
    }

    public function create(): void
    {
        $this->authorize('create', Revenue::class);

        $this->form->reset();
        $this->form->forCreation();
        $this->resetValidation();
        $this->form->date = today()->toDateString();
        $this->form->customer_id = $this->customerFilter ?: null;
        $this->paidNow = true;
        $this->paidAmount = null;
        $this->paidMethod = PaymentMethod::Cash->value;
        $this->paidReference = '';
        $this->showForm = true;
    }

    /**
     * Montant proposé = prix du catalogue × quantité (modifiable : prix indicatif seulement).
     */
    public function updated(string $property): void
    {
        if (! in_array($property, ['form.product_id', 'form.quantity', 'form.kind'], true) || $this->form->kind !== RevenueKind::Product->value) {
            return;
        }

        $product = $this->products->firstWhere('id', (int) $this->form->product_id);
        if ($product !== null && $product->default_price > 0 && (int) $this->form->quantity > 0) {
            $this->form->amount = $product->default_price * (int) $this->form->quantity;
        }
    }

    public function store(RevenueService $service): void
    {
        $this->authorize('create', Revenue::class);
        if ($this->form->kind === RevenueKind::Animal->value) {
            $this->authorize('createAnimal', Revenue::class);
        }

        $this->form->validate();

        // Laissé vide : tout le montant dû est encaissé. Calculé dans une variable locale, jamais
        // recopié dans le champ : après une erreur (stock insuffisant…), le champ doit rester vide
        // pour suivre le montant corrigé, sinon l'ancien montant serait encaissé en silence.
        $blankPaid = $this->paidAmount === null || $this->paidAmount === '';
        if ($this->paidNow) {
            $this->validate([
                'paidAmount' => $blankPaid ? ['nullable'] : ['required', 'integer', 'min:1', 'max:1000000000000'],
                'paidMethod' => ['required', Rule::enum(PaymentMethod::class)],
                'paidReference' => ['nullable', 'string', 'max:100'],
            ], attributes: ['paidAmount' => 'montant encaissé', 'paidMethod' => 'moyen de paiement', 'paidReference' => 'référence']);
        }
        $paid = $blankPaid ? (int) $this->form->amount : (int) $this->paidAmount;

        try {
            $revenue = $service->create($this->form->toData(), $this->paidNow ? [
                'amount' => $paid,
                'method' => PaymentMethod::from($this->paidMethod),
                'reference' => $this->paidReference,
            ] : null);
        } catch (BusinessRuleException $exception) {
            $this->addError('form.amount', $exception->getMessage());

            return;
        }

        $this->showForm = false;
        $this->changeMonth($revenue->date);
        unset($this->eggStock, $this->animals);
        $this->dispatch('notify', message: "Recette {$revenue->number} enregistrée.");
    }

    public function render(): View
    {
        return view('livewire.sales.revenue-index', [
            'filteredCustomer' => $this->customerFilter ? $this->customers->firstWhere('id', $this->customerFilter) : null,
        ]);
    }
}
