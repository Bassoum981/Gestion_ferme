<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mouvements de stock des intrants. Append-only (règle 5.4).
 *
 * `value` : valorisation en FCFA entiers, signée comme la quantité. Achat = montant payé ;
 * sortie = quantité × coût moyen pondéré du moment (figé). Stock = Σ quantity, valeur = Σ value.
 * Plutôt qu'un coût unitaire décimal (spec : `unit_cost`), on garde des montants entiers.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->restrictOnDelete();
            $table->date('date');
            $table->string('type', 20); // App\Enums\InventoryMovementType
            $table->decimal('quantity', 14, 3); // signée : + entrée, − sortie
            $table->bigInteger('value'); // FCFA, signé
            $table->string('reason', 255)->nullable();
            $table->nullableMorphs('target'); // imputation d'une consommation
            $table->foreignId('expense_id')->nullable()->unique()->constrained('expenses')->restrictOnDelete();
            // Annulation d'un achat : mouvement inverse pointant l'achat (une seule fois).
            $table->foreignId('reverses_id')->nullable()->unique()->constrained('inventory_movements')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['inventory_item_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
    }
};
