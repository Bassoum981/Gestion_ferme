<?php

namespace App\Providers;

use App\Repositories\Contracts\AnimalRepositoryInterface;
use App\Repositories\Contracts\AppSettingRepositoryInterface;
use App\Repositories\Contracts\BuildingRepositoryInterface;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use App\Repositories\Contracts\EggCollectionRepositoryInterface;
use App\Repositories\Contracts\EggStockRepositoryInterface;
use App\Repositories\Contracts\ExpenseCategoryRepositoryInterface;
use App\Repositories\Contracts\ExpenseRepositoryInterface;
use App\Repositories\Contracts\ExportRepositoryInterface;
use App\Repositories\Contracts\HerdRepositoryInterface;
use App\Repositories\Contracts\IncubationRepositoryInterface;
use App\Repositories\Contracts\IncubatorRepositoryInterface;
use App\Repositories\Contracts\InventoryItemRepositoryInterface;
use App\Repositories\Contracts\InventoryMovementRepositoryInterface;
use App\Repositories\Contracts\KpiRepositoryInterface;
use App\Repositories\Contracts\PackagingRepositoryInterface;
use App\Repositories\Contracts\PoultryBatchRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Contracts\RevenueRepositoryInterface;
use App\Repositories\Contracts\SpeciesRepositoryInterface;
use App\Repositories\Contracts\SupplierRepositoryInterface;
use App\Repositories\Eloquent\EloquentAnimalRepository;
use App\Repositories\Eloquent\EloquentAppSettingRepository;
use App\Repositories\Eloquent\EloquentBuildingRepository;
use App\Repositories\Eloquent\EloquentCustomerRepository;
use App\Repositories\Eloquent\EloquentEggCollectionRepository;
use App\Repositories\Eloquent\EloquentEggStockRepository;
use App\Repositories\Eloquent\EloquentExpenseCategoryRepository;
use App\Repositories\Eloquent\EloquentExpenseRepository;
use App\Repositories\Eloquent\EloquentExportRepository;
use App\Repositories\Eloquent\EloquentHerdRepository;
use App\Repositories\Eloquent\EloquentIncubationRepository;
use App\Repositories\Eloquent\EloquentIncubatorRepository;
use App\Repositories\Eloquent\EloquentInventoryItemRepository;
use App\Repositories\Eloquent\EloquentInventoryMovementRepository;
use App\Repositories\Eloquent\EloquentKpiRepository;
use App\Repositories\Eloquent\EloquentPackagingRepository;
use App\Repositories\Eloquent\EloquentPoultryBatchRepository;
use App\Repositories\Eloquent\EloquentProductRepository;
use App\Repositories\Eloquent\EloquentRevenueRepository;
use App\Repositories\Eloquent\EloquentSpeciesRepository;
use App\Repositories\Eloquent\EloquentSupplierRepository;
use Illuminate\Support\ServiceProvider;

/**
 * Lie chaque interface de repository (App\Repositories\Contracts) à son
 * implémentation Eloquent (App\Repositories\Eloquent).
 *
 * Les composants et services dépendent des interfaces uniquement : on pourra
 * changer d'implémentation (cache, API…) sans toucher au code métier.
 */
class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        SpeciesRepositoryInterface::class => EloquentSpeciesRepository::class,
        BuildingRepositoryInterface::class => EloquentBuildingRepository::class,
        IncubatorRepositoryInterface::class => EloquentIncubatorRepository::class,
        PackagingRepositoryInterface::class => EloquentPackagingRepository::class,
        ProductRepositoryInterface::class => EloquentProductRepository::class,
        ExpenseCategoryRepositoryInterface::class => EloquentExpenseCategoryRepository::class,
        PoultryBatchRepositoryInterface::class => EloquentPoultryBatchRepository::class,
        EggCollectionRepositoryInterface::class => EloquentEggCollectionRepository::class,
        EggStockRepositoryInterface::class => EloquentEggStockRepository::class,
        IncubationRepositoryInterface::class => EloquentIncubationRepository::class,
        HerdRepositoryInterface::class => EloquentHerdRepository::class,
        AnimalRepositoryInterface::class => EloquentAnimalRepository::class,
        SupplierRepositoryInterface::class => EloquentSupplierRepository::class,
        InventoryItemRepositoryInterface::class => EloquentInventoryItemRepository::class,
        InventoryMovementRepositoryInterface::class => EloquentInventoryMovementRepository::class,
        ExpenseRepositoryInterface::class => EloquentExpenseRepository::class,
        CustomerRepositoryInterface::class => EloquentCustomerRepository::class,
        RevenueRepositoryInterface::class => EloquentRevenueRepository::class,
        AppSettingRepositoryInterface::class => EloquentAppSettingRepository::class,
        KpiRepositoryInterface::class => EloquentKpiRepository::class,
        ExportRepositoryInterface::class => EloquentExportRepository::class,
    ];
}
