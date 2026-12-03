<?php

namespace App\Repositories\Contracts;

use App\Models\EggStockMovement;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Stock d'œufs en vrac : mouvements append-only, stock = somme des mouvements par espèce.
 */
interface EggStockRepositoryInterface
{
    public function stock(int $speciesId): int;

    /**
     * Σ signée des mouvements d'une source (ex. une recette) : ce qu'elle a fait sortir.
     */
    public function totalForSource(Model $source): int;

    /**
     * @return array<int, int> Stock indexé par identifiant d'espèce
     */
    public function stockBySpecies(): array;

    /**
     * Verrouille la ligne de l'espèce jusqu'à la fin de la transaction : sert de verrou
     * au stock d'œufs de cette espèce (le stock est une somme, il n'a pas de ligne propre).
     */
    public function lockSpecies(int $speciesId): void;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function record(array $attributes): EggStockMovement;

    /**
     * Derniers mouvements, les plus récents d'abord.
     *
     * @return Collection<int, EggStockMovement>
     */
    public function recent(?int $speciesId = null, int $limit = 50): Collection;
}
