<?php

namespace App\Enums;

/**
 * Type de bâtiment ou d'enclos (CLAUDE.md, section 4.1).
 */
enum BuildingType: string
{
    case PoultryHouse = 'poultry_house';
    case Sheepfold = 'sheepfold';
    case CattleBarn = 'cattle_barn';
    case Pen = 'pen';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::PoultryHouse => 'Poulailler',
            self::Sheepfold => 'Bergerie',
            self::CattleBarn => 'Étable',
            self::Pen => 'Parc',
            self::Other => 'Autre',
        };
    }
}
