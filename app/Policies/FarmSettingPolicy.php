<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\FarmSetting;
use App\Models\User;

/**
 * Réglages de la ferme (mentions des factures) : admin (settings.manage).
 */
class FarmSettingPolicy
{
    public function view(User $user, FarmSetting $settings): bool
    {
        return $user->can(Permission::SettingsManage->value);
    }

    public function update(User $user, FarmSetting $settings): bool
    {
        return $user->can(Permission::SettingsManage->value);
    }
}
