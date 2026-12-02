<?php

namespace App\Exceptions\Domain;

use Carbon\CarbonInterface;

/**
 * Règle métier des ruminants violée (cheptels, fiches animaux, événements).
 */
class LivestockRuleException extends BusinessRuleException
{
    public static function speciesNotLivestock(string $species): self
    {
        return new self("« {$species} » n'est pas un ruminant actif : pas de cheptel.");
    }

    public static function tagTaken(string $tag): self
    {
        return new self("Le n° de boucle {$tag} est déjà attribué (archives comprises).");
    }

    public static function invalidParent(string $role): self
    {
        return new self("La {$role} doit être un animal de la même espèce et du bon sexe, différent de l'animal lui-même.");
    }

    public static function parentIsOffspring(): self
    {
        return new self('Un animal ne peut pas avoir pour parent un de ses petits.');
    }

    public static function sexLocked(): self
    {
        return new self('Le sexe ne peut plus changer : cet animal a déjà des petits enregistrés.');
    }

    public static function notActive(string $tag): self
    {
        return new self("L'animal {$tag} n'est plus présent (vendu, mort ou abattu) : il ne reçoit plus d'événement.");
    }

    public static function dateOutOfRange(?CarbonInterface $from): self
    {
        return $from
            ? new self("La date doit être comprise entre l'arrivée de l'animal à la ferme (".$from->format('d/m/Y').") et aujourd'hui.")
            : new self('La date ne peut pas être dans le futur.');
    }

    public static function birthDateInFuture(): self
    {
        return new self('La date de naissance ne peut pas être dans le futur.');
    }

    public static function birthDateRequired(): self
    {
        return new self('La date de naissance est obligatoire pour un animal né à la ferme.');
    }

    public static function purchaseDateRequired(): self
    {
        return new self("La date d'achat est obligatoire pour un animal acheté.");
    }

    public static function purchaseDateInvalid(): self
    {
        return new self("La date d'achat doit être postérieure à la naissance et ne peut pas être dans le futur.");
    }

    public static function weightRequired(): self
    {
        return new self('Le poids (en kg, supérieur à zéro) est obligatoire pour une pesée.');
    }

    public static function detailsRequired(string $type): self
    {
        return new self("Le détail est obligatoire pour l'événement « {$type} ».");
    }

    public static function birthNeedsFemale(): self
    {
        return new self('Seule une femelle peut avoir une naissance.');
    }

    public static function invalidTransfer(): self
    {
        return new self("Le cheptel d'arrivée doit être un autre cheptel de la même espèce.");
    }

    public static function eventTypeNotAllowed(string $type): self
    {
        return new self("L'événement « {$type} » ne se saisit pas ici.");
    }

    public static function cannotUndoExit(): self
    {
        return new self("Cette sortie ne peut pas être annulée : l'animal n'est plus dans l'état qu'elle a produit.");
    }

    public static function cannotUndoTransfer(): self
    {
        return new self("Seul le dernier transfert d'un animal présent, encore dans le cheptel d'arrivée, peut être annulé.");
    }

    public static function cannotUndoBirth(): self
    {
        return new self('La naissance ne peut pas être annulée : le petit a déjà des événements ou des petits, ou il est sorti.');
    }

    public static function herdSpeciesLocked(): self
    {
        return new self("L'espèce d'un cheptel qui contient des animaux ne peut pas changer.");
    }
}
