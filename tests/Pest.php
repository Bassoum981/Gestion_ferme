<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Configuration des tests
|--------------------------------------------------------------------------
|
| Les tests « Unit » couvrent les Services métier : ils ont besoin du conteneur
| Laravel et de la base (transactions, lockForUpdate, contraintes d'unicité).
| Les deux suites étendent donc TestCase et utilisent RefreshDatabase.
|
| La base de test est MySQL (`gestion_ferme_testing`, voir phpunit.xml) et non
| SQLite, pour reproduire fidèlement les contraintes et verrous de production.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Unit');
