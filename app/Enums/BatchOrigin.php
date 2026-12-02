<?php

namespace App\Enums;

/**
 * Origine d'un lot : acheté, ou issu d'une éclosion interne (créé par l'incubation, sprint 5).
 */
enum BatchOrigin: string
{
    case Purchase = 'purchase';
    case Hatch = 'hatch';

    public function label(): string
    {
        return match ($this) {
            self::Purchase => 'Achat',
            self::Hatch => 'Éclosion',
        };
    }
}
