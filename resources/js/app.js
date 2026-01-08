

    import './utils/dayjs-km';
    import './utils/real_time/echo';
    import './axios';
    import { setupPWA } from './utils/pwa';



    import { createInertiaApp, Link } from '@inertiajs/vue3';
    import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
    import { createApp, h,  } from 'vue';
    import { ZiggyVue } from '../../vendor/tightenco/ziggy';

    import Antd, { ConfigProvider } from 'ant-design-vue';
    import 'ant-design-vue/dist/reset.css';

    import { i18n } from './plugins/i18n';
    
    import { ant_them,componentDefaults,componentSize  } from './theme/store/theme';

    import { createHead } from '@vueuse/head'; // ✅ Import vueuse/head

    // ✅ Create head manager for SEO
    const head = createHead();
    // setupPWA();



import NProgress from 'nprogress'; // make sure installed
NProgress.configure({
    minimum: 0.1,   // ចាប់ផ្តើមពី 10%
    easing: 'ease', // smooth effect
    speed: 500      // animation duration in ms
});




import { setupLocale } from './utils/i18nSetup';
const { antdLocale } = setupLocale();
    const appName = import.meta.env.VITE_APP_NAME ;
    createInertiaApp({
        title: (title) => `${title} - ${appName}`,

        resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`,import.meta.glob('./Pages/**/*.vue') ),

        setup({ el, App, props, plugin }) {
      
            return createApp({

                render: () =>
                    h(
                        ConfigProvider,
                        {
                            theme: ant_them.value, 
                            component: componentDefaults, // ✅ Inject component defaults
                            componentSize: componentSize, // ✅ correct
                            locale: antdLocale.value
                        },
                        
                        [h(App, props)]
                    ),
            })
                .use(Antd)
                .use(i18n)
                .use(plugin)
                .use(head) // ✅ Enable dynamic meta

                .use(ZiggyVue)
                .component('Link', Link)
                .mount(el);
        },


        progress: {
            color: '#00FF04FF', // you can later replace this with Antd token if needed

        },




    });
