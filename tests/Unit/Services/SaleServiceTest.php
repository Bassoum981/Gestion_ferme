<?php

use App\Enums\AnimalStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ProductMovementType;
use App\Enums\SaleStatus;
use App\Exceptions\Domain\EntityInUseException;
use App\Exceptions\Domain\SaleRuleException;
use App\Models\Animal;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductStockMovement;
use App\Models\Sale;
use App\Models\User;
use App\Services\CustomerService;
use App\Services\ProductService;
use App\Services\ProductStockService;
use App\Services\SaleService;
use Carbon\CarbonImmutable;

function sales(): SaleService
{
    return app(SaleService::class);
}

/**
 * Produit à $price FCFA avec $units unités en stock.
 */
function sellableProduct(int $price = 1500, int $units = 20): Product
{
    $product = Product::factory()->create(['default_price' => $price]);
    if ($units > 0) {
        app(ProductStockService::class)->adjust($product->id, CarbonImmutable::today(), $units, 'Stock initial');
    }

    return $product;
}

function draft(?Customer $customer = null): Sale
{
    return sales()->createDraft($customer?->id, CarbonImmutable::today(), null);
}

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

test('lignes produit au prix du catalogue, fusionnées ; remise et totaux', function () {
    $product = sellableProduct(1500);
    $sale = draft();

    sales()->addProduct($sale, $product->id, 2);
    sales()->addProduct($sale, $product->id, 3);
    sales()->setDiscount($sale, 500, 'Client fidèle');

    $sale = $sale->fresh('items');
    expect($sale->items)->toHaveCount(1)
        ->and($sale->items->first()->quantity)->toBe(5)
        ->and($sale->subtotal_amount)->toBe(7500)
        ->and($sale->discount_amount)->toBe(500)
        ->and($sale->total_amount)->toBe(7000);
});

test('remise : motif obligatoire, jamais au-delà du sous-total, plafonnée si une ligne est retirée', function () {
    $product = sellableProduct(1000);
    $other = sellableProduct(4000);
    $sale = draft();
    sales()->addProduct($sale, $product->id, 1);
    sales()->addProduct($sale, $other->id, 1);

    expect(fn () => sales()->setDiscount($sale, 100, ' '))->toThrow(SaleRuleException::class, 'motif')
        ->and(fn () => sales()->setDiscount($sale, 5001, 'Geste'))->toThrow(SaleRuleException::class);

    sales()->setDiscount($sale, 3000, 'Geste');
    sales()->removeItem($sale->fresh('items')->items->firstWhere('sellable_id', $other->id));

    expect($sale->fresh()->discount_amount)->toBe(1000)
        ->and($sale->fresh()->total_amount)->toBe(0);
});

test('confirmation : prix recalculé depuis le catalogue, stock sorti, numéro séquentiel', function () {
    $product = sellableProduct(1500, 10);
    $first = draft();
    sales()->addProduct($first, $product->id, 4);
    $product->update(['default_price' => 2000]); // le prix change avant confirmation

    sales()->confirm($first);
    $second = draft();
    sales()->addProduct($second, $product->id, 1);
    sales()->confirm($second);

    $first = $first->fresh('items');
    $year = CarbonImmutable::today()->year;
    expect($first->status)->toBe(SaleStatus::Confirmed)
        ->and($first->number)->toBe("VTE-{$year}-00001")
        ->and($second->fresh()->number)->toBe("VTE-{$year}-00002")
        ->and($first->items->first()->unit_price)->toBe(2000)
        ->and($first->total_amount)->toBe(8000)
        ->and(app(ProductStockService::class)->stock($product->id))->toBe(5)
        ->and(ProductStockMovement::where('type', ProductMovementType::Sale)->where('source_id', $first->id)->sole()->quantity)->toBe(-4);
});

test('confirmation refusée : vente vide, stock insuffisant, prix non renseigné ; rien n\'est sorti', function () {
    expect(fn () => sales()->confirm(draft()))->toThrow(SaleRuleException::class, 'au moins une ligne');

    $product = sellableProduct(1500, 2);
    $sale = draft();
    sales()->addProduct($sale, $product->id, 3);
    expect(fn () => sales()->confirm($sale))->toThrow(SaleRuleException::class, '2 disponible(s), 3 demandé(s)')
        ->and($sale->fresh()->status)->toBe(SaleStatus::Draft)
        ->and($sale->fresh()->number)->toBeNull();

    $free = sellableProduct(0, 5);
    $sale = draft();
    sales()->addProduct($sale, $free->id, 1);
    expect(fn () => sales()->confirm($sale))->toThrow(SaleRuleException::class, 'pas renseigné')
        ->and(app(ProductStockService::class)->stock($free->id))->toBe(5);
});

test('vente d\'un animal : prix saisi, animal vendu à la confirmation, plus vendable ensuite', function () {
    $animal = Animal::factory()->create(['purchase_date' => CarbonImmutable::today()->subYear()->toDateString()]);
    $sale = draft();

    expect(fn () => sales()->addAnimal($sale, $animal->id, 0))->toThrow(SaleRuleException::class);
    sales()->addAnimal($sale, $animal->id, 350000);
    expect(fn () => sales()->addAnimal($sale, $animal->id, 350000))->toThrow(SaleRuleException::class, 'déjà');

    sales()->confirm($sale);
    $animal->refresh();

    expect($animal->status)->toBe(AnimalStatus::Sold)
        ->and($animal->exit_date->toDateString())->toBe(CarbonImmutable::today()->toDateString())
        ->and($sale->fresh()->total_amount)->toBe(350000)
        ->and(fn () => sales()->addAnimal(draft(), $animal->id, 1000))->toThrow(SaleRuleException::class, "n'est plus présent");
});

test('un brouillon confirmé ne se modifie plus', function () {
    $product = sellableProduct();
    $sale = draft();
    sales()->addProduct($sale, $product->id, 1);
    sales()->confirm($sale);

    expect(fn () => sales()->addProduct($sale, $product->id, 1))->toThrow(SaleRuleException::class)
        ->and(fn () => sales()->setDiscount($sale, 0, null))->toThrow(SaleRuleException::class)
        ->and(fn () => sales()->deleteDraft($sale))->toThrow(SaleRuleException::class)
        ->and(fn () => sales()->confirm($sale))->toThrow(SaleRuleException::class);
});

test('paiements partiels : statut calculé, jamais au-delà du reste, pas avant la vente', function () {
    $product = sellableProduct(1000);
    $sale = draft();
    sales()->addProduct($sale, $product->id, 10);

    expect(fn () => sales()->recordPayment($sale, CarbonImmutable::today(), 100, PaymentMethod::Cash, null))->toThrow(SaleRuleException::class, 'pas confirmée');

    sales()->confirm($sale);
    expect($sale->fresh()->paymentStatus())->toBe(PaymentStatus::Unpaid);

    sales()->recordPayment($sale, CarbonImmutable::today(), 4000, PaymentMethod::OrangeMoney, 'OM-123');
    expect($sale->fresh()->paymentStatus())->toBe(PaymentStatus::Partial)
        ->and($sale->fresh()->remainingAmount())->toBe(6000)
        ->and(fn () => sales()->recordPayment($sale, CarbonImmutable::today(), 6001, PaymentMethod::Cash, null))->toThrow(SaleRuleException::class, '6 000')
        ->and(fn () => sales()->recordPayment($sale, CarbonImmutable::yesterday(), 10, PaymentMethod::Cash, null))->toThrow(SaleRuleException::class, 'précéder');

    $last = sales()->recordPayment($sale, CarbonImmutable::today(), 6000, PaymentMethod::Cash, null);
    expect($sale->fresh()->paymentStatus())->toBe(PaymentStatus::Paid);

    sales()->deletePayment($last);
    expect($sale->fresh()->paid_amount)->toBe(4000);
});

test('annulation : refusée avec paiements ; remet le stock et réactive l\'animal', function () {
    $product = sellableProduct(1000, 10);
    $animal = Animal::factory()->create(['purchase_date' => CarbonImmutable::today()->subYear()->toDateString()]);
    $sale = draft();
    sales()->addProduct($sale, $product->id, 4);
    sales()->addAnimal($sale, $animal->id, 200000);
    sales()->confirm($sale);
    $payment = sales()->recordPayment($sale, CarbonImmutable::today(), 1000, PaymentMethod::Cash, null);

    expect(fn () => sales()->cancel($sale, 'Erreur'))->toThrow(SaleRuleException::class, 'paiements')
        ->and(fn () => sales()->cancel($sale, ''))->toThrow(SaleRuleException::class, 'motif');

    sales()->deletePayment($payment);
    sales()->cancel($sale, 'Client parti');

    expect($sale->fresh()->status)->toBe(SaleStatus::Cancelled)
        ->and($sale->fresh()->number)->not->toBeNull()
        ->and(app(ProductStockService::class)->stock($product->id))->toBe(10)
        ->and($animal->fresh()->status)->toBe(AnimalStatus::Active)
        ->and($animal->fresh()->exit_date)->toBeNull()
        ->and($sale->fresh()->remainingAmount())->toBe(0);
});

test('client avec ventes et produit vendu : archivage refusé', function () {
    $customer = Customer::factory()->create();
    $product = sellableProduct();
    $sale = draft($customer);
    sales()->addProduct($sale, $product->id, 1);

    expect(fn () => app(CustomerService::class)->archive($customer))->toThrow(EntityInUseException::class);

    $unused = Product::factory()->create();
    app(ProductService::class)->archive($unused);
    expect($unused->fresh()->trashed())->toBeTrue();
});

test('date future et produit inactif refusés', function () {
    $product = sellableProduct();
    $product->update(['is_active' => false]);

    expect(fn () => sales()->createDraft(null, CarbonImmutable::tomorrow(), null))->toThrow(SaleRuleException::class)
        ->and(fn () => sales()->addProduct(draft(), $product->id, 1))->toThrow(SaleRuleException::class, "n'est plus en vente");
});
