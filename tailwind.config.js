import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', 'Inter', ...defaultTheme.fontFamily.sans],
                display: ['"Plus Jakarta Sans"', 'sans-serif'],
            },
            colors: {
                brand: {
                    teal: {
                        50: '#ecfeff',
                        100: '#cffafe',
                        200: '#a5f3fc',
                        300: '#67e8f9',
                        400: '#22d3ee',
                        500: '#179bb8',
                        600: '#0e6e85', // Signature brand oceanic teal
                        700: '#0e586c',
                        800: '#095466',
                        900: '#083344',
                    },
                    orange: {
                        50: '#fff7ed',
                        100: '#ffedd5',
                        200: '#fed7aa',
                        300: '#fdba74',
                        400: '#fb923c',
                        500: '#f15a24', // Sunset terracotta orange
                        600: '#ea580c',
                        700: '#c2410c',
                        800: '#9a3412',
                        900: '#7c2d12',
                    },
                    cyan: {
                        DEFAULT: '#22d3ee',
                        glow: '#38bdf8',
                    },
                    dark: {
                        base: '#04080C',
                        surface: '#0B1117',
                        card: '#111A22',
                        elevated: '#16222F',
                        border: 'rgba(255, 255, 255, 0.08)',
                        borderHover: 'rgba(255, 255, 255, 0.16)',
                    },
                },
            },
            boxShadow: {
                'glow-orange': '0 0 25px -5px rgba(241, 90, 36, 0.35)',
                'glow-teal': '0 0 25px -5px rgba(14, 110, 133, 0.35)',
                'glow-cyan': '0 0 25px -5px rgba(34, 211, 238, 0.3)',
            },
            backgroundImage: {
                'radial-glow': 'radial-gradient(circle at center, var(--tw-gradient-stops))',
            },
        },
    },

    plugins: [forms],
};
