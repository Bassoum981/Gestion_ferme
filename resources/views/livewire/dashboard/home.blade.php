{{-- Accueil de l'ouvrier et du vendeur : raccourcis et alertes de leur périmètre, sans montant. --}}
@php
    $user = auth()->user();
    $shortcuts = array_filter([
        [\App\Enums\Permission::PoultryRecord, 'poultry.eggs.collections', 'Collecte d\'œufs'],
        [\App\Enums\Permission::PoultryView, 'poultry.batches.index', 'Lots de volailles'],
        [\App\Enums\Permission::PoultryView, 'poultry.eggs.stock', 'Stock d\'œufs'],
        [\App\Enums\Permission::IncubationRecord, 'incubation.index', 'Incubation'],
        [\App\Enums\Permission::LivestockView, 'livestock.herds.index', 'Ruminants'],
        [\App\Enums\Permission::InventoryConsume, 'inventory.index', 'Intrants'],
        [\App\Enums\Permission::SalesManage, 'revenues.index', 'Recettes'],
        [\App\Enums\Permission::SalesManage, 'revenues.customers', 'Clients'],
    ], fn (array $shortcut): bool => $user->can($shortcut[0]->value));
@endphp
<div>
    <header class="border-b border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
            <h1 class="text-xl font-semibold tracking-tight">Bonjour, {{ $user->name }}</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ today()->translatedFormat('l j F Y') }}</p>
        </div>
    </header>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        <nav class="grid grid-cols-2 gap-3 sm:grid-cols-4" aria-label="Raccourcis">
            @foreach ($shortcuts as [$permission, $route, $label])
                <a href="{{ route($route) }}" wire:navigate class="flex h-20 items-center justify-center rounded-xl border border-gray-200 bg-white px-3 text-center text-base font-semibold transition hover:border-gold-500 dark:border-gray-800 dark:bg-gray-900">{{ $label }}</a>
            @endforeach
        </nav>

        @if ($user->canAny([\App\Enums\Permission::InventoryConsume->value, \App\Enums\Permission::IncubationRecord->value, \App\Enums\Permission::PoultryRecord->value]))
            @include('livewire.dashboard.partials.alerts')
        @endif

        @if ($eggStock !== [])
            <section>
                <h2 class="mb-2 text-sm font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Œufs en vrac</h2>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach ($eggStock as $row)
                        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $row['species'] }}</p>
                            <p class="mt-1 text-2xl font-semibold tabular-nums">{{ number_format($row['stock'], 0, ',', ' ') }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</div>
