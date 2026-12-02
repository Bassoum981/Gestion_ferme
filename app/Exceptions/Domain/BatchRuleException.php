<?php

namespace App\Exceptions\Domain;

use Carbon\CarbonInterface;

/**
 * Règle métier des lots de volailles violée (effectif, dates, statut, espèce).
 */
class BatchRuleException extends BusinessRuleException
{
    public static function notActive(string $code): self
    {
        return new self("Le lot {$code} n'est plus actif : il ne peut plus être modifié ni recevoir de saisie.");
    }

    public static function insufficientCount(string $code, int $available, int $requested): self
    {
        return new self("Effectif insuffisant dans le lot {$code} : {$available} oiseau(x) disponible(s), {$requested} demandé(s).");
    }

    public static function dateOutOfRange(CarbonInterface $start): self
    {
        return new self('La date doit être comprise entre le début du lot ('.$start->format('d/m/Y').") et aujourd'hui.");
    }

    public static function startDateInFuture(): self
    {
        return new self('La date de début ne peut pas être dans le futur.');
    }

    public static function startDateAfterEntries(CarbonInterface $firstEntry): self
    {
        return new self('La date de début ne peut pas être postérieure à la première saisie ('.$firstEntry->format('d/m/Y').').');
    }

    public static function initialCountBelowRemoved(int $removed): self
    {
        return new self("L'effectif initial ne peut pas être inférieur aux {$removed} oiseau(x) déjà sorti(s) ou mort(s).");
    }

    public static function initialCountFromHatch(): self
    {
        return new self("L'effectif initial d'un lot issu d'une éclosion se corrige depuis l'incubation (nombre d'éclos).");
    }

    public static function slaughterViaProduction(): self
    {
        return new self("L'abattage se saisit par « Abattage et mise en boîtes » (Production), qui alimente le stock de viande. Une erreur s'y annule.");
    }

    public static function speciesNotEligible(string $species): self
    {
        return new self("« {$species} » ne peut pas recevoir de lot : seules les volailles actives avec une abréviation le peuvent.");
    }

    public static function notEmpty(string $code, int $count): self
    {
        return new self("Le lot {$code} contient encore {$count} oiseau(x) : réformez-le ou enregistrez les sorties avant de le clôturer.");
    }
}
