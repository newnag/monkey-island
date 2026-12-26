import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['IBM Plex Sans Thai', 'Prompt', ...defaultTheme.fontFamily.sans],
                heading: ['Prompt', 'IBM Plex Sans Thai', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                quiz: {
                    bg: '#F8FAFC',
                    surface: '#FFFFFF',
                    single: '#2563EB',
                    mixed: '#EA580C',
                    fun: '#10B981',
                    ranking: '#6D28D9',
                    gold: '#F59E0B',
                },
            },
        },
    },

    plugins: [forms],
};
