<?php

use App\Models\ExpenseCategory;
use App\Models\Packaging;
use App\Models\Product;
use App\Models\Species;
use Database\Seeders\SettingsSeeder;

test('crée les données de référence de la ferme', function () {
    $this->seed(SettingsSeeder::class);

    expect(Species::pluck('name')->all())->toEqualCanonicalizing(['Caille', 'Pintade', 'Poulet Goliath', 'Bovin', 'Ovin'])
        ->and(Packaging::pluck('unit_quantity', 'name')->all())->toEqual([
            'Barquette de 12' => 12, 'Barquette de 18' => 18, 'Barquette de 30' => 30, 'Boîte de 5 cailles' => 5,
        ])
        ->and(Product::count())->toBe(4)
        ->and(ExpenseCategory::count())->toBe(7)
        ->and(Species::where('name', 'Caille')->sole()->incubation_days)->toBe(17)
        ->and(Species::pluck('code', 'name')->filter()->all())->toEqual(['Caille' => 'CAI', 'Pintade' => 'PIN', 'Poulet Goliath' => 'GOL'])
        ->and(Species::where('name', 'Bovin')->sole()->canBeIncubated())->toBeFalse();
});

test('est idempotent et n\'écrase pas une valeur modifiée', function () {
    $this->seed(SettingsSeeder::class);
    Product::query()->update(['default_price' => 2500]);

    $this->seed(SettingsSeeder::class);

    expect(Species::count())->toBe(5)
        ->and(Product::count())->toBe(4)
        ->and(Product::pluck('default_price')->unique()->all())->toBe([2500]);
});
