<?php

namespace App\Enums;

/**
 * Objet d'une recette : un produit du catalogue, un animal vendu sur pied, ou un libellé libre.
 */
enum RevenueKind: string
{
    case Product = 'product';
    case Animal = 'animal';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Product => 'Produit',
            self::Animal => 'Animal sur pied',
            self::Other => 'Autre',
        };
    }
}
