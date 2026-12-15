import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
                // Serifada dos títulos (com itálico para a palavra em destaque)
                bunny('Instrument Serif', {
                    weights: [400],
                    styles: ['normal', 'italic'],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        // Em dev o CSS vem do Vite (:5173); repassa /imgs pro Laravel (:8000), onde fica public/
        proxy: {
            '/imgs': 'http://localhost:8000',
        },
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
