<?php

use App\Enums\AnimalStatus;
use App\Enums\CostTargetType;
use App\Enums\EggMovementType;
use App\Enums\PaymentMethod;
use App\Enums\ProductType;
use App\Enums\RevenueKind;
use App\Exceptions\Domain\EntityInUseException;
use App\Exceptions\Domain\RevenueRuleException;
use App\Models\Animal;
use App\Models\Customer;
use App\Models\EggStockMovement;
use App\Models\Herd;
use App\Models\Packaging;
use App\Models\PoultryBatch;
use App\Models\Product;
use App\Models\Revenue;
use App\Models\User;
use App\Repositories\Contracts\AnimalRepositoryInterface;
use App\Services\CustomerService;
use App\Services\EggStockService;
use App\Services\HerdService;
use App\Services\ProductService;
use App\Services\RevenueService;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

function revenues(): RevenueService
{
    return app(RevenueService::class);
}

/**
 * Barquette de $unit œufs à 1 500 FCFA, avec $eggs œufs en vrac pour l'espèce.
 */
function eggTray(int $unit = 30, int $eggs = 100): Product
{
    $product = Product::factory()->create([
        'type' => ProductType::Eggs,
        'packaging_id' => Packaging::factory()->create(['unit_quantity' => $unit])->id,
    ]);

    if ($eggs > 0) {
        app(EggStockService::class)->adjust($product->species_id, CarbonImmutable::today(), $eggs, 'Stock initial');
    }

    return $product;
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array{date: CarbonImmutable, customer_id: ?int, kind: RevenueKind, product_id: ?int, quantity: ?int, animal_id: ?int, label: ?string, amount: int, description: ?string, target_type: ?CostTargetType, target_id: ?int}
 */
function revenueData(array $overrides = []): array
{
    return array_merge([
        'date' => CarbonImmutable::today(),
        'customer_id' => null,
        'kind' => RevenueKind::Other,
        'product_id' => null,
        'quantity' => null,
        'animal_id' => null,
        'label' => 'Vente de fumier',
        'amount' => 10000,
        'description' => null,
        'target_type' => null,
        'target_id' => null,
    ], $overrides);
}

test('recette « autre » : numéro séquentiel par année, libellé obligatoire, montant > 0, pas de date future', function () {
    $first = revenues()->create(revenueData());
    $second = revenues()->create(revenueData(['date' => CarbonImmutable::today()]));

    $year = CarbonImmutable::today()->year;
    expect($first->number)->toBe("REC-{$year}-00001")
        ->and($second->number)->toBe("REC-{$year}-00002")
        ->and($first->label)->toBe('Vente de fumier')
        ->and(fn () => revenues()->create(revenueData(['label' => '  '])))->toThrow(RevenueRuleException::class, 'libellé')
        ->and(fn () => revenues()->create(revenueData(['amount' => 0])))->toThrow(RevenueRuleException::class)
        ->and(fn () => revenues()->create(revenueData(['date' => CarbonImmutable::tomorrow()])))->toThrow(RevenueRuleException::class, 'futur')
        ->and(Revenue::count())->toBe(2);
});

test('recette d\'œufs : barquettes × contenance sortent du vrac ; refus si le stock est insuffisant', function () {
    $tray = eggTray(unit: 30, eggs: 100);

    $revenue = revenues()->create(revenueData(['kind' => RevenueKind::Product, 'product_id' => $tray->id, 'quantity' => 3, 'amount' => 4500]));

    $movement = EggStockMovement::query()->where('source_type', 'revenue')->sole();
    expect(app(EggStockService::class)->stock($tray->species_id))->toBe(10)
        ->and($movement->type)->toBe(EggMovementType::Sale)
        ->and($movement->quantity)->toBe(-90)
        ->and($revenue->label)->toBe($tray->label())
        ->and(fn () => revenues()->create(revenueData(['kind' => RevenueKind::Product, 'product_id' => $tray->id, 'quantity' => 1, 'amount' => 1500])))
        ->toThrow(RevenueRuleException::class, '10 en vrac, 30 nécessaires')
        ->and(Revenue::count())->toBe(1);
});

test('recette de viande : aucun stock requis, montant libre (prix du catalogue indicatif)', function () {
    $meat = Product::factory()->create(['type' => ProductType::Meat, 'default_price' => 0]);

    $revenue = revenues()->create(revenueData(['kind' => RevenueKind::Product, 'product_id' => $meat->id, 'quantity' => 4, 'amount' => 18000]));

    expect($revenue->amount)->toBe(18000)
        ->and(EggStockMovement::query()->where('source_type', 'revenue')->exists())->toBeFalse()
        ->and(fn () => revenues()->create(revenueData(['kind' => RevenueKind::Product, 'product_id' => $meat->id, 'quantity' => 0])))->toThrow(RevenueRuleException::class);
});

test('produit désactivé : refusé', function () {
    $product = Product::factory()->create(['type' => ProductType::Meat, 'is_active' => false]);

    expect(fn () => revenues()->create(revenueData(['kind' => RevenueKind::Product, 'product_id' => $product->id, 'quantity' => 1])))
        ->toThrow(RevenueRuleException::class, "n'est plus vendu");
});

test('vente d\'un animal : vendu à la date de la recette, imputé à l\'animal, plus vendable ensuite', function () {
    $animal = Animal::factory()->create();

    $revenue = revenues()->create(revenueData(['kind' => RevenueKind::Animal, 'animal_id' => $animal->id, 'amount' => 350000]));

    $animal->refresh();
    expect($animal->status)->toBe(AnimalStatus::Sold)
        ->and($animal->exit_date?->toDateString())->toBe(CarbonImmutable::today()->toDateString())
        ->and($revenue->target_type)->toBe('animal')
        ->and($revenue->target_id)->toBe($animal->id)
        ->and(fn () => revenues()->create(revenueData(['kind' => RevenueKind::Animal, 'animal_id' => $animal->id])))->toThrow(RevenueRuleException::class, "n'est plus présent");
});

test('vente d\'un animal avant son arrivée à la ferme : refusée', function () {
    $animal = Animal::factory()->create(['purchase_date' => CarbonImmutable::today()->toDateString()]);

    expect(fn () => revenues()->create(revenueData(['kind' => RevenueKind::Animal, 'animal_id' => $animal->id, 'date' => CarbonImmutable::yesterday()])))
        ->toThrow(RevenueRuleException::class, 'précède')
        ->and($animal->refresh()->status)->toBe(AnimalStatus::Active);
});

test('imputation : lot ou cheptel seulement', function () {
    $batch = PoultryBatch::factory()->create();
    $animal = Animal::factory()->create();

    $revenue = revenues()->create(revenueData(['target_type' => CostTargetType::PoultryBatch, 'target_id' => $batch->id]));

    expect($revenue->target_type)->toBe('poultry_batch')
        ->and(fn () => revenues()->create(revenueData(['target_type' => CostTargetType::Animal, 'target_id' => $animal->id])))->toThrow(RevenueRuleException::class, 'lot de volailles ou à un cheptel');
});

test('encaissements partiels plafonnés au reste dû ; encaissement à la saisie ; statut calculé', function () {
    $revenue = revenues()->create(revenueData(['amount' => 10000]), ['amount' => 4000, 'method' => PaymentMethod::OrangeMoney, 'reference' => 'OM-1']);

    expect($revenue->refresh()->paid_amount)->toBe(4000)
        ->and($revenue->remainingAmount())->toBe(6000)
        ->and($revenue->payments()->sole()->date->toDateString())->toBe(CarbonImmutable::today()->toDateString());

    revenues()->recordPayment($revenue, CarbonImmutable::today(), 6000, PaymentMethod::Cash, null);
    expect($revenue->refresh()->paymentStatus()->value)->toBe('paid')
        ->and(fn () => revenues()->recordPayment($revenue, CarbonImmutable::today(), 1, PaymentMethod::Cash, null))->toThrow(RevenueRuleException::class, 'reste dû')
        ->and(fn () => revenues()->create(revenueData(['amount' => 1000]), ['amount' => 2000, 'method' => PaymentMethod::Cash, 'reference' => null]))->toThrow(RevenueRuleException::class);
});

test('encaissement antérieur à la recette : refusé ; suppression d\'un encaissement : recalcul', function () {
    $revenue = revenues()->create(revenueData(['amount' => 10000]));

    expect(fn () => revenues()->recordPayment($revenue, CarbonImmutable::yesterday(), 1000, PaymentMethod::Cash, null))
        ->toThrow(RevenueRuleException::class, 'précéder');

    $payment = revenues()->recordPayment($revenue, CarbonImmutable::today(), 3000, PaymentMethod::Cash, null);
    revenues()->deletePayment($payment);

    expect($revenue->refresh()->paid_amount)->toBe(0);
});

test('correction : montant jamais sous l\'encaissé, objet figé, libellé et imputation modifiables', function () {
    $herd = Herd::factory()->create();
    $revenue = revenues()->create(revenueData(['amount' => 10000]), ['amount' => 5000, 'method' => PaymentMethod::Cash, 'reference' => null]);

    $update = ['customer_id' => null, 'amount' => 4000, 'label' => 'Vente de fumier', 'description' => null, 'target_type' => null, 'target_id' => null];
    expect(fn () => revenues()->update($revenue, $update))->toThrow(RevenueRuleException::class, 'inférieur');

    revenues()->update($revenue, ['amount' => 12000, 'label' => 'Fumier (3 charrettes)', 'target_type' => CostTargetType::Herd, 'target_id' => $herd->id] + $update);

    $revenue->refresh();
    expect($revenue->amount)->toBe(12000)
        ->and($revenue->label)->toBe('Fumier (3 charrettes)')
        ->and($revenue->target_type)->toBe('herd');
});

test('annulation : motif obligatoire, refusée avec encaissements ; remet les œufs en vrac et réactive l\'animal', function () {
    $tray = eggTray(unit: 30, eggs: 60);
    $eggRevenue = revenues()->create(revenueData(['kind' => RevenueKind::Product, 'product_id' => $tray->id, 'quantity' => 2, 'amount' => 3000]));
    $animal = Animal::factory()->create();
    $animalRevenue = revenues()->create(revenueData(['kind' => RevenueKind::Animal, 'animal_id' => $animal->id]), ['amount' => 1000, 'method' => PaymentMethod::Cash, 'reference' => null]);

    expect(fn () => revenues()->cancel($eggRevenue, ' '))->toThrow(RevenueRuleException::class, 'motif')
        ->and(fn () => revenues()->cancel($animalRevenue, 'Erreur'))->toThrow(RevenueRuleException::class, 'encaissements');

    revenues()->cancel($eggRevenue, 'Commande annulée');
    revenues()->deletePayment($animalRevenue->payments()->sole());
    revenues()->cancel($animalRevenue, 'Client désisté');

    $restock = EggStockMovement::query()->where('source_type', 'revenue')->where('source_id', $eggRevenue->id)->latest('id')->first();

    expect(app(EggStockService::class)->stock($tray->species_id))->toBe(60)
        ->and($restock->type)->toBe(EggMovementType::Adjustment)
        ->and($restock->quantity)->toBe(60)
        ->and($restock->reason)->toBe("Annulation {$eggRevenue->number} : Commande annulée")
        ->and($eggRevenue->refresh()->isCancelled())->toBeTrue()
        ->and($eggRevenue->remainingAmount())->toBe(0)
        ->and($animal->refresh()->status)->toBe(AnimalStatus::Active)
        ->and($animal->exit_date)->toBeNull()
        ->and(fn () => revenues()->recordPayment($eggRevenue, CarbonImmutable::today(), 100, PaymentMethod::Cash, null))->toThrow(RevenueRuleException::class, 'annulée')
        ->and(fn () => revenues()->cancel($eggRevenue, 'Encore'))->toThrow(RevenueRuleException::class, 'annulée');
});

test('archivage refusé : client, produit, animal et cheptel cités par une recette', function () {
    $customer = Customer::factory()->create();
    $meat = Product::factory()->create(['type' => ProductType::Meat]);
    $herd = Herd::factory()->create();
    $animal = Animal::factory()->create();

    revenues()->create(revenueData(['customer_id' => $customer->id, 'kind' => RevenueKind::Product, 'product_id' => $meat->id, 'quantity' => 1, 'target_type' => CostTargetType::Herd, 'target_id' => $herd->id]));
    $sold = revenues()->create(revenueData(['kind' => RevenueKind::Animal, 'animal_id' => $animal->id]));
    revenues()->cancel($sold, 'Erreur');

    expect(fn () => app(CustomerService::class)->archive($customer))->toThrow(EntityInUseException::class)
        ->and(fn () => app(ProductService::class)->archive($meat))->toThrow(EntityInUseException::class)
        ->and(fn () => app(HerdService::class)->archive($herd))->toThrow(EntityInUseException::class)
        ->and(app(AnimalRepositoryInterface::class)->hasCosts($animal->refresh()))->toBeTrue();
});
