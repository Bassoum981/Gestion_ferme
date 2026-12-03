<?php

namespace App\Repositories\Contracts;

use App\Models\InventoryMovement;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Mouvements de stock des intrants (append-only). Quantités en millièmes d'unité,
 * valeurs en FCFA entiers.
 */
interface InventoryMovementRepositoryInterface
{
    /**
     * Stock et valeur d'un intrant.
     *
     * @return array{quantity: int, value: int}
     */
    public function stock(int $itemId): array;

    /**
     * Stock et valeur de chaque intrant ayant des mouvements.
     *
     * @return array<int, array{quantity: int, value: int}>
     */
    public function stockByItem(): array;

    /**
     * @param  array<string, mixed>  $attributes  Toutes les colonnes, fixées par le service
     */
    public function record(array $attributes, ?Model $target = null): InventoryMovement;

    public function findOrFail(int $id): InventoryMovement;

    public function hasReversal(int $movementId): bool;

    /**
     * Derniers mouvements, éventuellement d'un intrant. Sans $withValues, la colonne `value`
     * n'est pas chargée (écrans sans finance.view : aucune donnée financière, CLAUDE.md section 8).
     *
     * @return Collection<int, InventoryMovement>
     */
    public function recent(?int $itemId = null, int $limit = 100, bool $withValues = false): Collection;
}
