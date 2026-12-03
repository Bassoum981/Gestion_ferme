<?php

namespace App\Repositories\Contracts;

use App\Enums\SaleStatus;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Accès aux ventes, lignes et paiements.
 */
interface SaleRepositoryInterface
{
    /**
     * Ventes les plus récentes, filtrées par statut, créances seules (confirmées non soldées),
     * client et recherche (numéro ou nom du client).
     *
     * @return Collection<int, Sale>
     */
    public function list(?SaleStatus $status = null, bool $unpaidOnly = false, ?int $customerId = null, ?string $search = null, int $limit = 200): Collection;

    /**
     * Total des créances (restes à payer des ventes confirmées).
     */
    public function totalReceivable(): int;

    public function findOrFail(int $id): Sale;

    /**
     * Verrou de la vente : sérialise lignes, confirmation, paiements et annulation.
     */
    public function lockForUpdate(int $id): Sale;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Sale;

    /**
     * @param  array<string, mixed>  $attributes  Colonnes fixées par le service
     */
    public function apply(Sale $sale, array $attributes): void;

    public function delete(Sale $sale): void;

    /**
     * Prochain numéro de séquence de l'année (VTE-AAAA-NNNNN), sous verrou.
     */
    public function nextSequence(int $year): int;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function addItem(Sale $sale, Model $sellable, array $attributes): SaleItem;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateItem(SaleItem $item, array $attributes): void;

    public function deleteItem(SaleItem $item): void;

    public function findItemOrFail(int $id): SaleItem;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function addPayment(Sale $sale, array $attributes): Payment;

    public function findPaymentOrFail(int $id): Payment;

    public function deletePayment(Payment $payment): void;

    public function paidAmount(Sale $sale): int;

    /**
     * L'élément (produit, animal) figure-t-il sur une ligne de vente (brouillons compris) ?
     */
    public function hasItemsFor(Model $sellable): bool;
}
