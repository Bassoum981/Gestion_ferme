<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * La ferme vend à la commande (décision du 2026-12-03) : plus de stock de produits finis
 * (sprint 7) ni de ventes avec facture (sprint 9). Remplacés par le journal des recettes.
 *
 * Aucune donnée réelle n'existait encore (application pas encore en production).
 * Irréversible : les tables retirées ne sont pas recréées.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('farm_settings');
        Schema::dropIfExists('product_stock_movements');
        Schema::dropIfExists('production_runs');

        // Les œufs déjà conditionnés restent sortis du vrac : le mouvement devient un ajustement
        // motivé, sans source (l'opération de production n'existe plus). Le stock ne bouge pas.
        DB::table('egg_stock_movements')
            ->where('type', 'packaging')
            ->update([
                'type' => 'adjustment',
                'reason' => 'Conditionnement (module retiré le 2026-12-03)',
                'source_type' => null,
                'source_id' => null,
            ]);

        // Permissions retirées de l'application : suppression explicite (les liens rôle ↔
        // permission suivent par clé étrangère en cascade).
        DB::table('permissions')
            ->whereIn('name', ['production.record', 'production.manage', 'stock.view'])
            ->delete();
    }

    public function down(): void
    {
        throw new RuntimeException('Migration irréversible : produits finis et ventes ont été retirés.');
    }
};
