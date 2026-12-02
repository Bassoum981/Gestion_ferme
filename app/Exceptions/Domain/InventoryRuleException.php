<?php

namespace App\Exceptions\Domain;

/**
 * Règle métier des intrants violée (achat, consommation, perte, ajustement, annulation).
 */
class InventoryRuleException extends BusinessRuleException
{
    public static function inactiveItem(string $item): self
    {
        return new self("L'intrant « {$item} » est désactivé ou archivé.");
    }

    public static function insufficientStock(string $item, string $available, string $requested, string $unit): self
    {
        return new self("Stock de « {$item} » insuffisant : {$available} {$unit} disponible(s), {$requested} {$unit} demandé(s).");
    }

    public static function zeroQuantity(): self
    {
        return new self('La quantité doit être supérieure à zéro.');
    }

    public static function zeroAmount(): self
    {
        return new self('Le montant doit être supérieur à zéro.');
    }

    public static function dateInFuture(): self
    {
        return new self('La date ne peut pas être dans le futur.');
    }

    public static function reasonRequired(): self
    {
        return new self('Le motif est obligatoire.');
    }

    public static function inactiveTarget(string $target): self
    {
        return new self("« {$target} » n'est plus actif : aucune consommation ne peut lui être imputée.");
    }

    public static function notAPurchase(): self
    {
        return new self('Seul un achat peut être annulé.');
    }

    public static function alreadyCancelled(): self
    {
        return new self('Cet achat est déjà annulé.');
    }

    public static function cannotCancelConsumed(string $item, string $available, string $purchased, string $unit): self
    {
        return new self("Annulation impossible : il ne reste que {$available} {$unit} de « {$item} » sur les {$purchased} {$unit} achetés (déjà consommés). Faites un ajustement.");
    }

    public static function unitLocked(string $item): self
    {
        return new self("L'unité de « {$item} » ne peut plus être modifiée : l'intrant a déjà des mouvements. Créez un nouvel intrant.");
    }

    public static function appendOnly(): self
    {
        return new self('Les mouvements de stock ne se modifient ni ne se suppriment : enregistrez un ajustement.');
    }
}
