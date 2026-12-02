<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cheptels de ruminants (CLAUDE.md, section 4.5) : un cheptel = une espèce, un bâtiment / parc.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('herds', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->foreignId('species_id')->constrained('species')->restrictOnDelete();
            $table->foreignId('building_id')->constrained('buildings')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('herds');
    }
};
