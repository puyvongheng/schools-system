import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import { VitePWA } from 'vite-plugin-pwa';
import viteCompression from 'vite-plugin-compression';
import Components from 'unplugin-vue-components/vite';
import { AntDesignVueResolver } from 'unplugin-vue-components/resolvers';
import AutoImport from 'unplugin-auto-import/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/js/app.js',
                'resources/css/app.css'
            ],
            ssr: 'resources/js/ssr.js',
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
        VitePWA({
            outDir: 'public/build',
            buildBase: '/build/',
            scope: '/',
            registerType: 'prompt',
            injectRegister: false,
            manifest: {
                name: 'National Meanchey University',
                short_name: 'NMU App',
                description: 'National Meanchey University Portal',
                start_url: '/',
                scope: '/',
                theme_color: '#ffffff',
                background_color: '#ffffff',
                display: 'standalone', // This ensures 100% app view without browser borders
                orientation: 'portrait',
                icons: [
                    {
                        src: '/img/logo/logo.png',
                        sizes: '192x192',
                        type: 'image/png'
                    },
                    {
                        src: '/img/logo/logo.png',
                        sizes: '512x512',
                        type: 'image/png'
                    }
                ]
            },
            workbox: {
                cleanupOutdatedCaches: true,
                globPatterns: ['**/*.{js,css,ico,png,svg}'],
                maximumFileSizeToCacheInBytes: 10 * 1024 * 1024, // 10 MiB limit
            },
            devOptions: {
                enabled: true,
                type: 'module',
            },
        }),
        AutoImport({
            imports: [
                'vue',
                {
                    '@inertiajs/vue3': ['useForm', 'usePage', 'router']
                }
            ],
            dts: false,
        }),
        Components({
            resolvers: [
                AntDesignVueResolver({
                    importStyle: false, // css in js
                }),
                // Custom resolver for Inertia components
                (componentName) => {
                    if (['Link', 'Head'].includes(componentName)) {
                        return { name: componentName, from: '@inertiajs/vue3' };
                    }
                },
            ],
            dts: false,
        }),
        // viteCompression({
        //     algorithm: 'gzip',
        //     ext: '.gz',
        // }),
    ],
    build: {
        chunkSizeWarningLimit: 1000,
        rollupOptions: {
            output: {
                manualChunks(id) {
                    if (id.includes('node_modules')) {
                        if (id.includes('ant-design-vue') || id.includes('@ant-design')) {
                            return 'vendor-ui';
                        }
                        if (id.includes('three') || id.includes('three-globe')) {
                            return 'vendor-graphics'; // Separating 3D graphics
                        }
                        if (id.includes('leaflet')) {
                            return 'vendor-maps'; // Separating maps
                        }
                        if (id.includes('apexcharts') || id.includes('chart.js')) {
                            return 'vendor-charts'; // Separating charts
                        }
                        if (id.includes('vue') || id.includes('@vue')) {
                            return 'vendor-core';
                        }
                        return 'vendor-utils';
                    }
                },
            },
        },
    },
});
