<?php

namespace App\Support;

use App\Models\Expense;
use App\Models\InventoryMovement;
use App\Models\Revenue;
use Illuminate\Database\Eloquent\Model;

/**
 * Coûts et recettes imputés à un lot, un cheptel ou un animal : consommations d'intrants,
 * dépenses (supprimées comprises) et recettes (annulées comprises). Sert à refuser
 * l'archivage d'une cible qui porte des montants : la marge par lot / cheptel en dépend.
 */
final class CostImputation
{
    public static function exists(Model $target): bool
    {
        $match = fn ($query) => $query->where('target_type', $target->getMorphClass())->where('target_id', $target->getKey());

        return InventoryMovement::query()->where($match)->exists()
            || Expense::withTrashed()->where($match)->exists()
            || Revenue::query()->where($match)->exists();
    }
}
