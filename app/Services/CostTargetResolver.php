<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\CostTargetType;
use App\Exceptions\Domain\InventoryRuleException;
use App\Models\Animal;
use App\Models\Herd;
use App\Models\PoultryBatch;
use App\Repositories\Contracts\AnimalRepositoryInterface;
use App\Repositories\Contracts\HerdRepositoryInterface;
use App\Repositories\Contracts\PoultryBatchRepositoryInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * Résout la cible d'imputation (lot, cheptel, animal) d'une consommation ou d'une dépense.
 * Le type et l'identifiant viennent du client : la cible est toujours relue en base.
 */
class CostTargetResolver
{
    public function __construct(
        private readonly PoultryBatchRepositoryInterface $batches,
        private readonly HerdRepositoryInterface $herds,
        private readonly AnimalRepositoryInterface $animals,
    ) {}

    /**
     * @param  bool  $mustBeActive  Consommation : seul un lot actif, un cheptel non archivé
     *                              ou un animal présent consomme. Dépense : toute cible.
     *
     * @throws InventoryRuleException
     */
    public function resolve(?CostTargetType $type, ?int $id, bool $mustBeActive): PoultryBatch|Herd|Animal|null
    {
        if ($type === null || $id === null) {
            return null;
        }

        $target = match ($type) {
            CostTargetType::PoultryBatch => $this->batches->findOrFail($id),
            CostTargetType::Herd => $this->herds->findOrFail($id),
            CostTargetType::Animal => $this->animals->findOrFail($id),
        };

        if ($mustBeActive && ! $this->isActive($target)) {
            throw InventoryRuleException::inactiveTarget(self::label($target));
        }

        return $target;
    }

    /**
     * Libellé lisible d'une cible : code du lot, nom du cheptel, boucle de l'animal.
     */
    public static function label(?Model $target): ?string
    {
        return match (true) {
            $target instanceof PoultryBatch => 'Lot '.$target->code,
            $target instanceof Herd => 'Cheptel '.$target->name,
            $target instanceof Animal => 'Animal '.$target->label(),
            default => null,
        };
    }

    private function isActive(PoultryBatch|Herd|Animal $target): bool
    {
        return match (true) {
            $target instanceof PoultryBatch => $target->status === BatchStatus::Active,
            $target instanceof Animal => $target->isActive(),
            default => ! $target->trashed(),
        };
    }
}
