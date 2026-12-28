import './bootstrap';
import 'bootstrap/dist/css/bootstrap.min.css';
import 'bootstrap-icons/font/bootstrap-icons.css';
import 'element-plus/dist/index.css';
import '../css/design-system.css';
import '../css/element-overrides.css';

import { createApp, Fragment, h } from 'vue';
import ElementPlus from 'element-plus';
import * as ElementPlusIconsVue from '@element-plus/icons-vue';
import NegotiationFab from '@/Components/NegotiationFab.vue';
import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';

const appName = import.meta.env.VITE_APP_NAME || 'Commodity Origin';

// Prevent Inertia's encrypted browser history from restoring private page props after logout.
router.on('before', (event) => {
    const visit = event.detail?.visit;
    if (!visit?.url || !visit.method) return;

    const path = visit.url.pathname.replace(/\/+$/, '');
    if (visit.method.toLowerCase() === 'post' && path.endsWith('/logout')) {
        router.clearHistory();
    }
});

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        const app = createApp({
            render: () => h(Fragment, null, [h(App, props), h(NegotiationFab)]),
        });

        app.use(plugin);
        app.use(ZiggyVue);
        app.use(ElementPlus);

        Object.entries(ElementPlusIconsVue).forEach(([name, component]) => {
            app.component(name, component);
        });

        return app.mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});
