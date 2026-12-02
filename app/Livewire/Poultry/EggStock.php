<?php

namespace App\Livewire\Poultry;

use App\Enums\SpeciesCategory;
use App\Exceptions\Domain\BusinessRuleException;
use App\Livewire\Forms\Poultry\EggStockEntryForm;
use App\Models\EggStockMovement;
use App\Models\Species;
use App\Repositories\Contracts\EggStockRepositoryInterface;
use App\Repositories\Contracts\SpeciesRepositoryInterface;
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
 * Stock d'œufs en vrac par espèce : niveaux, historique des mouvements,
 * sorties (casse, autoconsommation) et ajustements d'inventaire (admin).
 *
 * Quantités uniquement : aucun montant n'est chargé (écran visible des trois rôles).
 *
 * @property-read Collection<int, Species> $speciesList
 * @property-read array<int, int> $stockBySpecies
 * @property-read Collection<int, EggStockMovement> $movements
 */
#[Layout('layouts.app')]
#[Title('Stock d\'œufs')]
class EggStock extends Component
{
    /** Filtre de l'historique par espèce ; 0 = toutes. */
    #[Url(as: 'espece')]
    public int $speciesFilter = 0;

    public EggStockEntryForm $form;

    public bool $showForm = false;

    /** 'loss' ou 'adjustment' : type du mouvement en cours de saisie. */
    #[Locked]
    public string $entryKind = 'loss';

    public function mount(): void
    {
        $this->authorize('viewAny', EggStockMovement::class);
    }

    /**
     * Volailles à afficher : actives, plus celles (archivées ou inactives) qui ont encore du stock.
     *
     * @return Collection<int, Species>
     */
    #[Computed]
    public function speciesList(): Collection
    {
        $stock = $this->stockBySpecies;
        $all = app(SpeciesRepositoryInterface::class)->all()
            ->filter(fn (Species $species): bool => $species->category === SpeciesCategory::Poultry);

        return $all->filter(fn (Species $species): bool => $species->is_active || ($stock[$species->id] ?? 0) !== 0)->values();
    }

    /**
     * @return array<int, int>
     */
    #[Computed]
    public function stockBySpecies(): array
    {
        return app(EggStockService::class)->stockBySpecies();
    }

    /**
     * @return Collection<int, EggStockMovement>
     */
    #[Computed]
    public function movements(): Collection
    {
        return app(EggStockRepositoryInterface::class)->recent($this->speciesFilter ?: null, 100);
    }

    public function newEntry(string $kind): void
    {
        $this->authorizeKind($kind);
        $this->entryKind = $kind;

        $this->form->reset();
        $this->resetValidation();
        $this->form->date = CarbonImmutable::today()->toDateString();
        $this->form->species_id = $this->speciesFilter ?: $this->speciesList->first()?->id;
        $this->showForm = true;
    }

    public function save(EggStockService $service): void
    {
        $this->authorizeKind($this->entryKind);

        $this->form->forKind($this->entryKind)->validate();

        try {
            if ($this->entryKind === 'adjustment') {
                $service->adjust((int) $this->form->species_id, $this->form->parsedDate(), $this->form->signedQuantity(), $this->form->reason);
            } else {
                $service->recordLoss((int) $this->form->species_id, $this->form->lossType(), $this->form->parsedDate(), (int) $this->form->quantity, $this->form->reasonOrNull());
            }
        } catch (BusinessRuleException $exception) {
            $this->addError('form.quantity', $exception->getMessage());

            return;
        }

        $this->showForm = false;
        unset($this->stockBySpecies, $this->speciesList, $this->movements);
        $this->dispatch('notify', message: $this->entryKind === 'adjustment' ? 'Ajustement enregistré.' : 'Sortie enregistrée.');
    }

    public function render(): View
    {
        return view('livewire.poultry.egg-stock');
    }

    /**
     * Le type vient du client : deux valeurs admises, chacune avec sa propre autorisation.
     */
    private function authorizeKind(string $kind): void
    {
        abort_unless(in_array($kind, ['loss', 'adjustment'], true), 404);

        $this->authorize($kind === 'adjustment' ? 'adjust' : 'recordLoss', EggStockMovement::class);
    }
}
