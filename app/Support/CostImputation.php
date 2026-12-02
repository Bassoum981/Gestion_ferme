<?php

namespace App\Support;

use App\Models\Expense;
use App\Models\InventoryMovement;
use Illuminate\Database\Eloquent\Model;

/**
 * Coûts imputés à un lot, un cheptel ou un animal : consommations d'intrants et dépenses
 * (supprimées comprises). Sert à refuser l'archivage d'une cible qui porte des coûts.
 */
final class CostImputation
{
    public static function exists(Model $target): bool
    {
        $match = fn ($query) => $query->where('target_type', $target->getMorphClass())->where('target_id', $target->getKey());

        return InventoryMovement::query()->where($match)->exists()
            || Expense::withTrashed()->where($match)->exists();
    }
}
