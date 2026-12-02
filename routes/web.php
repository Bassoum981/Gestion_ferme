<?php

use Illuminate\Support\Facades\Route;

// Pas de page vitrine : l'accueil mène au tableau de bord (ou à la connexion si non connecté).
Route::redirect('/', '/dashboard');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

require __DIR__.'/auth.php';
