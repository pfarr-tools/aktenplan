import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import fs from 'fs'

export default defineConfig({
    server: {
        hmr: {
            host: 'aktenplan.pfarr.tools',
        },
        https: {
            key: fs.readFileSync('/home/peregrinus/.certs/aktenplan/privkey.pem'),
            cert: fs.readFileSync('/home/peregrinus/.certs/aktenplan/cert.pem'),
        },
    },
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ],
});
