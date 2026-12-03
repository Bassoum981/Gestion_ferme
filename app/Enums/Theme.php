<?php

namespace App\Enums;

/**
 * Préférence d'affichage (clair / sombre) mémorisée par utilisateur.
 *
 * « system » suit le réglage du téléphone ou de l'ordinateur : c'est la valeur
 * par défaut, pour qu'un nouvel utilisateur n'ait rien à configurer à sa première connexion.
 */
enum Theme: string
{
    case Light = 'light';
    case Dark = 'dark';
    case System = 'system';

    /**
     * Libellé affiché dans l'interface (français).
     */
    public function label(): string
    {
        return match ($this) {
            self::Light => 'Clair',
            self::Dark => 'Sombre',
            self::System => 'Système',
        };
    }
}
