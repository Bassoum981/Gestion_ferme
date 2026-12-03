<?php

namespace App\Enums;

/**
 * Réglages de l'application, avec leur valeur par défaut (utilisée tant que l'admin n'a rien saisi).
 */
enum AppSettingKey: string
{
    // Chute de ponte signalée au-delà de ce pourcentage sous la moyenne des 7 jours précédents.
    case LayingDropThreshold = 'laying_drop_threshold';

    public function default(): string
    {
        return match ($this) {
            self::LayingDropThreshold => '15',
        };
    }
}
