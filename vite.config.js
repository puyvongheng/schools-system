import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
export default defineConfig({


    plugins: [
        laravel({
            input: [
                'resources/js/app.js',
                'resources/css/app.css'
            ],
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


    // 
    // ធ្វើការម្នាក់ឯង (Local): មិនបាច់ប្រើ server: ក៏ដើរដែរ។

    // ធ្វើការជាក្រុម ឬ Demo (Tunnel): ត្រូវតែប្រើ server: ដើម្បីឱ្យ Hot Reload និង Assets ដើរតាម Online បាន។


    // server: {
    //     host: '0.0.0.0', // អនុញ្ញាតឱ្យម៉ាស៊ីនខាងក្រៅចូលបាន
    //     hmr: {
    //         host: 'dev.koykoy.online', // Domain របស់បង
    //         protocol: 'wss',           // ប្រើ WebSocket Secure (wss)
    //         clientPort: 443,           // បង្ខំឱ្យ Browser ហៅតាម Port 443
    //     },
    // },


});
