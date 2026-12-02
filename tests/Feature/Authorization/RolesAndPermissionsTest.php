<?php

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Permission\PermissionRegistrar;

/*
 * Matrice des droits (CLAUDE.md, section 7). Les rôles sont semés par Tests\TestCase.
 */
test('toutes les permissions et tous les rôles existent en base', function () {
    expect(PermissionModel::pluck('name')->sort()->values()->all())
        ->toBe(collect(Permission::cases())->map->value->sort()->values()->all())
        ->and(RoleModel::pluck('name')->sort()->values()->all())
        ->toBe(collect(Role::cases())->map->value->sort()->values()->all());
});

test("l'admin a toutes les permissions", function () {
    $admin = User::factory()->admin()->create();

    foreach (Permission::cases() as $permission) {
        expect($admin->can($permission->value))->toBeTrue("admin devrait avoir {$permission->value}");
    }
});

test("l'ouvrier n'a aucun accès aux finances, ventes, dépenses, paramétrage ni utilisateurs", function () {
    $worker = User::factory()->worker()->create();

    foreach ([
        Permission::FinanceView,
        Permission::SalesManage,
        Permission::ExpensesManage,
        Permission::SettingsManage,
        Permission::UsersManage,
        Permission::ActivityView,
    ] as $permission) {
        expect($worker->can($permission->value))->toBeFalse("ouvrier ne devrait pas avoir {$permission->value}");
    }

    expect($worker->can(Permission::PoultryRecord->value))->toBeTrue()
        ->and($worker->can(Permission::StockView->value))->toBeTrue();
});

test("le vendeur n'a accès ni aux dépenses, ni aux utilisateurs, ni à la saisie terrain", function () {
    $seller = User::factory()->seller()->create();

    foreach ([
        Permission::ExpensesManage,
        Permission::UsersManage,
        Permission::FinanceView,
        Permission::SettingsManage,
        Permission::PoultryRecord,
        Permission::LivestockRecord,
        Permission::IncubationRecord,
        Permission::ProductionRecord,
        Permission::InventoryConsume,
    ] as $permission) {
        expect($seller->can($permission->value))->toBeFalse("vendeur ne devrait pas avoir {$permission->value}");
    }

    expect($seller->can(Permission::SalesManage->value))->toBeTrue()
        ->and($seller->can(Permission::PoultryView->value))->toBeTrue();
});

test('chaque rôle a exactement les permissions de la matrice', function (Role $role) {
    $granted = RoleModel::findByName($role->value)->permissions->pluck('name')->sort()->values()->all();
    $expected = collect($role->permissions())->map->value->sort()->values()->all();

    expect($granted)->toBe($expected);
})->with(Role::cases());

test('le seeder fonctionne sur une base vide sans événements de modèle (comme DatabaseSeeder)', function () {
    RoleModel::query()->delete();
    PermissionModel::query()->delete();
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    Model::withoutEvents(fn () => $this->seed(RolesAndPermissionsSeeder::class));

    expect(PermissionModel::count())->toBe(count(Permission::cases()))
        ->and(RoleModel::findByName(Role::Admin->value)->permissions)->toHaveCount(count(Permission::cases()));
});

test('le seeder est idempotent et réaligne un rôle modifié à la main', function () {
    RoleModel::findByName(Role::Worker->value)->givePermissionTo(Permission::FinanceView->value);

    $this->seed(RolesAndPermissionsSeeder::class);

    expect(PermissionModel::count())->toBe(count(Permission::cases()))
        ->and(User::factory()->worker()->create()->can(Permission::FinanceView->value))->toBeFalse();
});
