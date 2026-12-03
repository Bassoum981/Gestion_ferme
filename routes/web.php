<?php

use App\Http\Controllers\CsvExportController;
use App\Http\Controllers\ExpenseAttachmentController;
use App\Livewire\Dashboard\DashboardPage;
use App\Livewire\Expenses\ExpenseIndex;
use App\Livewire\Exports\ExportIndex;
use App\Livewire\Incubation\IncubationIndex;
use App\Livewire\Incubation\IncubationShow;
use App\Livewire\Inventory\InventoryIndex;
use App\Livewire\Inventory\SupplierIndex;
use App\Livewire\Livestock\AnimalIndex;
use App\Livewire\Livestock\AnimalShow;
use App\Livewire\Livestock\HerdIndex;
use App\Livewire\Poultry\BatchIndex;
use App\Livewire\Poultry\BatchShow;
use App\Livewire\Poultry\EggCollections;
use App\Livewire\Poultry\EggStock;
use App\Livewire\Sales\CustomerIndex;
use App\Livewire\Sales\RevenueIndex;
use App\Livewire\Sales\RevenueShow;
use App\Livewire\Settings\AlertSettingsManager;
use App\Livewire\Settings\BuildingManager;
use App\Livewire\Settings\ExpenseCategoryManager;
use App\Livewire\Settings\IncubatorManager;
use App\Livewire\Settings\PackagingManager;
use App\Livewire\Settings\ProductManager;
use App\Livewire\Settings\SpeciesManager;
use Illuminate\Support\Facades\Route;

// Pas de page vitrine : l'accueil mène au tableau de bord (ou à la connexion si non connecté).
Route::redirect('/', '/dashboard');

// Tableau de bord complet pour l'admin ; raccourcis et alertes sans montant pour les autres rôles.
Route::get('dashboard', DashboardPage::class)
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
        Route::get('alertes', AlertSettingsManager::class)->name('alerts');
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

/*
| Incubation : admin et ouvrier (incubation.record) ; le vendeur n'y a pas accès.
| Chaque étape (mirage, éclosion, échec, corrections) est autorisée par IncubationPolicy.
*/
Route::middleware(['auth', 'can:incubation.record'])
    ->prefix('incubation')
    ->name('incubation.')
    ->group(function () {
        Route::get('/', IncubationIndex::class)->name('index');
        Route::get('{incubation}', IncubationShow::class)->whereNumber('incubation')->name('show');
    });

/*
| Ruminants : lecture pour admin, ouvrier et vendeur ; événements (ouvrier, admin) et
| gestion des fiches / cheptels (admin) autorisés action par action par les policies.
*/
Route::middleware(['auth', 'can:livestock.view'])
    ->prefix('elevage')
    ->name('livestock.')
    ->group(function () {
        Route::get('cheptels', HerdIndex::class)->name('herds.index');
        Route::get('animaux', AnimalIndex::class)->name('animals.index');
        Route::get('animaux/{animal}', AnimalShow::class)->whereNumber('animal')->name('animals.show');
    });

/*
| Intrants : stock et consommations pour l'admin et l'ouvrier ; achats, dépenses, fournisseurs
| et justificatifs pour l'admin seul (expenses.manage). Actions autorisées une à une par les policies.
*/
Route::middleware(['auth', 'can:inventory.consume'])
    ->get('intrants', InventoryIndex::class)
    ->name('inventory.index');

Route::middleware(['auth', 'can:expenses.manage'])->group(function () {
    Route::get('intrants/fournisseurs', SupplierIndex::class)->name('suppliers.index');
    Route::get('depenses', ExpenseIndex::class)->name('expenses.index');
    Route::get('depenses/{expense}/justificatif', ExpenseAttachmentController::class)
        ->whereNumber('expense')
        ->name('expenses.attachment');
});

/*
| Recettes : admin et vendeur (sales.manage). Actions réservées à l'admin (animal, annulation,
| suppression d'un encaissement) autorisées une à une par RevenuePolicy.
*/
Route::middleware(['auth', 'can:sales.manage'])
    ->prefix('recettes')
    ->name('revenues.')
    ->group(function () {
        Route::get('/', RevenueIndex::class)->name('index');
        Route::get('clients', CustomerIndex::class)->name('customers');
        Route::get('{revenue}', RevenueShow::class)->whereNumber('revenue')->name('show');
    });

/*
| Exports CSV : admin seulement (finance.view), les fichiers portent des montants.
*/
Route::middleware(['auth', 'can:finance.view'])
    ->prefix('exports')
    ->name('exports.')
    ->group(function () {
        Route::get('/', ExportIndex::class)->name('index');
        Route::get('{type}', CsvExportController::class)->where('type', '[a-z-]+')->name('download');
    });

require __DIR__.'/auth.php';
