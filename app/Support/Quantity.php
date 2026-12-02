<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Quantités décimales des intrants (12,5 kg), stockées en DECIMAL(14,3).
 *
 * Pourquoi des millièmes entiers : les calculs (stock, valorisation) se font sur des entiers
 * exacts, jamais sur des flottants ; la conversion texte ↔ millièmes passe par bcmath.
 */
final class Quantity
{
    /**
     * Texte saisi (« 12,5 », « 12.5 », « 3 ») → millièmes (12500). Trois décimales au plus.
     *
     * @throws InvalidArgumentException
     */
    public static function toMilli(string|int $quantity): int
    {
        $value = str_replace([',', ' ', "\u{202F}", "\u{00A0}"], ['.', '', '', ''], trim((string) $quantity));

        if (preg_match('/^-?\d{1,11}(\.\d{1,3})?$/', $value) !== 1) {
            throw new InvalidArgumentException("Quantité invalide : {$quantity}");
        }

        return (int) bcmul($value, '1000', 0);
    }

    /**
     * Millièmes → valeur DECIMAL(14,3) pour la base (« 12.500 »).
     */
    public static function toDecimal(int $milli): string
    {
        return bcdiv((string) $milli, '1000', 3);
    }

    /**
     * Affichage français : « 12,5 », « 1 250 », « 0,125 » (zéros inutiles retirés).
     */
    public static function format(int $milli): string
    {
        $decimals = $milli % 1000 === 0 ? 0 : ($milli % 100 === 0 ? 1 : ($milli % 10 === 0 ? 2 : 3));

        return number_format($milli / 1000, $decimals, ',', ' ');
    }
}
