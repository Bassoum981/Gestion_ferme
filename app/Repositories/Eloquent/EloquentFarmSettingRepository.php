<?php

namespace App\Repositories\Eloquent;

use App\Models\FarmSetting;
use App\Repositories\Contracts\FarmSettingRepositoryInterface;

class EloquentFarmSettingRepository implements FarmSettingRepositoryInterface
{
    public function get(): FarmSetting
    {
        return FarmSetting::query()->orderBy('id')->first() ?? FarmSetting::query()->create(['farm_name' => 'Ferme Bassoum']);
    }

    public function update(array $attributes): FarmSetting
    {
        $settings = $this->get();
        $settings->update($attributes);

        return $settings;
    }
}
