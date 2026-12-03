<?php

use App\Enums\RevenueKind;
use App\Livewire\Dashboard\DashboardPage;
use App\Livewire\Livestock\AnimalShow;
use App\Livewire\Settings\AlertSettingsManager;
use App\Models\Animal;
use App\Models\AnimalEvent;
use App\Models\InventoryItem;
use App\Models\User;
use App\Services\AppSettingService;
use App\Services\RevenueService;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

function dashboardRevenue(int $amount): void
{
    app(RevenueService::class)->create([
        'date' => CarbonImmutable::today(), 'customer_id' => null, 'kind' => RevenueKind::Other,
        'product_id' => null, 'quantity' => null, 'animal_id' => null, 'label' => 'Vente',
        'amount' => $amount, 'description' => null, 'target_type' => null, 'target_id' => null,
    ]);
}

test('admin : tableau de bord complet avec finances et graphiques', function () {
    $this->actingAs(User::factory()->admin()->create());
    dashboardRevenue(123456);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Tableau de bord')
        ->assertSee('123 456 FCFA')
        ->assertSee('Marge des lots de chair et de ponte')
        ->assertSee('centre de coût')
        ->assertSee('apexChart', false);
});

test('un compte sans rôle n\'a pas accès au tableau de bord (aucun montant calculé)', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('dashboard'))->assertForbidden();
});

test('le tableau de bord est refusé sans rôle, même en appel direct', function () {
    mountedThenStranger(DashboardPage::class)->call('previousMonth')->assertForbidden();
});

test('l\'admin voit les alertes d\'intrants', function () {
    InventoryItem::factory()->create(['name' => 'Aliment ponte', 'alert_threshold' => '5']);

    $this->actingAs(User::factory()->admin()->create());
    $this->get(route('dashboard'))->assertSee('Stock bas · Aliment ponte');
});

test('mois du tableau de bord : jamais dans le futur, navigation', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::withQueryParams(['mois' => '2999-01'])->test(DashboardPage::class)
        ->assertSet('month', today()->format('Y-m'))
        ->call('nextMonth')
        ->assertSet('month', today()->format('Y-m'))
        ->call('previousMonth')
        ->assertSet('month', today()->subMonthNoOverflow()->format('Y-m'));
});

test('réglage du seuil de chute de ponte : refusé sans rôle, borné', function () {
    $this->actingAs(User::factory()->create());
    $this->get(route('settings.alerts'))->assertForbidden();

    $this->actingAs(User::factory()->admin()->create());
    Livewire::test(AlertSettingsManager::class)
        ->assertSet('layingDropThreshold', 15)
        ->set('layingDropThreshold', 0)
        ->call('save')
        ->assertHasErrors(['layingDropThreshold'])
        ->set('layingDropThreshold', 20)
        ->call('save')
        ->assertHasNoErrors();

    expect(app(AppSettingService::class)->layingDropThreshold())->toBe(20);
});

test('fiche animal : courbe de poids dès deux pesées', function () {
    $this->actingAs(User::factory()->admin()->create());
    $animal = Animal::factory()->create();
    AnimalEvent::factory()->create(['animal_id' => $animal->id, 'value' => 200, 'date' => CarbonImmutable::today()->subDays(30)->toDateString()]);

    Livewire::test(AnimalShow::class, ['animal' => $animal->id])->assertDontSee('Courbe de poids');

    AnimalEvent::factory()->create(['animal_id' => $animal->id, 'value' => 230, 'date' => CarbonImmutable::today()->toDateString()]);
    Livewire::test(AnimalShow::class, ['animal' => $animal->id])->assertSee('Courbe de poids');
});
