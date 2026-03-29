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
            // ផ្ទុកទំព័រឡើងវិញដោយស្វ័យប្រវត្តិ (Auto Refresh)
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
