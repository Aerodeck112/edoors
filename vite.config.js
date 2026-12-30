import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/site.css', 'resources/js/site.js', 'resources/css/panou.css', 'resources/js/panou.js'],
            refresh: true,
        }),
    ],
    build: { assetsInlineLimit: 0 },
});
