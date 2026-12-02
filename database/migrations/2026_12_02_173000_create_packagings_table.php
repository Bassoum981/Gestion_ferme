<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Conditionnements (Barquette 12, 18, 30, Boîte de 5 cailles…) : données configurables,
 * jamais codées en dur (CLAUDE.md, section 1).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packagings', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            // Nombre d'unités (œufs, oiseaux…) par conditionnement : sert aux conversions de stock.
            $table->unsignedInteger('unit_quantity');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packagings');
    }
};
