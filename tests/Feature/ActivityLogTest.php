<?php

use App\Enums\Theme;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;

/*
 * Journal d'audit (spatie/laravel-activitylog v5) via App\Models\Concerns\LogsBusinessActivity.
 * Exemple sur User en attendant les modèles métier.
 */
test('une modification est journalisée avec son auteur et les valeurs avant / après', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create(['name' => 'Moussa']);

    $this->actingAs($admin);
    $user->update(['name' => 'Moussa Traoré']);

    $activity = Activity::query()->where('event', 'updated')->latest('id')->firstOrFail();

    expect($activity->log_name)->toBe('users')
        ->and($activity->subject->is($user))->toBeTrue()
        ->and($activity->causer->is($admin))->toBeTrue()
        ->and($activity->attribute_changes['attributes'])->toBe(['name' => 'Moussa Traoré'])
        ->and($activity->attribute_changes['old'])->toBe(['name' => 'Moussa']);
});

test('les mots de passe ne sont jamais écrits dans le journal', function () {
    $user = User::factory()->create(['password' => 'SecretInitial1']);
    $user->update(['password' => 'SecretModifie2']);

    $logged = Activity::query()->where('subject_id', $user->id)->get()
        ->map(fn (Activity $activity) => json_encode($activity->attribute_changes))
        ->implode(' ');

    expect($logged)->not->toContain('password')
        ->and($logged)->not->toContain('SecretInitial1');
});

test("un simple changement de thème ne crée pas d'entrée", function () {
    $user = User::factory()->create();
    $before = Activity::count();

    $user->update(['theme' => Theme::Dark]);

    expect(Activity::count())->toBe($before);
});

test('la création est journalisée', function () {
    $user = User::factory()->create(['name' => 'Awa']);

    $activity = Activity::query()->where('event', 'created')->where('subject_id', $user->id)->sole();

    expect($activity->attribute_changes['attributes'])->toMatchArray(['name' => 'Awa', 'email' => $user->email]);
});
