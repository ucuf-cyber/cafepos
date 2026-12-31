import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/pages/customer.js',
                'resources/js/pages/kasir.js',
                'resources/js/pages/owner.js',
            ],
            refresh: true,
        }),
    ],
});
