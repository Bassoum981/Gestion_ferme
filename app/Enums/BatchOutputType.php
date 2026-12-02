<?php

namespace App\Enums;

/**
 * Sortie d'oiseaux d'un lot, autre que la mortalité.
 */
enum BatchOutputType: string
{
    case Slaughter = 'slaughter';
    case LiveSale = 'live_sale';
    case Transfer = 'transfer';
    case Cull = 'cull';

    public function label(): string
    {
        return match ($this) {
            self::Slaughter => 'Abattage',
            self::LiveSale => 'Vente sur pied',
            self::Transfer => 'Transfert',
            self::Cull => 'Réforme',
        };
    }
}
