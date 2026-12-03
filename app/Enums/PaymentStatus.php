<?php

namespace App\Enums;

/**
 * Statut de paiement d'une vente : toujours calculé (total − payé), jamais saisi.
 */
enum PaymentStatus: string
{
    case Unpaid = 'unpaid';
    case Partial = 'partial';
    case Paid = 'paid';

    public static function for(int $total, int $paid): self
    {
        return match (true) {
            $paid >= $total => self::Paid,
            $paid > 0 => self::Partial,
            default => self::Unpaid,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Non payée',
            self::Partial => 'Partiellement payée',
            self::Paid => 'Payée',
        };
    }
}
