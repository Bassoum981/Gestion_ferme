<?php

use App\Enums\CostTargetType;
use App\Exceptions\Domain\ExpenseRuleException;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\InventoryItem;
use App\Models\PoultryBatch;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ExpenseService;
use App\Services\InventoryService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;

/**
 * @return array<string, mixed>
 */
function expenseData(array $overrides = []): array
{
    return $overrides + [
        'expense_category_id' => ExpenseCategory::factory()->create()->id,
        'supplier_id' => null,
        'date' => CarbonImmutable::today(),
        'amount' => 75000,
        'description' => '  Salaire de novembre  ',
        'target_type' => null,
        'target_id' => null,
        'attachment_path' => null,
    ];
}

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

test('création d\'une dépense imputée à un lot', function () {
    $batch = PoultryBatch::factory()->create();
    $supplier = Supplier::factory()->create();

    $expense = app(ExpenseService::class)->create(expenseData([
        'supplier_id' => $supplier->id,
        'target_type' => CostTargetType::PoultryBatch,
        'target_id' => $batch->id,
    ]));

    expect($expense->description)->toBe('Salaire de novembre')
        ->and($expense->target->is($batch))->toBeTrue()
        ->and($expense->supplier_id)->toBe($supplier->id);
});

test('montant nul et date future refusés', function () {
    expect(fn () => app(ExpenseService::class)->create(expenseData(['amount' => 0])))->toThrow(ExpenseRuleException::class)
        ->and(fn () => app(ExpenseService::class)->create(expenseData(['date' => CarbonImmutable::tomorrow()])))->toThrow(ExpenseRuleException::class);
});

test('modification et suppression douce ; imputation retirée', function () {
    $batch = PoultryBatch::factory()->create();
    $expense = app(ExpenseService::class)->create(expenseData(['target_type' => CostTargetType::PoultryBatch, 'target_id' => $batch->id]));

    app(ExpenseService::class)->update($expense, expenseData(['amount' => 80000, 'expense_category_id' => $expense->expense_category_id]));
    expect($expense->fresh()->amount)->toBe(80000)
        ->and($expense->fresh()->target_id)->toBeNull();

    app(ExpenseService::class)->delete($expense);
    expect(Expense::count())->toBe(0)
        ->and(Expense::withTrashed()->count())->toBe(1);
});

test('une dépense d\'achat ne se modifie ni ne se supprime seule, mais reçoit un justificatif', function () {
    Storage::fake(ExpenseService::DISK);
    $item = InventoryItem::factory()->create();
    app(InventoryService::class)->purchase($item->id, ['date' => CarbonImmutable::today(), 'quantity' => 1000, 'amount' => 500, 'supplier_id' => null, 'notes' => null, 'attachment_path' => null]);
    $expense = Expense::sole();

    expect(fn () => app(ExpenseService::class)->update($expense, expenseData()))->toThrow(ExpenseRuleException::class)
        ->and(fn () => app(ExpenseService::class)->delete($expense))->toThrow(ExpenseRuleException::class);

    Storage::disk(ExpenseService::DISK)->put('expenses/old.pdf', 'a');
    Storage::disk(ExpenseService::DISK)->put('expenses/new.pdf', 'b');
    app(ExpenseService::class)->replaceAttachment($expense, 'expenses/old.pdf');
    app(ExpenseService::class)->replaceAttachment($expense->fresh(), 'expenses/new.pdf');

    expect($expense->fresh()->attachment_path)->toBe('expenses/new.pdf');
    Storage::disk(ExpenseService::DISK)->assertMissing('expenses/old.pdf');
});
