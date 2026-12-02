<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Date d'achat d'un animal acheté : la date de naissance d'un animal qui n'est pas né
 * à la ferme est souvent inconnue, la date d'achat marque son arrivée.
 * Nullable en base (animaux nés à la ferme, fiches antérieures) ; obligatoire pour un achat
 * au niveau du service.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('animals', function (Blueprint $table) {
            $table->date('purchase_date')->nullable()->after('origin');
        });
    }

    public function down(): void
    {
        Schema::table('animals', function (Blueprint $table) {
            $table->dropColumn('purchase_date');
        });
    }
};
