{{--
    <head> commun aux layouts app et guest.

    Le script de thème est inline et synchrone (pas de module Vite) : il doit poser la classe
    `dark` sur <html> AVANT le premier rendu, sinon la page « flashe » en blanc en mode sombre.
    Source de vérité : la préférence en base si l'utilisateur est connecté, sinon le localStorage
    (pages de connexion), sinon « system ».
--}}
@php($serverTheme = auth()->user()?->theme?->value)

<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="color-scheme" content="light dark">
<link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

<title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name', 'Ferme Bassoum') }}</title>

<script>
    (function () {
        const serverTheme = @js($serverTheme);
        const theme = serverTheme ?? localStorage.getItem('theme') ?? 'system';

        // Le localStorage sert de cache pour les pages invités et la navigation wire:navigate.
        localStorage.setItem('theme', theme);

        window.applyTheme = function (value) {
            const dark = value === 'dark'
                || (value === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', dark);
        };

        window.applyTheme(theme);
    })();
</script>

<!-- Fonts -->
<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

<!-- Scripts -->
@vite(['resources/css/app.css', 'resources/js/app.js'])
