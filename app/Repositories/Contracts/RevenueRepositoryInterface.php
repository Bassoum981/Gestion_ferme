<?php

namespace App\Repositories\Contracts;

use App\Models\Revenue;
use App\Models\RevenuePayment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Journal des recettes et de leurs encaissements.
 */
interface RevenueRepositoryInterface
{
    /**
     * Recettes d'un mois (ou toutes les non soldées, tous mois confondus), les plus récentes d'abord.
     *
     * @param  'all'|'unpaid'|'cancelled'  $filter
     * @return Collection<int, Revenue>
     */
    public function list(CarbonImmutable $month, string $filter = 'all', ?int $customerId = null, ?string $search = null): Collection;

    /**
     * Σ des montants dus des recettes non annulées datées du mois.
     */
    public function totalDue(CarbonImmutable $month): int;

    /**
     * Σ des encaissements datés du mois (argent effectivement entré), recettes non annulées.
     */
    public function totalCollected(CarbonImmutable $month): int;

    /**
     * Créances : Σ (montant dû − encaissé) des recettes non annulées, tous mois confondus.
     */
    public function totalReceivable(): int;

    public function findOrFail(int $id): Revenue;

    public function lockForUpdate(int $id): Revenue;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Revenue;

    /**
     * Attributs fixés par le service (numéro, montants, annulation…).
     *
     * @param  array<string, mixed>  $attributes
     */
    public function apply(Revenue $revenue, array $attributes): void;

    /**
     * Prochain numéro de séquence de l'année (verrou : deux saisies simultanées ne partagent
     * jamais un numéro).
     */
    public function nextSequence(int $year): int;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function addPayment(Revenue $revenue, array $attributes): RevenuePayment;

    public function deletePayment(RevenuePayment $payment): void;

    public function paidAmount(Revenue $revenue): int;

    /**
     * Une recette (annulée comprise) cite-t-elle ce client, ce produit, cet animal, ou
     * est-elle imputée à cette cible ? L'historique en dépend : archivage refusé.
     */
    public function references(Model $model): bool;
}
