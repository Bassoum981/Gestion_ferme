<?php

namespace App\Enums;

/**
 * Destination d'un lot de volailles.
 */
enum BatchPurpose: string
{
    case Laying = 'laying';
    case Meat = 'meat';
    case Breeding = 'breeding';

    public function label(): string
    {
        return match ($this) {
            self::Laying => 'Ponte',
            self::Meat => 'Chair',
            self::Breeding => 'Reproduction',
        };
    }
}
