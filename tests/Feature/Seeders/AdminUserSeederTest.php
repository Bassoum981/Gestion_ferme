<?php

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Support\Facades\Hash;

/*
 * Création du premier administrateur depuis la configuration (.env).
 */
beforeEach(function () {
    config()->set('farm.admin', [
        'name' => 'Admin Ferme',
        'email' => 'admin@ferme.test',
        'password' => 'MotDePasse2026',
    ]);
});

test("crée l'administrateur avec un e-mail vérifié et un mot de passe haché", function () {
    $this->seed(AdminUserSeeder::class);

    $admin = User::where('email', 'admin@ferme.test')->sole();

    expect($admin->name)->toBe('Admin Ferme')
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and(Hash::check('MotDePasse2026', $admin->password))->toBeTrue()
        ->and($admin->hasRole(Role::Admin))->toBeTrue();
});

test('attribue le rôle admin à un compte existant créé avant les rôles', function () {
    $existing = User::factory()->create(['email' => 'admin@ferme.test']);

    $this->seed(AdminUserSeeder::class);

    expect($existing->fresh()->hasRole(Role::Admin))->toBeTrue();
});

test("est idempotent et ne réinitialise pas le mot de passe d'un compte existant", function () {
    $this->seed(AdminUserSeeder::class);
    User::where('email', 'admin@ferme.test')->sole()->update(['password' => 'NouveauSecret2027']);

    $this->seed(AdminUserSeeder::class);

    expect(User::where('email', 'admin@ferme.test')->count())->toBe(1)
        ->and(Hash::check('NouveauSecret2027', User::where('email', 'admin@ferme.test')->sole()->password))->toBeTrue();
});

test('échoue si la configuration est absente', function () {
    config()->set('farm.admin.email', null);

    $this->seed(AdminUserSeeder::class);
})->throws(RuntimeException::class, 'ADMIN_EMAIL');

test('refuse un mot de passe administrateur de moins de 8 caractères', function () {
    config()->set('farm.admin.password', 'court');

    $this->seed(AdminUserSeeder::class);
})->throws(RuntimeException::class);
