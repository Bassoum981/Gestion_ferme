<?php

namespace App\Enums;

/**
 * Type de client (CLAUDE.md, section 4.7).
 */
enum CustomerType: string
{
    case Individual = 'individual';
    case Restaurant = 'restaurant';
    case Reseller = 'reseller';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Individual => 'Particulier',
            self::Restaurant => 'Restaurant',
            self::Reseller => 'Revendeur',
            self::Other => 'Autre',
        };
    }
}
