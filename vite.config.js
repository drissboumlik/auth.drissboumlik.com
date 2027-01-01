import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    server: {
        host: '0.0.0.0',
        port: 5555,
        hmr: {
            host: 'localhost'
        },
        watch: {
            usePolling: false,
            ignored: ['**/node_modules/**', '**/dist/**', '**/public/**', '**/storage/**', '**/.git/**'],
        },
        cors: true,
        origin: 'http://localhost:5555'
    },
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/pages/auth.js',
                'resources/js/pages/profile.js',
                'resources/js/pages/users.js',
                'resources/js/pages/environment.js',
            ],
            refresh: true,
            fonts: [
                bunny('Inter', {
                    weights: [400, 500, 600, 700],
                    optimizedFallbacks: false,
                }),
            ],
        }),
        tailwindcss(),
    ],
});
