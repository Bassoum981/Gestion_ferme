<?php

use App\Enums\AnimalStatus;
use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Livewire\Sales\CustomerIndex;
use App\Livewire\Sales\SaleIndex;
use App\Livewire\Sales\SaleShow;
use App\Livewire\Settings\FarmSettingsManager;
use App\Models\Animal;
use App\Models\Customer;
use App\Models\FarmSetting;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Policies\CustomerPolicy;
use App\Policies\FarmSettingPolicy;
use App\Policies\SalePolicy;
use App\Services\FarmSettingService;
use App\Services\ProductStockService;
use App\Services\SaleService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

function saleableProduct(int $price = 2500, int $units = 10): Product
{
    $product = Product::factory()->create(['default_price' => $price]);
    app(ProductStockService::class)->adjust($product->id, CarbonImmutable::today(), $units, 'Stock initial');

    return $product;
}

/**
 * Vente confirmée de $quantity unités d'un produit à 2 500 FCFA.
 */
function confirmedSale(int $quantity = 2): Sale
{
    $product = saleableProduct();
    $sale = app(SaleService::class)->createDraft(null, CarbonImmutable::today(), null);
    app(SaleService::class)->addProduct($sale, $product->id, $quantity);

    return app(SaleService::class)->confirm($sale);
}

test('les policies des ventes sont enregistrées', function () {
    expect(Gate::getPolicyFor(Sale::class))->toBeInstanceOf(SalePolicy::class)
        ->and(Gate::getPolicyFor(Customer::class))->toBeInstanceOf(CustomerPolicy::class)
        ->and(Gate::getPolicyFor(FarmSetting::class))->toBeInstanceOf(FarmSettingPolicy::class);
});

test('ventes et clients : admin et vendeur, jamais l\'ouvrier', function () {
    $this->actingAs(User::factory()->admin()->create());
    $sale = confirmedSale();

    foreach (['admin', 'seller'] as $role) {
        $this->actingAs(User::factory()->{$role}()->create());
        $this->get(route('sales.index'))->assertOk();
        $this->get(route('sales.customers'))->assertOk();
        $this->get(route('sales.show', $sale->id))->assertOk();
    }

    $this->actingAs(User::factory()->worker()->create());
    $this->get(route('sales.index'))->assertForbidden();
    $this->get(route('sales.show', $sale->id))->assertForbidden();
    $this->get(route('sales.invoice', $sale->id))->assertForbidden();
});

test('le vendeur crée un brouillon, ajoute un produit, remise motivée, confirme', function () {
    $product = saleableProduct(2500, 10);
    $customer = Customer::factory()->create();
    $this->actingAs(User::factory()->seller()->create());

    Livewire::test(SaleIndex::class)
        ->call('create')
        ->set('form.customer_id', $customer->id)
        ->call('store')
        ->assertHasNoErrors()
        ->assertRedirect();

    $sale = Sale::sole();
    Livewire::test(SaleShow::class, ['sale' => $sale->id])
        ->set('productId', $product->id)
        ->set('productQuantity', '4')
        ->call('addProduct')
        ->assertHasNoErrors()
        ->set('discountAmount', '1000')
        ->call('saveDiscount')
        ->assertHasErrors(['discountReason' => 'required'])
        ->set('discountReason', 'Client fidèle')
        ->call('saveDiscount')
        ->assertHasNoErrors()
        ->call('confirm')
        ->assertHasNoErrors()
        ->assertSee('9 000 FCFA');

    $sale->refresh();
    expect($sale->status)->toBe(SaleStatus::Confirmed)
        ->and($sale->total_amount)->toBe(9000)
        ->and(app(ProductStockService::class)->stock($product->id))->toBe(6);
});

test('stock insuffisant : erreur affichée à la confirmation, vente restée en brouillon', function () {
    $product = saleableProduct(2500, 1);
    $this->actingAs(User::factory()->seller()->create());
    $sale = app(SaleService::class)->createDraft(null, CarbonImmutable::today(), null);
    app(SaleService::class)->addProduct($sale, $product->id, 3);

    Livewire::test(SaleShow::class, ['sale' => $sale->id])
        ->call('confirm')
        ->assertHasErrors(['confirm']);

    expect($sale->fresh()->status)->toBe(SaleStatus::Draft);
});

test('animaux : réservés à l\'admin ; le vendeur ne peut ni en ajouter ni en modifier le prix', function () {
    $animal = Animal::factory()->create(['purchase_date' => CarbonImmutable::today()->subYear()->toDateString(), 'purchase_price' => 987654]);
    $this->actingAs(User::factory()->seller()->create());
    $sale = app(SaleService::class)->createDraft(null, CarbonImmutable::today(), null);

    Livewire::test(SaleShow::class, ['sale' => $sale->id])
        ->assertDontSee($animal->tag_number)
        ->assertDontSee('987 654')
        ->set('animalId', $animal->id)
        ->set('animalPrice', '100000')
        ->call('addAnimal')
        ->assertForbidden();

    $this->actingAs(User::factory()->admin()->create());
    Livewire::test(SaleShow::class, ['sale' => $sale->id])
        ->set('animalId', $animal->id)
        ->set('animalPrice', '300000')
        ->call('addAnimal')
        ->assertHasNoErrors()
        ->call('confirm')
        ->assertHasNoErrors();

    expect($animal->fresh()->status)->toBe(AnimalStatus::Sold)
        ->and($sale->fresh()->total_amount)->toBe(300000);

    $draft = app(SaleService::class)->createDraft(null, CarbonImmutable::today(), null);
    app(SaleService::class)->addAnimal($draft, Animal::factory()->create(['purchase_date' => CarbonImmutable::today()->subYear()->toDateString()])->id, 5000);
    $this->actingAs(User::factory()->seller()->create());
    $itemId = $draft->fresh('items')->items->first()->id;
    Livewire::test(SaleShow::class, ['sale' => $draft->id])
        ->set("lineValues.{$itemId}", '1')
        ->call('updateItem', $itemId)
        ->assertForbidden();
});

test('une ligne d\'une autre vente est refusée (404)', function () {
    $this->actingAs(User::factory()->admin()->create());
    $product = saleableProduct();
    $other = app(SaleService::class)->createDraft(null, CarbonImmutable::today(), null);
    app(SaleService::class)->addProduct($other, $product->id, 1);
    $sale = app(SaleService::class)->createDraft(null, CarbonImmutable::today(), null);

    Livewire::test(SaleShow::class, ['sale' => $sale->id])
        ->call('removeItem', $other->fresh('items')->items->first()->id)
        ->assertNotFound();

    expect(fn () => Livewire::test(SaleShow::class, ['sale' => $sale->id])->set('saleId', $other->id))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});

test('encaissement partiel par le vendeur, plafonné ; suppression de paiement réservée à l\'admin', function () {
    $this->actingAs(User::factory()->admin()->create());
    $sale = confirmedSale(2); // 5 000 FCFA
    $this->actingAs(User::factory()->seller()->create());

    Livewire::test(SaleShow::class, ['sale' => $sale->id])
        ->call('openPayment')
        ->assertSet('payment.amount', 5000)
        ->set('payment.amount', '6000')
        ->call('savePayment')
        ->assertHasErrors(['payment.amount'])
        ->set('payment.amount', '2000')
        ->set('payment.method', 'orange_money')
        ->call('savePayment')
        ->assertHasNoErrors()
        ->assertSee('3 000 FCFA');

    $payment = Payment::sole();
    Livewire::test(SaleShow::class, ['sale' => $sale->id])->call('deletePayment', $payment->id)->assertForbidden();

    $this->actingAs(User::factory()->admin()->create());
    Livewire::test(SaleShow::class, ['sale' => $sale->id])->call('deletePayment', $payment->id)->assertHasNoErrors();
    expect($sale->fresh()->paid_amount)->toBe(0);
});

test('annulation : admin seulement, motif obligatoire', function () {
    $this->actingAs(User::factory()->admin()->create());
    $sale = confirmedSale();

    $this->actingAs(User::factory()->seller()->create());
    Livewire::test(SaleShow::class, ['sale' => $sale->id])->call('openCancel')->assertForbidden();

    $this->actingAs(User::factory()->admin()->create());
    Livewire::test(SaleShow::class, ['sale' => $sale->id])
        ->call('openCancel')
        ->call('cancel')
        ->assertHasErrors(['cancelReason' => 'required'])
        ->set('cancelReason', 'Erreur de saisie')
        ->call('cancel')
        ->assertHasNoErrors();

    expect($sale->fresh()->status)->toBe(SaleStatus::Cancelled);
});

test('facture PDF : vente confirmée seulement, mentions de la ferme', function () {
    $this->actingAs(User::factory()->admin()->create());
    app(FarmSettingService::class)->update(['farm_name' => 'Ferme Bassoum', 'address' => 'Bamako', 'phone' => null, 'email' => null, 'tax_id' => 'NIF-123', 'trade_register' => null, 'invoice_footer' => null]);
    $sale = confirmedSale();
    $draft = app(SaleService::class)->createDraft(null, CarbonImmutable::today(), null);

    $this->get(route('sales.invoice', $sale->id))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->get(route('sales.invoice', $draft->id))->assertNotFound();
});

test('liste : filtre « non soldées » et créances', function () {
    $this->actingAs(User::factory()->admin()->create());
    $unpaid = confirmedSale(2);
    $paid = confirmedSale(1);
    app(SaleService::class)->recordPayment($paid, CarbonImmutable::today(), 2500, PaymentMethod::Cash, null);

    $component = Livewire::withQueryParams(['filtre' => 'impayees'])->test(SaleIndex::class)
        ->assertSet('receivable', 5000);

    expect($component->instance()->sales->modelKeys())->toBe([$unpaid->id]);
});

test('clients : création, créance affichée, archivage refusé avec ventes', function () {
    $this->actingAs(User::factory()->seller()->create());

    Livewire::test(CustomerIndex::class)
        ->call('create')
        ->set('form.name', 'Restaurant Le Djoliba')
        ->set('form.type', 'restaurant')
        ->call('save')
        ->assertHasNoErrors();

    $customer = Customer::sole();
    $sale = app(SaleService::class)->createDraft($customer->id, CarbonImmutable::today(), null);
    app(SaleService::class)->addProduct($sale, saleableProduct()->id, 2);
    app(SaleService::class)->confirm($sale);

    Livewire::test(CustomerIndex::class)
        ->assertSee('Doit 5 000 FCFA')
        ->call('archive', $customer->id)
        ->assertDispatched('notify', type: 'error');
});

test('réglages de la ferme : admin seulement', function () {
    $this->actingAs(User::factory()->seller()->create());
    $this->get(route('settings.farm'))->assertForbidden();

    $this->actingAs(User::factory()->admin()->create());
    Livewire::test(FarmSettingsManager::class)
        ->set('form.tax_id', 'NIF-0042')
        ->set('form.email', 'pas-un-email')
        ->call('save')
        ->assertHasErrors(['form.email'])
        ->set('form.email', '')
        ->call('save')
        ->assertHasNoErrors();

    expect(FarmSetting::sole()->tax_id)->toBe('NIF-0042');
});
