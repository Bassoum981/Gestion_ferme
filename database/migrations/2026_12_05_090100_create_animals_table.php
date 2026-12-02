<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Animaux suivis individuellement (CLAUDE.md, section 4.5).
 * N° de boucle unique, archives comprises : un numéro n'est jamais réattribué.
 * Prix d'achat en FCFA entiers, visible de l'admin seul.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('animals', function (Blueprint $table) {
            $table->id();
            $table->string('tag_number', 30)->unique();
            $table->string('name', 100)->nullable();
            $table->foreignId('species_id')->constrained('species')->restrictOnDelete();
            $table->foreignId('herd_id')->constrained('herds')->restrictOnDelete();
            $table->string('sex', 10);     // App\Enums\Sex
            $table->string('breed', 100)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('origin', 20);  // App\Enums\AnimalOrigin
            $table->unsignedBigInteger('purchase_price')->nullable();
            $table->foreignId('mother_id')->nullable()->constrained('animals')->restrictOnDelete();
            $table->foreignId('father_id')->nullable()->constrained('animals')->restrictOnDelete();
            $table->string('status', 20)->default('active')->index(); // App\Enums\AnimalStatus
            $table->date('exit_date')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('animals');
    }
};
