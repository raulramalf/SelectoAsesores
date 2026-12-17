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
import '../css/pages.css'
import '../css/tools.css'
import './bootstrap'
import '../css/dashboard.css'
import '../css/site.css'


import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import { aplicarConsentimiento, configurarGoogle, iniciarAnalitica, registrarClics } from './analytics';
import { iniciarConsentimiento } from './lib/consentimiento';
import { dialogo } from './lib/dialogo';

createInertiaApp({
    // El título completo («… | Selecto Asesores») lo compone el servidor (App\Support\Seo).
    title: (title) => title,
    resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        iniciarAnalitica(props.initialPage.props.selecto?.analitica)
        // Google Analytics 4 y Google Ads: sin GOOGLE_ANALYTICS_ID no hace nada; con él, pregunta y solo carga Google
        // para las categorías que el visitante acepte («Analítica» y, si hay GOOGLE_ADS_ID, «Publicidad»).
        const selecto = props.initialPage.props.selecto
        configurarGoogle(selecto?.google_analytics, selecto?.google_ads)
        iniciarConsentimiento(
            { analytics: selecto?.google_analytics || null, publicidad: !!selecto?.google_ads },
            { aplicar: aplicarConsentimiento },
        )
        registrarClics()

        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .directive('dialogo', dialogo)
            .mount(el);
    },
    // La barra de progreso trae su CSS en el propio fichero (css/site.css): Inertia lo inyectaría
    // en un <style> en línea, que la política CSP (style-src 'self') bloquea.
    progress: {
        includeCSS: false,
    },
});
