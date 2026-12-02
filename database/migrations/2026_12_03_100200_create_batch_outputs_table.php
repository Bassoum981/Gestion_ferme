<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sorties d'oiseaux autres que la mortalité : abattage, vente sur pied, transfert, réforme.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batch_outputs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poultry_batch_id')->constrained('poultry_batches')->restrictOnDelete();
            $table->date('date');
            $table->string('type', 20); // App\Enums\BatchOutputType
            $table->unsignedInteger('quantity');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['poultry_batch_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_outputs');
    }
};
