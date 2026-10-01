import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Identité visuelle de la plateforme OuiDay (espaces admin et couple).
 * Les thèmes des invitations (royal_kente, etc.) ont leurs propres variables.
 */
/** @type {import('tailwindcss').Config} */
export default {
    // Pas de mode sombre automatique : le back-office garde l'identité ivoire/or.
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Manrope', ...defaultTheme.fontFamily.sans],
                serif: ['"Cormorant Garamond"', ...defaultTheme.fontFamily.serif],
            },
            colors: {
                // Fonds chauds, couleur papier de faire-part.
                ivory: {
                    50: '#FDFBF7',
                    100: '#F8F3EA',
                    200: '#EFE5D3',
                    300: '#E2D3B8',
                },
                // Texte et surfaces sombres : brun-noir profond plutôt que gris.
                ink: {
                    400: '#8F8277',
                    500: '#6B5E54',
                    600: '#4F443C',
                    700: '#3D332C',
                    800: '#2A221D',
                    900: '#1C1714',
                },
                // Accent de la marque.
                gold: {
                    100: '#F6EDD9',
                    200: '#EEDCB3',
                    300: '#E2C98E',
                    400: '#D4B26A',
                    500: '#B98E3E',
                    600: '#9A7330',
                    700: '#7A5A26',
                },
                // Statuts des réponses.
                sage: { 50: '#EEF5F0', 500: '#4E8B66', 700: '#2F6446' },
                clay: { 50: '#FBEFEA', 500: '#C0603F', 700: '#8F3F26' },
                amber: { 50: '#FDF5E6', 500: '#D49A2A', 700: '#946512' },
            },
            boxShadow: {
                soft: '0 1px 2px rgba(28, 23, 20, .04), 0 8px 24px -8px rgba(28, 23, 20, .08)',
                lift: '0 2px 4px rgba(28, 23, 20, .05), 0 20px 40px -16px rgba(28, 23, 20, .18)',
            },
        },
    },

    plugins: [forms],
};
