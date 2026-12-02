<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Produits finis vendus (ex. « Œufs de caille · Barquette de 30 », « Viande de caille · Boîte de 5 »).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('species_id')->constrained('species')->restrictOnDelete();
            $table->string('type', 20); // App\Enums\ProductType
            $table->foreignId('packaging_id')->constrained('packagings')->restrictOnDelete();
            // Prix par défaut en FCFA (entier, jamais de float). Les ventes enregistrent leur propre prix.
            $table->unsignedBigInteger('default_price');
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            // Un produit = une combinaison unique, y compris parmi les produits archivés.
            $table->unique(['species_id', 'type', 'packaging_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
