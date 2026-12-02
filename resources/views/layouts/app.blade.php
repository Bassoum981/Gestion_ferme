{{--
    Layout des pages authentifiées.
    Desktop (≥ lg) : sidebar fixe à gauche. Mobile : barre du haut + sidebar en tiroir.
    L'état `sidebarOpen` est porté ici et partagé (portée Alpine) avec le composant de navigation.
    La classe `dark` est aussi posée côté serveur pour un premier rendu sans flash.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => auth()->user()?->theme === \App\Enums\Theme::Dark])>
    <head>
        @include('layouts.partials.head')
    </head>
    <body class="font-sans antialiased bg-gray-50 text-gray-900 dark:bg-gray-950 dark:text-gray-100">
        <div x-data="{ sidebarOpen: false }" x-on:keydown.escape.window="sidebarOpen = false" class="min-h-screen">
            <livewire:layout.navigation />

            <div class="lg:pl-64">
                <!-- Page Heading -->
                @if (isset($header))
                    <header class="border-b border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
                        <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
                            {{ $header }}
                        </div>
                    </header>
                @endif

                <!-- Page Content -->
                <main>
                    {{ $slot }}
                </main>
            </div>

            <x-toast />
        </div>
    </body>
</html>
