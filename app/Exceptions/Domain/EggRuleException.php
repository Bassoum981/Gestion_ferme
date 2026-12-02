<?php

namespace App\Exceptions\Domain;

use Carbon\CarbonInterface;

/**
 * Règle métier des œufs violée (collecte, stock vrac).
 */
class EggRuleException extends BusinessRuleException
{
    public static function batchNotLaying(string $code): self
    {
        return new self("Le lot {$code} n'est pas un lot de ponte ou de reproduction : pas de collecte d'œufs.");
    }

    public static function collectionExists(string $code, CarbonInterface $date): self
    {
        return new self("La collecte du lot {$code} pour le ".$date->format('d/m/Y').' est déjà saisie : corrigez-la plutôt.');
    }

    public static function brokenExceedsCollected(): self
    {
        return new self('Le nombre d\'œufs cassés ne peut pas dépasser le nombre d\'œufs collectés.');
    }

    public static function insufficientStock(string $species, int $available, int $requested): self
    {
        return new self("Stock d'œufs de {$species} insuffisant : {$available} disponible(s), {$requested} demandé(s).");
    }

    public static function speciesNotPoultry(string $species): self
    {
        return new self("« {$species} » n'est pas une volaille : pas de stock d'œufs.");
    }

    public static function dateInFuture(): self
    {
        return new self('La date ne peut pas être dans le futur.');
    }

    public static function reasonRequired(): self
    {
        return new self('Le motif est obligatoire pour un ajustement.');
    }

    public static function zeroQuantity(): self
    {
        return new self('La quantité doit être différente de zéro.');
    }

    public static function appendOnly(): self
    {
        return new self('Les mouvements de stock ne se modifient ni ne se suppriment : enregistrez un ajustement.');
    }
}
