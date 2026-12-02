<?php

namespace App\Enums;

/**
 * Mouvement du stock d'œufs en vrac (CLAUDE.md, section 4.3). Quantité signée : + entrée, − sortie.
 */
enum EggMovementType: string
{
    case Collection = 'collection';
    case Packaging = 'packaging';
    case Incubation = 'incubation';
    case Breakage = 'breakage';
    case SelfConsumption = 'self_consumption';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Collection => 'Collecte',
            self::Packaging => 'Conditionnement',
            self::Incubation => 'Mise en couveuse',
            self::Breakage => 'Casse',
            self::SelfConsumption => 'Autoconsommation',
            self::Adjustment => 'Ajustement',
        };
    }
}
