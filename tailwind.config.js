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
                // Identité visuelle tirée du logo Ferme Bassoum (vert forêt #101D10, or #BC8E36).
                //
                // « gray » est remplacé par une échelle de neutres teintés de vert : du crème (50)
                // au vert-noir (950). Toutes les classes gray-* existantes (Breeze, profil, modales)
                // prennent ainsi l'ambiance du logo, en clair comme en sombre, sans réécrire les vues.
                gray: {
                    50: '#faf8f1',
                    100: '#f2f0e6',
                    200: '#e4e2d5',
                    300: '#cfcdbd',
                    400: '#a3a593',
                    500: '#767c69',
                    600: '#59614f',
                    700: '#3d4839',
                    800: '#273226',
                    900: '#182318',
                    950: '#0c150c',
                },
                // Vert de marque : sidebar, boutons principaux.
                forest: {
                    50: '#f2f6f0',
                    100: '#e1eadc',
                    200: '#c3d5b9',
                    300: '#9db98d',
                    400: '#759962',
                    500: '#567c45',
                    600: '#426236',
                    700: '#354e2d',
                    800: '#2b3f26',
                    900: '#1d2c1b',
                    950: '#101d10',
                },
                // Or : lien actif, focus, mises en avant (jamais pour les alertes).
                gold: {
                    50: '#fbf7ee',
                    100: '#f4e9cf',
                    200: '#e9d29d',
                    300: '#ddb867',
                    400: '#d1a346',
                    500: '#bc8e36',
                    600: '#a1712c',
                    700: '#815627',
                    800: '#6b4625',
                    900: '#5a3b22',
                    950: '#331e10',
                },
                // Rouge : réservé aux alertes (stock bas, erreurs, éclosion imminente).
                accent: colors.red,
            },
        },
    },

    plugins: [forms],
};
