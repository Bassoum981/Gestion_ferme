<?php

namespace App\Livewire\Incubation;

use App\Enums\SpeciesCategory;
use App\Exceptions\Domain\BusinessRuleException;
use App\Livewire\Forms\Incubation\IncubationForm;
use App\Models\Incubation;
use App\Models\Incubator;
use App\Models\Species;
use App\Repositories\Contracts\EggStockRepositoryInterface;
use App\Repositories\Contracts\IncubationRepositoryInterface;
use App\Repositories\Contracts\IncubatorRepositoryInterface;
use App\Repositories\Contracts\SpeciesRepositoryInterface;
use App\Services\IncubationService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Incubations : en cours (par date d'éclosion prévue) ou terminées, occupation des couveuses,
 * mise en couveuse. Présentation uniquement : les règles vivent dans IncubationService.
 *
 * @property-read Collection<int, Incubation> $incubations
 * @property-read Collection<int, Incubator> $incubators
 * @property-read array<int, int> $occupied
 * @property-read Collection<int, Species> $speciesOptions
 * @property-read array<int, int> $eggStock
 */
#[Layout('layouts.app')]
#[Title('Incubation')]
class IncubationIndex extends Component
{
    public IncubationForm $form;

    public bool $showForm = false;

    /** Filtre dans l'URL : 'en-cours', 'terminees' ou 'toutes'. Valeur inconnue = en cours. */
    #[Url(as: 'filtre')]
    public string $filter = 'en-cours';

    public function mount(): void
    {
        $this->authorize('viewAny', Incubation::class);
    }

    /**
     * @return Collection<int, Incubation>
     */
    #[Computed]
    public function incubations(): Collection
    {
        return app(IncubationRepositoryInterface::class)->list(match ($this->filter) {
            'terminees' => false,
            'toutes' => null,
            default => true,
        });
    }

    /**
     * @return Collection<int, Incubator>
     */
    #[Computed]
    public function incubators(): Collection
    {
        return app(IncubatorRepositoryInterface::class)->all();
    }

    /**
     * @return array<int, int>
     */
    #[Computed]
    public function occupied(): array
    {
        return app(IncubationService::class)->occupiedSlotsByIncubator();
    }

    /**
     * Volailles couvables : actives, avec durée d'incubation et abréviation.
     *
     * @return Collection<int, Species>
     */
    #[Computed]
    public function speciesOptions(): Collection
    {
        return app(SpeciesRepositoryInterface::class)
            ->active(SpeciesCategory::Poultry)
            ->filter(fn (Species $species): bool => $species->canBeIncubated() && $species->code !== null)
            ->values();
    }

    /**
     * Stock d'œufs vrac par espèce (quantités seulement), affiché dans le choix de l'espèce.
     *
     * @return array<int, int>
     */
    #[Computed]
    public function eggStock(): array
    {
        return app(EggStockRepositoryInterface::class)->stockBySpecies();
    }

    public function create(): void
    {
        $this->authorize('create', Incubation::class);

        $this->form->reset();
        $this->resetValidation();
        $this->form->set_date = CarbonImmutable::today()->toDateString();
        $this->form->species_id = $this->speciesOptions->first()?->id;
        $this->form->incubator_id = $this->incubators->first()?->id;
        $this->showForm = true;
    }

    public function save(IncubationService $service): void
    {
        $this->authorize('create', Incubation::class);

        $this->form->validate();

        try {
            $incubation = $service->setEggs($this->form->toData());
        } catch (BusinessRuleException $exception) {
            $this->addError('form.eggs_set', $exception->getMessage());

            return;
        }

        $this->showForm = false;
        session()->flash('notify', 'Œufs mis en couveuse : éclosion prévue le '.$incubation->expected_hatch_date->format('d/m/Y').'.');
        $this->redirectRoute('incubation.show', ['incubation' => $incubation->id], navigate: true);
    }

    public function render(): View
    {
        return view('livewire.incubation.incubation-index');
    }
}
