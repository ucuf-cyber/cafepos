import forms from '@tailwindcss/forms';

const token = (name) => `rgb(var(--${name}) / <alpha-value>)`;

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './app/Support/**/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],
    theme: {
        extend: {
            fontFamily: {
                display: ['"Bricolage Grotesque Variable"', 'system-ui', 'sans-serif'],
                sans: ['"Plus Jakarta Sans Variable"', 'system-ui', 'sans-serif'],
            },
            // Nilai warna ada di resources/css/app.css (terang & gelap).
            colors: {
                bg: token('bg'),
                surface: token('surface'),
                sunken: token('sunken'),
                line: token('line'),
                ink: token('ink'),
                muted: token('muted'),
                brand: { DEFAULT: token('brand'), strong: token('brand-strong'), soft: token('brand-soft'), on: token('on-brand') },
                accent: { DEFAULT: token('accent'), on: token('on-accent') },
                side: token('side'),
                good: { DEFAULT: token('good'), soft: token('good-soft') },
                warn: { DEFAULT: token('warn'), soft: token('warn-soft') },
                bad: { DEFAULT: token('bad'), soft: token('bad-soft') },
                info: { DEFAULT: token('info'), soft: token('info-soft') },
            },
        },
    },
    plugins: [forms({ strategy: 'class' })],
};
