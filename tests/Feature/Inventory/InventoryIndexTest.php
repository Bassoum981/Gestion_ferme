<?php

use App\Enums\InventoryMovementType;
use App\Livewire\Inventory\InventoryIndex;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\PoultryBatch;
use App\Models\Supplier;
use App\Models\User;
use App\Policies\ExpensePolicy;
use App\Policies\InventoryItemPolicy;
use App\Policies\InventoryMovementPolicy;
use App\Policies\SupplierPolicy;
use App\Services\ExpenseService;
use App\Services\InventoryService;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

/**
 * Intrant avec 10 sacs achetés pour 987 654 FCFA (montant repérable dans le HTML).
 */
function stockedItem(): InventoryItem
{
    $item = InventoryItem::factory()->create(['name' => 'Aliment ponte', 'unit' => 'sac']);
    app(InventoryService::class)->purchase($item->id, [
        'date' => CarbonImmutable::today(), 'quantity' => 10000, 'amount' => 987654,
        'supplier_id' => null, 'notes' => null, 'attachment_path' => null,
    ]);

    return $item;
}

test('les policies des intrants et dépenses sont enregistrées', function () {
    expect(Gate::getPolicyFor(InventoryItem::class))->toBeInstanceOf(InventoryItemPolicy::class)
        ->and(Gate::getPolicyFor(InventoryMovement::class))->toBeInstanceOf(InventoryMovementPolicy::class)
        ->and(Gate::getPolicyFor(Supplier::class))->toBeInstanceOf(SupplierPolicy::class)
        ->and(Gate::getPolicyFor(Expense::class))->toBeInstanceOf(ExpensePolicy::class);
});

test('les intrants sont ouverts à l\'admin et à l\'ouvrier, pas au vendeur', function () {
    foreach (['admin', 'worker'] as $role) {
        $this->actingAs(User::factory()->{$role}()->create());
        $this->get(route('inventory.index'))->assertOk();
    }

    $this->actingAs(User::factory()->seller()->create());
    $this->get(route('inventory.index'))->assertForbidden();
});

test('l\'ouvrier voit les quantités mais aucun montant, ni dans le HTML ni dans la réponse Livewire', function () {
    $this->actingAs(User::factory()->admin()->create());
    $item = stockedItem();
    $this->actingAs(User::factory()->worker()->create());

    $this->get(route('inventory.index'))->assertOk()->assertSee('Aliment ponte')->assertSee('10')
        ->assertDontSee('987 654')->assertDontSee('987654')->assertDontSee('FCFA');

    $component = Livewire::test(InventoryIndex::class);
    expect($component->instance()->movements->first()->getAttributes())->not->toHaveKey('value')
        ->and(collect($component->instance()->stock)->pluck('value')->unique()->all())->toBe([0]);
    $component->assertDontSee('987 654');
});

test('l\'admin voit valeur et coût moyen', function () {
    $this->actingAs(User::factory()->admin()->create());
    stockedItem();

    $this->get(route('inventory.index'))->assertOk()->assertSee('987 654 FCFA')->assertSee('coût moyen');
});

test('l\'ouvrier enregistre une consommation décimale imputée à un lot', function () {
    $this->actingAs(User::factory()->admin()->create());
    $item = stockedItem();
    $batch = PoultryBatch::factory()->create();
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(InventoryIndex::class)
        ->call('newEntry', 'consumption')
        ->set('entry.item_id', $item->id)
        ->set('entry.quantity', '2,5')
        ->set('entry.target_type', 'poultry_batch')
        ->set('entry.target_id', $batch->id)
        ->call('saveEntry')
        ->assertHasNoErrors()
        ->assertSet('showEntry', false);

    $movement = InventoryMovement::latest('id')->first();
    expect($movement->type)->toBe(InventoryMovementType::Consumption)
        ->and($movement->quantity)->toBe('-2.500')
        ->and($movement->target->is($batch))->toBeTrue();
});

test('quantité invalide ou supérieure au stock refusée', function () {
    $this->actingAs(User::factory()->admin()->create());
    $item = stockedItem();
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(InventoryIndex::class)
        ->call('newEntry', 'loss')
        ->set('entry.item_id', $item->id)
        ->set('entry.quantity', '1,2345')
        ->call('saveEntry')
        ->assertHasErrors(['entry.quantity' => 'regex'])
        ->set('entry.quantity', '11')
        ->call('saveEntry')
        ->assertHasErrors(['entry.quantity']);

    expect(InventoryMovement::count())->toBe(1);
});

test('l\'ouvrier ne peut ni acheter, ni ajuster, ni gérer le catalogue, ni annuler', function () {
    $this->actingAs(User::factory()->admin()->create());
    $item = stockedItem();
    $this->actingAs(User::factory()->worker()->create());

    Livewire::test(InventoryIndex::class)->call('newEntry', 'purchase')->assertForbidden();
    Livewire::test(InventoryIndex::class)->call('newEntry', 'adjustment')->assertForbidden();
    Livewire::test(InventoryIndex::class)->call('createItem')->assertForbidden();
    Livewire::test(InventoryIndex::class)->call('editItem', $item->id)->assertForbidden();
    Livewire::test(InventoryIndex::class)->call('archiveItem', $item->id)->assertForbidden();
    Livewire::test(InventoryIndex::class)->call('openCancel', InventoryMovement::sole()->id)->assertForbidden();
    Livewire::test(InventoryIndex::class)->call('newEntry', 'autre')->assertNotFound();

    expect(fn () => Livewire::test(InventoryIndex::class)->set('entryKind', 'purchase'))->toThrow(CannotUpdateLockedPropertyException::class);
});

test('achat avec justificatif : stock, dépense et fichier privé', function () {
    Storage::fake(ExpenseService::DISK);
    $this->actingAs(User::factory()->admin()->create());
    $item = InventoryItem::factory()->create(['unit' => 'sac']);

    Livewire::test(InventoryIndex::class)
        ->call('newEntry', 'purchase')
        ->set('entry.item_id', $item->id)
        ->set('entry.quantity', '5')
        ->set('entry.amount', '75000')
        ->set('attachment', UploadedFile::fake()->create('recu.pdf', 200, 'application/pdf'))
        ->call('saveEntry')
        ->assertHasNoErrors();

    $expense = Expense::sole();
    expect($expense->amount)->toBe(75000)
        ->and(app(InventoryService::class)->stock($item->id)['quantity'])->toBe(5000)
        ->and($expense->attachment_path)->toStartWith('expenses/');
    Storage::disk(ExpenseService::DISK)->assertExists($expense->attachment_path);
});

test('justificatif refusé : mauvais type ou plus de 5 Mo', function (UploadedFile $file) {
    Storage::fake(ExpenseService::DISK);
    $this->actingAs(User::factory()->admin()->create());
    $item = InventoryItem::factory()->create();

    Livewire::test(InventoryIndex::class)
        ->call('newEntry', 'purchase')
        ->set('entry.item_id', $item->id)
        ->set('entry.quantity', '5')
        ->set('entry.amount', '75000')
        ->set('attachment', $file)
        ->call('saveEntry')
        ->assertHasErrors(['attachment']);

    expect(Expense::count())->toBe(0);
})->with([
    'exécutable' => fn () => UploadedFile::fake()->create('virus.php', 10, 'application/x-php'),
    'trop lourd' => fn () => UploadedFile::fake()->create('scan.pdf', 6000, 'application/pdf'),
]);

test('l\'admin annule un achat avec motif ; ajuste avec motif obligatoire', function () {
    $this->actingAs(User::factory()->admin()->create());
    $item = stockedItem();

    Livewire::test(InventoryIndex::class)
        ->call('openCancel', InventoryMovement::sole()->id)
        ->call('cancelPurchase')
        ->assertHasErrors(['cancelReason' => 'required'])
        ->set('cancelReason', 'Doublon')
        ->call('cancelPurchase')
        ->assertHasNoErrors();

    expect(Expense::count())->toBe(0)
        ->and(app(InventoryService::class)->stock($item->id))->toBe(['quantity' => 0, 'value' => 0]);

    Livewire::test(InventoryIndex::class)
        ->call('newEntry', 'adjustment')
        ->set('entry.item_id', $item->id)
        ->set('entry.direction', 'in')
        ->set('entry.quantity', '3')
        ->call('saveEntry')
        ->assertHasErrors(['entry.notes' => 'required']);
});

test('l\'admin crée un intrant ; unité figée une fois utilisé', function () {
    $this->actingAs(User::factory()->admin()->create());
    $category = ExpenseCategory::factory()->create();

    Livewire::test(InventoryIndex::class)
        ->call('createItem')
        ->set('itemForm.name', 'Vaccin Gumboro')
        ->set('itemForm.unit', 'dose')
        ->set('itemForm.alert_threshold', '50')
        ->set('itemForm.expense_category_id', $category->id)
        ->call('saveItem')
        ->assertHasNoErrors();

    $item = InventoryItem::where('name', 'Vaccin Gumboro')->sole();
    expect($item->thresholdMilli())->toBe(50000);

    app(InventoryService::class)->adjust($item->id, CarbonImmutable::today(), 10000, 'Stock initial');

    Livewire::test(InventoryIndex::class)
        ->call('editItem', $item->id)
        ->set('itemForm.unit', 'flacon')
        ->call('saveItem')
        ->assertHasErrors(['itemForm.unit']);
});
