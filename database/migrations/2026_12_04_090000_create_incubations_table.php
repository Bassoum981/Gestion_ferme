<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Incubations (CLAUDE.md, section 4.4) : mise en couveuse → mirage (facultatif) → éclosion ou échec.
 *
 * Qui a saisi le mirage et l'éclosion, et quand, est conservé à part de `created_by`
 * (auteur de la mise en couveuse) : un ouvrier ne corrige que ses propres saisies du jour.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incubations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('species_id')->constrained('species')->restrictOnDelete();
            $table->foreignId('incubator_id')->constrained('incubators')->restrictOnDelete();
            $table->date('set_date');
            $table->unsignedInteger('eggs_set');
            // = set_date + species.incubation_days, figée à la mise en couveuse.
            $table->date('expected_hatch_date')->index();

            $table->date('candling_date')->nullable();
            $table->unsignedInteger('fertile_count')->nullable();
            $table->foreignId('candled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('candled_at')->nullable();

            $table->date('hatch_date')->nullable();
            $table->unsignedInteger('hatched_count')->nullable();
            $table->foreignId('hatched_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('hatched_at')->nullable();

            $table->string('failure_reason', 255)->nullable();
            $table->timestamp('failed_at')->nullable();

            $table->string('status', 20)->default('incubating')->index(); // App\Enums\IncubationStatus
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incubations');
    }
};
