<?php

/*
 * L'inscription publique est désactivée : les comptes sont créés par l'admin
 * (premier admin via AdminUserSeeder).
 */
test("la page d'inscription n'existe plus", function () {
    $this->get('/register')->assertNotFound();
});

test("la route nommée register n'est pas déclarée", function () {
    expect(Route::has('register'))->toBeFalse();
});

/*
 * Pas de vérification d'e-mail : les comptes sont créés et garantis par l'admin.
 */
test("la vérification d'e-mail n'existe pas", function () {
    expect(Route::has('verification.notice'))->toBeFalse()
        ->and(Route::has('verification.verify'))->toBeFalse();
});
