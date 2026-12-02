<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Collecte journalière d'œufs par lot (CLAUDE.md, section 4.3).
 * Une seule collecte par lot et par jour (règle 5.3) : modifiable, jamais dupliquée ni supprimée,
 * d'où l'absence de soft delete (il casserait la contrainte d'unicité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('egg_collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poultry_batch_id')->constrained('poultry_batches')->restrictOnDelete();
            $table->date('date');
            // Total ramassé, cassés inclus.
            $table->unsignedInteger('collected');
            // Parmi les collectés, œufs cassés (≤ collected).
            $table->unsignedInteger('broken')->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['poultry_batch_id', 'date']);
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('egg_collections');
    }
};
