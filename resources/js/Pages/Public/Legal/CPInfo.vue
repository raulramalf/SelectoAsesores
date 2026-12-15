<script setup>
// Política de cookies. Sin Google Analytics: solo cookies técnicas (exentas de consentimiento, sin banner).
// Con GOOGLE_ANALYTICS_ID: además, cookies de análisis de Google que solo se instalan si se aceptan en el banner
// (lib/consentimiento.js). La analítica sin cookies (Plausible/Umami), si se activa, se explica aparte.
import { Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import LegalPage from '@/Components/Public/LegalPage.vue'
import { estado as estadoCookies, reabrir as configurarCookies } from '@/lib/consentimiento.js'

const props = defineProps({
    cookieSesion: { type: String, default: 'laravel_session' },
    minutosSesion: { type: Number, default: 120 },
})

const selecto = computed(() => usePage().props.selecto)
const analiticaActiva = computed(() => !!selecto.value.analitica)
const googleId = computed(() => selecto.value.google_analytics || null)
// Con Google Tag Manager (GTM-…) además de analítica hay cookies de publicidad (conversiones de Google Ads).
const publicidad = computed(() => !!selecto.value.google_publicidad)
// Google nombra su segunda cookie con el ID sin el «G-»: _ga_ABC123XYZ
// (con Tag Manager el ID de medición lo pone el contenedor y no se conoce aquí: se nombra genéricamente)
const cookieGoogleMedicion = computed(() => (googleId.value ? (googleId.value.startsWith('G-') ? '_ga_' + googleId.value.replace(/^G-/, '') : '_ga_<ID>') : null))

const duracionSesion = computed(() => {
    const horas = props.minutosSesion / 60
    return Number.isInteger(horas)
        ? `${horas} ${horas === 1 ? 'hora' : 'horas'} de inactividad`
        : `${props.minutosSesion} minutos de inactividad`
})

const cookies = computed(() => [
    {
        nombre: 'XSRF-TOKEN',
        funcion: 'Protege los formularios frente a envíos que no has hecho tú (seguridad).',
        persistencia: duracionSesion.value,
    },
    {
        nombre: props.cookieSesion,
        funcion: 'Mantiene tu sesión iniciada en el área de clientes y recuerda los avisos de los formularios.',
        persistencia: duracionSesion.value,
    },
    ...(googleId.value ? [{
        nombre: 'sx_cookies',
        funcion: 'No es una cookie, sino un dato del almacenamiento local de tu navegador: recuerda si has aceptado o rechazado las cookies de análisis, para no preguntarte en cada visita.',
        persistencia: '12 meses',
    }] : []),
])

const cookiesPublicidad = [
    {
        nombre: '_gcl_au / _gcl_aw',
        funcion: 'Google Ads. Guardan que llegaste a la web desde un anuncio de Google para poder medir si esa visita acaba en una consulta o una cita (conversión).',
        persistencia: 'Hasta 90 días',
    },
    {
        nombre: 'IDE / test_cookie',
        funcion: 'Google (DoubleClick). Cookies de terceros de Google asociadas a la medición de anuncios.',
        persistencia: 'Hasta 13 meses',
    },
]

const cookiesGoogle = computed(() => [
    {
        nombre: '_ga',
        funcion: 'Google Analytics. Distingue a un visitante de otro con un identificador aleatorio para contar visitas y páginas vistas.',
        persistencia: '1 año',
    },
    {
        nombre: cookieGoogleMedicion.value,
        funcion: 'Google Analytics. Guarda el estado de la sesión de medición de esta web.',
        persistencia: '1 año',
    },
    ...(publicidad.value ? cookiesPublicidad : []),
])

// Numeración de los apartados según lo que esté activo
const numGoogle = computed(() => (analiticaActiva.value ? '03' : '02'))
const numBase = computed(() => String(2 + (analiticaActiva.value ? 1 : 0) + (googleId.value ? 1 : 0)).padStart(2, '0'))
</script>

<template>
    <LegalPage etiqueta="Cookies" titulo="Política de" destacado="cookies"
        :descripcion="googleId
            ? (publicidad
                ? 'Las cookies técnicas imprescindibles y, solo si lo aceptas, las cookies de análisis y de medición de anuncios de Google'
                : 'Las cookies técnicas imprescindibles y, solo si lo aceptas, las cookies de análisis de Google Analytics')
            : 'Solo usamos las cookies técnicas imprescindibles para que la web y el área de clientes funcionen'">

        <article class="legal-article">
            <h2 class="legal-article-title"><span class="legal-article-num">01</span>Qué cookies usamos</h2>
            <p v-if="!googleId">
                Esta web utiliza únicamente cookies propias de carácter técnico, necesarias para su funcionamiento seguro. No utilizamos
                cookies publicitarias, de seguimiento ni de perfilado, y no cargamos servicios de terceros que instalen cookies.
            </p>
            <p v-else>
                Esta web utiliza cookies propias de carácter técnico, necesarias para su funcionamiento seguro, y, <strong>solo si tú lo
                aceptas</strong> en el aviso que aparece al entrar, cookies de
                <template v-if="publicidad">análisis y de medición de conversiones de Google (Google Tag Manager y Google Ads). Sirven para saber si
                    los anuncios que ponemos en Google han llevado a alguien a contactarnos; no las usamos para crear perfiles sobre ti.</template>
                <template v-else>análisis de Google Analytics. No utilizamos cookies publicitarias ni de perfilado, y no usamos Google Analytics
                    para mostrarte publicidad.</template>
            </p>
        </article>

        <div class="cookies-table-wrap">
            <div class="cookies-table-header">
                <span>{{ googleId ? 'Técnicas: se usan siempre, sin necesidad de consentimiento' : 'Cookies activas en esta web' }}</span>
                <span class="cookies-badge">{{ googleId ? 'Necesarias' : 'Solo técnicas' }}</span>
            </div>
            <div class="cookies-list">
                <div v-for="c in cookies" :key="c.nombre" class="cookie-row">
                    <div class="cookie-row__name">{{ c.nombre }}</div>
                    <div class="cookie-row__desc">{{ c.funcion }}</div>
                    <div class="cookie-row__time">
                        <span class="cookie-row__time-label">Duración</span>
                        {{ c.persistencia }}
                    </div>
                </div>
            </div>
        </div>

        <div v-if="googleId" class="cookies-table-wrap" data-cookies="tabla-google">
            <div class="cookies-table-header">
                <span>{{ publicidad ? 'Análisis y publicidad: solo se instalan si las aceptas' : 'Análisis: solo se instalan si las aceptas' }}</span>
                <span class="cookies-badge">Con tu permiso</span>
            </div>
            <div class="cookies-list">
                <div v-for="c in cookiesGoogle" :key="c.nombre" class="cookie-row">
                    <div class="cookie-row__name">{{ c.nombre }}</div>
                    <div class="cookie-row__desc">{{ c.funcion }}</div>
                    <div class="cookie-row__time">
                        <span class="cookie-row__time-label">Duración</span>
                        {{ c.persistencia }}
                    </div>
                </div>
            </div>
        </div>

        <article v-if="analiticaActiva" class="legal-article">
            <h2 class="legal-article-title"><span class="legal-article-num">02</span>Medición de visitas sin cookies</h2>
            <p>
                Para saber qué páginas se visitan y qué botones se usan, empleamos una herramienta de estadísticas
                <strong>que no instala cookies ni guarda información en tu dispositivo</strong> y que mide de forma agregada, sin identificarte.
                No recogemos tu nombre, tu email, tu teléfono ni los importes que escribas en la calculadora.
            </p>
        </article>

        <article v-if="googleId" class="legal-article" id="google-analytics">
            <h2 class="legal-article-title"><span class="legal-article-num">{{ numGoogle }}</span>{{ publicidad ? 'Google Tag Manager y Google Ads' : 'Google Analytics' }}</h2>
            <p v-if="publicidad">
                Si aceptas las cookies, cargamos Google Tag Manager, un servicio de Google Ireland Limited, que gestiona las etiquetas de medición de
                esta web: estadísticas agregadas de uso y <strong>medición de conversiones de Google Ads</strong> (saber si un anuncio nuestro
                termina en un formulario enviado, una llamada o un mensaje de WhatsApp). No enviamos a Google tu nombre, tu email, tu teléfono ni
                los importes que escribas en la calculadora, y no usamos tus datos para personalizar anuncios con tu perfil.
            </p>
            <p v-else>
                Si aceptas las cookies de análisis, usamos Google Analytics 4, un servicio de Google Ireland Limited, para saber qué páginas se
                visitan, desde qué tipo de dispositivo y qué botones y formularios se usan, y así mejorar la web. Las estadísticas son agregadas.
                No enviamos a Google tu nombre, tu email, tu teléfono ni los importes que escribas en la calculadora, y
                <strong>no usamos Google Analytics con fines publicitarios</strong>: están desactivadas la personalización de anuncios y las
                señales de Google.
            </p>
            <p>
                Para prestar el servicio, Google trata datos de tu navegador (como tu dirección IP, que no se guarda en los informes) y puede
                transferirlos a Google LLC, en Estados Unidos, que está adherida al Marco de Privacidad de Datos UE-EE. UU. Puedes consultar cómo los
                trata en la
                <a href="https://policies.google.com/technologies/partner-sites?hl=es" target="_blank" rel="noopener noreferrer">información de Google sobre el uso de datos</a>.
                Mientras no aceptes, <strong>no se carga ningún script de Google ni se envía nada a sus servidores</strong>.
            </p>
        </article>

        <article class="legal-article">
            <h2 class="legal-article-title"><span class="legal-article-num">{{ numBase }}</span>Base legal y cómo gestionarlas</h2>
            <p v-if="!googleId">
                Al ser cookies necesarias para prestar un servicio que has solicitado o para la seguridad del sitio, su uso está exento de
                consentimiento según el artículo 22.2 de la Ley 34/2002 (LSSI-CE). Por eso no mostramos un banner de cookies.
            </p>
            <template v-else>
                <p>
                    Las cookies técnicas son necesarias para prestar un servicio que has solicitado o para la seguridad del sitio, y están
                    exentas de consentimiento según el artículo 22.2 de la Ley 34/2002 (LSSI-CE). Las cookies de análisis de Google
                    <strong>solo se instalan con tu consentimiento</strong> (art. 22.2 LSSI-CE y art. 6.1.a RGPD), que das pulsando «Aceptar» en
                    el aviso. Rechazar tiene el mismo peso que aceptar y no te impide usar la web.
                </p>
                <p>
                    Puedes cambiar o retirar tu decisión cuando quieras. Al retirarla dejamos de medir y se borran las cookies de Google. Volvemos a
                    preguntarte pasados 12 meses.
                </p>
                <p>
                    <button type="button" class="sx-btn sx-btn--small sx-btn--outline" data-cookies="configurar-politica" @click="configurarCookies">
                        Configurar cookies
                    </button>
                    <span v-if="estadoCookies.decision" class="cookies-estado" role="status">
                        Tu decisión actual: <strong>{{ estadoCookies.decision === 'aceptado' ? 'has aceptado las cookies de análisis' : 'has rechazado las cookies de análisis' }}</strong>.
                    </span>
                </p>
            </template>
            <p>
                También puedes bloquearlas o borrarlas desde la configuración de tu navegador; si bloqueas las técnicas, es posible que el área
                de clientes y los formularios dejen de funcionar correctamente.
            </p>
            <div class="legal-highlight">
                <span class="legal-highlight__icon">✓</span>
                <p>
                    <strong>Si en el futuro añadimos otras cookies de analítica o publicidad, te pediremos tu consentimiento antes de instalarlas</strong>
                    y actualizaremos esta página.
                </p>
            </div>
            <p>
                Para más información sobre el tratamiento de tus datos, consulta la
                <Link :href="route('privacy.policy')">Política de Privacidad</Link>.
            </p>
        </article>

    </LegalPage>
</template>
