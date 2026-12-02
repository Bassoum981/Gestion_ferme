/**
 * Point d'entrée JS. Alpine est fourni par Livewire 3 : on s'enregistre sur `alpine:init`
 * (déclenché au démarrage de Livewire, après le chargement de ce module).
 */

const THEMES = ['light', 'dark', 'system'];

/** Thème courant (mis en cache par le script inline du <head>). */
const currentTheme = () => localStorage.getItem('theme') ?? 'system';

document.addEventListener('alpine:init', () => {
    /**
     * Sélecteur clair / sombre / système.
     * Applique le thème immédiatement côté client, puis le persiste en base via
     * l'action Livewire `setTheme` du composant parent (si présent).
     */
    window.Alpine.data('themeSwitcher', () => ({
        theme: currentTheme(),

        set(value) {
            if (!THEMES.includes(value) || value === this.theme) {
                return;
            }

            this.theme = value;
            localStorage.setItem('theme', value);
            window.applyTheme(value);
            this.$wire?.setTheme(value);
        },
    }));
});

// En mode « système », suivre en direct un changement de réglage de l'appareil.
window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
    if (currentTheme() === 'system') {
        window.applyTheme('system');
    }
});

// wire:navigate remplace le <body> sans recharger la page : on réapplique par sécurité.
document.addEventListener('livewire:navigated', () => window.applyTheme(currentTheme()));
