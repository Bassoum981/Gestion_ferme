<?php

namespace App\Exceptions\Domain;

/**
 * Modification refusée : l'attribut ne peut plus changer une fois l'élément utilisé,
 * car l'historique (mouvements de stock, ventes…) en dépend.
 */
class LockedAttributeException extends BusinessRuleException
{
    public static function packagingQuantity(string $label): self
    {
        return new self("Le nombre d'unités de « {$label} » ne peut plus être modifié : ce conditionnement est déjà utilisé. Créez un nouveau conditionnement.");
    }
}
