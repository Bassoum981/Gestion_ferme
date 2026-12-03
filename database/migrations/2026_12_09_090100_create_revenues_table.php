<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Recettes : une entrée d'argent attendue (montant dû), sur un seul objet — produit du
 * catalogue, animal vendu sur pied ou libellé libre. Jamais supprimée : une erreur s'annule
 * (cancelled_*), le numéro reste.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('revenues', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique(); // REC-AAAA-NNNNN
            $table->date('date');
            $table->foreignId('customer_id')->nullable()->constrained('customers')->restrictOnDelete();
            $table->string('kind', 10); // App\Enums\RevenueKind
            $table->foreignId('product_id')->nullable()->constrained('products')->restrictOnDelete();
            $table->foreignId('animal_id')->nullable()->constrained('animals')->restrictOnDelete();
            $table->unsignedInteger('quantity')->nullable(); // unités du conditionnement (produit)
            $table->string('label', 255); // libellé figé à la saisie
            $table->unsignedBigInteger('amount'); // montant dû, FCFA
            $table->unsignedBigInteger('paid_amount')->default(0); // dénormalisé (Σ encaissements)
            $table->nullableMorphs('target'); // imputation : lot, cheptel (ou l'animal vendu)
            $table->text('description')->nullable();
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
        Schema::dropIfExists('revenues');
    }
};
