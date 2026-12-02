{{--
    Logo de Ferme Bassoum (version claire, fond crème intégré) présenté en tuile arrondie.

    Le logo a son propre fond crème : posé tel quel, il ressort sur la sidebar vert forêt
    comme en mode sombre ; le liseré or le détache du fond crème des pages en mode clair.
    Taille réglée par l'appelant (ex. class="h-24 w-24").
    Fichiers : public/images/logo.png (320 px, bords rognés de 6 px), original resources/images/logo.png.
--}}
<span {{ $attributes->merge(['class' => 'inline-flex shrink-0 overflow-hidden rounded-[22%] shadow-md ring-1 ring-gold-500/50']) }}>
    <img src="{{ asset('images/logo.png') }}" alt="{{ config('app.name', 'Ferme Bassoum') }}" class="h-full w-full object-cover">
</span>
