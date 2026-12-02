<?php

use App\Enums\ProductType;
use App\Livewire\Production\ProductionIndex;
use App\Models\Packaging;
use App\Models\PoultryBatch;
use App\Models\Product;
use App\Models\ProductionRun;
use App\Models\ProductStockMovement;
use App\Models\Species;
use App\Models\User;
use App\Policies\ProductionRunPolicy;
use App\Policies\ProductStockMovementPolicy;
use App\Services\EggStockService;
use App\Services\PoultryBatchService;
use App\Services\ProductStockService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

/**
 * @return array{species: Species, eggs: Product, meat: Product, batch: PoultryBatch}
 */
function productionSetup(int $eggs = 300, int $birds = 100): array
{
    $species = Species::factory()->create();
    $batch = PoultryBatch::factory()->for($species)->create([
        'initial_count' => $birds,
        'start_date' => CarbonImmutable::today()->subWeeks(10)->toDateString(),
    ]);
    app(EggStockService::class)->recordCollection($batch, ['date' => CarbonImmutable::today(), 'collected' => $eggs, 'broken' => 0, 'notes' => null]);

    return [
        'species' => $species,
        'batch' => $batch,
        'eggs' => Product::factory()->for($species)->create(['type' => ProductType::Eggs, 'packaging_id' => Packaging::factory()->create(['unit_quantity' => 30])->id]),
        'meat' => Product::factory()->for($species)->create(['type' => ProductType::Meat, 'packaging_id' => Packaging::factory()->create(['unit_quantity' => 5])->id]),
    ];
}

test('les policies des produits finis sont enregistrées', function () {
    expect(Gate::getPolicyFor(ProductionRun::class))->toBeInstanceOf(ProductionRunPolicy::class)
        ->and(Gate::getPolicyFor(ProductStockMovement::class))->toBeInstanceOf(ProductStockMovementPolicy::class);
});

test('la production est ouverte à l\'admin et à l\'ouvrier, pas au vendeur', function () {
    foreach (['admin', 'worker'] as $role) {
        $this->actingAs(User::factory()->{$role}()->create());
        $this->get(route('production.index'))->assertOk();
    }

    $this->actingAs(User::factory()->seller()->create());
    $this->get(route('production.index'))->assertForbidden();
});

test('l\'ouvrier conditionne des œufs : vrac diminué, barquettes en stock', function () {
    $setup = productionSetup(300);
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(ProductionIndex::class)
        ->call('newRun', 'packaging')
        ->set('form.product_id', $setup['eggs']->id)
        ->set('form.units', '4')
        ->assertSee('120 œufs retirés du vrac')
        ->call('saveRun')
        ->assertHasNoErrors()
        ->assertSet('showForm', false);

    expect(app(EggStockService::class)->stock($setup['species']->id))->toBe(180)
        ->and(app(ProductStockService::class)->stock($setup['eggs']->id))->toBe(4);
});

test('trop de barquettes pour le vrac : erreur, rien n\'est enregistré', function () {
    $setup = productionSetup(50);
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(ProductionIndex::class)
        ->call('newRun', 'packaging')
        ->set('form.product_id', $setup['eggs']->id)
        ->set('form.units', '2')
        ->call('saveRun')
        ->assertHasErrors(['form.units']);

    expect(ProductionRun::count())->toBe(0);
});

test('mise en boîtes depuis la fiche d\'un lot : lot et produit proposés', function () {
    $setup = productionSetup(0, 100);
    $this->actingAs(User::factory()->worker()->create());

    Livewire::withQueryParams(['lot' => $setup['batch']->id])
        ->test(ProductionIndex::class)
        ->assertSet('showForm', true)
        ->assertSet('kind', 'boxing')
        ->assertSet('form.poultry_batch_id', $setup['batch']->id)
        ->assertSet('form.product_id', $setup['meat']->id)
        ->set('form.units', '3')
        ->call('saveRun')
        ->assertHasNoErrors();

    expect(app(PoultryBatchService::class)->currentCount($setup['batch']))->toBe(85)
        ->and(app(ProductStockService::class)->stock($setup['meat']->id))->toBe(3);
});

test('le vendeur ne peut rien produire', function () {
    productionSetup();
    $this->actingAs(User::factory()->seller()->create());

    Livewire::test(ProductionIndex::class)->assertForbidden();
});

test('annulation : réservée à l\'admin, motif obligatoire', function () {
    $setup = productionSetup(300);
    $worker = User::factory()->worker()->create();
    $this->actingAs($worker);
    $run = app(ProductStockService::class)->packageEggs($setup['eggs']->id, CarbonImmutable::today(), 2);

    Livewire::test(ProductionIndex::class)->call('openCancel', $run->id)->assertForbidden();

    $this->actingAs(User::factory()->admin()->create());
    Livewire::test(ProductionIndex::class)
        ->call('openCancel', $run->id)
        ->call('cancel')
        ->assertHasErrors(['cancelReason' => 'required'])
        ->set('cancelReason', 'Erreur de produit')
        ->call('cancel')
        ->assertHasNoErrors();

    expect($run->fresh()->isCancelled())->toBeTrue()
        ->and(app(EggStockService::class)->stock($setup['species']->id))->toBe(300);
});

test('un type d\'opération inconnu renvoie 404 ; type et opération verrouillés', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(ProductionIndex::class)->call('newRun', 'autre')->assertNotFound();

    expect(fn () => Livewire::test(ProductionIndex::class)->set('kind', 'boxing'))->toThrow(CannotUpdateLockedPropertyException::class)
        ->and(fn () => Livewire::test(ProductionIndex::class)->set('cancellingId', 1))->toThrow(CannotUpdateLockedPropertyException::class);
});

test('aucun prix n\'est affiché sur l\'écran de production', function () {
    $setup = productionSetup();
    $setup['eggs']->update(['default_price' => 987654]);
    $this->actingAs(User::factory()->worker()->create());
    app(ProductStockService::class)->packageEggs($setup['eggs']->id, CarbonImmutable::today(), 1);

    $this->get(route('production.index'))->assertOk()->assertDontSee('987 654')->assertDontSee('987654');
});
