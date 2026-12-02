<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mouvements du stock de produits finis, en unités de conditionnement. Append-only (règle 5.4) :
 * le stock d'un produit = Σ quantity.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->date('date');
            $table->string('type', 20); // App\Enums\ProductMovementType
            $table->integer('quantity'); // signé : + entrée, − sortie
            $table->string('reason', 255)->nullable();
            $table->nullableMorphs('source'); // opération de production, vente…
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['product_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_stock_movements');
    }
};
