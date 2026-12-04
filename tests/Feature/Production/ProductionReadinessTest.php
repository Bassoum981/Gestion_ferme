<?php

use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/*
 * Sprint 11 — Préparation à la production : contrôle de santé, en-têtes de sécurité,
 * sauvegardes planifiées hors du VPS.
 */

test('le contrôle de santé répond quand la base est joignable', function () {
    $this->get('/up')->assertOk();
});

test('le contrôle de santé échoue si la base ne répond pas', function () {
    // Le diagnostic interroge la base : une panne doit rendre /up en erreur (Coolify redémarre).
    config()->set('app.debug', false);
    DB::shouldReceive('connection')->andThrow(new RuntimeException('base indisponible'));

    $this->get('/up')->assertStatus(500);
});

test('le contrôle de santé écoute le diagnostic', function () {
    expect(Event::hasListeners(DiagnosingHealth::class))->toBeTrue();
});

test('les pages web portent les en-têtes de sécurité', function () {
    $this->get('/login')
        ->assertOk()
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy')
        // HSTS réservé aux requêtes HTTPS.
        ->assertHeaderMissing('Strict-Transport-Security');
});

test('HSTS est envoyé derrière HTTPS', function () {
    $this->get('https://localhost/login')
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
});

test('le schéma HTTPS transmis par le proxy est reconnu', function () {
    // Coolify termine TLS et transmet X-Forwarded-Proto : la requête doit être vue comme sécurisée.
    $this->withHeaders(['X-Forwarded-Proto' => 'https'])
        ->get('/login')
        ->assertHeader('Strict-Transport-Security');
});

test('les sauvegardes sont planifiées chaque nuit', function () {
    $commands = collect(app(Schedule::class)->events())
        ->mapWithKeys(fn (ScheduledEvent $event) => [
            trim(str($event->command)->after('artisan')->replace(["'", '"'], '')->toString()) => $event->expression,
        ]);

    expect($commands)
        ->toHaveKey('backup:clean', '0 1 * * *')
        ->toHaveKey('backup:run', '30 1 * * *')
        ->toHaveKey('backup:monitor', '0 7 * * *');
});

test('la sauvegarde porte sur la base et les justificatifs, vers le stockage distant', function () {
    expect(config('backup.backup.source.databases'))->toBe(['mysql'])
        ->and(config('backup.backup.source.files.include'))->toBe([storage_path('app/private')])
        ->and(config('backup.backup.destination.disks'))->toBe(['backups'])
        ->and(config('backup.monitor_backups.0.disks'))->toBe(['backups'])
        ->and(config('filesystems.disks.backups.driver'))->toBe('s3')
        // Un envoi raté doit lever une erreur, pas passer en silence.
        ->and(config('filesystems.disks.backups.throw'))->toBeTrue()
        ->and(config('database.connections.mysql.dump.use_single_transaction'))->toBeTrue();
});
