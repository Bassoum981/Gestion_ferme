<?php

namespace App\Enums;

/**
 * Rôles de l'application et matrice des droits (CLAUDE.md, section 7).
 *
 * La matrice vit ici, et non dans le seeder, pour être la source unique
 * utilisée à la fois par RolesAndPermissionsSeeder et par les tests.
 */
enum Role: string
{
    case Admin = 'admin';
    case Worker = 'worker';
    case Seller = 'seller';

    /**
     * Libellé affiché dans l'interface (français).
     */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrateur',
            self::Worker => 'Ouvrier',
            self::Seller => 'Vendeur',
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

            // Saisie terrain. Aucun accès aux finances, ventes, dépenses ni utilisateurs.
            self::Worker => [
                Permission::PoultryView,
                Permission::PoultryRecord,
                Permission::IncubationRecord,
                Permission::LivestockView,
                Permission::LivestockRecord,
                Permission::ProductionRecord,
                Permission::StockView,
                Permission::InventoryConsume,
            ],

            // Commercial. Lecture seule sur l'élevage ; aucun accès aux dépenses ni aux utilisateurs.
            self::Seller => [
                Permission::PoultryView,
                Permission::LivestockView,
                Permission::StockView,
                Permission::SalesManage,
            ],
        };
    }
}
