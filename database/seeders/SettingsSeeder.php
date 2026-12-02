<?php

namespace Database\Seeders;

use App\Enums\ProductType;
use App\Enums\SpeciesCategory;
use App\Models\ExpenseCategory;
use App\Models\InventoryItem;
use App\Models\Packaging;
use App\Models\Product;
use App\Models\Species;
use Illuminate\Database\Seeder;

/**
 * Données de référence de Ferme Bassoum (CLAUDE.md, sections 1 et 9).
 *
 * Idempotent : chaque élément est retrouvé par son nom, jamais dupliqué ni écrasé
 * (une valeur modifiée dans l'interface n'est pas réinitialisée).
 *
 * - Âges d'entrée en ponte : valeurs indicatives, à ajuster dans l'interface.
 * - Prix des produits : créés à 0 FCFA, à renseigner par l'admin (non définis au cahier des charges).
 * - Produits : caille uniquement (pintade et Goliath : conditionnements à décider, question ouverte n° 2).
 */
class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $species = [];
        foreach ([
            ['Caille', 'CAI', SpeciesCategory::Poultry, 17, 6],
            ['Pintade', 'PIN', SpeciesCategory::Poultry, 27, 28],
            ['Poulet Goliath', 'GOL', SpeciesCategory::Poultry, 21, 22],
            ['Bovin', null, SpeciesCategory::Livestock, null, null],
            ['Ovin', null, SpeciesCategory::Livestock, null, null],
        ] as [$name, $code, $category, $incubationDays, $layingWeeks]) {
            $species[$name] = Species::withTrashed()->firstOrCreate(['name' => $name], [
                'code' => $code,
                'category' => $category,
                'incubation_days' => $incubationDays,
                'laying_start_weeks' => $layingWeeks,
                'is_active' => true,
            ]);
        }

        $packagings = [];
        foreach ([
            'Barquette de 12' => 12,
            'Barquette de 18' => 18,
            'Barquette de 30' => 30,
            'Boîte de 5 cailles' => 5,
        ] as $name => $quantity) {
            $packagings[$name] = Packaging::withTrashed()->firstOrCreate(['name' => $name], ['unit_quantity' => $quantity]);
        }

        foreach ([
            [ProductType::Eggs, 'Barquette de 12'],
            [ProductType::Eggs, 'Barquette de 18'],
            [ProductType::Eggs, 'Barquette de 30'],
            [ProductType::Meat, 'Boîte de 5 cailles'],
        ] as [$type, $packaging]) {
            Product::withTrashed()->firstOrCreate([
                'species_id' => $species['Caille']->id,
                'type' => $type,
                'packaging_id' => $packagings[$packaging]->id,
            ], [
                'default_price' => 0,
                'is_active' => true,
            ]);
        }

        $categories = [];
        foreach (['Aliment', 'Santé / vétérinaire', "Main-d'œuvre", 'Énergie', 'Transport', 'Équipement', 'Autre'] as $name) {
            $categories[$name] = ExpenseCategory::withTrashed()->firstOrCreate(['name' => $name]);
        }

        // Intrants courants ; seuils d'alerte à régler selon la consommation réelle.
        foreach ([
            ['Aliment ponte', 'sac', 'Aliment'],
            ['Aliment démarrage', 'sac', 'Aliment'],
            ['Aliment croissance', 'sac', 'Aliment'],
            ['Vaccin Newcastle', 'dose', 'Santé / vétérinaire'],
        ] as [$name, $unit, $category]) {
            InventoryItem::withTrashed()->firstOrCreate(['name' => $name], [
                'unit' => $unit,
                'expense_category_id' => $categories[$category]->id,
                'is_active' => true,
            ]);
        }
    }
}
