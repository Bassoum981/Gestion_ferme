<?php

use App\Enums\BatchStatus;
use App\Enums\CostTargetType;
use App\Enums\InventoryMovementType;
use App\Exceptions\Domain\EntityInUseException;
use App\Exceptions\Domain\InventoryRuleException;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Herd;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\PoultryBatch;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ExpenseCategoryService;
use App\Services\HerdService;
use App\Services\InventoryItemService;
use App\Services\InventoryService;
use App\Services\SupplierService;
use App\Support\Quantity;
use Carbon\CarbonImmutable;

function inventory(): InventoryService
{
    return app(InventoryService::class);
}

/**
 * Achat de $quantity (texte décimal) pour $amount FCFA.
 */
function buy(InventoryItem $item, string $quantity, int $amount, ?int $supplierId = null): InventoryMovement
{
    return inventory()->purchase($item->id, [
        'date' => CarbonImmutable::today(),
        'quantity' => Quantity::toMilli($quantity),
        'amount' => $amount,
        'supplier_id' => $supplierId,
        'notes' => null,
        'attachment_path' => null,
    ]);
}

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

test('un achat crée l\'entrée en stock et la dépense de la catégorie de l\'intrant', function () {
    $item = InventoryItem::factory()->create(['name' => 'Aliment ponte', 'unit' => 'sac']);
    $supplier = Supplier::factory()->create();

    $movement = buy($item, '10', 150000, $supplier->id);

    $expense = Expense::sole();
    expect(inventory()->stock($item->id))->toBe(['quantity' => 10000, 'value' => 150000])
        ->and($movement->expense_id)->toBe($expense->id)
        ->and($expense->amount)->toBe(150000)
        ->and($expense->expense_category_id)->toBe($item->expense_category_id)
        ->and($expense->supplier_id)->toBe($supplier->id)
        ->and($expense->description)->toBe('Achat : 10 sac de Aliment ponte')
        ->and($expense->isPurchase())->toBeTrue();
});

test('les sorties sont valorisées au coût moyen pondéré, la dernière unité emporte le reliquat', function () {
    $item = InventoryItem::factory()->create();
    buy($item, '10', 1000);   // 100 / unité
    buy($item, '20', 4000);   // 200 / unité → moyenne 5000 / 30

    $first = inventory()->consume($item->id, CarbonImmutable::today(), 10000, null, null, null);
    expect($first->value)->toBe(-1667)
        ->and($first->quantity)->toBe('-10.000');

    inventory()->recordLoss($item->id, CarbonImmutable::today(), 5500, 'Avarié');
    $last = inventory()->consume($item->id, CarbonImmutable::today(), 14500, null, null, null);

    expect(inventory()->stock($item->id))->toBe(['quantity' => 0, 'value' => 0])
        ->and($last->value)->toBeLessThan(0);
});

test('quantités décimales acceptées, stock jamais négatif', function () {
    $item = InventoryItem::factory()->create(['unit' => 'kg']);
    buy($item, '12,5', 12500);

    inventory()->consume($item->id, CarbonImmutable::today(), 2250, null, null, null);
    expect(inventory()->stock($item->id)['quantity'])->toBe(10250)
        ->and(fn () => inventory()->consume($item->id, CarbonImmutable::today(), 10251, null, null, null))
        ->toThrow(InventoryRuleException::class, '10,25 kg disponible(s)');
});

test('une consommation s\'impute à un lot actif, un cheptel ou un animal présent', function () {
    $item = InventoryItem::factory()->create();
    buy($item, '100', 10000);
    $batch = PoultryBatch::factory()->create();
    $herd = Herd::factory()->create();

    $movement = inventory()->consume($item->id, CarbonImmutable::today(), 3000, CostTargetType::PoultryBatch, $batch->id, 'Matin');
    inventory()->consume($item->id, CarbonImmutable::today(), 1000, CostTargetType::Herd, $herd->id, null);

    expect($movement->target->is($batch))->toBeTrue()
        ->and($movement->target_type)->toBe('poultry_batch');

    $batch->forceFill(['status' => BatchStatus::Closed])->save();
    expect(fn () => inventory()->consume($item->id, CarbonImmutable::today(), 1000, CostTargetType::PoultryBatch, $batch->id, null))
        ->toThrow(InventoryRuleException::class, "n'est plus actif");
});

test('intrant désactivé : ni achat ni consommation ; date future et quantité nulle refusées', function () {
    $item = InventoryItem::factory()->create();
    buy($item, '5', 500);
    $item->update(['is_active' => false]);

    expect(fn () => buy($item, '1', 100))->toThrow(InventoryRuleException::class)
        ->and(fn () => inventory()->consume($item->id, CarbonImmutable::today(), 1000, null, null, null))->toThrow(InventoryRuleException::class)
        ->and(fn () => inventory()->recordLoss($item->id, CarbonImmutable::tomorrow(), 1000, null))->toThrow(InventoryRuleException::class)
        ->and(fn () => inventory()->recordLoss($item->id, CarbonImmutable::today(), 0, null))->toThrow(InventoryRuleException::class);
});

test('ajustement : motif obligatoire, entrée au coût moyen, sortie limitée au stock', function () {
    $item = InventoryItem::factory()->create();

    expect(fn () => inventory()->adjust($item->id, CarbonImmutable::today(), 1000, ' '))->toThrow(InventoryRuleException::class);

    $empty = inventory()->adjust($item->id, CarbonImmutable::today(), 2000, 'Stock trouvé');
    expect($empty->value)->toBe(0);

    buy($item, '2', 600); // stock 4, valeur 600
    $in = inventory()->adjust($item->id, CarbonImmutable::today(), 1000, 'Inventaire');
    expect($in->value)->toBe(150)
        ->and(fn () => inventory()->adjust($item->id, CarbonImmutable::today(), -6000, 'Inventaire'))->toThrow(InventoryRuleException::class);
});

test('annuler un achat retire le stock et supprime la dépense ; une seule fois', function () {
    $item = InventoryItem::factory()->create();
    buy($item, '10', 1000);
    $wrong = buy($item, '10', 3000);

    $reversal = inventory()->cancelPurchase($wrong->id, 'Mauvais prix');

    expect(inventory()->stock($item->id))->toBe(['quantity' => 10000, 'value' => 1000])
        ->and($reversal->reverses_id)->toBe($wrong->id)
        ->and($reversal->type)->toBe(InventoryMovementType::Purchase)
        ->and(Expense::count())->toBe(1)
        ->and(Expense::withTrashed()->find($wrong->expense_id)->trashed())->toBeTrue()
        ->and(fn () => inventory()->cancelPurchase($wrong->id, 'Encore'))->toThrow(InventoryRuleException::class, 'déjà annulé')
        ->and(fn () => inventory()->cancelPurchase($reversal->id, 'Annuler l\'annulation'))->toThrow(InventoryRuleException::class);
});

test('annulation refusée si l\'achat est déjà consommé, ou sans motif', function () {
    $item = InventoryItem::factory()->create(['unit' => 'sac']);
    $purchase = buy($item, '10', 1000);
    inventory()->consume($item->id, CarbonImmutable::today(), 4000, null, null, null);

    expect(fn () => inventory()->cancelPurchase($purchase->id, ''))->toThrow(InventoryRuleException::class, 'motif')
        ->and(fn () => inventory()->cancelPurchase($purchase->id, 'Erreur'))->toThrow(InventoryRuleException::class, 'il ne reste que 6 sac')
        ->and(Expense::count())->toBe(1);
});

test('les mouvements d\'intrants sont append-only', function () {
    $item = InventoryItem::factory()->create();
    $movement = buy($item, '1', 100);

    expect(fn () => $movement->forceFill(['value' => 1])->save())->toThrow(InventoryRuleException::class)
        ->and(fn () => $movement->delete())->toThrow(InventoryRuleException::class);
});

test('unité figée et archivage refusé dès le premier mouvement ; catégorie et fournisseur protégés', function () {
    $item = InventoryItem::factory()->create(['unit' => 'sac']);
    $supplier = Supplier::factory()->create();
    buy($item, '1', 100, $supplier->id);

    $data = ['name' => $item->name, 'unit' => 'kg', 'alert_threshold' => 2000, 'expense_category_id' => $item->expense_category_id, 'is_active' => true];
    expect(fn () => app(InventoryItemService::class)->update($item, $data))->toThrow(InventoryRuleException::class)
        ->and(fn () => app(InventoryItemService::class)->archive($item))->toThrow(EntityInUseException::class)
        ->and(fn () => app(SupplierService::class)->archive($supplier))->toThrow(EntityInUseException::class)
        ->and(fn () => app(ExpenseCategoryService::class)->archive(ExpenseCategory::findOrFail($item->expense_category_id)))->toThrow(EntityInUseException::class);

    app(InventoryItemService::class)->update($item, ['unit' => 'sac'] + $data);
    expect($item->fresh()->alert_threshold)->toBe('2.000')
        ->and($item->fresh()->isBelowThreshold(1000))->toBeTrue();
});

test('un cheptel ou un animal portant des coûts ne s\'archive pas', function () {
    $item = InventoryItem::factory()->create();
    buy($item, '10', 1000);
    $herd = Herd::factory()->create();
    inventory()->consume($item->id, CarbonImmutable::today(), 1000, CostTargetType::Herd, $herd->id, null);

    expect(fn () => app(HerdService::class)->archive($herd))->toThrow(EntityInUseException::class);
});
