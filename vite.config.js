import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/sass/app.scss',
                'resources/js/app.js',
                // Storefront ("Aurora Bazaar", phase 10). GSAP/Lenis are split into a lazy chunk (motion.js).
                'resources/storefront/css/app.css',
                'resources/storefront/js/app.js',
            ],
            refresh: true,
        }),
    ],
    build: {
        cssCodeSplit: true,
    },
});
