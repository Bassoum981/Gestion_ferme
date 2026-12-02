<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ajoute la préférence de thème (clair / sombre / système) aux utilisateurs.
 *
 * Stockée en base (et non seulement dans le navigateur) pour suivre
 * l'utilisateur sur tous ses appareils. Valeurs : voir App\Enums\Theme.
 * Colonne string plutôt qu'ENUM MySQL : ajouter une valeur ne demandera pas de migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('theme', 10)->default('system')->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('theme');
        });
    }
};
