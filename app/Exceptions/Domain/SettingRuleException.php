<?php

namespace App\Exceptions\Domain;

/**
 * Réglage de l'application hors des bornes admises.
 */
class SettingRuleException extends BusinessRuleException
{
    public static function outOfRange(int $min, int $max): self
    {
        return new self("Le seuil doit être compris entre {$min} et {$max} %.");
    }
}
