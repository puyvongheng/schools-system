// import defaultTheme from 'tailwindcss/defaultTheme';
// import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: ['class', '[data-bs-theme="dark"]'], // Support both class and data-bs-theme attribute

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.{vue,js,ts,jsx,tsx}',
    ],

    corePlugins: {
        preflight: false,
    },

    theme: {
        extend: {

            colors: {
                antdark: '#141414',

                primary: 'var(--primary-color)',
                nmu: {
                    blue: {
                        DEFAULT: '#002D72',
                        dark: '#3B82F6',
                        bright: '#1E40AF',
                        'bright-dark': '#60A5FA',
                    },
                    gold: {
                        DEFAULT: '#E5B80B',
                        dark: '#FBBF24',
                    }
                },
                surface: {
                    DEFAULT: '#FFFFFF',
                    dark: '#1E293B',
                },
                background: {
                    DEFAULT: '#F8FAFC',
                    dark: '#0F172A',
                }
            }
        },
    },

    plugins: [],
};
