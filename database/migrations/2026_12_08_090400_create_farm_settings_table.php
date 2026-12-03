<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Réglages de la ferme (une seule ligne) : mentions imprimées sur les factures.
 * Complété au sprint 10 (seuil d'alerte de ponte).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('farm_settings', function (Blueprint $table) {
            $table->id();
            $table->string('farm_name', 100)->default('Ferme Bassoum');
            $table->string('address', 255)->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('tax_id', 50)->nullable(); // NIF
            $table->string('trade_register', 50)->nullable(); // RCCM
            $table->string('invoice_footer', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('farm_settings');
    }
};
