<?php

namespace App\Livewire\Settings;

use App\Enums\Permission;
use App\Exceptions\Domain\BusinessRuleException;
use App\Services\AppSettingService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Paramétrage des alertes du tableau de bord (admin) : seuil de chute de ponte.
 */
#[Layout('layouts.app')]
#[Title('Alertes')]
class AlertSettingsManager extends Component
{
    public int|string|null $layingDropThreshold = null;

    public function mount(AppSettingService $settings): void
    {
        $this->authorize(Permission::SettingsManage->value);

        $this->layingDropThreshold = $settings->layingDropThreshold();
    }

    public function save(AppSettingService $settings): void
    {
        $this->authorize(Permission::SettingsManage->value);

        $this->validate([
            'layingDropThreshold' => ['required', 'integer', 'min:'.AppSettingService::LAYING_DROP_MIN, 'max:'.AppSettingService::LAYING_DROP_MAX],
        ], attributes: ['layingDropThreshold' => 'seuil de chute de ponte']);

        try {
            $settings->setLayingDropThreshold((int) $this->layingDropThreshold);
        } catch (BusinessRuleException $exception) {
            $this->addError('layingDropThreshold', $exception->getMessage());

            return;
        }

        $this->dispatch('notify', message: 'Réglage enregistré.');
    }

    public function render(): View
    {
        return view('livewire.settings.alert-settings-manager');
    }
}
