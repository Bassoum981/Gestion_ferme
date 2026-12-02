<?php

namespace App\Enums;

use App\Models\Animal;
use App\Models\Herd;
use App\Models\PoultryBatch;

/**
 * Cible d'imputation d'une consommation d'intrant ou d'une dépense (marge par lot / cheptel).
 * Les valeurs sont les alias de la morph map (AppServiceProvider).
 */
enum CostTargetType: string
{
    case PoultryBatch = 'poultry_batch';
    case Herd = 'herd';
    case Animal = 'animal';

    public function label(): string
    {
        return match ($this) {
            self::PoultryBatch => 'Lot de volailles',
            self::Herd => 'Cheptel',
            self::Animal => 'Animal',
        };
    }

    /**
     * @return class-string<PoultryBatch|Herd|Animal>
     */
    public function modelClass(): string
    {
        return match ($this) {
            self::PoultryBatch => PoultryBatch::class,
            self::Herd => Herd::class,
            self::Animal => Animal::class,
        };
    }
}
