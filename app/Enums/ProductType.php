<?php

namespace App\Enums;

/**
 * Nature d'un produit fini (CLAUDE.md, section 4.1).
 * Les bovins et ovins ne sont pas des produits : ils sont vendus comme animaux individuels.
 */
enum ProductType: string
{
    case Eggs = 'eggs';
    case Meat = 'meat';
    case LiveBird = 'live_bird';

    public function label(): string
    {
        return match ($this) {
            self::Eggs => 'Œufs',
            self::Meat => 'Viande',
            self::LiveBird => 'Oiseau vif',
        };
    }
}
