import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],
    theme: {
        extend: {
            fontFamily: { sans: [...defaultTheme.fontFamily.sans] },
            colors: { ink: '#172e25', ochre: '#d4f27a', paper: '#f3f6f4' },
        },
    },
    plugins: [forms],
};
