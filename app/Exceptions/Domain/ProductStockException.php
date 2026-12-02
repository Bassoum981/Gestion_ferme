<?php

namespace App\Exceptions\Domain;

/**
 * Règle métier des produits finis violée (conditionnement, mise en boîtes, stock).
 */
class ProductStockException extends BusinessRuleException
{
    public static function wrongProductType(string $product, string $expected): self
    {
        return new self("« {$product} » n'est pas un produit {$expected} actif.");
    }

    public static function speciesMismatch(string $product, string $batch): self
    {
        return new self("« {$product} » ne correspond pas à l'espèce du lot {$batch}.");
    }

    public static function insufficientStock(string $product, int $available, int $requested): self
    {
        return new self("Stock de « {$product} » insuffisant : {$available} disponible(s), {$requested} demandé(s).");
    }

    public static function zeroQuantity(): self
    {
        return new self('La quantité doit être supérieure à zéro.');
    }

    public static function dateInFuture(): self
    {
        return new self('La date ne peut pas être dans le futur.');
    }

    public static function reasonRequired(): self
    {
        return new self('Le motif est obligatoire.');
    }

    public static function alreadyCancelled(): self
    {
        return new self('Cette opération est déjà annulée.');
    }

    public static function cannotCancelSold(string $product, int $available, int $units): self
    {
        return new self("Annulation impossible : il ne reste que {$available} « {$product} » en stock sur les {$units} produits (déjà vendus ou perdus). Faites un ajustement.");
    }

    public static function appendOnly(): self
    {
        return new self('Les mouvements de stock ne se modifient ni ne se suppriment : enregistrez un ajustement.');
    }
}
