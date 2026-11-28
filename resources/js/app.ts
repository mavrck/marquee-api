import { defaultConfig, plugin as formKit } from '@formkit/vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { createApp, h, type DefineComponent } from 'vue';
import AppLayout from '@/Components/Templates/AppLayout.vue';
import GuestLayout from '@/Components/Templates/GuestLayout.vue';

const appName = import.meta.env.VITE_APP_NAME || 'Marquee';

createInertiaApp({
    title: (title) => (title ? `${title} · ${appName}` : appName),
    resolve: async (name) => {
        const pages = import.meta.glob<{ default: DefineComponent }>('./Pages/**/*.vue');
        const page = pages[`./Pages/${name}.vue`];

        if (!page) {
            throw new Error(`Inertia page not found: ${name}`);
        }

        return (await page()).default;
    },
    layout: (name) => (name.startsWith('Auth/') ? GuestLayout : AppLayout),
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            // Open-source FormKit only (no Pro inputs). Styled by resources/css/forms.css.
            .use(formKit, defaultConfig())
            .mount(el);
    },
    progress: {
        // The logo's LED blue (--palette-blue-led).
        color: '#007BFF',
    },
});
