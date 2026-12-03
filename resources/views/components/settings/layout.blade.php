{{--
    Gabarit commun des pages de paramétrage : titre, sous-navigation entre sections, contenu.
    Les sections n'apparaissent dans la sous-navigation qu'une fois leur route déclarée.
--}}
@props(['title', 'description' => null])

@php
    $sections = [
        'settings.species' => 'Espèces',
        'settings.buildings' => 'Bâtiments',
        'settings.incubators' => 'Couveuses',
        'settings.packagings' => 'Conditionnements',
        'settings.products' => 'Produits',
        'settings.expense-categories' => 'Catégories de dépenses',
        'settings.alerts' => 'Alertes',
    ];
@endphp

<div>
    <header class="border-b border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <div class="mx-auto max-w-7xl px-4 pt-5 sm:px-6 lg:px-8">
            <p class="text-xs font-semibold uppercase tracking-wider text-gold-600 dark:text-gold-400">Paramétrage</p>
            <div class="mt-1 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 class="text-xl font-semibold tracking-tight">{{ $title }}</h1>
                    @if ($description)
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $description }}</p>
                    @endif
                </div>
                {{ $actions ?? '' }}
            </div>

            <nav class="-mb-px mt-4 flex gap-5 overflow-x-auto text-sm" aria-label="Sections du paramétrage">
                @foreach ($sections as $route => $label)
                    @if (Route::has($route))
                        <a href="{{ route($route) }}" wire:navigate
                           @class([
                               'whitespace-nowrap border-b-2 pb-3 font-medium transition',
                               'border-gold-500 text-gray-900 dark:text-white' => request()->routeIs($route),
                               'border-transparent text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white' => ! request()->routeIs($route),
                           ])>{{ $label }}</a>
                    @endif
                @endforeach
            </nav>
        </div>
    </header>

    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        {{ $slot }}
    </div>
</div>
