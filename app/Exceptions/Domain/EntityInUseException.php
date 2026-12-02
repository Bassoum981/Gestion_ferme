<?php

namespace App\Exceptions\Domain;

/**
 * Archivage refusé : l'élément de paramétrage est encore utilisé par d'autres données.
 * Pour le retirer des listes de saisie sans toucher à l'historique, il faut le désactiver.
 */
class EntityInUseException extends BusinessRuleException
{
    public static function for(string $label): self
    {
        return new self("« {$label} » est utilisé ailleurs dans l'application : il ne peut pas être archivé. Désactivez-le plutôt.");
    }
}
