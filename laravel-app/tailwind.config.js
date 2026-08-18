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
                sans: ['"Inter"', ...defaultTheme.fontFamily.sans],
                display: ['"Space Grotesk"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                ink: {
                    50: '#FFF9E9',
                    100: '#F5EFD8',
                    200: '#E8DFB8',
                    300: '#C9C0A0',
                    400: '#8A8270',
                    500: '#5C564A',
                    600: '#3A362E',
                    700: '#242119',
                    800: '#141210',
                    900: '#0A0A0A',
                },
                brass: {
                    50: '#FFFBEB',
                    100: '#FFF3B0',
                    200: '#FFE873',
                    300: '#FFDE33',
                    400: '#FFD500',
                    500: '#E6C000',
                    600: '#B89900',
                    700: '#8A7300',
                },
                brutalBlue: '#3772FF',
                brutalPink: '#FF5CAA',
            },
            boxShadow: {
                brutal: '4px 4px 0 0 #0A0A0A',
                'brutal-lg': '8px 8px 0 0 #0A0A0A',
                'brutal-sm': '2px 2px 0 0 #0A0A0A',
            },
        },
    },

    plugins: [forms],
};
