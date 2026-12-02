<?php

namespace App\Livewire\Settings;

use App\Exceptions\Domain\EntityInUseException;
use App\Livewire\Forms\Settings\SpeciesForm;
use App\Models\Species;
use App\Repositories\Contracts\SpeciesRepositoryInterface;
use App\Services\SpeciesService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Paramétrage des espèces : liste, création, modification, archivage.
 *
 * Présentation uniquement : valide (SpeciesForm), autorise (SpeciesPolicy) à chaque action,
 * puis délègue à SpeciesService. Aucune règle métier ici.
 */
#[Layout('layouts.app')]
#[Title('Espèces')]
class SpeciesManager extends Component
{
    public SpeciesForm $form;

    /** Espèce en cours de modification (null = création). Verrouillé : non modifiable côté client. */
    #[Locked]
    public ?int $editingId = null;

    public bool $showForm = false;

    public function mount(): void
    {
        $this->authorize('viewAny', Species::class);
    }

    /**
     * @return Collection<int, Species>
     */
    #[Computed]
    public function speciesList(): Collection
    {
        return app(SpeciesRepositoryInterface::class)->all();
    }

    public function create(): void
    {
        $this->authorize('create', Species::class);

        $this->form->reset();
        $this->resetValidation();
        $this->editingId = null;
        $this->showForm = true;
    }

    public function edit(int $id, SpeciesRepositoryInterface $repository): void
    {
        $species = $repository->findOrFail($id);
        $this->authorize('update', $species);

        $this->resetValidation();
        $this->form->fillFrom($species);
        $this->editingId = $species->id;
        $this->showForm = true;
    }

    public function save(SpeciesService $service, SpeciesRepositoryInterface $repository): void
    {
        $species = $this->editingId !== null ? $repository->findOrFail($this->editingId) : null;
        $this->authorize($species ? 'update' : 'create', $species ?? Species::class);

        $this->form->ignoring($this->editingId)->validate();

        if ($species) {
            $service->update($species, $this->form->toData());
        } else {
            $service->create($this->form->toData());
        }

        $this->showForm = false;
        unset($this->speciesList);
        $this->dispatch('notify', message: $species ? 'Espèce modifiée.' : 'Espèce ajoutée.');
    }

    public function archive(int $id, SpeciesService $service, SpeciesRepositoryInterface $repository): void
    {
        $species = $repository->findOrFail($id);
        $this->authorize('delete', $species);

        try {
            $service->archive($species);
            unset($this->speciesList);
            $this->dispatch('notify', message: "Espèce « {$species->name} » archivée.");
        } catch (EntityInUseException $exception) {
            $this->dispatch('notify', message: $exception->getMessage(), type: 'error');
        }
    }

    public function render(): View
    {
        return view('livewire.settings.species-manager');
    }
}
