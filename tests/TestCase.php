<?php

namespace Tests;

use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Rôles et permissions semés une seule fois, lors du migrate:fresh de RefreshDatabase.
     * Chaque test tourne ensuite dans une transaction annulée : la matrice reste disponible
     * partout (factories ->admin(), ->worker(), ->seller()) sans la recréer à chaque test.
     */
    protected bool $seed = true;

    protected string $seeder = RolesAndPermissionsSeeder::class;
}
