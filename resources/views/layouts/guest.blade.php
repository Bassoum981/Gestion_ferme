{{--
    Layout des pages invités (connexion, mot de passe oublié…).
    Pas de sélecteur de thème ici : on applique la dernière préférence connue (localStorage) ou celle de l'appareil.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('layouts.partials.head')
    </head>
    <body class="font-sans antialiased bg-gray-50 text-gray-900 dark:bg-gray-950 dark:text-gray-100">
        <div class="flex min-h-screen flex-col items-center px-4 pt-10 sm:justify-center sm:pt-0">
            <a href="/" wire:navigate class="flex flex-col items-center gap-4 text-center">
                <x-application-logo class="h-36 w-36" />
                <span>
                    <span class="block text-lg font-semibold uppercase tracking-[0.2em] text-forest-900 dark:text-gold-300">{{ config('app.name', 'Ferme Bassoum') }}</span>
                    <span class="mt-1 block text-sm text-gray-500 dark:text-gray-400">Gestion d'exploitation</span>
                </span>
            </a>

            <div class="mt-8 w-full overflow-hidden rounded-xl border border-gray-200 bg-white px-6 py-6 shadow-sm sm:max-w-md dark:border-gray-800 dark:bg-gray-900">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
