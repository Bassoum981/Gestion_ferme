{{--
    Logo de Ferme Bassoum (public/images/logo.png, 256 px, fond transparent).
    Taille réglée par l'appelant (ex. class="h-9 w-9"). Original 500 px : resources/images/logo.png.
--}}
<img src="{{ asset('images/logo.png') }}" alt="{{ config('app.name', 'Ferme Bassoum') }}" {{ $attributes->merge(['class' => 'shrink-0 object-contain']) }}>
