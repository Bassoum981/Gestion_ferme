<?php

namespace App\Enums;

/**
 * Famille d'une espèce : détermine le mode de suivi (CLAUDE.md, section 1).
 * - poultry : volailles, suivies par lot (poultry_batches), incubation possible ;
 * - livestock : ruminants, suivis individuellement (animals).
 */
enum SpeciesCategory: string
{
    case Poultry = 'poultry';
    case Livestock = 'livestock';

    public function label(): string
    {
        return match ($this) {
            self::Poultry => 'Volaille',
            self::Livestock => 'Ruminant',
        };
    }
}
