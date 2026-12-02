<?php

namespace App\Exceptions\Domain;

/**
 * Règle métier des dépenses violée.
 */
class ExpenseRuleException extends BusinessRuleException
{
    public static function zeroAmount(): self
    {
        return new self('Le montant doit être supérieur à zéro.');
    }

    public static function dateInFuture(): self
    {
        return new self('La date ne peut pas être dans le futur.');
    }

    public static function linkedToPurchase(): self
    {
        return new self("Cette dépense provient d'un achat d'intrant : annulez l'achat depuis les intrants (stock et dépense ensemble).");
    }
}
