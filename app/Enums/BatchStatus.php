<?php

namespace App\Enums;

/**
 * Statut d'un lot. Seul un lot actif reçoit des saisies.
 * - culled : réformé (tout l'effectif restant est sorti en réforme) ;
 * - closed : clôturé (effectif à 0).
 */
enum BatchStatus: string
{
    case Active = 'active';
    case Culled = 'culled';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Actif',
            self::Culled => 'Réformé',
            self::Closed => 'Clôturé',
        };
    }
}
