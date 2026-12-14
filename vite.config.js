import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/maps-gl.js',
            ],
            refresh: true,
        }),
    ],
    optimizeDeps: {
        include: ['@googlemaps/js-api-loader', 'maplibre-gl', 'three'],
    },
    build: {
        chunkSizeWarningLimit: 900,
        rollupOptions: {
            output: {
                manualChunks(id) {
                    if (id.includes('node_modules/three')) {
                        return 'vendor-three';
                    }
                    if (id.includes('node_modules/@googlemaps')) {
                        return 'vendor-google-maps';
                    }
                    if (id.includes('node_modules/maplibre-gl')) {
                        return 'vendor-maplibre';
                    }
                },
            },
        },
    },
});
