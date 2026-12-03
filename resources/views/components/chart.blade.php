{{--
    Graphique ApexCharts (composant Alpine `apexChart`, resources/js/app.js).
    `config` : type, series, categories, colors (tokens : forest, gold, gray, accent), format
    (percent, fcfa, kg). wire:ignore : Livewire ne touche pas au SVG ; changer la clé (wire:key)
    pour redessiner avec de nouvelles données.
--}}
@props(['config'])

<div wire:ignore x-data="apexChart(@js($config))" {{ $attributes }}>
    <div x-ref="canvas"></div>
</div>
