<?php

use App\Exceptions\Domain\EntityInUseException;
use App\Livewire\Settings\ExpenseCategoryManager;
use App\Models\ExpenseCategory;
use App\Models\User;
use App\Policies\ExpenseCategoryPolicy;
use App\Repositories\Contracts\ExpenseCategoryRepositoryInterface;
use App\Repositories\Eloquent\EloquentExpenseCategoryRepository;
use App\Services\ExpenseCategoryService;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

test('la policy des catégories de dépenses est enregistrée', function () {
    expect(Gate::getPolicyFor(ExpenseCategory::class))->toBeInstanceOf(ExpenseCategoryPolicy::class);
});

test('accès aux catégories : admin oui, ouvrier et vendeur non', function () {
    $this->actingAs(User::factory()->admin()->create())->get(route('settings.expense-categories'))->assertOk();
    $this->actingAs(User::factory()->worker()->create())->get(route('settings.expense-categories'))->assertForbidden();
    $this->actingAs(User::factory()->seller()->create())->get(route('settings.expense-categories'))->assertForbidden();
});

test('l\'admin crée, renomme puis archive une catégorie', function () {
    $this->actingAs(User::factory()->admin()->create());

    $component = Livewire::test(ExpenseCategoryManager::class)
        ->call('create')
        ->set('form.name', '  Énergie ')
        ->call('save')
        ->assertHasNoErrors();

    $category = ExpenseCategory::where('name', 'Énergie')->sole();

    $component->call('edit', $category->id)->set('form.name', 'Énergie et eau')->call('save')->assertHasNoErrors();
    expect($category->fresh()->name)->toBe('Énergie et eau');

    $component->call('archive', $category->id);
    expect($category->fresh()->trashed())->toBeTrue();
});

test('le nom est obligatoire et unique', function () {
    $this->actingAs(User::factory()->admin()->create());
    ExpenseCategory::factory()->create(['name' => 'Transport']);

    Livewire::test(ExpenseCategoryManager::class)
        ->call('create')
        ->call('save')
        ->assertHasErrors(['form.name' => 'required'])
        ->set('form.name', 'Transport')
        ->call('save')
        ->assertHasErrors(['form.name' => 'unique']);
});

test('refuse d\'archiver une catégorie utilisée', function () {
    $category = ExpenseCategory::factory()->create();
    $repository = Mockery::mock(EloquentExpenseCategoryRepository::class)->makePartial();
    $repository->shouldReceive('isInUse')->andReturnTrue();
    app()->instance(ExpenseCategoryRepositoryInterface::class, $repository);

    expect(fn () => app(ExpenseCategoryService::class)->archive($category))->toThrow(EntityInUseException::class);
});

test('chaque action vérifie l\'autorisation', function (string $action, bool $withId) {
    $category = ExpenseCategory::factory()->create();
    $this->actingAs(User::factory()->admin()->create());
    $component = Livewire::test(ExpenseCategoryManager::class);

    $this->actingAs(User::factory()->worker()->create());
    $component->call($action, ...($withId ? [$category->id] : []))->assertForbidden();
})->with([
    'create' => ['create', false],
    'edit' => ['edit', true],
    'save' => ['save', false],
    'archive' => ['archive', true],
]);
