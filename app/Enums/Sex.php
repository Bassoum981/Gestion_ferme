<?php

namespace App\Enums;

/**
 * Sexe d'un animal (ruminants, suivi individuel).
 */
enum Sex: string
{
    case Male = 'male';
    case Female = 'female';

    public function label(): string
    {
        return match ($this) {
            self::Male => 'Mâle',
            self::Female => 'Femelle',
        };
    }
}
