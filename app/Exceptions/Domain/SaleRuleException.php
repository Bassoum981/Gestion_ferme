<?php

namespace App\Exceptions\Domain;

/**
 * Règle métier des ventes violée (lignes, remise, confirmation, paiements, annulation).
 */
class SaleRuleException extends BusinessRuleException
{
    public static function notDraft(): self
    {
        return new self('Cette vente est confirmée ou annulée : elle ne se modifie plus.');
    }

    public static function notConfirmed(): self
    {
        return new self("Cette vente n'est pas confirmée.");
    }

    public static function empty(): self
    {
        return new self('Ajoutez au moins une ligne avant de confirmer la vente.');
    }

    public static function dateInFuture(): self
    {
        return new self('La date ne peut pas être dans le futur.');
    }

    public static function zeroQuantity(): self
    {
        return new self('La quantité doit être supérieure à zéro.');
    }

    public static function inactiveProduct(string $product): self
    {
        return new self("« {$product} » n'est plus en vente (produit désactivé ou archivé).");
    }

    public static function priceMissing(string $product): self
    {
        return new self("Le prix de « {$product} » n'est pas renseigné (0 FCFA) : demandez à l'administrateur de le fixer dans Paramétrage.");
    }

    public static function insufficientStock(string $product, int $available, int $requested): self
    {
        return new self("Stock de « {$product} » insuffisant : {$available} disponible(s), {$requested} demandé(s).");
    }

    public static function animalNotAvailable(string $animal): self
    {
        return new self("L'animal {$animal} n'est plus présent à la ferme (vendu, mort ou abattu).");
    }

    public static function animalAlreadyInSale(string $animal): self
    {
        return new self("L'animal {$animal} figure déjà dans cette vente.");
    }

    public static function animalDateBeforeEvent(string $animal): self
    {
        return new self("La date de vente précède le dernier événement ou l'arrivée de l'animal {$animal}.");
    }

    public static function priceRequired(): self
    {
        return new self('Le prix doit être supérieur à zéro.');
    }

    public static function discountTooHigh(int $subtotal): self
    {
        return new self('La remise ne peut pas dépasser le montant de la vente ('.number_format($subtotal, 0, ',', ' ').' FCFA).');
    }

    public static function discountReasonRequired(): self
    {
        return new self('Le motif de la remise est obligatoire.');
    }

    public static function overpayment(int $remaining): self
    {
        return new self('Le paiement dépasse le reste à payer ('.number_format($remaining, 0, ',', ' ').' FCFA).');
    }

    public static function zeroAmount(): self
    {
        return new self('Le montant doit être supérieur à zéro.');
    }

    public static function paymentBeforeSale(): self
    {
        return new self('Un paiement ne peut pas précéder la date de la vente.');
    }

    public static function cancelWithPayments(): self
    {
        return new self("Des paiements sont enregistrés sur cette vente : supprimez-les d'abord (le remboursement se règle hors de l'application).");
    }

    public static function reasonRequired(): self
    {
        return new self('Le motif est obligatoire.');
    }
}
