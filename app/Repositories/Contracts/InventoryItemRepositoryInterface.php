<?php

namespace App\Repositories\Contracts;

use App\Models\InventoryItem;
use Illuminate\Database\Eloquent\Collection;

/**
 * Accès aux intrants. Toute requête métier sur `inventory_items` passe par ici.
 */
interface InventoryItemRepositoryInterface
{
    /**
     * Intrants non archivés (actifs et désactivés), avec leur catégorie, par nom.
     *
     * @return Collection<int, InventoryItem>
     */
    public function all(): Collection;

    public function findOrFail(int $id): InventoryItem;

    /**
     * Verrou de la ligne de l'intrant : sérialise toutes les écritures de son stock.
     * Archivés compris (annulation d'un ancien achat).
     */
    public function lockForUpdate(int $id): InventoryItem;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): InventoryItem;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(InventoryItem $item, array $attributes): InventoryItem;

    public function delete(InventoryItem $item): void;

    /**
     * L'intrant a-t-il des mouvements ?
     */
    public function isInUse(InventoryItem $item): bool;
}
