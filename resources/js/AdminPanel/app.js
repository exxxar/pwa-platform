import { createApp, h } from 'vue'
import { createInertiaApp } from '@inertiajs/vue3'
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers'
import { createPinia } from 'pinia'

import router from './router'

const appName = import.meta.env.VITE_APP_NAME || 'Админ-панель'

createInertiaApp({
    title: (title) => `${appName}`,
    resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) });

        // 1. Сначала создаем и подключаем Pinia (до всех остальных плагинов)
        const pinia = createPinia();
        app.use(pinia);

        app.use(plugin)
            .use(router);

        return app.mount(el);
    },

});

