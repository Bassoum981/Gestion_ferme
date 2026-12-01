<?php

use Illuminate\Support\Facades\DB;

/*
 * Garde-fou : les tests doivent tourner sur la base MySQL dédiée et jamais sur
 * la base de développement (RefreshDatabase la viderait) ni sur SQLite
 * (contraintes et verrous différents de la production).
 */
it('utilise la base MySQL de test dédiée', function () {
    expect(DB::connection()->getDriverName())->toBe('mysql')
        ->and(DB::connection()->getDatabaseName())->toBe('gestion_ferme_testing');
});
