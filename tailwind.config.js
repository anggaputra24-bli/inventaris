import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/View/**/*.php',
        // animations.js membangun markup skeleton lewat JS, jadi kelasnya
        // (skeleton-overlay dll) harus ikut dipindai agar tidak ter-purge.
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Poppins', ...defaultTheme.fontFamily.sans],
            },
            // Default transition disamakan dengan token di app.css, supaya kelas
            // `transition` yang sudah dipakai di markup otomatis memenuhi
            // ketentuan 200-400ms + easing lembut tanpa perlu diubah satu per satu.
            transitionDuration: {
                DEFAULT: '260ms',
            },
            transitionTimingFunction: {
                DEFAULT: 'cubic-bezier(0.22, 0.61, 0.36, 1)',
                soft: 'cubic-bezier(0.22, 0.61, 0.36, 1)',
            },
            colors: {
                brand: {
                    50: '#eef4fd',
                    100: '#dde9fb',
                    200: '#bcd2f6',
                    300: '#8fb4ef',
                    400: '#5d8fe6',
                    500: '#3a73dc',
                    600: '#2c63d1',
                    700: '#2453b4',
                    800: '#1f4592',
                    900: '#1c3a75',
                },
            },
        },
    },

    plugins: [forms],
};
