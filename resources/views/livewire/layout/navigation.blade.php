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
    <div class="sticky top-0 z-30 flex h-14 items-center gap-3 border-b border-gray-200 bg-white/90 px-4 backdrop-blur lg:hidden dark:border-gray-800 dark:bg-gray-900/90">
        <button type="button" @click="sidebarOpen = true" class="-ml-2 inline-flex h-10 w-10 items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800" aria-label="Ouvrir le menu">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" /></svg>
        </button>
        <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-2 font-semibold tracking-tight">
            <x-application-logo class="h-9 w-9" />
            {{ config('app.name', 'Ferme Bassoum') }}
        </a>
    </div>

    <!-- Voile derrière le tiroir mobile -->
    <div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-gray-950/50 lg:hidden" style="display: none;"></div>

    <!-- Sidebar : fixe sur desktop, tiroir coulissant sur mobile -->
    <aside
        :class="{ '-translate-x-full': ! sidebarOpen }"
        class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-gray-200 bg-white transition-transform duration-200 lg:translate-x-0 dark:border-gray-800 dark:bg-gray-900"
    >
        <div class="flex h-14 items-center justify-between px-4 lg:h-16">
            <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-2 font-semibold tracking-tight">
                <x-application-logo class="h-9 w-9" />
                {{ config('app.name', 'Ferme Bassoum') }}
            </a>
            <button type="button" @click="sidebarOpen = false" class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-100 lg:hidden dark:hover:bg-gray-800" aria-label="Fermer le menu">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>

        <!-- Modules : les entrées seront ajoutées sprint par sprint, filtrées par permission. -->
        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
            <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" wire:navigate>
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10" /></svg>
                Tableau de bord
            </x-nav-link>
        </nav>

        <!-- Pied de sidebar : thème + compte -->
        <div class="space-y-3 border-t border-gray-200 p-3 dark:border-gray-800">
            <div x-data="themeSwitcher" role="radiogroup" aria-label="Thème" class="grid grid-cols-3 gap-1 rounded-lg bg-gray-100 p-1 dark:bg-gray-800">
                @foreach (\App\Enums\Theme::cases() as $option)
                    <button
                        type="button"
                        role="radio"
                        @click="set('{{ $option->value }}')"
                        :aria-checked="theme === '{{ $option->value }}'"
                        :class="theme === '{{ $option->value }}' ? 'bg-white text-gray-900 shadow-sm dark:bg-gray-950 dark:text-white' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white'"
                        class="h-9 rounded-md text-xs font-medium transition"
                    >{{ $option->label() }}</button>
                @endforeach
            </div>

            <div class="px-3">
                <div class="truncate text-sm font-medium" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></div>
                <div class="truncate text-xs text-gray-500 dark:text-gray-400">{{ auth()->user()->email }}</div>
            </div>

            <div class="space-y-1">
                <x-nav-link :href="route('profile')" :active="request()->routeIs('profile')" wire:navigate>
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 7a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.1a7.5 7.5 0 0115 0" /></svg>
                    Profil
                </x-nav-link>

                <button type="button" wire:click="logout" class="flex h-11 w-full items-center gap-3 rounded-lg px-3 text-sm font-medium text-gray-600 transition hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6A2.25 2.25 0 005.25 5.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" /></svg>
                    Déconnexion
                </button>
            </div>
        </div>
    </aside>
</div>
