{{-- Bouton principal : vert forêt en clair, or en sombre (contraste suffisant sur fond vert-noir). --}}
<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center px-4 py-2 bg-forest-800 dark:bg-gold-500 border border-transparent rounded-lg font-semibold text-xs text-white dark:text-forest-950 uppercase tracking-widest hover:bg-forest-700 dark:hover:bg-gold-400 active:bg-forest-900 dark:active:bg-gold-600 focus:outline-none focus:ring-2 focus:ring-gold-500 focus:ring-offset-2 dark:focus:ring-offset-gray-900 disabled:opacity-50 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
