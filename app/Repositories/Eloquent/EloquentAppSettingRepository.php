<?php

namespace App\Repositories\Eloquent;

use App\Enums\AppSettingKey;
use App\Models\AppSetting;
use App\Repositories\Contracts\AppSettingRepositoryInterface;

class EloquentAppSettingRepository implements AppSettingRepositoryInterface
{
    public function get(AppSettingKey $key): string
    {
        return AppSetting::query()->where('key', $key->value)->value('value') ?? $key->default();
    }

    public function set(AppSettingKey $key, string $value): void
    {
        // firstOrNew + save (et non updateOrCreate) : passe par les événements du modèle,
        // donc par le journal d'activité et le créateur.
        $setting = AppSetting::query()->firstOrNew(['key' => $key->value]);
        $setting->value = $value;
        $setting->save();
    }
}
