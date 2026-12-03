<?php

namespace App\Enums;

/**
 * Rôles de l'application et matrice des droits (CLAUDE.md, section 7).
 *
 * L'application est réservée aux administrateurs de la ferme (décision du 2026-12-03) :
 * un seul rôle, qui reçoit toutes les permissions. Les permissions fines restent dans le code
 * (policies, `authorize()` dans chaque action) : elles protègent chaque écran contre un compte
 * sans rôle et permettraient de réintroduire un rôle limité sans tout reprendre.
 *
 * La matrice vit ici, et non dans le seeder, pour être la source unique
 * utilisée à la fois par RolesAndPermissionsSeeder et par les tests.
 */
enum Role: string
{
    case Admin = 'admin';

    /**
     * Libellé affiché dans l'interface (français).
     */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrateur',
        };
    }

    /**
     * Permissions accordées au rôle.
     *
     * L'admin reçoit explicitement toutes les permissions (pas de Gate::before) :
     * les droits restent lisibles, testables, et aucun accès n'est implicite.
     *
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Admin => Permission::cases(),
        };
    }
}
