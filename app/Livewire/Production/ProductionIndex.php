<?php

namespace App\Livewire\Production;

use App\Enums\BatchStatus;
use App\Enums\ProductType;
use App\Exceptions\Domain\BusinessRuleException;
use App\Livewire\Forms\Production\ProductionRunForm;
use App\Models\PoultryBatch;
use App\Models\Product;
use App\Models\ProductionRun;
use App\Repositories\Contracts\EggStockRepositoryInterface;
use App\Repositories\Contracts\PoultryBatchRepositoryInterface;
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
 * Production : conditionnement des œufs en barquettes, abattage et mise en boîtes,
 * historique des opérations et annulation (admin). Quantités seulement, aucun prix.
 *
 * @property-read Collection<int, Product> $eggProducts
 * @property-read Collection<int, Product> $meatProducts
 * @property-read Collection<int, PoultryBatch> $batches
 * @property-read array<int, int> $eggStock
 * @property-read Collection<int, ProductionRun> $runs
 */
#[Layout('layouts.app')]
#[Title('Production')]
class ProductionIndex extends Component
{
    public ProductionRunForm $form;

    public bool $showForm = false;

    /** 'packaging' ou 'boxing'. */
    #[Locked]
    public string $kind = 'packaging';

    /** Lot proposé par défaut pour la mise en boîtes (lien depuis la fiche d'un lot). */
    #[Url(as: 'lot')]
    public int $batchPreset = 0;

    public bool $showCancel = false;

    #[Locked]
    public ?int $cancellingId = null;

    public string $cancelReason = '';

    public function mount(): void
    {
        $this->authorize('viewAny', ProductionRun::class);

        if ($this->batchPreset > 0 && auth()->user()?->can('create', ProductionRun::class)) {
            $this->newRun('boxing');
        }
    }

    /**
     * @return Collection<int, Product>
     */
    #[Computed]
    public function eggProducts(): Collection
    {
        return app(ProductRepositoryInterface::class)->active(ProductType::Eggs);
    }

    /**
     * @return Collection<int, Product>
     */
    #[Computed]
    public function meatProducts(): Collection
    {
        return app(ProductRepositoryInterface::class)->active(ProductType::Meat);
    }

    /**
     * Lots actifs d'une espèce qui a un produit viande.
     *
     * @return Collection<int, PoultryBatch>
     */
    #[Computed]
    public function batches(): Collection
    {
        $species = $this->meatProducts->pluck('species_id')->unique();

        return app(PoultryBatchRepositoryInterface::class)->list(BatchStatus::Active)
            ->filter(fn (PoultryBatch $batch): bool => $species->contains($batch->species_id))
            ->values();
    }

    /**
     * @return array<int, int>
     */
    #[Computed]
    public function eggStock(): array
    {
        return app(EggStockRepositoryInterface::class)->stockBySpecies();
    }

    /**
     * @return Collection<int, ProductionRun>
     */
    #[Computed]
    public function runs(): Collection
    {
        return app(ProductStockRepositoryInterface::class)->recentRuns(50);
    }

    public function newRun(string $kind): void
    {
        abort_unless(in_array($kind, ['packaging', 'boxing'], true), 404);
        $this->authorize('create', ProductionRun::class);

        $this->form->reset();
        $this->resetValidation();
        $this->kind = $kind;
        $this->form->date = today()->toDateString();

        if ($kind === 'packaging') {
            $this->form->product_id = $this->eggProducts->first()?->id;
        } else {
            $batch = $this->batches->firstWhere('id', $this->batchPreset) ?? $this->batches->first();
            $this->form->poultry_batch_id = $batch?->id;
            $this->form->product_id = $this->meatProducts->firstWhere('species_id', $batch?->species_id)?->id;
        }

        $this->showForm = true;
    }

    /**
     * Changement de lot : propose le premier produit viande de son espèce.
     */
    public function updatedFormPoultryBatchId(): void
    {
        $batch = $this->batches->firstWhere('id', (int) $this->form->poultry_batch_id);
        $this->form->product_id = $this->meatProducts->firstWhere('species_id', $batch?->species_id)?->id;
    }

    public function saveRun(ProductStockService $service): void
    {
        $this->authorize('create', ProductionRun::class);

        $this->form->forKind($this->kind)->validate();

        try {
            if ($this->kind === 'packaging') {
                $run = $service->packageEggs((int) $this->form->product_id, $this->form->parsedDate(), (int) $this->form->units);
            } else {
                $batch = app(PoultryBatchRepositoryInterface::class)->findOrFail((int) $this->form->poultry_batch_id);
                $run = $service->boxMeat($batch, (int) $this->form->product_id, $this->form->parsedDate(), (int) $this->form->units);
            }
        } catch (BusinessRuleException $exception) {
            $this->addError('form.units', $exception->getMessage());

            return;
        }

        $this->showForm = false;
        unset($this->runs, $this->eggStock, $this->batches);
        $this->dispatch('notify', message: $this->kind === 'packaging'
            ? "{$run->units} barquette(s) conditionnée(s) ({$run->rawQuantity()} œufs)."
            : "{$run->units} boîte(s) produite(s) ({$run->rawQuantity()} oiseaux abattus).");
    }

    public function openCancel(int $id): void
    {
        $run = app(ProductStockRepositoryInterface::class)->findRunOrFail($id);
        $this->authorize('cancel', $run);

        $this->resetValidation();
        $this->cancellingId = $run->id;
        $this->cancelReason = '';
        $this->showCancel = true;
    }

    public function cancel(ProductStockService $service): void
    {
        abort_if($this->cancellingId === null, 404);
        $run = app(ProductStockRepositoryInterface::class)->findRunOrFail($this->cancellingId);
        $this->authorize('cancel', $run);

        $this->validate(['cancelReason' => ['required', 'string', 'max:255']], attributes: ['cancelReason' => 'motif']);

        try {
            $service->cancelRun($run, $this->cancelReason);
        } catch (BusinessRuleException $exception) {
            $this->addError('cancelReason', $exception->getMessage());

            return;
        }

        $this->showCancel = false;
        unset($this->runs, $this->eggStock, $this->batches);
        $this->dispatch('notify', message: 'Opération annulée.');
    }

    public function render(): View
    {
        return view('livewire.production.production-index', [
            'selectedProduct' => ($this->kind === 'packaging' ? $this->eggProducts : $this->meatProducts)->firstWhere('id', (int) $this->form->product_id),
            'selectedBatch' => $this->batches->firstWhere('id', (int) $this->form->poultry_batch_id),
        ]);
    }
}
