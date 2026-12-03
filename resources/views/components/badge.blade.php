{{-- Pastille de statut. Couleurs : neutral (défaut), success (vert), muted (archivé / inactif), alert (rouge : alertes uniquement). --}}
@props(['color' => 'neutral'])

<span {{ $attributes->class([
    'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium',
    'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300' => $color === 'neutral',
    'bg-forest-100 text-forest-800 dark:bg-forest-900 dark:text-forest-200' => $color === 'success',
    'bg-gray-100 text-gray-400 dark:bg-gray-800 dark:text-gray-500' => $color === 'muted',
    'bg-accent-100 text-accent-700 dark:bg-accent-900/40 dark:text-accent-300' => $color === 'alert',
]) }}>{{ $slot }}</span>
