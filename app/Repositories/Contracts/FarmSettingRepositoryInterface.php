<?php

namespace App\Repositories\Contracts;

use App\Models\FarmSetting;

/**
 * Réglages de la ferme (ligne unique, créée au premier accès).
 */
interface FarmSettingRepositoryInterface
{
    public function get(): FarmSetting;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(array $attributes): FarmSetting;
}
