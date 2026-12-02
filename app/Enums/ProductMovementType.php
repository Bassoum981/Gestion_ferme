<?php

namespace App\Enums;

/**
 * Mouvement du stock de produits finis (CLAUDE.md, section 4.6), en unités de conditionnement.
 * Quantité signée : + entrée, − sortie. Une annulation de production = mouvement `production` négatif.
 */
enum ProductMovementType: string
{
    case Production = 'production';
    case Sale = 'sale';
    case Loss = 'loss';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Production => 'Production',
            self::Sale => 'Vente',
            self::Loss => 'Perte',
            self::Adjustment => 'Ajustement',
        };
    }
}
