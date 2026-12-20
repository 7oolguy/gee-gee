import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/filament/admin/theme.css',
                'resources/css/filament/painel/theme.css',
            ],
            refresh: true,
            fonts: [
                bunny('DM Sans', {
                    weights: [400, 500, 600, 700],
                    preload: [{ weight: 400 }],
                    optimizedFallbacks: false,
                }),
                bunny('Lora', {
                    weights: [500],
                    optimizedFallbacks: false,
                }),
                // Display face of the /painel panel (design canvas "papelaria rosé").
                bunny('Fraunces', {
                    weights: [400, 500],
                    styles: ['normal', 'italic'],
                    optimizedFallbacks: false,
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
