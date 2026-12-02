{{--
    Logo de Ferme Bassoum présenté sur une tuile vert forêt (forest-950 = #101D10).

    Pourquoi : la tuile a exactement la couleur de l'anneau du badge. Le contour du logo
    (et le léger halo laissé par le détourage) s'y fond, seuls l'or et les animaux ressortent,
    en mode clair comme en sombre. Taille réglée par l'appelant (ex. class="h-24 w-24").
    Fichiers : public/images/logo.png (256 px, détouré), original resources/images/logo-original.png.
--}}
<span {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center justify-center rounded-[22%] bg-forest-950 shadow-md ring-1 ring-gold-500/40']) }}>
    <img src="{{ asset('images/logo.png') }}" alt="{{ config('app.name', 'Ferme Bassoum') }}" class="h-[88%] w-[88%] object-contain">
</span>
