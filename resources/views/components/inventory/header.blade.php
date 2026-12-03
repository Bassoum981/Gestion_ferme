{{--
    En-tête commun « Intrants & dépenses » : onglets selon les droits (dépenses et fournisseurs : admin).
    L'onglet actif est passé explicitement (request()->routeIs() est faux pendant /livewire/update).
--}}
@props(['title', 'active', 'subtitle' => null])

<header class="border-b border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
    <div class="mx-auto max-w-7xl px-4 pt-5 sm:px-6 lg:px-8">
        <p class="text-xs font-semibold uppercase tracking-wider text-gold-600 dark:text-gold-400">Intrants & dépenses</p>
        <div class="mt-1 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold tracking-tight">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex flex-wrap gap-2">{{ $actions }}</div>
            @endisset
        </div>

        @php($admin = auth()->user()->can(\App\Enums\Permission::ExpensesManage->value))
        <nav class="-mb-px mt-4 flex gap-5 overflow-x-auto text-sm" aria-label="Intrants et dépenses">
            @foreach (array_filter([
                'inventory' => ['inventory.index', 'Intrants'],
                'expenses' => $admin ? ['expenses.index', 'Dépenses'] : null,
                'suppliers' => $admin ? ['suppliers.index', 'Fournisseurs'] : null,
            ]) as $key => [$route, $label])
                <a href="{{ route($route) }}" wire:navigate
                    @class([
                        'whitespace-nowrap border-b-2 pb-3 font-medium transition',
                        'border-gold-500 text-gray-900 dark:text-white' => $key === $active,
                        'border-transparent text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white' => $key !== $active,
                    ])>{{ $label }}</a>
            @endforeach
        </nav>
    </div>
</header>
