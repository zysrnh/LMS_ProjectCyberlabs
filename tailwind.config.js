import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            colors: {
                navy: {
                    800: '#243070',
                    900: '#1B2559',
                },
                indigo: {
                    50: '#EEEFFA',
                    600: '#3B3FA0',
                },
                orange: {
                    50: '#FEF1E8',
                    500: '#F26B1D',
                },
                gray: {
                    50: '#F7F8FB',
                    200: '#E4E7EF',
                    500: '#6B7390',
                    900: '#141A33',
                },
                success: '#2E9E6B',
                danger: '#D64545',
            },
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            borderRadius: {
                DEFAULT: '8px',
                lg: '12px',
            },
            maxWidth: {
                exam: '720px',
                admin: '1120px',
            },
        },
    },

    plugins: [forms],
};
