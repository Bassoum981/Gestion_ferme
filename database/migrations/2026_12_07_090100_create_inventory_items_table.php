<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Intrants (aliments, vaccins, matériel). Le stock et sa valeur sont calculés à partir
 * des mouvements ; la catégorie sert aux dépenses générées par les achats.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('unit', 20); // kg, sac, dose, litre… : figée dès le premier mouvement
            $table->decimal('alert_threshold', 14, 3)->nullable();
            $table->foreignId('expense_category_id')->constrained('expense_categories')->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
    }
};
