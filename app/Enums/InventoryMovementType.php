<?php

namespace App\Enums;

/**
 * Type de mouvement du stock d'un intrant (CLAUDE.md, section 4.8).
 */
enum InventoryMovementType: string
{
    case Purchase = 'purchase';
    case Consumption = 'consumption';
    case Loss = 'loss';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Purchase => 'Achat',
            self::Consumption => 'Consommation',
            self::Loss => 'Perte',
            self::Adjustment => 'Ajustement',
        };
    }
}
