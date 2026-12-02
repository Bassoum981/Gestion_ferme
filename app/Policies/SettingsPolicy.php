<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

/**
 * Base des policies du paramétrage : tout est réservé à la permission `settings.manage` (admin).
 * Une policy par modèle hérite de celle-ci (CLAUDE.md, section 8 : une policy par modèle).
 */
abstract class SettingsPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::SettingsManage->value);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::SettingsManage->value);
    }

    public function update(User $user): bool
    {
        return $user->can(Permission::SettingsManage->value);
    }

    public function delete(User $user): bool
    {
        return $user->can(Permission::SettingsManage->value);
    }
}
