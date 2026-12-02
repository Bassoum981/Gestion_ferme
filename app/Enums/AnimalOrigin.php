<?php

namespace App\Enums;

/**
 * Origine d'un animal : né à la ferme (naissance saisie, ou animal déjà présent) ou acheté.
 */
enum AnimalOrigin: string
{
    case BornOnFarm = 'born_on_farm';
    case Purchase = 'purchase';

    public function label(): string
    {
        return match ($this) {
            self::BornOnFarm => 'Né à la ferme',
            self::Purchase => 'Achat',
        };
    }
}
