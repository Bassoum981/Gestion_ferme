<?php

namespace App\Enums;

/**
 * Opération de production : conditionnement d'œufs vrac en barquettes, ou abattage
 * d'oiseaux d'un lot et mise en boîtes.
 */
enum ProductionRunType: string
{
    case EggPackaging = 'egg_packaging';
    case SlaughterBoxing = 'slaughter_boxing';

    public function label(): string
    {
        return match ($this) {
            self::EggPackaging => 'Conditionnement d\'œufs',
            self::SlaughterBoxing => 'Abattage et mise en boîtes',
        };
    }
}
