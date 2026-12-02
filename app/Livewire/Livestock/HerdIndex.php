<?php

namespace App\Livewire\Livestock;

use App\Enums\SpeciesCategory;
use App\Exceptions\Domain\BusinessRuleException;
use App\Livewire\Forms\Livestock\HerdForm;
use App\Models\Building;
use App\Models\Herd;
use App\Models\Species;
use App\Repositories\Contracts\BuildingRepositoryInterface;
use App\Repositories\Contracts\HerdRepositoryInterface;
use App\Repositories\Contracts\SpeciesRepositoryInterface;
use App\Services\HerdService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Cheptels : effectif présent par sexe (trois rôles) ; création, modification, archivage (admin).
 *
 * @property-read Collection<int, Herd> $herds
 * @property-read Collection<int, Species> $speciesOptions
 * @property-read Collection<int, Building> $buildings
 */
#[Layout('layouts.app')]
#[Title('Cheptels')]
class HerdIndex extends Component
{
    public HerdForm $form;

    public bool $showForm = false;

    #[Locked]
    public ?int $editingId = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Herd::class);
    }

    /**
     * @return Collection<int, Herd>
     */
    #[Computed]
    public function herds(): Collection
    {
        return app(HerdRepositoryInterface::class)->all();
    }

    /**
     * @return Collection<int, Species>
     */
    #[Computed]
    public function speciesOptions(): Collection
    {
        return app(SpeciesRepositoryInterface::class)->active(SpeciesCategory::Livestock);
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
        $this->authorize('create', Herd::class);

        $this->form->reset();
        $this->resetValidation();
        $this->editingId = null;
        $this->form->species_id = $this->speciesOptions->first()?->id;
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $herd = app(HerdRepositoryInterface::class)->findOrFail($id);
        $this->authorize('update', $herd);

        $this->resetValidation();
        $this->form->fillFrom($herd);
        $this->editingId = $herd->id;
        $this->showForm = true;
    }

    public function save(HerdService $service): void
    {
        $herd = $this->editingId !== null ? app(HerdRepositoryInterface::class)->findOrFail($this->editingId) : null;
        $herd ? $this->authorize('update', $herd) : $this->authorize('create', Herd::class);

        $this->form->validate();

        try {
            $herd ? $service->update($herd, $this->form->toData()) : $service->create($this->form->toData());
        } catch (BusinessRuleException $exception) {
            $this->addError('form.species_id', $exception->getMessage());

            return;
        }

        $this->showForm = false;
        unset($this->herds);
        $this->dispatch('notify', message: $herd ? 'Cheptel modifié.' : 'Cheptel créé.');
    }

    public function archive(int $id, HerdService $service): void
    {
        $herd = app(HerdRepositoryInterface::class)->findOrFail($id);
        $this->authorize('delete', $herd);

        try {
            $service->archive($herd);
            unset($this->herds);
            $this->dispatch('notify', message: 'Cheptel archivé.');
        } catch (BusinessRuleException $exception) {
            $this->dispatch('notify', message: $exception->getMessage(), type: 'error');
        }
    }

    public function render(): View
    {
        return view('livewire.livestock.herd-index');
    }
}
