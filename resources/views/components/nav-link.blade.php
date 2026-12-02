{{--
    Lien de la sidebar (fond vert forêt). Lien actif en or, comme le soleil du logo.
    Grande zone cliquable (h-11) pour la saisie au doigt sur mobile.
--}}
@props(['active' => false])

@php
$classes = ($active ?? false)
            ? 'flex h-11 items-center gap-3 rounded-lg px-3 text-sm font-semibold bg-gold-500 text-forest-950 shadow-sm'
            : 'flex h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium text-forest-100/80 hover:bg-forest-800 hover:text-white transition';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} @if ($active) aria-current="page" @endif>
    {{ $slot }}
</a>
