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
                sans: ['Instrument Sans', 'Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                ct: {
                    primary: '#087BFA',
                    bright: '#009EFF',
                    navy: '#10234D',
                    lightblue: '#EAF5FF',
                    softbg: '#F4F9FF',
                    cyan: '#32C5E8',
                    green: '#26C6A0',
                }
            }
        },
    },

    plugins: [forms],
};
