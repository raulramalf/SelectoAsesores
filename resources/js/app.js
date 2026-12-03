// Fuentes autoalojadas (sin peticiones a fonts.googleapis.com)
import '@fontsource/inter/300.css'
import '@fontsource/inter/400.css'
import '@fontsource/inter/500.css'
import '@fontsource/inter/600.css'
import '@fontsource/inter/700.css'
import '@fontsource/instrument-serif/400.css'
import '@fontsource/instrument-serif/400-italic.css'

import '../css/app.css'
import '../css/layout.css'
import '../css/home.css'
import '../css/pages.css'
import '../css/landing.css'
import './bootstrap'
import '../css/dashboard.css'


import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import { iniciarAnalitica, registrarClics } from './analytics';

createInertiaApp({
    // El título completo («… | Selecto Asesores») lo compone el servidor (App\Support\Seo).
    title: (title) => title,
    resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        iniciarAnalitica(props.initialPage.props.selecto?.analitica)
        registrarClics()

        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});
