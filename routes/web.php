<?php

use App\Livewire\Poultry\BatchIndex;
use App\Livewire\Poultry\BatchShow;
use App\Livewire\Poultry\EggCollections;
use App\Livewire\Poultry\EggStock;
use App\Livewire\Settings\BuildingManager;
use App\Livewire\Settings\ExpenseCategoryManager;
use App\Livewire\Settings\IncubatorManager;
use App\Livewire\Settings\PackagingManager;
use App\Livewire\Settings\ProductManager;
use App\Livewire\Settings\SpeciesManager;
use Illuminate\Support\Facades\Route;

// Pas de page vitrine : l'accueil mène au tableau de bord (ou à la connexion si non connecté).
Route::redirect('/', '/dashboard');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

/*
| Paramétrage (admin) : l'accès à la route est filtré ici ; chaque action Livewire
| est en plus autorisée par la policy du modèle (une action est appelable directement).
*/
Route::middleware(['auth', 'can:settings.manage'])
    ->prefix('parametrage')
    ->name('settings.')
    ->group(function () {
        Route::redirect('/', '/parametrage/especes')->name('index');
        Route::get('especes', SpeciesManager::class)->name('species');
        Route::get('batiments', BuildingManager::class)->name('buildings');
        Route::get('couveuses', IncubatorManager::class)->name('incubators');
        Route::get('conditionnements', PackagingManager::class)->name('packagings');
        Route::get('produits', ProductManager::class)->name('products');
        Route::get('categories-depenses', ExpenseCategoryManager::class)->name('expense-categories');
    });

/*
| Aviculture : lecture pour admin, ouvrier et vendeur ; les actions (création, saisie,
| correction, réforme) sont autorisées une à une par les policies.
*/
Route::middleware(['auth', 'can:poultry.view'])
    ->prefix('aviculture')
    ->name('poultry.')
    ->group(function () {
        Route::get('lots', BatchIndex::class)->name('batches.index');
        Route::get('lots/{batch}', BatchShow::class)->whereNumber('batch')->name('batches.show');
        Route::get('oeufs', EggCollections::class)->name('eggs.collections');
        Route::get('oeufs/stock', EggStock::class)->name('eggs.stock');
    });

require __DIR__.'/auth.php';
