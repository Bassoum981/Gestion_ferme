<?php

use App\Enums\Theme;
use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;

/**
 * Navigation principale : sidebar (desktop) / tiroir (mobile), sélecteur de thème, déconnexion.
 * Le tiroir mobile s'appuie sur `sidebarOpen`, déclaré dans layouts/app.blade.php.
 */
new class extends Component
{
    /**
     * Persiste la préférence de thème de l'utilisateur connecté.
     *
     * Appelée par le sélecteur Alpine après application côté client.
     * Action publique Livewire = appelable avec n'importe quelle valeur : on valide
     * strictement contre l'enum et on ne modifie que l'utilisateur authentifié.
     */
    public function setTheme(string $theme): void
    {
        $user = Auth::user();
        abort_if($user === null, 403);

        $validated = Validator::make(
            ['theme' => $theme],
            ['theme' => ['required', Rule::enum(Theme::class)]],
        )->validate();

        $user->update(['theme' => Theme::from($validated['theme'])]);
    }

    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<div>
    <!-- Barre du haut (mobile uniquement) -->
    <div class="sticky top-0 z-30 flex h-14 items-center gap-3 border-b border-forest-800 bg-forest-900 px-4 text-white lg:hidden">
        <button type="button" @click="sidebarOpen = true" class="-ml-2 inline-flex h-10 w-10 items-center justify-center rounded-lg text-forest-100 hover:bg-forest-800" aria-label="Ouvrir le menu">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" /></svg>
        </button>
        <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-2.5">
            <x-application-logo class="h-9 w-9" />
            <span class="font-semibold tracking-tight text-gold-300">{{ config('app.name', 'Ferme Bassoum') }}</span>
        </a>
    </div>

    <!-- Voile derrière le tiroir mobile -->
    <div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-forest-950/60 lg:hidden" style="display: none;"></div>

    <!-- Sidebar : fixe sur desktop, tiroir coulissant sur mobile -->
    <aside
        :class="{ '-translate-x-full': ! sidebarOpen }"
        class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-forest-800 bg-forest-900 text-white transition-transform duration-200 lg:translate-x-0"
    >
        <div class="relative border-b border-forest-800 px-4 pb-5 pt-6">
            <a href="{{ route('dashboard') }}" wire:navigate class="flex flex-col items-center gap-3 text-center">
                <x-application-logo class="h-24 w-24" />
                <span>
                    <span class="block text-sm font-semibold uppercase tracking-[0.2em] text-gold-300">{{ config('app.name', 'Ferme Bassoum') }}</span>
                    <span class="mt-0.5 block text-xs text-forest-200/70">Gestion d'exploitation</span>
                </span>
            </a>
            <button type="button" @click="sidebarOpen = false" class="absolute right-3 top-3 inline-flex h-10 w-10 items-center justify-center rounded-lg text-forest-100 hover:bg-forest-800 lg:hidden" aria-label="Fermer le menu">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>

        <!-- Modules : les entrées seront ajoutées sprint par sprint, filtrées par permission. -->
        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
            <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" wire:navigate>
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10" /></svg>
                Tableau de bord
            </x-nav-link>

            @can(\App\Enums\Permission::PoultryView->value)
                <x-nav-link :href="route('poultry.batches.index')" :active="request()->routeIs('poultry.batches.*')" wire:navigate>
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3c-3.3 0-6 4.5-6 9a6 6 0 0012 0c0-4.5-2.7-9-6-9z" /></svg>
                    Lots de volailles
                </x-nav-link>

                <x-nav-link :href="route('poultry.eggs.collections')" :active="request()->routeIs('poultry.eggs.*')" wire:navigate>
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12h16.5M5.25 12v6.75A1.5 1.5 0 006.75 20.25h10.5a1.5 1.5 0 001.5-1.5V12M8.25 12a3.75 3.75 0 017.5 0" /></svg>
                    Œufs
                </x-nav-link>
            @endcan

            @can(\App\Enums\Permission::StockView->value)
                <x-nav-link :href="auth()->user()->can(\App\Enums\Permission::ProductionRecord->value) ? route('production.index') : route('production.stock')" :active="request()->routeIs('production.*')" wire:navigate>
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" /></svg>
                    Produits finis
                </x-nav-link>
            @endcan

            @can(\App\Enums\Permission::InventoryConsume->value)
                <x-nav-link :href="route('inventory.index')" :active="request()->routeIs('inventory.*', 'expenses.*', 'suppliers.*')" wire:navigate>
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" /></svg>
                    {{ auth()->user()->can(\App\Enums\Permission::ExpensesManage->value) ? 'Intrants & dépenses' : 'Intrants' }}
                </x-nav-link>
            @endcan

            @can(\App\Enums\Permission::IncubationRecord->value)
                <x-nav-link :href="route('incubation.index')" :active="request()->routeIs('incubation.*')" wire:navigate>
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3c-3.3 0-6 4.5-6 9a6 6 0 0012 0c0-4.5-2.7-9-6-9zM9.5 13l1.5-1.5 1.5 1.5 1.5-1.5" /></svg>
                    Incubation
                </x-nav-link>
            @endcan

            @can(\App\Enums\Permission::LivestockView->value)
                <x-nav-link :href="route('livestock.herds.index')" :active="request()->routeIs('livestock.*')" wire:navigate>
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 9l2-4h12l2 4M6 9v8a2 2 0 002 2h8a2 2 0 002-2V9M9 13h.01M15 13h.01M10 16h4" /></svg>
                    Ruminants
                </x-nav-link>
            @endcan

            @can(\App\Enums\Permission::SettingsManage->value)
                <x-nav-link :href="route('settings.index')" :active="request()->routeIs('settings.*')" wire:navigate>
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" /></svg>
                    Paramétrage
                </x-nav-link>
            @endcan
        </nav>

        <!-- Pied de sidebar : thème + compte -->
        <div class="space-y-3 border-t border-forest-800 p-3">
            <div x-data="themeSwitcher" role="radiogroup" aria-label="Thème" class="grid grid-cols-3 gap-1 rounded-lg bg-forest-950/60 p-1">
                @foreach (\App\Enums\Theme::cases() as $option)
                    <button
                        type="button"
                        role="radio"
                        @click="set('{{ $option->value }}')"
                        :aria-checked="theme === '{{ $option->value }}'"
                        :class="theme === '{{ $option->value }}' ? 'bg-forest-800 text-gold-300 shadow-sm' : 'text-forest-200/70 hover:text-white'"
                        class="h-9 rounded-md text-xs font-medium transition"
                    >{{ $option->label() }}</button>
                @endforeach
            </div>

            <div class="px-3">
                <div class="truncate text-sm font-medium" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></div>
                <div class="truncate text-xs text-forest-200/70">{{ auth()->user()->email }}</div>
            </div>

            <div class="space-y-1">
                <x-nav-link :href="route('profile')" :active="request()->routeIs('profile')" wire:navigate>
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 7a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.1a7.5 7.5 0 0115 0" /></svg>
                    Profil
                </x-nav-link>

                <button type="button" wire:click="logout" class="flex h-11 w-full items-center gap-3 rounded-lg px-3 text-sm font-medium text-forest-100/80 transition hover:bg-forest-800 hover:text-white">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6A2.25 2.25 0 005.25 5.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" /></svg>
                    Déconnexion
                </button>
            </div>
        </div>
    </aside>
</div>
