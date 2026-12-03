<?php

use App\Livewire\Expenses\ExpenseIndex;
use App\Livewire\Inventory\SupplierIndex;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\InventoryItem;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ExpenseService;
use App\Services\InventoryService;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

test('dépenses, fournisseurs et justificatifs réservés à l\'admin', function (string $role) {
    $expense = Expense::factory()->create(['attachment_path' => 'expenses/x.pdf']);
    $this->actingAs(User::factory()->{$role}()->create());

    $this->get(route('expenses.index'))->assertForbidden();
    $this->get(route('suppliers.index'))->assertForbidden();
    $this->get(route('expenses.attachment', $expense->id))->assertForbidden();
})->with(['worker', 'seller']);

test('l\'admin saisit une dépense de salaire avec justificatif, puis la télécharge', function () {
    Storage::fake(ExpenseService::DISK);
    $this->actingAs(User::factory()->admin()->create());
    $category = ExpenseCategory::factory()->create(['name' => "Main-d'œuvre"]);

    Livewire::test(ExpenseIndex::class)
        ->call('create')
        ->set('form.expense_category_id', $category->id)
        ->set('form.amount', '60000')
        ->set('form.description', 'Salaire de novembre — Moussa')
        ->set('attachment', UploadedFile::fake()->image('recu.jpg'))
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('60 000 FCFA');

    $expense = Expense::sole();
    expect($expense->amount)->toBe(60000);

    $this->get(route('expenses.attachment', $expense->id))->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

test('validation : montant, catégorie et description obligatoires ; date future refusée', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(ExpenseIndex::class)
        ->call('create')
        ->set('form.date', CarbonImmutable::tomorrow()->toDateString())
        ->call('save')
        ->assertHasErrors(['form.amount' => 'required', 'form.expense_category_id' => 'required', 'form.description' => 'required', 'form.date']);
});

test('liste filtrée par mois avec total ; mois invalide dans l\'URL = mois courant', function () {
    $this->actingAs(User::factory()->admin()->create());
    Expense::factory()->create(['amount' => 10000, 'date' => CarbonImmutable::today()->toDateString()]);
    Expense::factory()->create(['amount' => 99000, 'date' => CarbonImmutable::today()->subMonthsNoOverflow(2)->toDateString()]);

    Livewire::withQueryParams(['mois' => '2026-13'])->test(ExpenseIndex::class)
        ->assertSet('month', CarbonImmutable::today()->format('Y-m'))
        ->assertSet('total', 10000)
        ->call('previousMonth')
        ->call('previousMonth')
        ->assertSet('total', 99000);
});

test('une dépense d\'achat ne se supprime pas ici, mais reçoit un justificatif', function () {
    Storage::fake(ExpenseService::DISK);
    $this->actingAs(User::factory()->admin()->create());
    $item = InventoryItem::factory()->create();
    app(InventoryService::class)->purchase($item->id, ['date' => CarbonImmutable::today(), 'quantity' => 1000, 'amount' => 5000, 'supplier_id' => null, 'notes' => null, 'attachment_path' => null]);
    $expense = Expense::sole();

    Livewire::test(ExpenseIndex::class)
        ->call('delete', $expense->id)
        ->assertDispatched('notify', type: 'error');
    expect(Expense::count())->toBe(1);

    Livewire::test(ExpenseIndex::class)
        ->call('edit', $expense->id)
        ->assertSet('attachmentOnly', true)
        ->set('attachment', UploadedFile::fake()->create('facture.pdf', 100, 'application/pdf'))
        ->call('save')
        ->assertHasNoErrors();

    expect($expense->fresh()->attachment_path)->not->toBeNull()
        ->and($expense->fresh()->amount)->toBe(5000);
});

test('justificatif absent : 404', function () {
    $this->actingAs(User::factory()->admin()->create());
    $expense = Expense::factory()->create();

    $this->get(route('expenses.attachment', $expense->id))->assertNotFound();
});

test('l\'admin gère les fournisseurs ; archivage refusé s\'il a des dépenses', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(SupplierIndex::class)
        ->call('create')
        ->set('form.name', 'Provenderie du Mali')
        ->set('form.phone', '+223 70 00 00 00')
        ->call('save')
        ->assertHasNoErrors();

    $supplier = Supplier::sole();
    Expense::factory()->create(['supplier_id' => $supplier->id]);

    Livewire::test(SupplierIndex::class)
        ->call('archive', $supplier->id)
        ->assertDispatched('notify', type: 'error');
    expect($supplier->fresh()->trashed())->toBeFalse();
});
