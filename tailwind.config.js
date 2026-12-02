import defaultTheme from 'tailwindcss/defaultTheme';
import colors from 'tailwindcss/colors';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    // Dark mode piloté par la classe `dark` sur <html>, selon la préférence de l'utilisateur
    // (clair / sombre / système), et non uniquement par le réglage de l'appareil.
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Palette monochrome : le « gray » de Tailwind tire sur le bleu, on le remplace
                // par « neutral » (gris pur). Toutes les classes gray-* existantes en profitent.
                gray: colors.neutral,
                // Seule couleur d'accent, réservée aux alertes (stock bas, erreurs, éclosion imminente).
                accent: colors.red,
            },
        },
    },

    plugins: [forms],
};
