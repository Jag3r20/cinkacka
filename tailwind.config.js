import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

const brand = {
    50: '#F4F6FD',
    100: '#E7EAFB',
    200: '#CFD5F6',
    300: '#AAB4EE',
    400: '#7F8CE3',
    500: '#4E5FD4',
    600: '#3E4EC2',
    700: '#3140A3',
    800: '#253080',
    900: '#182059',
    950: '#050A44',
};

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'media',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                display: ['"Space Grotesk"', 'Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                ink: '#10153A',
                deep: '#050A44',
                lavender: '#F4F6FD',
                brand,
                // Dark mode = navy lightened a few steps, not inverted
                night: {
                    DEFAULT: '#0B1040',
                    surface: '#141A52',
                    raised: '#1C2360',
                    line: '#2A3175',
                },
                // Remapped so untouched views (forms, pagination) inherit the Sociya palette
                indigo: brand,
                gray: {
                    50: '#F7F8FC',
                    100: '#EEF0F8',
                    200: '#E2E5F0',
                    300: '#CBD0E2',
                    400: '#9CA3C2',
                    500: '#656C8F',
                    600: '#4C5376',
                    700: '#2A3175',
                    800: '#141A52',
                    900: '#0B1040',
                    950: '#050A44',
                },
            },
            borderRadius: {
                card: '16px',
                panel: '24px',
            },
            letterSpacing: {
                eyebrow: '0.18em',
                tightest: '-0.035em',
            },
        },
    },

    plugins: [forms],
};
