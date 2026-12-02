<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot issu d'une éclosion (CLAUDE.md, section 4.2) : une incubation crée au plus un lot.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('poultry_batches', function (Blueprint $table) {
            $table->foreignId('incubation_id')->nullable()->unique()->after('origin')
                ->constrained('incubations')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('poultry_batches', function (Blueprint $table) {
            $table->dropConstrainedForeignId('incubation_id');
        });
    }
};
