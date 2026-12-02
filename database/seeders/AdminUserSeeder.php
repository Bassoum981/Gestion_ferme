<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

/**
 * Crée le premier compte administrateur à partir de la config `farm.admin` (.env).
 *
 * Pourquoi un seeder : l'inscription publique est désactivée, il faut donc
 * un moyen sûr de créer le premier compte sans identifiants codés en dur.
 *
 * Idempotent : si l'e-mail existe déjà, le compte n'est pas modifié
 * (relancer les seeders ne doit jamais réinitialiser un mot de passe changé depuis).
 * Seule exception : le rôle `admin` est (ré)attribué à chaque exécution, pour qu'un
 * compte créé avant l'arrivée des rôles reçoive ses droits.
 */
class AdminUserSeeder extends Seeder
{
    /**
     * @throws RuntimeException si la configuration est absente ou invalide
     */
    public function run(): void
    {
        /** @var array{name: ?string, email: ?string, password: ?string} $admin */
        $admin = config('farm.admin');

        $validator = Validator::make($admin, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            // Longueur minimale seulement (choix de l'exploitant) : pas de contrainte de complexité.
            'password' => ['required', 'string', Password::min(8)],
        ]);

        if ($validator->fails()) {
            throw new RuntimeException(
                'AdminUserSeeder : configuration admin invalide (ADMIN_NAME, ADMIN_EMAIL, ADMIN_PASSWORD dans .env ; '
                .'mot de passe : 8 caractères minimum). '
                .implode(' ', $validator->errors()->all())
            );
        }

        $user = User::firstOrCreate(
            ['email' => $admin['email']],
            [
                'name' => $admin['name'],
                'password' => $admin['password'], // haché par le cast `hashed` du modèle
            ],
        );

        // email_verified_at n'est pas fillable (protégé) : on le pose explicitement,
        // uniquement à la création pour ne jamais toucher un compte existant.
        if ($user->wasRecentlyCreated) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        // Les rôles doivent exister avant l'attribution (seeder lancé seul, hors DatabaseSeeder).
        $this->callOnce(RolesAndPermissionsSeeder::class);

        $user->assignRole(Role::Admin);
    }
}
