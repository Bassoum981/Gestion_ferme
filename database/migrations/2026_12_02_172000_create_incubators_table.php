<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Couveuses : reçoivent les œufs mis en incubation (sprint 5).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incubators', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            // Nombre maximal d'œufs : une mise en couveuse ne pourra pas le dépasser (sprint 5).
            $table->unsignedInteger('capacity_eggs');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incubators');
    }
};
