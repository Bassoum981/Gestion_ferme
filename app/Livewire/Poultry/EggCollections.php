<?php

namespace App\Livewire\Poultry;

use App\Exceptions\Domain\BusinessRuleException;
use App\Livewire\Forms\Poultry\EggCollectionForm;
use App\Models\EggCollection;
use App\Models\EggStockMovement;
use App\Models\PoultryBatch;
use App\Repositories\Contracts\EggCollectionRepositoryInterface;
use App\Repositories\Contracts\PoultryBatchRepositoryInterface;
use App\Services\EggStockService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Collecte journalière des œufs : un écran par jour, une ligne par lot de ponte actif.
 * L'ouvrier touche un lot, saisit collectés / cassés ; une collecte existante s'ouvre en correction.
 *
 * Sécurité : le lot et la date de la saisie en cours sont #[Locked] (fixés à l'ouverture) ;
 * chaque action relit les données et appelle $this->authorize(). La date de la page vient
 * de l'URL : elle n'est qu'un filtre d'affichage, normalisée et revérifiée par le service.
 *
 * @property-read CarbonImmutable $day
 * @property-read Collection<int, PoultryBatch> $batches
 * @property-read \Illuminate\Support\Collection<int, EggCollection> $collections
 */
#[Layout('layouts.app')]
#[Title('Collecte d\'œufs')]
class EggCollections extends Component
{
    /** Jour affiché (AAAA-MM-JJ). Valeur invalide ou future = aujourd'hui. */
    #[Url(as: 'jour')]
    public string $date = '';

    public EggCollectionForm $form;

    public bool $showForm = false;

    #[Locked]
    public ?int $batchId = null;

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public string $entryDate = '';

    public function mount(): void
    {
        $this->authorize('viewAny', EggStockMovement::class);
        $this->date = $this->day->toDateString();
    }

    #[Computed]
    public function day(): CarbonImmutable
    {
        // La valeur vient de l'URL : format strict, sinon aujourd'hui (jamais d'exception).
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->date) !== 1) {
            return CarbonImmutable::today();
        }

        $day = CarbonImmutable::createFromFormat('!Y-m-d', $this->date) ?: null;

        // createFromFormat accepte des dates débordantes (2026-02-31) : on exige un aller-retour exact.
        if ($day === null || $day->toDateString() !== $this->date || $day->isAfter(CarbonImmutable::today())) {
            return CarbonImmutable::today();
        }

        return $day;
    }

    /**
     * @return Collection<int, PoultryBatch>
     */
    #[Computed]
    public function batches(): Collection
    {
        return app(PoultryBatchRepositoryInterface::class)->activeLaying();
    }

    /**
     * Collectes du jour, indexées par lot.
     *
     * @return \Illuminate\Support\Collection<int, EggCollection>
     */
    #[Computed]
    public function collections(): \Illuminate\Support\Collection
    {
        return app(EggCollectionRepositoryInterface::class)->forDate($this->day)->keyBy('poultry_batch_id');
    }

    public function updatedDate(): void
    {
        unset($this->day, $this->collections);
        $this->date = $this->day->toDateString();
        $this->showForm = false;
    }

    public function previousDay(): void
    {
        $this->goTo($this->day->subDay());
    }

    public function nextDay(): void
    {
        $this->goTo($this->day->addDay());
    }

    /**
     * Ouvre la saisie d'un lot pour le jour affiché : nouvelle collecte, ou correction
     * si la collecte du jour existe déjà (règle 5.3 : une seule collecte par lot et par jour).
     */
    public function open(int $batchId): void
    {
        $batch = app(PoultryBatchRepositoryInterface::class)->findOrFail($batchId);
        $existing = $this->collections->get($batch->id);

        $existing ? $this->authorize('update', $existing) : $this->authorize('record', $batch);

        $this->resetValidation();
        $this->form->reset();
        if ($existing) {
            $this->form->fillFrom($existing);
        }

        $this->batchId = $batch->id;
        $this->editingId = $existing?->id;
        $this->entryDate = $this->day->toDateString();
        $this->showForm = true;
    }

    public function save(EggStockService $service): void
    {
        abort_if($this->batchId === null, 404);

        $batch = app(PoultryBatchRepositoryInterface::class)->findOrFail($this->batchId);
        $existing = $this->editingId !== null ? app(EggCollectionRepositoryInterface::class)->findOrFail($this->editingId) : null;
        abort_if($existing !== null && $existing->poultry_batch_id !== $batch->id, 404);

        $existing ? $this->authorize('update', $existing) : $this->authorize('record', $batch);

        $this->form->validate();

        try {
            if ($existing) {
                $service->updateCollection($existing, $this->form->toData());
            } else {
                $service->recordCollection($batch, $this->form->toData() + [
                    'date' => CarbonImmutable::createFromFormat('!Y-m-d', $this->entryDate) ?: CarbonImmutable::today(),
                ]);
            }
        } catch (BusinessRuleException $exception) {
            $this->addError('form.collected', $exception->getMessage());

            return;
        }

        $this->showForm = false;
        unset($this->batches, $this->collections);
        $this->dispatch('notify', message: $existing ? "Collecte du lot {$batch->code} corrigée." : "Collecte du lot {$batch->code} enregistrée.");
    }

    public function render(): View
    {
        return view('livewire.poultry.egg-collections', [
            'editingBatch' => $this->batchId !== null ? $this->batches->firstWhere('id', $this->batchId) : null,
        ]);
    }

    private function goTo(CarbonImmutable $day): void
    {
        $this->date = $day->toDateString();
        unset($this->day, $this->collections);
        $this->date = $this->day->toDateString();
        $this->showForm = false;
    }
}
