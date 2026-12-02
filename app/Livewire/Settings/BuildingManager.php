<?php

namespace App\Livewire\Settings;

use App\Exceptions\Domain\EntityInUseException;
use App\Livewire\Forms\Settings\BuildingForm;
use App\Models\Building;
use App\Repositories\Contracts\BuildingRepositoryInterface;
use App\Services\BuildingService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Paramétrage des bâtiments : présentation uniquement, logique dans BuildingService.
 */
#[Layout('layouts.app')]
#[Title('Bâtiments')]
class BuildingManager extends Component
{
    public BuildingForm $form;

    #[Locked]
    public ?int $editingId = null;

    public bool $showForm = false;

    public function mount(): void
    {
        $this->authorize('viewAny', Building::class);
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
        $this->authorize('create', Building::class);

        $this->form->reset();
        $this->resetValidation();
        $this->editingId = null;
        $this->showForm = true;
    }

    public function edit(int $id, BuildingRepositoryInterface $repository): void
    {
        $building = $repository->findOrFail($id);
        $this->authorize('update', $building);

        $this->resetValidation();
        $this->form->fillFrom($building);
        $this->editingId = $building->id;
        $this->showForm = true;
    }

    public function save(BuildingService $service, BuildingRepositoryInterface $repository): void
    {
        $building = $this->editingId !== null ? $repository->findOrFail($this->editingId) : null;
        $this->authorize($building ? 'update' : 'create', $building ?? Building::class);

        $this->form->ignoring($this->editingId)->validate();

        if ($building) {
            $service->update($building, $this->form->toData());
        } else {
            $service->create($this->form->toData());
        }

        $this->showForm = false;
        unset($this->buildings);
        $this->dispatch('notify', message: $building ? 'Bâtiment modifié.' : 'Bâtiment ajouté.');
    }

    public function archive(int $id, BuildingService $service, BuildingRepositoryInterface $repository): void
    {
        $building = $repository->findOrFail($id);
        $this->authorize('delete', $building);

        try {
            $service->archive($building);
            unset($this->buildings);
            $this->dispatch('notify', message: "Bâtiment « {$building->name} » archivé.");
        } catch (EntityInUseException $exception) {
            $this->dispatch('notify', message: $exception->getMessage(), type: 'error');
        }
    }

    public function render(): View
    {
        return view('livewire.settings.building-manager');
    }
}
