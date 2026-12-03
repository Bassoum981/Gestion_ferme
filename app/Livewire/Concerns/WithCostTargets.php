<?php

namespace App\Livewire\Concerns;

use App\Enums\AnimalStatus;
use App\Enums\BatchStatus;
use App\Enums\CostTargetType;
use App\Models\Animal;
use App\Models\Herd;
use App\Models\PoultryBatch;
use App\Repositories\Contracts\AnimalRepositoryInterface;
use App\Repositories\Contracts\HerdRepositoryInterface;
use App\Repositories\Contracts\PoultryBatchRepositoryInterface;
use Livewire\Attributes\Computed;

/**
 * Listes de choix des cibles d'imputation (lots actifs, cheptels, animaux présents).
 * Affichage seulement : la cible choisie est revérifiée par CostTargetResolver.
 */
trait WithCostTargets
{
    /**
     * @return array<string, array<int, string>> type (alias) → [id → libellé]
     */
    #[Computed]
    public function costTargets(): array
    {
        return [
            CostTargetType::PoultryBatch->value => app(PoultryBatchRepositoryInterface::class)->list(BatchStatus::Active)
                ->mapWithKeys(fn (PoultryBatch $batch): array => [$batch->id => "{$batch->code} — {$batch->species->name}"])->all(),
            CostTargetType::Herd->value => app(HerdRepositoryInterface::class)->all()
                ->mapWithKeys(fn (Herd $herd): array => [$herd->id => $herd->name])->all(),
            CostTargetType::Animal->value => app(AnimalRepositoryInterface::class)->list(AnimalStatus::Active)
                ->mapWithKeys(fn (Animal $animal): array => [$animal->id => $animal->label()])->all(),
        ];
    }
}
