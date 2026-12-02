<?php

namespace App\Livewire\Poultry;

use App\Enums\BatchStatus;
use App\Enums\SpeciesCategory;
use App\Exceptions\Domain\BusinessRuleException;
use App\Livewire\Forms\Poultry\BatchForm;
use App\Models\Building;
use App\Models\PoultryBatch;
use App\Models\Species;
use App\Repositories\Contracts\BuildingRepositoryInterface;
use App\Repositories\Contracts\PoultryBatchRepositoryInterface;
use App\Repositories\Contracts\SpeciesRepositoryInterface;
use App\Services\PoultryBatchService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Liste des lots de volailles et création d'un lot.
 * Présentation uniquement : la logique (code, effectif) vit dans PoultryBatchService.
 */
#[Layout('layouts.app')]
#[Title('Lots de volailles')]
class BatchIndex extends Component
{
    public BatchForm $form;

    public bool $showForm = false;

    /** Filtre de statut dans l'URL ; '' = tous. Valeur inconnue = tous (BatchStatus::tryFrom). */
    #[Url(as: 'statut')]
    public string $status = 'active';

    public function mount(): void
    {
        $this->authorize('viewAny', PoultryBatch::class);
    }

    /**
     * @return Collection<int, PoultryBatch>
     */
    #[Computed]
    public function batches(): Collection
    {
        return app(PoultryBatchRepositoryInterface::class)->list(BatchStatus::tryFrom($this->status));
    }

    /**
     * Volailles pouvant recevoir un lot : actives et dotées d'une abréviation.
     *
     * @return Collection<int, Species>
     */
    #[Computed]
    public function speciesOptions(): Collection
    {
        return app(SpeciesRepositoryInterface::class)
            ->active(SpeciesCategory::Poultry)
            ->filter(fn (Species $species): bool => $species->code !== null)
            ->values();
    }

    /**
     * @return Collection<int, Building>
     */
    #[Computed]
    public function buildings(): Collection
    {
        return app(BuildingRepositoryInterface::class)->all();
    }

    public function create(): void
    {
        $this->authorize('create', PoultryBatch::class);

        $this->form->reset();
        $this->resetValidation();
        $this->form->start_date = CarbonImmutable::today()->toDateString();
        $this->showForm = true;
    }

    public function save(PoultryBatchService $service): void
    {
        $this->authorize('create', PoultryBatch::class);

        $this->form->editing(false)->validate();

        try {
            $batch = $service->create($this->form->toCreateData());
        } catch (BusinessRuleException $exception) {
            $this->addError('form.species_id', $exception->getMessage());

            return;
        }

        $this->showForm = false;
        session()->flash('notify', "Lot {$batch->code} créé.");
        $this->redirectRoute('poultry.batches.show', ['batch' => $batch->id], navigate: true);
    }

    public function render(): View
    {
        return view('livewire.poultry.batch-index');
    }
}
