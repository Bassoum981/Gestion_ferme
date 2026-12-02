<?php

namespace App\Exceptions\Domain;

use Carbon\CarbonInterface;

/**
 * Règle métier de l'incubation violée (CLAUDE.md, sections 4.4 et 5).
 */
class IncubationRuleException extends BusinessRuleException
{
    public static function speciesNotIncubatable(string $species): self
    {
        return new self("« {$species} » ne peut pas être mise en couveuse : il faut une volaille active, avec une durée d'incubation et une abréviation.");
    }

    public static function capacityExceeded(string $incubator, int $free, int $requested): self
    {
        return new self("Place insuffisante dans la couveuse {$incubator} : {$free} place(s) libre(s), {$requested} œuf(s) demandé(s).");
    }

    public static function notRunning(): self
    {
        return new self('Cette incubation est terminée (éclose ou en échec) : elle ne reçoit plus de saisie.');
    }

    public static function notCandled(): self
    {
        return new self("Aucun mirage n'a été saisi pour cette incubation.");
    }

    public static function alreadyCandled(): self
    {
        return new self('Le mirage est déjà saisi : corrigez-le plutôt.');
    }

    public static function notHatched(): self
    {
        return new self("L'éclosion n'a pas été saisie pour cette incubation.");
    }

    public static function dateOutOfRange(CarbonInterface $from): self
    {
        return new self('La date doit être comprise entre le '.$from->format('d/m/Y')." et aujourd'hui.");
    }

    public static function dateInFuture(): self
    {
        return new self('La date ne peut pas être dans le futur.');
    }

    public static function zeroEggs(): self
    {
        return new self("Le nombre d'œufs doit être supérieur à zéro.");
    }

    public static function fertileExceedsSet(int $set): self
    {
        return new self("Le nombre d'œufs fertiles ne peut pas dépasser les {$set} œuf(s) mis en couveuse.");
    }

    public static function hatchedExceedsHatchable(int $max): self
    {
        return new self("Le nombre de poussins éclos ne peut pas dépasser {$max}.");
    }

    public static function hatchedCannotBeZero(): self
    {
        return new self("Un lot a été créé à l'éclosion : le nombre d'éclos ne peut pas passer à zéro. Réformez le lot si nécessaire.");
    }

    public static function reasonRequired(): self
    {
        return new self("Le motif de l'échec est obligatoire.");
    }
}
