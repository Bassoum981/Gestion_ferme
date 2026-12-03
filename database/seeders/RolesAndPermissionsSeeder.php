<?php

namespace Database\Seeders;

use App\Enums\Permission;
use App\Enums\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Permission\PermissionRegistrar;

/**
 * Crée les permissions et les rôles, et applique la matrice App\Enums\Role::permissions().
 *
 * Idempotent : relançable à chaque déploiement. `syncPermissions` aligne exactement
 * chaque rôle sur la matrice (une permission retirée du code est retirée du rôle).
 * Les permissions qui n'existent plus dans l'enum ne sont pas supprimées automatiquement :
 * une suppression de permission doit rester une décision explicite.
 */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);

        // Le cache de spatie conserverait l'ancienne matrice jusqu'à expiration (24 h).
        $registrar->forgetCachedPermissions();

        foreach (Permission::cases() as $permission) {
            PermissionModel::findOrCreate($permission->value, 'web');
        }

        // Indispensable : sous WithoutModelEvents (DatabaseSeeder), la création d'une permission
        // ne vide plus le cache interne de spatie, chargé (vide) par le premier findOrCreate.
        // Sans cet appel, syncPermissions lève PermissionDoesNotExist sur une base neuve.
        $registrar->forgetCachedPermissions();

        // Rôles retirés de l'application (ouvrier, vendeur le 2026-12-03) : supprimés pour que
        // la base reflète exactement l'enum (les liens utilisateur ↔ rôle suivent en cascade).
        RoleModel::query()
            ->whereNotIn('name', array_map(static fn (Role $role): string => $role->value, Role::cases()))
            ->delete();

        foreach (Role::cases() as $role) {
            RoleModel::findOrCreate($role->value, 'web')
                ->syncPermissions(array_map(
                    static fn (Permission $permission): string => $permission->value,
                    $role->permissions(),
                ));
        }

        $registrar->forgetCachedPermissions();
    }
}
