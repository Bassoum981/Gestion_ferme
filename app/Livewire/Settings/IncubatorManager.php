<?php

namespace App\Livewire\Settings;

use App\Exceptions\Domain\EntityInUseException;
use App\Livewire\Forms\Settings\IncubatorForm;
use App\Models\Incubator;
use App\Repositories\Contracts\IncubatorRepositoryInterface;
use App\Services\IncubatorService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Paramétrage des couveuses : présentation uniquement, logique dans IncubatorService.
 */
#[Layout('layouts.app')]
#[Title('Couveuses')]
class IncubatorManager extends Component
{
    public IncubatorForm $form;

    #[Locked]
    public ?int $editingId = null;

    public bool $showForm = false;

    public function mount(): void
    {
        $this->authorize('viewAny', Incubator::class);
    }

    /**
     * @return Collection<int, Incubator>
     */
    #[Computed]
    public function incubators(): Collection
    {
        return app(IncubatorRepositoryInterface::class)->all();
    }

    public function create(): void
    {
        $this->authorize('create', Incubator::class);

        $this->form->reset();
        $this->resetValidation();
        $this->editingId = null;
        $this->showForm = true;
    }

    public function edit(int $id, IncubatorRepositoryInterface $repository): void
    {
        $incubator = $repository->findOrFail($id);
        $this->authorize('update', $incubator);

        $this->resetValidation();
        $this->form->fillFrom($incubator);
        $this->editingId = $incubator->id;
        $this->showForm = true;
    }

    public function save(IncubatorService $service, IncubatorRepositoryInterface $repository): void
    {
        $incubator = $this->editingId !== null ? $repository->findOrFail($this->editingId) : null;
        $this->authorize($incubator ? 'update' : 'create', $incubator ?? Incubator::class);

        $this->form->ignoring($this->editingId)->validate();

        if ($incubator) {
            $service->update($incubator, $this->form->toData());
        } else {
            $service->create($this->form->toData());
        }

        $this->showForm = false;
        unset($this->incubators);
        $this->dispatch('notify', message: $incubator ? 'Couveuse modifiée.' : 'Couveuse ajoutée.');
    }

    public function archive(int $id, IncubatorService $service, IncubatorRepositoryInterface $repository): void
    {
        $incubator = $repository->findOrFail($id);
        $this->authorize('delete', $incubator);

        try {
            $service->archive($incubator);
            unset($this->incubators);
            $this->dispatch('notify', message: "Couveuse « {$incubator->name} » archivée.");
        } catch (EntityInUseException $exception) {
            $this->dispatch('notify', message: $exception->getMessage(), type: 'error');
        }
    }

    public function render(): View
    {
        return view('livewire.settings.incubator-manager');
    }
}
