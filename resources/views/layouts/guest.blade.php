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
            <a href="/" wire:navigate class="flex flex-col items-center gap-3">
                {{-- Le nom figure déjà dans le logo : pas de titre texte en doublon. --}}
                <x-application-logo class="h-32 w-32" />
            </a>

            <div class="mt-8 w-full overflow-hidden rounded-xl border border-gray-200 bg-white px-6 py-6 shadow-sm sm:max-w-md dark:border-gray-800 dark:bg-gray-900">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
