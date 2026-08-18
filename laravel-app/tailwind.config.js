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
                display: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Neutral scale (text, borders, backgrounds) — soft violet-tinted grays
                ink: {
                    50: '#FAFAFC',
                    100: '#F2F1F8',
                    200: '#E4E2F0',
                    300: '#C9C4DC',
                    400: '#9992B5',
                    500: '#6F6791',
                    600: '#544C74',
                    700: '#3D3659',
                    800: '#2A2440',
                    900: '#1A1530',
                },
                // Primary accent — indigo/violet
                brass: {
                    50: '#F5F3FF',
                    100: '#EDE9FE',
                    200: '#DDD6FE',
                    300: '#C4B5FD',
                    400: '#8B7CF6',
                    500: '#6C5CE7',
                    600: '#5B4BD6',
                    700: '#4C3FB0',
                },
                // Secondary accent — warm coral
                brutalPink: {
                    DEFAULT: '#FF6B5B',
                    50: '#FFF1EE',
                    100: '#FFE1DB',
                    400: '#FF8A78',
                    500: '#FF6B5B',
                    600: '#F04B3A',
                },
                // Tertiary accent — teal, for status variety (distinct from the violet primary)
                brutalBlue: {
                    DEFAULT: '#14B8A6',
                    50: '#F0FDFA',
                    100: '#CCFBF1',
                    400: '#2DD4BF',
                    500: '#14B8A6',
                },
            },
            boxShadow: {
                // Soft layered shadows — the primary shadow language now
                soft: '0 1px 2px rgba(26,21,48,0.04), 0 4px 12px rgba(26,21,48,0.08)',
                'soft-lg': '0 4px 8px rgba(26,21,48,0.06), 0 16px 32px rgba(26,21,48,0.12)',
                'soft-sm': '0 1px 2px rgba(26,21,48,0.06)',
                // Hard offset shadow — kept only as a deliberate, sparing neo-brutalist accent
                brutal: '3px 3px 0 0 #1A1530',
                'brutal-sm': '2px 2px 0 0 #1A1530',
            },
        },
    },

    plugins: [forms],
};
