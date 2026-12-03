<?php

namespace App\Repositories\Contracts;

use App\Enums\AppSettingKey;

/**
 * Réglages de l'application (clé → valeur).
 */
interface AppSettingRepositoryInterface
{
    /**
     * Valeur enregistrée, ou la valeur par défaut de la clé.
     */
    public function get(AppSettingKey $key): string;

    public function set(AppSettingKey $key, string $value): void;
}
