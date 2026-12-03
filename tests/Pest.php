<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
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

/**
 * Monte le composant en admin, puis bascule la session sur un compte sans rôle.
 *
 * L'ouverture de la page est déjà refusée à un compte sans rôle : pour prouver que chaque action
 * vérifie elle-même l'autorisation (CLAUDE.md, section 8 — une action Livewire est appelable
 * directement par le client), il faut un composant déjà monté dont la session a changé.
 *
 * @param  class-string  $component
 * @param  array<string, mixed>  $params
 */
function mountedThenStranger(string $component, array $params = []): Testable
{
    test()->actingAs(User::factory()->admin()->create());
    $tested = Livewire\Livewire::test($component, $params);
    test()->actingAs(User::factory()->create());

    return $tested;
}
