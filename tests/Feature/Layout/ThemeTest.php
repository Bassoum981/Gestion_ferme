<?php

use App\Enums\Theme;
use App\Models\User;
use Livewire\Volt\Volt;

/*
 * Préférence clair / sombre / système, mémorisée par utilisateur.
 */
test('un nouvel utilisateur suit le thème du système par défaut', function () {
    $user = User::factory()->create()->fresh();

    expect($user->theme)->toBe(Theme::System);
});

test("l'utilisateur peut enregistrer sa préférence de thème", function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Volt::test('layout.navigation')
        ->call('setTheme', 'dark')
        ->assertHasNoErrors();

    expect($user->fresh()->theme)->toBe(Theme::Dark);
});

test('une valeur de thème inconnue est refusée', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Volt::test('layout.navigation')
        ->call('setTheme', 'rose')
        ->assertHasErrors(['theme']);

    expect($user->fresh()->theme)->toBe(Theme::System);
});

test('le mode sombre est appliqué côté serveur dès le premier rendu', function () {
    $user = User::factory()->admin()->create(['theme' => Theme::Dark]);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('<html lang="'.str_replace('_', '-', app()->getLocale()).'" class="dark">', false);
});

test('le mode clair ne pose pas la classe dark côté serveur', function () {
    $user = User::factory()->admin()->create(['theme' => Theme::Light]);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk()
        ->assertDontSee('class="dark"', false);
});
