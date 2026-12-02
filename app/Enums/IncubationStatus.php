<?php

namespace App\Enums;

/**
 * Statut d'une incubation (CLAUDE.md, section 4.4).
 * incubating → candled (mirage, facultatif) → hatched | failed.
 */
enum IncubationStatus: string
{
    case Incubating = 'incubating';
    case Candled = 'candled';
    case Hatched = 'hatched';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Incubating => 'En couveuse',
            self::Candled => 'Mirée',
            self::Hatched => 'Éclose',
            self::Failed => 'Échec',
        };
    }

    /**
     * Œufs encore dans la couveuse : occupe de la place, reçoit mirage, éclosion ou échec.
     */
    public function isRunning(): bool
    {
        return in_array($this, [self::Incubating, self::Candled], true);
    }

    /**
     * @return list<self>
     */
    public static function running(): array
    {
        return [self::Incubating, self::Candled];
    }
}
