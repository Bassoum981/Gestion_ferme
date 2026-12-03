<?php

namespace App\Enums;

/**
 * Moyen de paiement.
 */
enum PaymentMethod: string
{
    case Cash = 'cash';
    case OrangeMoney = 'orange_money';
    case MoovMoney = 'moov_money';
    case BankTransfer = 'bank_transfer';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Espèces',
            self::OrangeMoney => 'Orange Money',
            self::MoovMoney => 'Moov Money',
            self::BankTransfer => 'Virement bancaire',
        };
    }
}
