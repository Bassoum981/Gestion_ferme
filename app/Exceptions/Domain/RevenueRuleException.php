<?php

namespace App\Exceptions\Domain;

/**
 * Règle métier des recettes violée (saisie, encaissements, annulation).
 */
class RevenueRuleException extends BusinessRuleException
{
    public static function cancelled(): self
    {
        return new self('Cette recette est annulée : elle ne se modifie plus.');
    }

    public static function dateInFuture(): self
    {
        return new self('La date ne peut pas être dans le futur.');
    }

    public static function zeroAmount(): self
    {
        return new self('Le montant doit être supérieur à zéro.');
    }

    public static function zeroQuantity(): self
    {
        return new self('La quantité doit être supérieure à zéro.');
    }

    public static function labelRequired(): self
    {
        return new self('Le libellé est obligatoire.');
    }

    public static function inactiveProduct(string $product): self
    {
        return new self("« {$product} » n'est plus vendu (produit désactivé ou archivé).");
    }

    public static function insufficientEggs(string $species, int $available, int $requested): self
    {
        return new self("Stock d'œufs de {$species} insuffisant : {$available} en vrac, {$requested} nécessaires.");
    }

    public static function animalNotAvailable(string $animal): self
    {
        return new self("L'animal {$animal} n'est plus présent à la ferme (vendu, mort ou abattu).");
    }

    public static function animalDateBeforeEvent(string $animal): self
    {
        return new self("La date de vente précède le dernier événement ou l'arrivée de l'animal {$animal}.");
    }

    public static function invalidTarget(): self
    {
        return new self('Une recette ne s\'impute qu\'à un lot de volailles ou à un cheptel.');
    }

    public static function amountBelowPaid(int $paid): self
    {
        return new self('Le montant ne peut pas être inférieur aux encaissements déjà reçus ('.self::fcfa($paid).').');
    }

    public static function overpayment(int $remaining): self
    {
        return new self('L\'encaissement dépasse le reste dû ('.self::fcfa($remaining).').');
    }

    public static function paymentBeforeRevenue(): self
    {
        return new self('Un encaissement ne peut pas précéder la date de la recette.');
    }

    public static function cancelWithPayments(): self
    {
        return new self("Des encaissements sont enregistrés sur cette recette : supprimez-les d'abord (le remboursement se règle hors de l'application).");
    }

    public static function reasonRequired(): self
    {
        return new self('Le motif est obligatoire.');
    }

    private static function fcfa(int $amount): string
    {
        return number_format($amount, 0, ',', ' ').' FCFA';
    }
}
