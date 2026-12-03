<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Encaissements d'une recette (paiements partiels possibles). Suppression douce (admin).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('revenue_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('revenue_id')->constrained('revenues')->restrictOnDelete();
            $table->date('date');
            $table->unsignedBigInteger('amount');
            $table->string('method', 20); // App\Enums\PaymentMethod
            $table->string('reference', 100)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revenue_payments');
    }
};
