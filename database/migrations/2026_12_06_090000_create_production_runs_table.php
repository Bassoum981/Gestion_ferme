<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Opérations de production (CLAUDE.md, section 4.6) : conditionnement d'œufs ou mise en boîtes.
 * Source des mouvements de stock qu'elles génèrent. Jamais supprimées : une erreur s'annule
 * (cancelled_at + mouvements inverses), l'historique reste lisible.
 * `unit_quantity` est figé au moment de l'opération (N unités × unit_quantity œufs / oiseaux).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_runs', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20); // App\Enums\ProductionRunType
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('species_id')->constrained('species')->restrictOnDelete();
            $table->foreignId('poultry_batch_id')->nullable()->constrained('poultry_batches')->restrictOnDelete();
            $table->foreignId('batch_output_id')->nullable()->constrained('batch_outputs')->restrictOnDelete();
            $table->date('date');
            $table->unsignedInteger('units');         // barquettes ou boîtes produites
            $table->unsignedInteger('unit_quantity'); // œufs ou oiseaux par unité
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_runs');
    }
};
