<?php

use App\Enums\ProductMovementType;
use App\Livewire\Production\ProductStockIndex;
use App\Models\Product;
use App\Models\ProductStockMovement;
use App\Models\User;
use App\Services\ProductStockService;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

function stockedProduct(int $units = 10): Product
{
    $product = Product::factory()->create(['default_price' => 987654]);
    app(ProductStockService::class)->adjust($product->id, CarbonImmutable::today(), $units, 'Stock initial');

    return $product;
}

test('le stock est visible des trois rôles, sans aucun prix', function (string $role) {
    $product = stockedProduct(12);
    $this->actingAs(User::factory()->{$role}()->create());

    $this->get(route('production.stock'))
        ->assertOk()
        ->assertSee($product->label())
        ->assertDontSee('987 654')
        ->assertDontSee('987654');
})->with(['admin', 'worker', 'seller']);

test('le vendeur ne voit pas l\'onglet Production', function () {
    stockedProduct();
    $this->actingAs(User::factory()->seller()->create());

    $this->get(route('production.stock'))->assertOk()->assertDontSee(route('production.index'));
});

test('l\'ouvrier enregistre une perte, sans dépasser le stock', function () {
    $product = stockedProduct(5);
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(ProductStockIndex::class)
        ->call('newEntry', 'loss')
        ->set('form.product_id', $product->id)
        ->set('form.quantity', '6')
        ->call('save')
        ->assertHasErrors(['form.quantity'])
        ->set('form.quantity', '2')
        ->set('form.reason', 'Barquette tombée')
        ->call('save')
        ->assertHasNoErrors();

    expect(app(ProductStockService::class)->stock($product->id))->toBe(3)
        ->and(ProductStockMovement::latest('id')->first()->type)->toBe(ProductMovementType::Loss);
});

test('l\'admin ajuste avec motif ; l\'ouvrier ne peut pas ajuster ; le vendeur ne saisit rien', function () {
    $product = stockedProduct(5);

    $this->actingAs(User::factory()->admin()->create());
    Livewire::test(ProductStockIndex::class)
        ->call('newEntry', 'adjustment')
        ->set('form.product_id', $product->id)
        ->set('form.direction', 'in')
        ->set('form.quantity', '3')
        ->call('save')
        ->assertHasErrors(['form.reason' => 'required'])
        ->set('form.reason', 'Inventaire')
        ->call('save')
        ->assertHasNoErrors();
    expect(app(ProductStockService::class)->stock($product->id))->toBe(8);

    $this->actingAs(User::factory()->worker()->create());
    Livewire::test(ProductStockIndex::class)->call('newEntry', 'adjustment')->assertForbidden();

    $this->actingAs(User::factory()->seller()->create());
    Livewire::test(ProductStockIndex::class)->call('newEntry', 'loss')->assertForbidden();
});

test('un type de saisie inconnu renvoie 404', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(ProductStockIndex::class)->call('newEntry', 'autre')->assertNotFound();
});
