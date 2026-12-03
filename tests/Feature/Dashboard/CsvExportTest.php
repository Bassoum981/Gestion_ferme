<?php

use App\Enums\ExportType;
use App\Livewire\Exports\ExportIndex;
use App\Models\Animal;
use App\Models\AnimalEvent;
use App\Models\EggCollection;
use App\Models\ExpenseCategory;
use App\Models\InventoryItem;
use App\Models\Revenue;
use App\Models\User;
use App\Services\ExpenseService;
use App\Services\InventoryService;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

/**
 * @return array{du: string, au: string}
 */
function exportPeriod(): array
{
    return ['du' => CarbonImmutable::today()->startOfMonth()->toDateString(), 'au' => CarbonImmutable::today()->toDateString()];
}

test('exports : admin seulement', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('exports.index'))->assertForbidden();
    $this->get(route('exports.download', ['type' => 'depenses'] + exportPeriod()))->assertForbidden();
});

test('export des dépenses : BOM, séparateur « ; », dates françaises, formule neutralisée', function () {
    $this->actingAs(User::factory()->admin()->create());
    $category = ExpenseCategory::factory()->create(['name' => 'Transport']);
    app(ExpenseService::class)->create(['expense_category_id' => $category->id, 'supplier_id' => null, 'date' => CarbonImmutable::today(), 'amount' => 3000, 'description' => '=HYPERLINK("http://exemple")', 'target_type' => null, 'target_id' => null, 'attachment_path' => null]);

    $response = $this->get(route('exports.download', ['type' => 'depenses'] + exportPeriod()));
    $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    $csv = $response->streamedContent();
    $lines = explode("\n", trim($csv));

    expect(str_starts_with($csv, "\xEF\xBB\xBF"))->toBeTrue()
        ->and($lines[0])->toContain('Date;Catégorie;Fournisseur;Description;"Montant (FCFA)"')
        ->and($lines[1])->toStartWith(CarbonImmutable::today()->format('d/m/Y').';Transport;;')
        ->and($lines[1])->toContain('"\'=HYPERLINK(""http://exemple"")"')
        ->and($lines[1])->toContain(';3000;');
});

test('chaque export se télécharge', function (ExportType $type) {
    $this->actingAs(User::factory()->admin()->create());
    EggCollection::factory()->create();
    AnimalEvent::factory()->create(['animal_id' => Animal::factory()->create()->id]);
    $item = InventoryItem::factory()->create();
    app(InventoryService::class)->purchase($item->id, ['date' => CarbonImmutable::today(), 'quantity' => 1500, 'amount' => 1000, 'supplier_id' => null, 'notes' => null, 'attachment_path' => null]);

    Revenue::factory()->create();

    $csv = $this->get(route('exports.download', ['type' => $type->value] + exportPeriod()))->assertOk()->streamedContent();

    expect(count(explode("\n", trim($csv))))->toBeGreaterThan(1);
})->with(ExportType::cases());

test('export : type inconnu 404, période invalide refusée', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('exports.download', ['type' => 'inconnu'] + exportPeriod()))->assertNotFound();
    $this->get(route('exports.download', ['type' => 'depenses', 'du' => '2026-02-01', 'au' => '2026-01-01']))->assertSessionHasErrors('du');
    $this->get(route('exports.download', ['type' => 'depenses', 'du' => '2020-01-01', 'au' => CarbonImmutable::today()->toDateString()]))->assertStatus(422);
});

test('page des exports : période par défaut du mois en cours, revalidée', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(ExportIndex::class)
        ->assertSet('from', CarbonImmutable::today()->startOfMonth()->toDateString())
        ->assertSee('Télécharger')
        ->set('from', CarbonImmutable::tomorrow()->addMonth()->toDateString())
        ->assertHasErrors(['from'])
        ->assertDontSee('Télécharger');
});

test('export des intrants : une quantité sortie reste un nombre négatif, un texte « -… » est neutralisé', function () {
    $this->actingAs(User::factory()->admin()->create());
    $item = InventoryItem::factory()->create();
    app(InventoryService::class)->purchase($item->id, ['date' => CarbonImmutable::today(), 'quantity' => 20000, 'amount' => 10000, 'supplier_id' => null, 'notes' => null, 'attachment_path' => null]);
    app(InventoryService::class)->consume($item->id, CarbonImmutable::today(), 12500, null, null, '-perte');

    $csv = $this->get(route('exports.download', ['type' => 'intrants'] + exportPeriod()))->assertOk()->streamedContent();

    expect($csv)->toContain(';-12,500;')
        ->and($csv)->not->toContain("'-12,500")
        ->and($csv)->toContain("'-perte");
});

test('page des exports : une période invalide dans l\'URL retombe sur le mois en cours', function (array $query) {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::withQueryParams($query)->test(ExportIndex::class)
        ->assertSet('from', CarbonImmutable::today()->startOfMonth()->toDateString())
        ->assertSet('to', CarbonImmutable::today()->toDateString())
        ->assertSee('Télécharger');
})->with([
    'ordre inversé' => [['du' => '2026-12-31', 'au' => '2026-01-01']],
    'date impossible' => [['du' => '2026-13-45', 'au' => '2026-12-01']],
    'plus de 3 ans' => [['du' => '2020-01-01', 'au' => '2026-12-01']],
]);
