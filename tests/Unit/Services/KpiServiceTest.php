<?php

use App\Enums\AnimalEventType;
use App\Enums\BatchOrigin;
use App\Enums\BatchPurpose;
use App\Enums\CostTargetType;
use App\Enums\IncubationStatus;
use App\Enums\PaymentMethod;
use App\Enums\RevenueKind;
use App\Models\Animal;
use App\Models\AnimalEvent;
use App\Models\BatchMortality;
use App\Models\Customer;
use App\Models\EggCollection;
use App\Models\ExpenseCategory;
use App\Models\Herd;
use App\Models\Incubation;
use App\Models\InventoryItem;
use App\Models\PoultryBatch;
use App\Models\Revenue;
use App\Models\User;
use App\Services\AppSettingService;
use App\Services\ExpenseService;
use App\Services\InventoryService;
use App\Services\KpiService;
use App\Services\RevenueService;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

function kpis(): KpiService
{
    return app(KpiService::class);
}

/**
 * Lot de ponte de 100 oiseaux avec une collecte par jour : [décalage en jours => œufs].
 *
 * @param  array<int, int>  $collections
 */
function kpiLayingBatch(array $collections): PoultryBatch
{
    $batch = PoultryBatch::factory()->create(['initial_count' => 100]);
    foreach ($collections as $daysAgo => $eggs) {
        EggCollection::factory()->for($batch, 'batch')->create(['date' => CarbonImmutable::today()->subDays($daysAgo)->toDateString(), 'collected' => $eggs, 'broken' => 0]);
    }

    return $batch;
}

/**
 * @param  array<string, mixed>  $overrides
 * @param  array{amount: int, method: PaymentMethod, reference: ?string}|null  $payment
 */
function kpiRevenue(array $overrides = [], ?array $payment = null): Revenue
{
    return app(RevenueService::class)->create(array_merge([
        'date' => CarbonImmutable::today(), 'customer_id' => null, 'kind' => RevenueKind::Other,
        'product_id' => null, 'quantity' => null, 'animal_id' => null, 'label' => 'Vente',
        'amount' => 10000, 'description' => null, 'target_type' => null, 'target_id' => null,
    ], $overrides), $payment);
}

test('taux de ponte : effectif du jour hors sorties du jour même, périodes sur les jours collectés', function () {
    $batch = kpiLayingBatch([0 => 80, 1 => 90]);
    BatchMortality::factory()->for($batch, 'batch')->create(['date' => CarbonImmutable::yesterday()->toDateString(), 'quantity' => 10]);

    $row = collect(kpis()->layingBatches(CarbonImmutable::today()))->firstWhere('batch.id', $batch->id);

    expect($row['count'])->toBe(90)
        ->and($row['rate_today'])->toBe(88.9)          // 80 / 90
        ->and($row['rate_7'])->toBe(89.5)              // (80 + 90) / (90 + 100)
        ->and($row['rate_30'])->toBe(89.5)
        ->and($row['mortality_rate'])->toBe(10.0)
        ->and($row['mortality_30'])->toBe(10)
        ->and($row['series'])->toHaveCount(30)
        ->and($row['series'][CarbonImmutable::today()->subDays(2)->toDateString()])->toBeNull();
});

test('chute de ponte : signalée au-delà du seuil réglable, avec 3 jours de référence au moins', function () {
    $dropping = kpiLayingBatch([0 => 70, 1 => 90, 2 => 90, 3 => 90, 4 => 90]);
    $stable = kpiLayingBatch([0 => 85, 1 => 90, 2 => 90, 3 => 90]);
    kpiLayingBatch([0 => 10, 1 => 90, 2 => 90]); // 2 jours de référence seulement

    $alerts = kpis()->layingDrops(CarbonImmutable::today());
    expect($alerts)->toHaveCount(1)
        ->and($alerts[0]['batch']->id)->toBe($dropping->id)
        ->and($alerts[0]['rate'])->toBe(70.0)
        ->and($alerts[0]['average'])->toBe(90.0)
        ->and($alerts[0]['drop'])->toBe(22.2)
        ->and(collect($alerts)->pluck('batch.id'))->not->toContain($stable->id);

    app(AppSettingService::class)->setLayingDropThreshold(25);
    expect(kpis()->layingDrops(CarbonImmutable::today()))->toBe([]);
});

test('chute de ponte : sans collecte aujourd\'hui, le dernier jour collecté est hier', function () {
    kpiLayingBatch([1 => 60, 2 => 90, 3 => 90, 4 => 90]);

    expect(kpis()->layingDrops(CarbonImmutable::today()))->toHaveCount(1);
});

test('éclosions : en cours, prévues d\'ici 2 jours ou en retard', function () {
    $soon = Incubation::factory()->create(['expected_hatch_date' => CarbonImmutable::today()->addDays(2)->toDateString()]);
    $late = Incubation::factory()->create(['expected_hatch_date' => CarbonImmutable::yesterday()->toDateString(), 'status' => IncubationStatus::Candled, 'fertile_count' => 80]);
    Incubation::factory()->create(['expected_hatch_date' => CarbonImmutable::today()->addDays(3)->toDateString()]);
    Incubation::factory()->create(['expected_hatch_date' => CarbonImmutable::today()->toDateString(), 'status' => IncubationStatus::Hatched, 'hatched_count' => 50, 'hatch_date' => CarbonImmutable::today()->toDateString()]);

    expect(collect(kpis()->upcomingHatches(CarbonImmutable::today()))->pluck('id')->sort()->values()->all())
        ->toBe(collect([$soon->id, $late->id])->sort()->values()->all());
});

test('taux de fertilité et d\'éclosion des incubations terminées de la période', function () {
    Incubation::factory()->create(['eggs_set' => 100, 'fertile_count' => 80, 'hatched_count' => 60, 'status' => IncubationStatus::Hatched, 'hatch_date' => CarbonImmutable::today()->toDateString()]);
    Incubation::factory()->create(['eggs_set' => 50, 'fertile_count' => null, 'hatched_count' => 40, 'status' => IncubationStatus::Hatched, 'hatch_date' => CarbonImmutable::today()->toDateString()]);
    Incubation::factory()->create(['eggs_set' => 100, 'fertile_count' => 90, 'hatched_count' => 85, 'status' => IncubationStatus::Hatched, 'hatch_date' => CarbonImmutable::today()->subYears(2)->toDateString()]);

    $rates = kpis()->incubationRates(CarbonImmutable::today()->startOfYear(), CarbonImmutable::today());

    expect($rates['count'])->toBe(2)
        ->and($rates['fertility'])->toBe(80.0)          // 80 / 100 (seule l'incubation mirée)
        ->and($rates['hatch'])->toBe(76.9);             // (60 + 40) / (80 + 50)
});

test('intrants : alerte quand le stock atteint ou passe sous le seuil', function () {
    $low = InventoryItem::factory()->create(['alert_threshold' => '10']);
    $ok = InventoryItem::factory()->create(['alert_threshold' => '10']);
    $noThreshold = InventoryItem::factory()->create(['alert_threshold' => null]);
    $inactive = InventoryItem::factory()->create(['alert_threshold' => '10', 'is_active' => false]);
    app(InventoryService::class)->purchase($low->id, ['date' => CarbonImmutable::today(), 'quantity' => 10000, 'amount' => 5000, 'supplier_id' => null, 'notes' => null, 'attachment_path' => null]);
    app(InventoryService::class)->purchase($ok->id, ['date' => CarbonImmutable::today(), 'quantity' => 10001, 'amount' => 5000, 'supplier_id' => null, 'notes' => null, 'attachment_path' => null]);

    $ids = collect(kpis()->lowInventory())->pluck('item.id')->all();

    expect($ids)->toBe([$low->id])
        ->and($ids)->not->toContain($noThreshold->id)
        ->and($ids)->not->toContain($inactive->id);
});

test('finances : CA = recettes dues non annulées, encaissé à part, marge = CA − dépenses', function () {
    $category = ExpenseCategory::factory()->create();
    kpiRevenue(['amount' => 10000], ['amount' => 4000, 'method' => PaymentMethod::Cash, 'reference' => null]);
    $cancelled = kpiRevenue(['amount' => 99000]);
    app(RevenueService::class)->cancel($cancelled, 'Erreur');
    app(ExpenseService::class)->create(['expense_category_id' => $category->id, 'supplier_id' => null, 'date' => CarbonImmutable::today(), 'amount' => 3000, 'description' => 'Transport', 'target_type' => null, 'target_id' => null, 'attachment_path' => null]);

    $finance = kpis()->finance(CarbonImmutable::today());

    expect($finance['month'])->toBe(['due' => 10000, 'collected' => 4000, 'expenses' => 3000, 'margin' => 7000])
        ->and($finance['year']['due'])->toBe(10000)
        ->and($finance['receivable'])->toBe(6000)
        ->and($finance['monthly'])->toHaveCount(12)
        ->and($finance['monthly'][CarbonImmutable::today()->format('Y-m')])->toBe(['due' => 10000, 'collected' => 4000, 'expenses' => 3000]);
});

test('meilleurs clients de l\'année, par montant dû', function () {
    $big = Customer::factory()->create(['name' => 'Gros client']);
    $small = Customer::factory()->create(['name' => 'Petit client']);
    kpiRevenue(['customer_id' => $small->id, 'amount' => 1000]);
    kpiRevenue(['customer_id' => $big->id, 'amount' => 5000]);
    kpiRevenue(['customer_id' => $big->id, 'amount' => 5000]);

    expect(kpis()->finance(CarbonImmutable::today())['top_customers'])->toBe([
        ['customer' => 'Gros client', 'amount' => 10000, 'count' => 2],
        ['customer' => 'Petit client', 'amount' => 1000, 'count' => 1],
    ]);
});

test('marge par lot (recettes − dépenses − intrants consommés) et par cheptel (animaux et prix d\'achat compris)', function () {
    $batch = PoultryBatch::factory()->create();
    $category = ExpenseCategory::factory()->create();
    $item = InventoryItem::factory()->create();
    app(InventoryService::class)->purchase($item->id, ['date' => CarbonImmutable::today(), 'quantity' => 10000, 'amount' => 10000, 'supplier_id' => null, 'notes' => null, 'attachment_path' => null]);
    app(InventoryService::class)->consume($item->id, CarbonImmutable::today(), 2000, CostTargetType::PoultryBatch, $batch->id, null);
    app(ExpenseService::class)->create(['expense_category_id' => $category->id, 'supplier_id' => null, 'date' => CarbonImmutable::today(), 'amount' => 5000, 'description' => 'Vaccins', 'target_type' => CostTargetType::PoultryBatch, 'target_id' => $batch->id, 'attachment_path' => null]);
    kpiRevenue(['amount' => 20000, 'target_type' => CostTargetType::PoultryBatch, 'target_id' => $batch->id]);

    $herd = Herd::factory()->create();
    $animal = Animal::factory()->create(['herd_id' => $herd->id, 'purchase_price' => 250000]);
    kpiRevenue(['kind' => RevenueKind::Animal, 'animal_id' => $animal->id, 'amount' => 350000]);

    $margins = kpis()->margins(CarbonImmutable::today()->year);

    expect(collect($margins['batches'])->firstWhere('label', $batch->code))->toBe(['label' => $batch->code, 'active' => true, 'revenues' => 20000, 'costs' => 7000, 'chicks' => 0, 'margin' => 13000])
        ->and(collect($margins['herds'])->firstWhere('label', $herd->name))->toBe(['label' => $herd->name, 'active' => true, 'revenues' => 350000, 'costs' => 250000, 'margin' => 100000]);
});

test('ruminants : effectif par cheptel et sexe, naissances et sorties de la période', function () {
    $herd = Herd::factory()->create(['name' => 'Bovins A']);
    Animal::factory()->count(2)->create(['herd_id' => $herd->id]);
    Animal::factory()->male()->create(['herd_id' => $herd->id]);
    $sold = Animal::factory()->create(['herd_id' => $herd->id]);
    kpiRevenue(['kind' => RevenueKind::Animal, 'animal_id' => $sold->id]);

    $livestock = kpis()->livestock(CarbonImmutable::today()->startOfMonth(), CarbonImmutable::today()->endOfMonth());

    expect($livestock['herds'][0])->toMatchArray(['herd' => 'Bovins A', 'female' => 2, 'male' => 1, 'total' => 3])
        ->and($livestock['total'])->toBe(3)
        ->and($livestock['exits'])->toBe(['Vendu' => 1]);
});

test('pesées ignorées par les KPI financiers : sans recette ni coût, aucun cheptel listé', function () {
    $animal = Animal::factory()->create(['purchase_price' => null]);
    AnimalEvent::factory()->create(['animal_id' => $animal->id, 'type' => AnimalEventType::Weighing, 'value' => 300, 'date' => CarbonImmutable::today()->toDateString()]);

    expect(kpis()->margins(CarbonImmutable::today()->year)['herds'])->toBe([]);
});

test('reproducteurs : centre de coût hors marges ; coût du poussin reporté sur les lots issus d\'éclosion', function () {
    $year = CarbonImmutable::today()->year;
    $category = ExpenseCategory::factory()->create();
    $breeders = PoultryBatch::factory()->create(['purpose' => BatchPurpose::Breeding]);
    $species = $breeders->species_id;

    // Coûts 130 000, œufs de table vendus 10 000 : coût net 120 000 pour 2 000 poussins = 60 FCFA.
    app(ExpenseService::class)->create(['expense_category_id' => $category->id, 'supplier_id' => null, 'date' => CarbonImmutable::today(), 'amount' => 130000, 'description' => 'Aliment reproducteurs', 'target_type' => CostTargetType::PoultryBatch, 'target_id' => $breeders->id, 'attachment_path' => null]);
    kpiRevenue(['amount' => 10000, 'target_type' => CostTargetType::PoultryBatch, 'target_id' => $breeders->id]);
    Incubation::factory()->create(['species_id' => $species, 'eggs_set' => 2500, 'hatched_count' => 2000, 'status' => IncubationStatus::Hatched, 'hatch_date' => CarbonImmutable::today()->toDateString()]);

    $hatchedLot = PoultryBatch::factory()->create(['species_id' => $species, 'purpose' => BatchPurpose::Meat, 'origin' => BatchOrigin::Hatch, 'initial_count' => 1000, 'start_date' => CarbonImmutable::today()->toDateString()]);
    kpiRevenue(['amount' => 450000, 'target_type' => CostTargetType::PoultryBatch, 'target_id' => $hatchedLot->id]);
    $boughtLot = PoultryBatch::factory()->create(['species_id' => $species, 'purpose' => BatchPurpose::Meat, 'origin' => BatchOrigin::Purchase, 'start_date' => CarbonImmutable::today()->toDateString()]);
    kpiRevenue(['amount' => 5000, 'target_type' => CostTargetType::PoultryBatch, 'target_id' => $boughtLot->id]);

    $margins = kpis()->margins($year);
    $rows = collect($margins['batches']);

    expect($margins['breeding'])->toBe([['species' => $breeders->species->name, 'costs' => 130000, 'revenues' => 10000, 'net' => 120000, 'hatched' => 2000, 'unit' => 60]])
        ->and($rows->pluck('label'))->not->toContain($breeders->code)
        ->and($rows->firstWhere('label', $hatchedLot->code))->toMatchArray(['chicks' => 60000, 'margin' => 390000])
        ->and($rows->firstWhere('label', $boughtLot->code))->toMatchArray(['chicks' => 0, 'margin' => 5000]);
});

test('reproducteurs : coût net jamais négatif, coût du poussin inconnu sans éclosion', function () {
    $breeders = PoultryBatch::factory()->create(['purpose' => BatchPurpose::Breeding]);
    kpiRevenue(['amount' => 10000, 'target_type' => CostTargetType::PoultryBatch, 'target_id' => $breeders->id]);

    expect(kpis()->margins(CarbonImmutable::today()->year)['breeding'][0])->toMatchArray(['net' => 0, 'hatched' => 0, 'unit' => null]);
});

test('coût des poussins d\'un lot : pas d\'arrondi intermédiaire du coût unitaire', function () {
    $category = ExpenseCategory::factory()->create();
    $breeders = PoultryBatch::factory()->create(['purpose' => BatchPurpose::Breeding]);
    $species = $breeders->species_id;

    // 1 000 FCFA pour 3 poussins : 333,33 FCFA chacun (affiché 333), 3 000 poussins = 1 000 000 FCFA.
    app(ExpenseService::class)->create(['expense_category_id' => $category->id, 'supplier_id' => null, 'date' => CarbonImmutable::today(), 'amount' => 1000, 'description' => 'Aliment', 'target_type' => CostTargetType::PoultryBatch, 'target_id' => $breeders->id, 'attachment_path' => null]);
    Incubation::factory()->create(['species_id' => $species, 'eggs_set' => 10, 'hatched_count' => 3, 'status' => IncubationStatus::Hatched, 'hatch_date' => CarbonImmutable::today()->toDateString()]);
    $lot = PoultryBatch::factory()->create(['species_id' => $species, 'purpose' => BatchPurpose::Meat, 'origin' => BatchOrigin::Hatch, 'initial_count' => 3000, 'start_date' => CarbonImmutable::today()->toDateString()]);

    $margins = kpis()->margins(CarbonImmutable::today()->year);

    expect($margins['breeding'][0]['unit'])->toBe(333)
        ->and(collect($margins['batches'])->firstWhere('label', $lot->code)['chicks'])->toBe(1000000);
});
