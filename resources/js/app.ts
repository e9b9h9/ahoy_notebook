import '../css/app.css';
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import { ZiggyVue } from 'ziggy-js';
import { initializeTheme } from './composables/useAppearance';
import { createPinia } from 'pinia';

// Import PrimeVue and Aura theme
import PrimeVue from 'primevue/config';
import Aura from '@primeuix/themes/aura';
import ToastService from 'primevue/toastservice';
import Toast from 'primevue/toast';

// Import Font Awesome
import { FontAwesomeIcon } from './plugins/fontawesome';

// Import types
// import './types/vite-env';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./pages/${name}.vue`, import.meta.glob<DefineComponent>('./pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) });
        
        // Configure PrimeVue with Aura theme
        app.use(PrimeVue, {
            ripple: true,
            theme: {
                preset: Aura
            }
        });
        
        // Register PrimeVue ToastService
        app.use(ToastService);
        app.component('Toast', Toast);
        
        // Register Font Awesome component
        app.component('font-awesome-icon', FontAwesomeIcon);
        
        app.use(plugin)
          .use(ZiggyVue)
          .use(createPinia())
          .mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on page load...
initializeTheme();
