<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lots de volailles (CLAUDE.md, section 4.2). L'effectif courant n'est jamais stocké :
 * il est calculé (initial − mortalités − sorties).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('poultry_batches', function (Blueprint $table) {
            $table->id();
            // Généré côté serveur : <abréviation>-<année>-<séquence>, ex. CAI-2026-001.
            $table->string('code', 20)->unique();
            $table->foreignId('species_id')->constrained('species')->restrictOnDelete();
            $table->foreignId('building_id')->constrained('buildings')->restrictOnDelete();
            $table->string('purpose', 20);  // App\Enums\BatchPurpose
            $table->string('origin', 20);   // App\Enums\BatchOrigin
            $table->date('start_date');
            $table->unsignedInteger('initial_count');
            $table->string('status', 20)->default('active')->index(); // App\Enums\BatchStatus
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('poultry_batches');
    }
};
