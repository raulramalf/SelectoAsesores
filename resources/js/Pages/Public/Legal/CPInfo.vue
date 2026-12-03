<script setup>
// Política de cookies. Solo cookies técnicas; la analítica, si se activa, es sin cookies.
import { Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import LegalPage from '@/Components/Public/LegalPage.vue'

const props = defineProps({
    cookieSesion: { type: String, default: 'laravel_session' },
    minutosSesion: { type: Number, default: 120 },
})

const selecto = computed(() => usePage().props.selecto)
const analiticaActiva = computed(() => !!selecto.value.analitica)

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
])
</script>

<template>
    <LegalPage etiqueta="Cookies" titulo="Política de" destacado="cookies"
        descripcion="Solo usamos las cookies técnicas imprescindibles para que la web y el área de clientes funcionen">

        <article class="legal-article">
            <h2 class="legal-article-title"><span class="legal-article-num">01</span>Qué cookies usamos</h2>
            <p>
                Esta web utiliza únicamente cookies propias de carácter técnico, necesarias para su funcionamiento seguro. No utilizamos
                cookies publicitarias, de seguimiento ni de perfilado, y no cargamos servicios de terceros que instalen cookies.
            </p>
        </article>

        <div class="cookies-table-wrap">
            <div class="cookies-table-header">
                <span>Cookies activas en esta web</span>
                <span class="cookies-badge">Solo técnicas</span>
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

        <article v-if="analiticaActiva" class="legal-article">
            <h2 class="legal-article-title"><span class="legal-article-num">02</span>Medición de visitas sin cookies</h2>
            <p>
                Para saber qué páginas se visitan y qué botones se usan, empleamos una herramienta de estadísticas
                <strong>que no instala cookies ni guarda información en tu dispositivo</strong> y que mide de forma agregada, sin identificarte.
                No recogemos tu nombre, tu email, tu teléfono ni los importes que escribas en la calculadora.
            </p>
        </article>

        <article class="legal-article">
            <h2 class="legal-article-title"><span class="legal-article-num">{{ analiticaActiva ? '03' : '02' }}</span>Base legal y cómo gestionarlas</h2>
            <p>
                Al ser cookies necesarias para prestar un servicio que has solicitado o para la seguridad del sitio, su uso está exento de
                consentimiento según el artículo 22.2 de la Ley 34/2002 (LSSI-CE). Por eso no mostramos un banner de cookies.
            </p>
            <p>
                Puedes bloquearlas o borrarlas desde la configuración de tu navegador; si lo haces, es posible que el área de clientes
                y los formularios dejen de funcionar correctamente.
            </p>
            <div class="legal-highlight">
                <span class="legal-highlight__icon">✓</span>
                <p>
                    <strong>Si en el futuro añadimos cookies de analítica o publicidad, te pediremos tu consentimiento antes de instalarlas</strong>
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
