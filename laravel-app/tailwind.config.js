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
                sans: ['"Cabin"', ...defaultTheme.fontFamily.sans],
                body: ['"Cabin"', ...defaultTheme.fontFamily.sans],
                display: ['"Nunito Sans"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Flat brand tokens (kristi.digital-inspired neo-brutalist palette)
                cream: '#F9F5F2',
                title: '#282825',
                heading: '#0D0C22',
                body: '#52514E',

                // Neutral scale — near-black/gray, derived from title/body/cream.
                // Replaces the old violet-tinted "ink" scale; the token name is kept
                // so existing markup restyles automatically, but no purple remains.
                ink: {
                    DEFAULT: '#282825',
                    50: '#FAF8F6',
                    100: '#F2EEEA',
                    200: '#E3DDD6',
                    300: '#C9C1B8',
                    400: '#9C948B',
                    500: '#7A736C',
                    600: '#52514E',
                    700: '#3D3C3A',
                    800: '#282825',
                    900: '#0D0C22',
                },

                // Sticker accent colors
                yellow: {
                    DEFAULT: '#F7CB45',
                    50: '#FEFAED',
                    100: '#FDF3D2',
                    200: '#FBE7A5',
                    300: '#F9DB78',
                    400: '#F8D262',
                    500: '#F7CB45',
                    600: '#E0B32E',
                    700: '#B98F20',
                },
                pink: {
                    DEFAULT: '#FF91E7',
                    50: '#FFF3FC',
                    100: '#FFE1FA',
                    200: '#FFC7F5',
                    300: '#FFA9EF',
                    400: '#FF91E7',
                    500: '#FF6FDD',
                    600: '#F04BC9',
                    700: '#C22FA0',
                },
                blue: {
                    DEFAULT: '#91A8ED',
                    50: '#F1F4FD',
                    100: '#E1E8FB',
                    200: '#C3D0F7',
                    300: '#A5B9F1',
                    400: '#91A8ED',
                    500: '#7089E0',
                    600: '#4F6BD1',
                    700: '#3B52A8',
                },
                green: {
                    DEFAULT: '#22A094',
                    50: '#E8F8F6',
                    100: '#C7EEE9',
                    200: '#96DDD3',
                    300: '#5FC7BA',
                    400: '#34B3A5',
                    500: '#22A094',
                    600: '#1B8175',
                    700: '#15645C',
                },
                coral: {
                    DEFAULT: '#FF7D59',
                    50: '#FFF1EC',
                    100: '#FFDDD0',
                    200: '#FFBBA1',
                    300: '#FF9C79',
                    400: '#FF7D59',
                    500: '#F2603A',
                    600: '#DA4A24',
                    700: '#B03A1C',
                },
            },
            borderRadius: {
                xl2: '20px',
            },
            boxShadow: {
                // Hard offset "sticker" shadow — the primary shadow language.
                brutal: '3px 3px 0 0 #282825',
                'brutal-lg': '6px 6px 0 0 #282825',
                'brutal-sm': '2px 2px 0 0 #282825',
                // Kept as thin aliases so any leftover soft-shadow utility class
                // still renders using the ink border color instead of purple.
                soft: '0 1px 2px rgba(40,40,37,0.06), 0 4px 12px rgba(40,40,37,0.10)',
                'soft-lg': '0 4px 8px rgba(40,40,37,0.08), 0 16px 32px rgba(40,40,37,0.14)',
                'soft-sm': '0 1px 2px rgba(40,40,37,0.08)',
            },
        },
    },

    plugins: [forms],
};
