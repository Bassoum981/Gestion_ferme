<?php

use App\Enums\AnimalStatus;
use App\Enums\PaymentMethod;
use App\Enums\ProductType;
use App\Enums\RevenueKind;
use App\Livewire\Sales\CustomerIndex;
use App\Livewire\Sales\RevenueIndex;
use App\Livewire\Sales\RevenueShow;
use App\Models\Animal;
use App\Models\Customer;
use App\Models\Packaging;
use App\Models\PoultryBatch;
use App\Models\Product;
use App\Models\Revenue;
use App\Models\User;
use App\Policies\CustomerPolicy;
use App\Policies\RevenuePolicy;
use App\Services\EggStockService;
use App\Services\RevenueService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

/**
 * Recette « autre » de $amount FCFA saisie par le service.
 */
function otherRevenue(int $amount = 10000, ?int $customerId = null): Revenue
{
    return app(RevenueService::class)->create([
        'date' => CarbonImmutable::today(), 'customer_id' => $customerId, 'kind' => RevenueKind::Other,
        'product_id' => null, 'quantity' => null, 'animal_id' => null, 'label' => 'Vente diverse',
        'amount' => $amount, 'description' => null, 'target_type' => null, 'target_id' => null,
    ]);
}

test('les policies des recettes et des clients sont enregistrées', function () {
    expect(Gate::getPolicyFor(Revenue::class))->toBeInstanceOf(RevenuePolicy::class)
        ->and(Gate::getPolicyFor(Customer::class))->toBeInstanceOf(CustomerPolicy::class);
});

test('recettes et clients : admin, jamais un compte sans rôle', function () {
    $this->actingAs(User::factory()->admin()->create());
    $revenue = otherRevenue();

    foreach (['admin'] as $role) {
        $this->actingAs(User::factory()->{$role}()->create());
        $this->get(route('revenues.index'))->assertOk()->assertSee($revenue->number);
        $this->get(route('revenues.customers'))->assertOk();
        $this->get(route('revenues.show', $revenue->id))->assertOk();
    }

    $this->actingAs(User::factory()->create());
    $this->get(route('revenues.index'))->assertForbidden();
    $this->get(route('revenues.customers'))->assertForbidden();
    $this->get(route('revenues.show', $revenue->id))->assertForbidden();
});

test('l\'admin saisit une recette d\'œufs : montant proposé, œufs sortis du vrac, encaissement immédiat', function () {
    $this->actingAs(User::factory()->admin()->create());
    $tray = Product::factory()->create(['type' => ProductType::Eggs, 'default_price' => 1500, 'packaging_id' => Packaging::factory()->create(['unit_quantity' => 30])->id]);
    app(EggStockService::class)->adjust($tray->species_id, CarbonImmutable::today(), 200, 'Stock initial');

    Livewire::test(RevenueIndex::class)
        ->call('create')
        ->set('form.kind', 'product')
        ->set('form.product_id', $tray->id)
        ->set('form.quantity', 4)
        ->assertSet('form.amount', 6000)
        ->assertSee('120 œufs sortiront du stock vrac')
        ->set('form.amount', 5500)
        ->set('paidMethod', PaymentMethod::OrangeMoney->value)
        ->call('store')
        ->assertHasNoErrors()
        ->assertDispatched('notify');

    $revenue = Revenue::sole();
    expect($revenue->amount)->toBe(5500)
        ->and($revenue->paid_amount)->toBe(5500)
        ->and($revenue->payments()->sole()->method)->toBe(PaymentMethod::OrangeMoney)
        ->and(app(EggStockService::class)->stock($tray->species_id))->toBe(80);
});

test('stock d\'œufs insuffisant : erreur affichée, rien n\'est enregistré', function () {
    $this->actingAs(User::factory()->admin()->create());
    $tray = Product::factory()->create(['type' => ProductType::Eggs, 'packaging_id' => Packaging::factory()->create(['unit_quantity' => 30])->id]);

    Livewire::test(RevenueIndex::class)
        ->call('create')
        ->set('form.product_id', $tray->id)
        ->set('form.quantity', 1)
        ->set('form.amount', 1500)
        ->set('paidNow', false)
        ->call('store')
        ->assertHasErrors(['form.amount']);

    expect(Revenue::count())->toBe(0);
});

test('après une erreur, un encaissement laissé vide suit le montant corrigé (pas d\'encaissement fantôme)', function () {
    $this->actingAs(User::factory()->admin()->create());
    $tray = Product::factory()->create(['type' => ProductType::Eggs, 'packaging_id' => Packaging::factory()->create(['unit_quantity' => 30])->id]);

    $component = Livewire::test(RevenueIndex::class)
        ->call('create')
        ->set('form.product_id', $tray->id)
        ->set('form.quantity', 1)
        ->set('form.amount', 10000)
        ->call('store')
        ->assertHasErrors(['form.amount'])
        ->assertSet('paidAmount', null);

    // Les œufs arrivent, le montant est corrigé : tout le nouveau montant est encaissé.
    $batch = PoultryBatch::factory()->create(['species_id' => $tray->species_id]);
    app(EggStockService::class)->recordCollection($batch, ['date' => CarbonImmutable::today(), 'collected' => 30, 'broken' => 0, 'notes' => null]);
    $component->set('form.amount', 15000)->call('store')->assertHasNoErrors();

    $revenue = Revenue::sole();
    expect($revenue->amount)->toBe(15000)
        ->and($revenue->paid_amount)->toBe(15000);
});

test('validation : libellé obligatoire pour une recette « autre », montant positif', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(RevenueIndex::class)
        ->call('create')
        ->set('form.kind', 'other')
        ->set('form.amount', 0)
        ->call('store')
        ->assertHasErrors(['form.label', 'form.amount']);
});

test('animal : vente refusée sans rôle, même en appel direct ; l\'admin la saisit', function () {
    $animal = Animal::factory()->create();

    mountedThenStranger(RevenueIndex::class)
        ->set('form.kind', 'animal')
        ->set('form.animal_id', $animal->id)
        ->set('form.amount', 300000)
        ->call('store')
        ->assertForbidden();

    $this->actingAs(User::factory()->admin()->create());
    Livewire::test(RevenueIndex::class)
        ->call('create')
        ->set('form.kind', 'animal')
        ->set('form.animal_id', $animal->id)
        ->set('form.amount', 300000)
        ->set('paidNow', false)
        ->call('store')
        ->assertHasNoErrors();

    expect($animal->refresh()->status)->toBe(AnimalStatus::Sold);
});

test('fiche : correction, encaissement plafonné, suppression d\'un encaissement ; refusée sans rôle', function () {
    $this->actingAs(User::factory()->admin()->create());
    $revenue = otherRevenue(10000);

    Livewire::test(RevenueShow::class, ['revenue' => $revenue->id])
        ->call('edit')
        ->set('form.amount', 8000)
        ->set('form.label', 'Fumier')
        ->call('save')
        ->assertHasNoErrors()
        ->call('openPayment')
        ->assertSet('payment.amount', 8000)
        ->set('payment.amount', 9000)
        ->call('savePayment')
        ->assertHasErrors(['payment.amount'])
        ->set('payment.amount', 3000)
        ->call('savePayment')
        ->assertHasNoErrors();

    $revenue->refresh();
    $payment = $revenue->payments()->sole();
    expect($revenue->amount)->toBe(8000)
        ->and($revenue->label)->toBe('Fumier')
        ->and($revenue->paid_amount)->toBe(3000);

    mountedThenStranger(RevenueShow::class, ['revenue' => $revenue->id])->call('deletePayment', $payment->id)->assertForbidden();

    $this->actingAs(User::factory()->admin()->create());
    Livewire::test(RevenueShow::class, ['revenue' => $revenue->id])->call('deletePayment', $payment->id)->assertHasNoErrors();
    expect($revenue->refresh()->paid_amount)->toBe(0);
});

test('un encaissement d\'une autre recette est refusé (404) ; l\'identifiant de la fiche est verrouillé', function () {
    $this->actingAs(User::factory()->admin()->create());
    $revenue = otherRevenue();
    $other = otherRevenue();
    $foreign = app(RevenueService::class)->recordPayment($other, CarbonImmutable::today(), 1000, PaymentMethod::Cash, null);

    Livewire::test(RevenueShow::class, ['revenue' => $revenue->id])->call('deletePayment', $foreign->id)->assertNotFound();

    expect(fn () => Livewire::test(RevenueShow::class, ['revenue' => $revenue->id])->set('revenueId', $other->id))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});

test('annulation : refusée sans rôle, motif obligatoire', function () {
    $this->actingAs(User::factory()->admin()->create());
    $revenue = otherRevenue();

    mountedThenStranger(RevenueShow::class, ['revenue' => $revenue->id])->call('openCancel')->assertForbidden();
    mountedThenStranger(RevenueShow::class, ['revenue' => $revenue->id])->call('cancel')->assertForbidden();

    $this->actingAs(User::factory()->admin()->create());
    Livewire::test(RevenueShow::class, ['revenue' => $revenue->id])
        ->call('openCancel')
        ->call('cancel')
        ->assertHasErrors(['cancelReason'])
        ->set('cancelReason', 'Doublon')
        ->call('cancel')
        ->assertHasNoErrors();

    expect($revenue->refresh()->isCancelled())->toBeTrue();
    Livewire::test(RevenueShow::class, ['revenue' => $revenue->id])->call('edit')->assertForbidden();
});

test('liste : mois, totaux encaissé / dû / créances, filtre « non soldées » tous mois confondus', function () {
    $this->actingAs(User::factory()->admin()->create());
    $old = otherRevenue(5000);
    $old->forceFill(['date' => CarbonImmutable::today()->subMonths(2)->startOfMonth()])->save();
    $current = otherRevenue(10000);
    app(RevenueService::class)->recordPayment($current, CarbonImmutable::today(), 4000, PaymentMethod::Cash, null);

    $component = Livewire::test(RevenueIndex::class);
    expect($component->get('totals'))->toBe(['due' => 10000, 'collected' => 4000, 'receivable' => 11000])
        ->and($component->get('revenues')->pluck('id')->all())->toBe([$current->id]);

    $unpaid = Livewire::withQueryParams(['filtre' => 'non-soldees'])->test(RevenueIndex::class);
    expect($unpaid->get('revenues')->pluck('id')->sort()->values()->all())->toBe([$old->id, $current->id]);

    Livewire::withQueryParams(['filtre' => 'toutes'])->test(RevenueIndex::class)->call('previousMonth')->call('previousMonth')
        ->assertSee(CarbonImmutable::today()->subMonths(2)->translatedFormat('F Y'))
        ->assertSee($old->number)
        ->assertDontSee($current->number);
});

test('clients : création, créance affichée, archivage refusé avec recettes', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(CustomerIndex::class)
        ->call('create')
        ->set('form.name', 'Restaurant Le Djoliba')
        ->set('form.type', 'restaurant')
        ->call('save')
        ->assertHasNoErrors();

    $customer = Customer::sole();
    otherRevenue(5000, $customer->id);

    Livewire::test(CustomerIndex::class)
        ->assertSee('Doit 5 000 FCFA')
        ->call('archive', $customer->id)
        ->assertDispatched('notify', type: 'error');
});
