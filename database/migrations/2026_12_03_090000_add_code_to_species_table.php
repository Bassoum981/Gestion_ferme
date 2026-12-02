<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Abréviation de l'espèce (3 lettres), préfixe des codes de lot : CAI-2026-001.
 * Obligatoire pour les volailles (seules à avoir des lots), nulle pour les ruminants.
 *
 * Les volailles existantes reçoivent une abréviation proposée, modifiable dans le paramétrage.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('species', function (Blueprint $table) {
            $table->string('code', 3)->nullable()->unique()->after('name');
        });

        $known = ['caille' => 'CAI', 'pintade' => 'PIN', 'poulet goliath' => 'GOL'];
        $used = [];

        foreach (DB::table('species')->where('category', 'poultry')->orderBy('id')->get(['id', 'name']) as $species) {
            $base = $known[Str::lower($species->name)]
                ?? Str::upper(Str::substr(preg_replace('/[^A-Za-z]/', '', Str::ascii($species->name)).'XXX', 0, 3));

            // En cas de collision, on remplace la dernière lettre jusqu'à trouver un code libre.
            $code = $base;
            foreach (range('A', 'Z') as $letter) {
                if (! in_array($code, $used, true)) {
                    break;
                }
                $code = Str::substr($base, 0, 2).$letter;
            }

            $used[] = $code;
            DB::table('species')->where('id', $species->id)->update(['code' => $code]);
        }
    }

    public function down(): void
    {
        Schema::table('species', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn('code');
        });
    }
};
