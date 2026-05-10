
import './utils/dayjs-km';
import './utils/real_time/echo';
import './axios';
import { createInertiaApp, Link, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h, } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import Antd, { ConfigProvider, message, notification, Modal } from 'ant-design-vue';
import 'ant-design-vue/dist/reset.css';
import 'bootstrap/dist/js/bootstrap.bundle.min.js';
import { i18n } from './plugins/i18n';
import { ant_them, componentDefaults, componentSize } from './theme/store/theme';
import { createHead } from '@vueuse/head'; // ✅ Import vueuse/head
const head = createHead();

import NProgress from 'nprogress'; // make sure installed
NProgress.configure({
    minimum: 0.1,   // ចាប់ផ្តើមពី 10%
    easing: 'ease', // smooth effect
    speed: 500      // animation duration in ms
});

import { setupLocale } from './utils/i18nSetup';
const { antdLocale } = setupLocale();

import AuthenticatedLayout from './Layouts/AuthenticatedLayout.vue';
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
import BtnActivity from '@/Pages/components/buttons/BtnActivity.vue';
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
import BtnView from '@/Pages/components/buttons/BtnView.vue';
import BtnSave from '@/Pages/components/buttons/BtnSave.vue';
import BtnCancel from '@/Pages/components/buttons/BtnCancel.vue';
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
import PdfExporter from '@/Pages/components/PdfExporter.vue';
import TableSkeleton from '@/Pages/components/skeletons/TableSkeleton.vue';

const appName = import.meta.env.VITE_APP_NAME;
createInertiaApp({
    title: (title) => title ? `${title} - សាកលវិទ្យាល័យជាតិមានជ័យ (NMU)` : `សាកលវិទ្យាល័យជាតិមានជ័យ (NMU) - National Meanchey University`,

    resolve: (name) => {
        const page = resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue'));

        page.then((module) => {
            // Only apply AuthenticatedLayout to private/app pages
            // Exclude Auth, Public, Errors, Welcome screen, and Full-screen POS
            const publicFolders = [
                'Auth/',
                'Public/',
                'Errors/',

                'Events/Public',
                'Evaluation/Public',
                'Ecommerce/Public/',
                'cms/Public',
                'Educational/PublicRegister',
                'CafesPOS/Orders/POS' // POS is full-screen specialized
            ];

            const isPublic = publicFolders.some(path => name.startsWith(path)) || name === 'Welcome';

            if (!isPublic) {
                module.default.layout = module.default.layout || AuthenticatedLayout;
            }

        });
        return page;
    },

    setup({ el, App, props, plugin }) {

        const app = createApp({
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

        // Register Global Components
        app.use(Antd)
            .use(i18n) // ✅ Initialize i18n first
            .use(plugin)
            .use(head)
            .use(ZiggyVue);

        // Exposure of 't', 'message', 'router' to all components
        app.config.globalProperties.t = i18n.global.t;
        app.config.globalProperties.message = message;
        app.config.globalProperties.notification = notification;
        app.config.globalProperties.Modal = Modal;
        app.config.globalProperties.router = router;

        window.t = i18n.global.t;
        window.message = message;
        window.notification = notification;
        window.Modal = Modal;
        window.router = router;

        app.component('Link', Link)
            .component('AuthenticatedLayout', AuthenticatedLayout)
            .component('BtnDelete', BtnDelete)
            .component('BtnEdit', BtnEdit)
            .component('BtnView', BtnView)
            .component('BtnSave', BtnSave)
            .component('BtnActivity', BtnActivity)



            .component('BtnCancel', BtnCancel)
            .component('BtnCreate', BtnCreate)
            .component('PdfExporter', PdfExporter)
            .component('TableSkeleton', TableSkeleton);

        app.mount(el);
    },
    progress: {
        color: '#00FF04FF', // you can later replace this with Antd token if needed

    },
});
