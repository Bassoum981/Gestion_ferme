<?php

namespace App\Enums;

/**
 * Statut d'un animal. Seul un animal actif reçoit des événements ou peut être vendu (règle 5.6).
 * `sold` est fixé par la vente (sprint 9) ; `dead` et `slaughtered` par les événements de sortie.
 */
enum AnimalStatus: string
{
    case Active = 'active';
    case Sold = 'sold';
    case Dead = 'dead';
    case Slaughtered = 'slaughtered';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Présent',
            self::Sold => 'Vendu',
            self::Dead => 'Mort',
            self::Slaughtered => 'Abattu',
        };
    }
}
