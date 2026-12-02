<?php

/*
 * La racine n'a pas de page vitrine : elle renvoie vers le tableau de bord,
 * qui lui-même exige une connexion.
 */
it('redirige la racine vers le tableau de bord', function () {
    $this->get('/')->assertRedirect('/dashboard');
});

it('renvoie un invité vers la page de connexion', function () {
    $this->get('/dashboard')->assertRedirect(route('login'));
});
