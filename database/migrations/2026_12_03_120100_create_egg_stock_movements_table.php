<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mouvements du stock d'œufs en vrac, par espèce. Append-only (règle 5.4) :
 * ni modification ni suppression, une erreur se corrige par un nouveau mouvement.
 * Le stock = Σ quantity.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('egg_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('species_id')->constrained('species')->restrictOnDelete();
            $table->date('date');
            $table->string('type', 20); // App\Enums\EggMovementType
            $table->integer('quantity'); // signé : + entrée, − sortie
            $table->string('reason', 255)->nullable(); // motif (obligatoire pour un ajustement)
            $table->nullableMorphs('source'); // collecte, incubation, conditionnement…
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['species_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('egg_stock_movements');
    }
};
