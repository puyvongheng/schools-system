import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';


export default defineConfig({

    plugins: [
        laravel({
        input: [
                'resources/js/app.js', 
                'resources/css/app.css' 
            // កំណត់ឯកសារគោល (Entry points) សម្រាប់ CSS និង JavaScript
        ],
            // ផ្ទុកទំព័រឡើងវិញដោយស្វ័យប្រវត្តិ (Auto Refresh)
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    // កំណត់ការដោះស្រាយ URL សម្រាប់ធនធាន (Assets)
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),

//ពន្យល់ជាភាាខ្មែរ
    ],

});
