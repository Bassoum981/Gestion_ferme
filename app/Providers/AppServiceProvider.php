<?php

namespace App\Providers;

use App\Models\Animal;
use App\Models\EggCollection;
use App\Models\Herd;
use App\Models\Incubation;
use App\Models\PoultryBatch;
use App\Models\Product;
use App\Models\ProductionRun;
use App\Models\Sale;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Alias stables pour les colonnes polymorphes (source_type des mouvements de stock…) :
        // la base ne dépend pas du nom des classes PHP. Complété à chaque sprint.
        Relation::morphMap([
            'egg_collection' => EggCollection::class,
            'incubation' => Incubation::class,
            'production_run' => ProductionRun::class,
            // Cibles d'imputation des coûts (App\Enums\CostTargetType).
            'poultry_batch' => PoultryBatch::class,
            'herd' => Herd::class,
            'animal' => Animal::class,
            // Ventes : lignes (produit ou animal) et source des mouvements de stock.
            'product' => Product::class,
            'sale' => Sale::class,
        ]);
    }
}
