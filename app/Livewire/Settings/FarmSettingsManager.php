<?php

namespace App\Livewire\Settings;

use App\Livewire\Forms\Settings\FarmSettingForm;
use App\Services\FarmSettingService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Paramétrage de la ferme : mentions imprimées sur les factures (nom, adresse, NIF, RCCM…).
 */
#[Layout('layouts.app')]
#[Title('Ferme')]
class FarmSettingsManager extends Component
{
    public FarmSettingForm $form;

    public function mount(FarmSettingService $service): void
    {
        $settings = $service->get();
        $this->authorize('view', $settings);
        $this->form->fillFrom($settings);
    }

    public function save(FarmSettingService $service): void
    {
        $this->authorize('update', $service->get());
        $this->form->validate();

        $service->update($this->form->toData());
        $this->dispatch('notify', message: 'Informations de la ferme enregistrées.');
    }

    public function render(): View
    {
        return view('livewire.settings.farm-settings-manager');
    }
}
