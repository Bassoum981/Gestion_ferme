<?php

namespace App\Livewire\Poultry;

use App\Exceptions\Domain\BusinessRuleException;
use App\Livewire\Forms\Poultry\BatchEntryForm;
use App\Livewire\Forms\Poultry\BatchForm;
use App\Models\BatchMortality;
use App\Models\BatchOutput;
use App\Models\Building;
use App\Models\PoultryBatch;
use App\Repositories\Contracts\BuildingRepositoryInterface;
use App\Repositories\Contracts\PoultryBatchRepositoryInterface;
use App\Services\PoultryBatchService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Fiche d'un lot : effectif calculé, saisie et correction des mortalités / sorties,
 * modification, réforme et clôture (admin).
 *
 * Sécurité : l'identifiant du lot et le contexte d'édition sont #[Locked] ; chaque action
 * relit les données et appelle $this->authorize() ; une saisie d'un autre lot renvoie 404.
 *
 * @property-read PoultryBatch $batch
 * @property-read int $currentCount
 * @property-read float $mortalityRate
 * @property-read Collection<int, BatchMortality> $mortalities
 * @property-read Collection<int, BatchOutput> $outputs
 */
#[Layout('layouts.app')]
class BatchShow extends Component
{
    #[Locked]
    public int $batchId;

    public BatchForm $form;

    public BatchEntryForm $entry;

    /** 'mortality' ou 'output' : type de la saisie en cours. */
    #[Locked]
    public string $entryKind = 'mortality';

    #[Locked]
    public ?int $editingEntryId = null;

    public bool $showBatchForm = false;

    public bool $showEntryForm = false;

    public bool $showCullForm = false;

    public string $cullDate = '';

    public function mount(int $batch, PoultryBatchRepositoryInterface $batches): void
    {
        $model = $batches->findOrFail($batch);
        $this->authorize('view', $model);

        $this->batchId = $model->id;
    }

    #[Computed]
    public function batch(): PoultryBatch
    {
        return app(PoultryBatchRepositoryInterface::class)->findOrFail($this->batchId);
    }

    #[Computed]
    public function currentCount(): int
    {
        return app(PoultryBatchService::class)->currentCount($this->batch);
    }

    #[Computed]
    public function mortalityRate(): float
    {
        return app(PoultryBatchService::class)->mortalityRate($this->batch);
    }

    /**
     * @return Collection<int, BatchMortality>
     */
    #[Computed]
    public function mortalities(): Collection
    {
        return app(PoultryBatchRepositoryInterface::class)->mortalities($this->batch);
    }

    /**
     * @return Collection<int, BatchOutput>
     */
    #[Computed]
    public function outputs(): Collection
    {
        return app(PoultryBatchRepositoryInterface::class)->outputs($this->batch);
    }

    /**
     * @return Collection<int, Building>
     */
    #[Computed]
    public function buildings(): Collection
    {
        return app(BuildingRepositoryInterface::class)->all();
    }

    // --- Saisies : mortalités et sorties -------------------------------------------

    public function newEntry(string $kind): void
    {
        $this->authorize('record', $this->batch);
        $this->entryKind = $this->validKind($kind);

        $this->entry->reset();
        $this->resetValidation();
        $this->entry->date = CarbonImmutable::today()->toDateString();
        $this->editingEntryId = null;
        $this->showEntryForm = true;
    }

    public function editEntry(string $kind, int $id): void
    {
        $entry = $this->findEntry($kind, $id);
        $this->authorize('update', $entry);

        $this->resetValidation();
        $this->entry->reset();
        $this->entry->fillFrom($entry);
        $this->entryKind = $this->validKind($kind);
        $this->editingEntryId = $entry->id;
        $this->showEntryForm = true;
    }

    public function saveEntry(PoultryBatchService $service): void
    {
        $existing = $this->editingEntryId !== null ? $this->findEntry($this->entryKind, $this->editingEntryId) : null;
        $existing ? $this->authorize('update', $existing) : $this->authorize('record', $this->batch);

        $this->entry->forKind($this->entryKind)->validate();
        $data = $this->entryKind === 'mortality' ? $this->entry->toMortalityData() : $this->entry->toOutputData();

        try {
            match (true) {
                $existing !== null => $service->updateEntry($existing, $data),
                $this->entryKind === 'mortality' => $service->recordMortality($this->batch, $this->entry->toMortalityData()),
                default => $service->recordOutput($this->batch, $this->entry->toOutputData()),
            };
        } catch (BusinessRuleException $exception) {
            $this->addError('entry.quantity', $exception->getMessage());

            return;
        }

        $this->showEntryForm = false;
        $this->refreshData();
        $this->dispatch('notify', message: match (true) {
            $existing !== null => 'Saisie corrigée.',
            $this->entryKind === 'mortality' => 'Mortalité enregistrée.',
            default => 'Sortie enregistrée.',
        });
    }

    public function deleteEntry(string $kind, int $id, PoultryBatchService $service): void
    {
        $entry = $this->findEntry($kind, $id);
        $this->authorize('delete', $entry);

        try {
            $service->deleteEntry($entry);
            $this->refreshData();
            $this->dispatch('notify', message: 'Saisie supprimée.');
        } catch (BusinessRuleException $exception) {
            $this->dispatch('notify', message: $exception->getMessage(), type: 'error');
        }
    }

    // --- Lot : modification, réforme, clôture (admin) --------------------------------

    public function editBatch(): void
    {
        $this->authorize('update', $this->batch);

        $this->resetValidation();
        $this->form->fillFrom($this->batch);
        $this->showBatchForm = true;
    }

    public function saveBatch(PoultryBatchService $service): void
    {
        $this->authorize('update', $this->batch);

        $this->form->editing()->validate();

        try {
            $service->update($this->batch, $this->form->toUpdateData());
        } catch (BusinessRuleException $exception) {
            $this->addError('form.initial_count', $exception->getMessage());

            return;
        }

        $this->showBatchForm = false;
        $this->refreshData();
        $this->dispatch('notify', message: 'Lot modifié.');
    }

    public function openCull(): void
    {
        $this->authorize('changeStatus', $this->batch);

        $this->resetValidation();
        $this->cullDate = CarbonImmutable::today()->toDateString();
        $this->showCullForm = true;
    }

    public function cull(PoultryBatchService $service): void
    {
        $this->authorize('changeStatus', $this->batch);

        $this->validate(
            ['cullDate' => ['required', 'date_format:Y-m-d', 'before_or_equal:today']],
            attributes: ['cullDate' => 'date de réforme'],
        );

        try {
            $service->cull($this->batch, CarbonImmutable::createFromFormat('!Y-m-d', $this->cullDate) ?: CarbonImmutable::today());
        } catch (BusinessRuleException $exception) {
            $this->addError('cullDate', $exception->getMessage());

            return;
        }

        $this->showCullForm = false;
        $this->refreshData();
        $this->dispatch('notify', message: 'Lot réformé.');
    }

    public function close(PoultryBatchService $service): void
    {
        $this->authorize('changeStatus', $this->batch);

        try {
            $service->close($this->batch);
            $this->refreshData();
            $this->dispatch('notify', message: 'Lot clôturé.');
        } catch (BusinessRuleException $exception) {
            $this->dispatch('notify', message: $exception->getMessage(), type: 'error');
        }
    }

    public function render(): View
    {
        return view('livewire.poultry.batch-show')->title('Lot '.$this->batch->code);
    }

    /**
     * Saisie du lot courant uniquement : un identifiant d'un autre lot renvoie 404.
     */
    private function findEntry(string $kind, int $id): BatchMortality|BatchOutput
    {
        $repository = app(PoultryBatchRepositoryInterface::class);

        $entry = match ($this->validKind($kind)) {
            'mortality' => $repository->findMortalityOrFail($id),
            default => $repository->findOutputOrFail($id),
        };

        abort_unless($entry->poultry_batch_id === $this->batchId, 404);

        return $entry;
    }

    /**
     * Le type de saisie vient du client : seules deux valeurs sont admises.
     */
    private function validKind(string $kind): string
    {
        abort_unless(in_array($kind, ['mortality', 'output'], true), 404);

        return $kind;
    }

    private function refreshData(): void
    {
        unset($this->batch, $this->currentCount, $this->mortalityRate, $this->mortalities, $this->outputs);
    }
}
