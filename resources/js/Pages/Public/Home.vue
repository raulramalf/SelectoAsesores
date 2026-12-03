<script setup>
import { Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import CtaLink from '@/Components/Public/CtaLink.vue'
import FounderProfile from '@/Components/Public/FounderProfile.vue'
import ProcessSteps from '@/Components/Public/ProcessSteps.vue'
import FaqList from '@/Components/Public/FaqList.vue'
import OfertaLanzamiento from '@/Components/Public/OfertaLanzamiento.vue'

const selecto = computed(() => usePage().props.selecto)
const precios = computed(() => selecto.value.precios)

// Enlace secundario de la portada: la calculadora si está publicada; si no, el test de orden fiscal.
const secundario = computed(() => {
    if (selecto.value.funciones.calculadora) {
        return { href: '/calculadora-autonomos', texto: 'Calcula tu cuota de autónomo' }
    }
    if (selecto.value.funciones.test_fiscal) {
        return { href: '/test-orden-fiscal', texto: 'Haz el test de orden fiscal' }
    }
    return null
})

// Apartado propio de herramientas: solo aparecen las que están activadas.
const herramientas = computed(() => [
    selecto.value.funciones.test_fiscal && {
        href: '/test-orden-fiscal',
        etiqueta: '2 minutos',
        titulo: 'Test de orden fiscal',
        desc: 'Responde unas preguntas y te decimos en qué punto está tu orden fiscal y qué tres cosas conviene hacer primero.',
        enlace: 'Hacer el test',
    },
    selecto.value.funciones.calculadora && {
        href: '/calculadora-autonomos',
        etiqueta: 'Calculadora',
        titulo: 'Cuota de autónomo y neto',
        desc: 'Calcula tu cuota, una estimación de tu IRPF y cuánto te queda al mes. Orientativo y sin dejar datos.',
        enlace: 'Usar la calculadora',
    },
].filter(Boolean))

const razones = [
    { titulo: 'Te explicamos lo que firmas', desc: 'Qué se presenta, por qué y cuánto cuesta.' },
    { titulo: 'Calendario y documentación al día', desc: 'Sabes qué vence cada trimestre y qué papeles preparar.' },
    { titulo: 'Una persona que conoce tu caso', desc: 'Sin pasar por un ticket.' },
]

const pasos = [
    { titulo: 'Primera consulta', desc: '15 minutos, gratuita y sin compromiso, para entender tu actividad.' },
    { titulo: 'Plan de obligaciones', desc: 'Qué presentas, cuándo y qué documentos preparar.' },
    { titulo: 'Gestión trimestral', desc: 'Presentamos tus impuestos y te contamos qué sale y por qué.' },
    { titulo: 'Seguimiento', desc: 'Resolvemos tus dudas dentro del alcance de tu plan.' },
]

const preguntas = [
    {
        pregunta: '¿Qué necesito para empezar?',
        respuesta: 'Tu DNI, tu actividad y una estimación de lo que vas a facturar. En la primera consulta lo vemos.',
    },
    {
        pregunta: '¿Cada cuánto presento impuestos?',
        respuesta: 'Depende de tu actividad. Lo habitual es cada trimestre; lo confirmamos en tu plan de obligaciones.',
    },
    {
        pregunta: '¿Puedo cambiarme de gestor a mitad de año?',
        respuesta: 'Sí. Te decimos qué documentos pedirle.',
    },
]
</script>

<template>
    <PublicLayout>

        <section class="lp-hero">
            <div class="lp-hero__content">
                <span class="lp-kicker">Selecto Asesores</span>
                <h1 class="lp-hero__title">
                    Entiende tus impuestos y <em>ten tu negocio en orden</em>
                </h1>
                <p class="lp-hero__lead">
                    Asesoría fiscal y contable para autónomos y pequeños negocios.
                    Online en toda España y cercana en Sevilla y el Aljarafe.
                </p>
                <div class="lp-hero__actions">
                    <CtaLink posicion="home-portada" class="lp-btn" />
                    <Link v-if="secundario" :href="secundario.href" class="lp-link">{{ secundario.texto }}</Link>
                </div>
            </div>
        </section>

        <section class="lp-section lp-section--alt">
            <div class="lp-container">
                <p class="lp-kicker lp-center">Por qué Selecto Asesores</p>
                <h2 class="lp-title lp-center">Tres razones que puedo cumplir cada día</h2>
                <div class="lp-grid lp-grid--3">
                    <article v-for="razon in razones" :key="razon.titulo" class="lp-card">
                        <h3 class="lp-card__title">{{ razon.titulo }}</h3>
                        <p class="lp-card__text">{{ razon.desc }}</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="lp-section">
            <div class="lp-container">
                <p class="lp-kicker lp-center">¿Cuál es tu caso?</p>
                <h2 class="lp-title lp-center">Dos puertas de entrada</h2>
                <div class="lp-grid lp-grid--2">
                    <article class="lp-card lp-card--link">
                        <h3 class="lp-card__title">Soy autónomo o voy a serlo</h3>
                        <p class="lp-card__text">
                            Alta, cuota, IVA e IRPF explicados paso a paso. Presentamos cada trimestre sin sorpresas.
                        </p>
                        <Link href="/autonomos" class="lp-link">Ver cómo trabajamos con autónomos</Link>
                    </article>
                    <article class="lp-card lp-card--link">
                        <h3 class="lp-card__title">Vendo online</h3>
                        <p class="lp-card__text">
                            Ordenamos IVA, ventas, comisiones y devoluciones de tu tienda o marketplace con tus declaraciones.
                        </p>
                        <Link href="/ecommerce" class="lp-link">Ver asesoría para ecommerce</Link>
                    </article>
                </div>
            </div>
        </section>

        <section v-if="herramientas.length" class="lp-section lp-section--alt">
            <div class="lp-container">
                <p class="lp-kicker lp-center">Herramientas gratuitas</p>
                <h2 class="lp-title lp-center">Compruébalo tú mismo, sin dejar datos</h2>
                <div class="lp-grid lp-grid--2" :class="{ 'lp-grid--solo': herramientas.length === 1 }">
                    <article v-for="h in herramientas" :key="h.href" class="lp-card lp-card--link lp-card--tool">
                        <span class="lp-card__badge">{{ h.etiqueta }}</span>
                        <h3 class="lp-card__title">{{ h.titulo }}</h3>
                        <p class="lp-card__text">{{ h.desc }}</p>
                        <Link :href="h.href" class="lp-link">{{ h.enlace }}</Link>
                    </article>
                </div>
            </div>
        </section>

        <section class="lp-section">
            <div class="lp-container lp-container--narrow">
                <p class="lp-kicker lp-center">Cómo trabajamos</p>
                <h2 class="lp-title lp-center">Un proceso en cuatro pasos</h2>
                <ProcessSteps :pasos="pasos" />
            </div>
        </section>

        <section class="lp-section">
            <div class="lp-container lp-container--narrow">
                <p class="lp-kicker lp-center">Quién te atiende</p>
                <FounderProfile compacto />
                <p class="lp-center lp-mt">
                    <Link href="/nosotros" class="lp-link">Conocer cómo trabajo</Link>
                </p>
            </div>
        </section>

        <section class="lp-section lp-section--alt">
            <div class="lp-container lp-container--narrow lp-center">
                <p class="lp-kicker">Precio</p>
                <h2 class="lp-title">Precios claros, sin letra pequeña</h2>
                <p class="lp-lead">
                    Asesoría para autónomos desde <strong>{{ precios.autonomos.desde }} € al mes + IVA</strong>.
                    Empresas desde {{ precios.empresas.desde }} € al mes + IVA.
                </p>
                <p><Link href="/servicios" class="lp-link">Ver qué incluye cada servicio</Link></p>
            </div>
        </section>

        <section v-if="selecto.oferta" class="lp-section">
            <div class="lp-container lp-container--narrow">
                <OfertaLanzamiento />
            </div>
        </section>

        <section class="lp-section">
            <div class="lp-container lp-container--narrow">
                <p class="lp-kicker lp-center">Preguntas frecuentes</p>
                <h2 class="lp-title lp-center">Lo que más nos preguntan</h2>
                <FaqList :items="preguntas" />
            </div>
        </section>

        <section class="home-cta">
            <h2 class="lp-title">¿No sabes si esto es para ti?</h2>
            <p class="lp-lead">
                Cuéntanos tu situación y te decimos si podemos ayudarte y cómo.
            </p>
            <CtaLink posicion="home-final" class="home-cta__btn" />
        </section>

    </PublicLayout>
</template>
