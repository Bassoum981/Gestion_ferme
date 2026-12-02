{{-- Tableau de bord : contenu provisoire, les KPI arrivent au sprint 10. --}}
<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold tracking-tight">Tableau de bord</h1>
    </x-slot>

    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
            Bienvenue, {{ auth()->user()->name }}.
        </div>
    </div>
</x-app-layout>
