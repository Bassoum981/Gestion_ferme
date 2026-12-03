<?php

namespace App\Repositories\Eloquent;

use App\Models\EggStockMovement;
use App\Models\Species;
use App\Repositories\Contracts\EggStockRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class EloquentEggStockRepository implements EggStockRepositoryInterface
{
    public function stock(int $speciesId): int
    {
        return (int) EggStockMovement::query()->where('species_id', $speciesId)->sum('quantity');
    }

    public function totalForSource(Model $source): int
    {
        return (int) EggStockMovement::query()
            ->where('source_type', $source->getMorphClass())
            ->where('source_id', $source->getKey())
            ->sum('quantity');
    }

    public function stockBySpecies(): array
    {
        return EggStockMovement::query()
            ->selectRaw('species_id, SUM(quantity) as total')
            ->groupBy('species_id')
            ->pluck('total', 'species_id')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }

    public function lockSpecies(int $speciesId): void
    {
        Species::withTrashed()->whereKey($speciesId)->lockForUpdate()->first();
    }

    public function record(array $attributes): EggStockMovement
    {
        return EggStockMovement::query()->create($attributes);
    }

    public function recent(?int $speciesId = null, int $limit = 50): Collection
    {
        return EggStockMovement::query()
            ->with(['species', 'creator'])
            ->when($speciesId, fn ($query) => $query->where('species_id', $speciesId))
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
