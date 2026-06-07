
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

// Initialize dark mode before app renders
if (typeof window !== 'undefined') {
  const isDark = localStorage.getItem('darkMode') === 'true';
  if (isDark) {
    document.documentElement.classList.add('dark');
    document.documentElement.setAttribute('data-bs-theme', 'dark');
    document.documentElement.style.colorScheme = 'dark';
  } else {
    document.documentElement.classList.remove('dark');
    document.documentElement.setAttribute('data-bs-theme', 'light');
    document.documentElement.style.colorScheme = 'light';
  }
}
import './pwa';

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
    title: (title) => title ? `${title} - សាកលវិទ្យាល័យជាតិមានជ័យ (NMU)` : `NMU - National Meanchey University`,

    resolve: (name) => {
        const page = resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue'));

        page.then((module) => {
            const publicFolders = [
                'Auth/',
                'Public/',
                'Errors/',
                'Educational/Evaluation/Public',
                'Events/Public',
                'Ecommerce/Public/',
                'cms/Public',
                'Educational/PublicRegister',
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
                        theme: {
                            ...ant_them.value,
                            cssVar: true,
                            hashed: true,
                        },


                        // component: componentDefaults, // ✅ Inject component defaults
                        // componentSize: componentSize, // ✅ correct
                        locale: antdLocale.value,


                    },

                    [h(App, props)]
                ),
            ssr: true,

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
