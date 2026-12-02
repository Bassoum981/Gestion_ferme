<?php

namespace App\Exceptions\Domain;

/**
 * Produit incohérent (espèce non volaille, doublon, identité modifiée après usage…).
 */
class InvalidProductException extends BusinessRuleException
{
    public static function speciesMustBePoultry(string $species): self
    {
        return new self("« {$species} » n'est pas une volaille : les ruminants se vendent comme animaux, pas comme produits.");
    }

    public static function duplicate(): self
    {
        return new self('Ce produit existe déjà (même espèce, même type, même conditionnement).');
    }

    public static function identityLocked(string $label): self
    {
        return new self("« {$label} » est déjà utilisé : son espèce, son type et son conditionnement ne peuvent plus changer. Créez un nouveau produit.");
    }
}
