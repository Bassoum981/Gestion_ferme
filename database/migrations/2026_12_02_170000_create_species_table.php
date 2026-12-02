<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Espèces élevées (caille, pintade, Goliath, bovin, ovin…).
 * Les espèces sont des données et non un enum : on en ajoute sans toucher au code.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('species', function (Blueprint $table) {
            $table->id();
            // Unique y compris parmi les archivées : un nom ne désigne jamais deux espèces dans l'historique.
            $table->string('name', 100)->unique();
            $table->string('category', 20)->index(); // App\Enums\SpeciesCategory
            // Volailles uniquement : durée d'incubation (caille 17, poulet 21, pintade 27) ; nulle = pas d'incubation.
            $table->unsignedSmallInteger('incubation_days')->nullable();
            // Volailles uniquement : âge d'entrée en ponte, en semaines.
            $table->unsignedSmallInteger('laying_start_weeks')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('species');
    }
};
