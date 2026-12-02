<?php

use App\Models\User;
use Livewire\Volt\Volt;

/*
 * Interface en français : libellés Breeze (lang/fr.json) et messages (lang/fr/*.php).
 */
test("l'application est configurée en français", function () {
    expect(app()->getLocale())->toBe('fr');
});

test('la page de connexion est en français', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('Mot de passe')
        ->assertSee('Se connecter')
        ->assertSee('Mot de passe oublié ?')
        ->assertDontSee('Remember me');
});

test('un échec de connexion affiche un message en français', function () {
    $user = User::factory()->create();

    Volt::test('pages.auth.login')
        ->set('form.email', $user->email)
        ->set('form.password', 'mauvais-mot-de-passe')
        ->call('login')
        ->assertHasErrors(['form.email' => 'Ces identifiants ne correspondent à aucun compte.']);
});

test('les messages de validation sont traduits avec des noms de champs lisibles', function () {
    Volt::test('pages.auth.login')
        ->set('form.email', '')
        ->set('form.password', '')
        ->call('login')
        ->assertHasErrors(['form.email' => 'Le champ e-mail est obligatoire.']);
});

test('chaque clé de validation anglaise a sa traduction française', function () {
    $en = require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php');
    $fr = require lang_path('fr/validation.php');

    expect(array_diff(array_keys($en), array_keys($fr)))->toBe([]);
});
