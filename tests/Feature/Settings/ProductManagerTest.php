<?php

use App\Enums\ProductType;
use App\Livewire\Settings\ProductManager;
use App\Models\Packaging;
use App\Models\Product;
use App\Models\Species;
use App\Models\User;
use App\Policies\ProductPolicy;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

test('la policy des produits est enregistrée', function () {
    expect(Gate::getPolicyFor(Product::class))->toBeInstanceOf(ProductPolicy::class);
});

test('accès aux produits : admin oui, compte sans rôle non (aucun prix exposé)', function () {
    Product::factory()->create(['default_price' => 987654]);

    $this->actingAs(User::factory()->admin()->create())->get(route('settings.products'))->assertOk()->assertSee('987 654 FCFA');
    $this->actingAs(User::factory()->create())->get(route('settings.products'))->assertForbidden();
});

test('l\'admin crée, modifie puis archive un produit', function () {
    $this->actingAs(User::factory()->admin()->create());
    $quail = Species::factory()->create(['name' => 'Caille']);
    $box = Packaging::factory()->create(['name' => 'Boîte de 5', 'unit_quantity' => 5]);

    $component = Livewire::test(ProductManager::class)
        ->call('create')
        ->set('form.species_id', (string) $quail->id)
        ->set('form.type', 'meat')
        ->set('form.packaging_id', (string) $box->id)
        ->set('form.default_price', '5000')
        ->call('save')
        ->assertHasNoErrors();

    $product = Product::sole();
    expect($product->type)->toBe(ProductType::Meat)
        ->and($product->label())->toBe('Viande de caille · Boîte de 5');

    $component->call('edit', $product->id)->set('form.default_price', '5500')->call('save')->assertHasNoErrors();
    expect($product->fresh()->default_price)->toBe(5500);

    $component->call('archive', $product->id);
    expect($product->fresh()->trashed())->toBeTrue();
});

test('refuse une espèce de ruminant, un prix décimal ou négatif', function () {
    $this->actingAs(User::factory()->admin()->create());
    $sheep = Species::factory()->livestock()->create();
    $packaging = Packaging::factory()->create();

    Livewire::test(ProductManager::class)
        ->call('create')
        ->set('form.species_id', (string) $sheep->id)
        ->set('form.packaging_id', (string) $packaging->id)
        ->set('form.default_price', '12.5')
        ->call('save')
        ->assertHasErrors(['form.species_id' => 'exists', 'form.default_price' => 'integer'])
        ->set('form.default_price', '-1')
        ->call('save')
        ->assertHasErrors(['form.default_price' => 'min']);

    expect(Product::count())->toBe(0);
});

test('un doublon est signalé sous le champ espèce', function () {
    $this->actingAs(User::factory()->admin()->create());
    $existing = Product::factory()->create();

    Livewire::test(ProductManager::class)
        ->call('create')
        ->set('form.species_id', (string) $existing->species_id)
        ->set('form.type', $existing->type->value)
        ->set('form.packaging_id', (string) $existing->packaging_id)
        ->set('form.default_price', '100')
        ->call('save')
        ->assertHasErrors(['form.species_id'])
        ->assertSet('showForm', true);

    expect(Product::count())->toBe(1);
});

test('chaque action vérifie l\'autorisation', function (string $action, bool $withId) {
    $product = Product::factory()->create();
    $this->actingAs(User::factory()->admin()->create());
    $component = Livewire::test(ProductManager::class);

    $this->actingAs(User::factory()->create());
    $component->call($action, ...($withId ? [$product->id] : []))->assertForbidden();
})->with([
    'create' => ['create', false],
    'edit' => ['edit', true],
    'save' => ['save', false],
    'archive' => ['archive', true],
]);

test('alias polymorphe « product » conservé : le journal d\'activité reste rattaché aux produits', function () {
    $this->actingAs(User::factory()->admin()->create());
    $product = Product::factory()->create();

    expect($product->getMorphClass())->toBe('product')
        ->and(Activity::query()->where('subject_type', 'product')->where('subject_id', $product->id)->sole()->subject->is($product))->toBeTrue();
});
