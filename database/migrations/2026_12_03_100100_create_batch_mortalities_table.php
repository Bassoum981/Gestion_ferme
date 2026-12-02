<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mortalités constatées dans un lot.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batch_mortalities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poultry_batch_id')->constrained('poultry_batches')->restrictOnDelete();
            $table->date('date');
            $table->unsignedInteger('quantity');
            $table->string('cause', 255)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['poultry_batch_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_mortalities');
    }
};
