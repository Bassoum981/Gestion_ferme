<?php

namespace App\Providers;

use App\Models\Animal;
use App\Models\EggCollection;
use App\Models\Herd;
use App\Models\Incubation;
use App\Models\PoultryBatch;
use App\Models\Product;
use App\Models\Revenue;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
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
            // Recette : source des sorties d'œufs vendus.
            'revenue' => Revenue::class,
            // Produit : alias en place depuis le sprint 9, conservé pour que le journal d'activité
            // (subject_type = 'product') reste rattaché aux produits.
            'product' => Product::class,
            // Cibles d'imputation des coûts (App\Enums\CostTargetType).
            'poultry_batch' => PoultryBatch::class,
            'herd' => Herd::class,
            'animal' => Animal::class,
        ]);

        // Production : toutes les URL générées en HTTPS (section 8), même si le proxy
        // venait à transmettre la requête sans X-Forwarded-Proto.
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // Contrôle de santé « /up » (Coolify) : l'application n'est saine que si la base répond.
        // Une exception ici rend une réponse 500 et le conteneur est signalé malade.
        Event::listen(DiagnosingHealth::class, function (): void {
            DB::connection()->select('select 1');
        });
    }
}
