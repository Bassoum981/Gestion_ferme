{{-- Lien de la sidebar. Grande zone cliquable (h-11) pour la saisie au doigt sur mobile. --}}
@props(['active' => false])

@php
$classes = ($active ?? false)
            ? 'flex h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium bg-gray-900 text-white dark:bg-white dark:text-gray-900'
            : 'flex h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white transition';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} @if ($active) aria-current="page" @endif>
    {{ $slot }}
</a>
