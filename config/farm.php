<?php

/*
|--------------------------------------------------------------------------
| Configuration propre à Ferme Bassoum
|--------------------------------------------------------------------------
|
| Les valeurs sensibles viennent exclusivement de .env (jamais en clair ici).
| env() n'est appelé que dans les fichiers de config, pour rester compatible
| avec `php artisan config:cache` en production.
|
*/

return [

    /*
    | Premier compte administrateur, créé par Database\Seeders\AdminUserSeeder.
    | L'inscription publique étant désactivée, c'est le seul moyen de créer
    | le premier compte ; les suivants seront créés par l'admin dans l'application.
    */
    'admin' => [
        'name' => env('ADMIN_NAME', 'Administrateur'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

];
