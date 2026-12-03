<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * L'application est réservée aux administrateurs de la ferme (décision du 2026-12-03) :
 * les rôles ouvrier et vendeur disparaissent. Les liens utilisateur ↔ rôle et rôle ↔ permission
 * suivent par clé étrangère en cascade ; un compte qui n'avait que l'un de ces rôles n'a plus
 * accès à rien (il faudra lui donner le rôle admin).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('roles')->whereIn('name', ['worker', 'seller'])->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Rien à restaurer : relancer RolesAndPermissionsSeeder recrée les rôles de l'enum.
    }
};
