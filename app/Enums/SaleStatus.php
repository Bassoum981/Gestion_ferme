<?php

namespace App\Enums;

/**
 * Statut d'une vente. Brouillon : modifiable, sans effet sur les stocks. Confirmée : stocks
 * sortis, numéro attribué. Annulée : mouvements inverses, rien n'est supprimé.
 */
enum SaleStatus: string
{
    case Draft = 'draft';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Confirmed => 'Confirmée',
            self::Cancelled => 'Annulée',
        };
    }
}
