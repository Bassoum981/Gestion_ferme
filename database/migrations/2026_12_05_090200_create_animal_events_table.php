<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Événements d'un animal (CLAUDE.md, section 4.5) : pesée, soins, naissance, transfert, sorties, notes.
 * Une naissance référence la fiche du petit créée ; un transfert garde les cheptels de départ et
 * d'arrivée (annulation possible). Suppression douce, journalisée.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('animal_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('animal_id')->constrained('animals')->restrictOnDelete();
            $table->date('date');
            $table->string('type', 20); // App\Enums\AnimalEventType
            $table->decimal('value', 8, 2)->nullable(); // poids en kg pour une pesée
            $table->text('details')->nullable();
            $table->foreignId('offspring_id')->nullable()->constrained('animals')->restrictOnDelete();
            $table->foreignId('from_herd_id')->nullable()->constrained('herds')->restrictOnDelete();
            $table->foreignId('to_herd_id')->nullable()->constrained('herds')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['animal_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('animal_events');
    }
};
