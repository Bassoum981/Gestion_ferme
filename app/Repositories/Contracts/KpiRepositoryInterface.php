<?php

namespace App\Repositories\Contracts;

use Carbon\CarbonImmutable;

/**
 * Agrégats en lecture seule pour le tableau de bord (KpiService). Aucune écriture.
 * Les périodes sont inclusives (du premier au dernier jour).
 */
interface KpiRepositoryInterface
{
    /**
     * Œufs collectés par lot et par jour.
     *
     * @param  list<int>  $batchIds
     * @return array<int, array<string, int>> lot → [AAAA-MM-JJ → collectés]
     */
    public function dailyCollections(array $batchIds, CarbonImmutable $from, CarbonImmutable $to): array;

    /**
     * Oiseaux sortis (mortalités + sorties) par lot et par jour, jusqu'à $to inclus.
     *
     * @param  list<int>  $batchIds
     * @return array<int, array<string, int>> lot → [AAAA-MM-JJ → oiseaux]
     */
    public function dailyRemovals(array $batchIds, CarbonImmutable $to): array;

    /**
     * Mortalités par lot sur la période.
     *
     * @param  list<int>  $batchIds
     * @return array<int, int>
     */
    public function mortalityBetween(array $batchIds, CarbonImmutable $from, CarbonImmutable $to): array;

    /**
     * Incubations terminées (éclosion ou échec) sur la période. candled_set : œufs mis des
     * incubations mirées ; hatch_base : fertiles, ou œufs mis quand il n'y a pas eu de mirage.
     *
     * @return array{count: int, candled_set: int, fertile: int, hatch_base: int, hatched: int}
     */
    public function incubationResults(CarbonImmutable $from, CarbonImmutable $to): array;

    /**
     * Animaux présents par cheptel et par sexe.
     *
     * @return list<array{herd_id: int, herd: string, species: string, sex: string, count: int}>
     */
    public function headcount(): array;

    /**
     * Naissances (animaux nés à la ferme) et sorties (vendus, morts, abattus) sur la période.
     *
     * @return array{births: int, exits: array<string, int>}
     */
    public function livestockMovements(CarbonImmutable $from, CarbonImmutable $to): array;

    /**
     * Montants dus des recettes non annulées, à la date de la recette.
     */
    public function revenueDue(CarbonImmutable $from, CarbonImmutable $to): int;

    /**
     * Encaissements des recettes non annulées, à la date de l'encaissement.
     */
    public function revenueCollected(CarbonImmutable $from, CarbonImmutable $to): int;

    /**
     * Dépenses (achats d'intrants compris), hors dépenses supprimées.
     */
    public function expenses(CarbonImmutable $from, CarbonImmutable $to): int;

    /**
     * Séries mensuelles : dû, encaissé, dépenses.
     *
     * @return array<string, array{due: int, collected: int, expenses: int}> AAAA-MM → montants
     */
    public function monthlyFinance(CarbonImmutable $from, CarbonImmutable $to): array;

    /**
     * Montants imputés par cible, depuis toujours. Clés « alias:id » (ex. « poultry_batch:3 ») ;
     * consommations d'intrants en valeur positive.
     *
     * @return array{revenues: array<string, int>, expenses: array<string, int>, consumptions: array<string, int>}
     */
    public function imputedAmounts(): array;

    /**
     * Montants imputés aux lots reproducteurs, par espèce et par année civile : coûts
     * (dépenses + intrants consommés) et recettes (œufs de table vendus, réforme…).
     *
     * @return array<int, array<int, array{costs: int, revenues: int}>> espèce → année → montants
     */
    public function breedingAmountsByYear(): array;

    /**
     * Poussins éclos par espèce et par année civile de l'éclosion.
     *
     * @return array<int, array<int, int>> espèce → année → éclos
     */
    public function hatchedByYear(): array;

    /**
     * Prix d'achat des animaux, par cheptel (animaux archivés exclus).
     *
     * @return array<int, int>
     */
    public function purchasePricesByHerd(): array;

    /**
     * Cheptel de chaque animal (vendus et sortis compris).
     *
     * @return array<int, int> animal → cheptel
     */
    public function animalHerds(): array;

    /**
     * Meilleurs clients de la période, par montant dû.
     *
     * @return list<array{customer: string, amount: int, count: int}>
     */
    public function topCustomers(CarbonImmutable $from, CarbonImmutable $to, int $limit = 5): array;
}
