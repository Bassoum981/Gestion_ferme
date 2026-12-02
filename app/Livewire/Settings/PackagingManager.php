<?php

namespace App\Livewire\Settings;

use App\Exceptions\Domain\BusinessRuleException;
use App\Livewire\Forms\Settings\PackagingForm;
use App\Models\Packaging;
use App\Repositories\Contracts\PackagingRepositoryInterface;
use App\Services\PackagingService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Paramétrage des conditionnements : présentation uniquement, logique dans PackagingService.
 */
#[Layout('layouts.app')]
#[Title('Conditionnements')]
class PackagingManager extends Component
{
    public PackagingForm $form;

    #[Locked]
    public ?int $editingId = null;

    public bool $showForm = false;

    public function mount(): void
    {
        $this->authorize('viewAny', Packaging::class);
    }

    /**
     * @return Collection<int, Packaging>
     */
    #[Computed]
    public function packagings(): Collection
    {
        return app(PackagingRepositoryInterface::class)->all();
    }

    public function create(): void
    {
        $this->authorize('create', Packaging::class);

        $this->form->reset();
        $this->resetValidation();
        $this->editingId = null;
        $this->showForm = true;
    }

    public function edit(int $id, PackagingRepositoryInterface $repository): void
    {
        $packaging = $repository->findOrFail($id);
        $this->authorize('update', $packaging);

        $this->resetValidation();
        $this->form->fillFrom($packaging);
        $this->editingId = $packaging->id;
        $this->showForm = true;
    }

    public function save(PackagingService $service, PackagingRepositoryInterface $repository): void
    {
        $packaging = $this->editingId !== null ? $repository->findOrFail($this->editingId) : null;
        $this->authorize($packaging ? 'update' : 'create', $packaging ?? Packaging::class);

        $this->form->ignoring($this->editingId)->validate();

        try {
            if ($packaging) {
                $service->update($packaging, $this->form->toData());
            } else {
                $service->create($this->form->toData());
            }
        } catch (BusinessRuleException $exception) {
            // Ex. nombre d'unités figé : affiché sous le champ concerné, le panneau reste ouvert.
            $this->addError('form.unit_quantity', $exception->getMessage());

            return;
        }

        $this->showForm = false;
        unset($this->packagings);
        $this->dispatch('notify', message: $packaging ? 'Conditionnement modifié.' : 'Conditionnement ajouté.');
    }

    public function archive(int $id, PackagingService $service, PackagingRepositoryInterface $repository): void
    {
        $packaging = $repository->findOrFail($id);
        $this->authorize('delete', $packaging);

        try {
            $service->archive($packaging);
            unset($this->packagings);
            $this->dispatch('notify', message: "Conditionnement « {$packaging->name} » archivé.");
        } catch (BusinessRuleException $exception) {
            $this->dispatch('notify', message: $exception->getMessage(), type: 'error');
        }
    }

    public function render(): View
    {
        return view('livewire.settings.packaging-manager');
    }
}
