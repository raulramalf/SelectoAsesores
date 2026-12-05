<script setup>
import { Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import CtaLink from '@/Components/Public/CtaLink.vue'
import Foto from '@/Components/Public/Foto.vue'
import FounderProfile from '@/Components/Public/FounderProfile.vue'
import IconoRed from '@/Components/Public/IconoRed.vue'
import ProcessSteps from '@/Components/Public/ProcessSteps.vue'
import FaqList from '@/Components/Public/FaqList.vue'
import CierreCta from '@/Components/Public/CierreCta.vue'
import PopupInicio from '@/Components/Public/PopupInicio.vue'

const selecto = computed(() => usePage().props.selecto)
const precios = computed(() => selecto.value.precios)
const contacto = computed(() => selecto.value.contacto)
const fundador = computed(() => selecto.value.fundador)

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

// Servicios: cada uno con su espacio. Los importes salen de config/selecto.php (tabla única de precios).
const servicios = computed(() => [
    {
        href: '/autonomos',
        titulo: 'Asesoría para autónomos',
        desc: 'Alta, cuota, IVA e IRPF explicados paso a paso. Presentamos cada trimestre sin sorpresas.',
        precio: `Desde ${precios.value.autonomos.desde} € al mes`,
        nota: '+ IVA',
    },
    {
        href: '/ecommerce',
        titulo: 'Ecommerce y marketplaces',
        desc: 'Ordenamos IVA, ventas, comisiones y devoluciones de tu tienda o marketplace con tus declaraciones.',
        precio: 'Según tu caso',
        nota: 'Lo vemos en la primera consulta',
    },
    {
        href: '/servicios#empresas',
        titulo: 'Empresas y sociedades',
        desc: 'Contabilidad adaptada al PGC, presentación de impuestos y gestión de nóminas y contratos.',
        precio: `Desde ${precios.value.empresas.desde} € al mes`,
        nota: '+ IVA',
    },
    {
        href: '/servicios#particulares',
        titulo: 'Particulares',
        desc: 'Renta, herencias, prestaciones y trámites del día a día, explicados en un lenguaje que entiendas.',
        precio: `Desde ${precios.value.particulares.desde} €`,
        nota: 'IVA incluido',
    },
])

// Apartado de herramientas: solo aparecen las que están activadas.
const herramientas = computed(() => [
    selecto.value.funciones.test_fiscal && {
        href: '/test-orden-fiscal',
        etiqueta: '2 minutos',
        titulo: 'Test de orden fiscal',
        desc: 'Te decimos en qué punto está tu orden fiscal y qué tres cosas conviene hacer primero.',
    },
    selecto.value.funciones.calculadora && {
        href: '/calculadora-autonomos',
        etiqueta: 'Orientativo',
        titulo: 'Calculadora de autónomo',
        desc: 'Tu cuota, una estimación del IRPF y cuánto te queda al mes. Sin dejar datos.',
    },
].filter(Boolean))

// Todo lo que sigue se puede comprobar en esta misma web.
const puntos = [
    { titulo: 'Te explicamos lo que firmas', desc: 'Qué se presenta, por qué y cuánto cuesta, con números y sin tecnicismos.' },
    { titulo: 'Calendario y documentación al día', desc: 'Sabes qué vence cada trimestre y qué papeles preparar.' },
    { titulo: 'Una persona que conoce tu caso', desc: 'Hablas con quien lleva tu caso, sin pasar por un ticket ni por un departamento.' },
    { titulo: 'Precios publicados', desc: 'Lo que cuesta cada servicio está en la web, indicando si lleva IVA. A cada encargo se le aplica su hoja de encargo.' },
    { titulo: 'Qué no incluye, antes de empezar', desc: 'Lo que queda fuera de tu plan se presupuesta aparte y por adelantado, nunca después.' },
    { titulo: 'Primera consulta gratuita', desc: '15 minutos, sin compromiso, para entender tu actividad y decirte si podemos ayudarte.' },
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

        <!-- 1 · Portada -->
        <section class="sx-hero sx-tone-dark">
            <div class="sx-hero__inner">
                <div class="sx-hero__text">
                    <span class="sx-kicker">Asesoría fiscal y contable</span>
                    <h1 class="sx-hero__title">
                        Entiende tus impuestos y <em>ten tu negocio en orden</em>
                    </h1>
                    <p class="sx-hero__lead">
                        Para autónomos y pequeños negocios. Con los precios a la vista y diciéndote, antes de empezar, qué incluye cada servicio.
                    </p>
                    <div class="sx-actions">
                        <CtaLink posicion="home-portada" class="sx-btn" />
                        <Link v-if="secundario" :href="secundario.href" class="sx-link">{{ secundario.texto }}</Link>
                    </div>
                    <ul class="sx-facts">
                        <li><span>Primera consulta</span><strong>Gratuita · 15 minutos</strong></li>
                        <li><span>Atención</span><strong>Videollamada o teléfono</strong></li>
                        <li><span>Precios</span><strong>Desde {{ precios.autonomos.desde }} € al mes + IVA</strong></li>
                    </ul>
                </div>
            </div>
            <div class="sx-hero__media">
                <Foto nombre="asesoramiento" foco="38% 74%" :anchos="[900, 1600, 2200]" sizes="(max-width: 900px) 100vw, 50vw" prioridad />
            </div>
        </section>

        <!-- 2 · Quiénes somos -->
        <section class="sx-section sx-tone-mid">
            <div class="sx-container sx-split">
                <div class="sx-split__media">
                    <Foto nombre="despacho" :anchos="[900, 1600]" sizes="(max-width: 860px) 100vw, 42vw" />
                </div>
                <div class="sx-split__body">
                    <span class="sx-kicker">Quiénes somos</span>
                    <h2 class="sx-title">Una asesoría cercana para que <em>entiendas tus impuestos</em></h2>
                    <div class="sx-prose">
                        <p>
                            Selecto Asesores nace para que los autónomos y pequeños negocios entiendan sus impuestos
                            y tengan sus cuentas en orden, con alguien cercano que se lo explique.
                        </p>
                        <p>
                            Trabajo yo mismo con cada cliente, desde la primera consulta hasta el cierre del trimestre.
                            No pasas por un ticket ni por un departamento: hablas con la persona que lleva tu caso.
                        </p>
                        <p>
                            Me gusta que entiendas lo que firmas: qué se presenta, por qué y cuánto cuesta. Por eso
                            te explico cada trimestre con números y en un lenguaje sin tecnicismos.
                        </p>
                    </div>
                    <div class="sx-signature">
                        <img v-if="fundador.foto" :src="fundador.foto" :alt="`Foto de ${fundador.nombre}`" class="sx-monogram" width="56" height="56" loading="lazy" decoding="async" />
                        <span v-else class="sx-monogram" aria-hidden="true">{{ fundador.nombre.split(/\s+/).slice(0, 2).map((p) => p[0]).join('') }}</span>
                        <div>
                            <strong class="sx-namebar">
                                {{ fundador.nombre }}
                                <a v-if="fundador.linkedin" :href="fundador.linkedin" class="sx-red sx-red--sm" target="_blank" rel="noopener noreferrer"
                                    :aria-label="`Contactar con ${fundador.nombre} por LinkedIn (se abre en una pestaña nueva)`"
                                    title="Contactar por LinkedIn">
                                    <IconoRed nombre="linkedin" />
                                </a>
                            </strong>
                            <span>Asesor fiscal y contable · Selecto Asesores</span>
                        </div>
                    </div>
                    <p class="sx-mt"><Link href="/nosotros" class="sx-link">Conocer cómo trabajamos
                        <svg class="sx-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
                    </Link></p>
                </div>
            </div>
        </section>

        <!-- 3 · Servicios -->
        <section class="sx-section sx-tone-lift" id="servicios">
            <div class="sx-container">
                <div class="sx-head">
                    <div>
                        <span class="sx-kicker">Servicios</span>
                        <h2 class="sx-title">Qué hacemos por ti</h2>
                    </div>
                    <Link href="/servicios" class="sx-link">Ver todos los servicios y precios
                        <svg class="sx-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
                    </Link>
                </div>
                <ol class="sx-rows">
                    <li v-for="(s, i) in servicios" :key="s.href">
                        <Link :href="s.href" class="sx-row">
                            <span class="sx-row__num">{{ String(i + 1).padStart(2, '0') }}</span>
                            <h3 class="sx-row__title">{{ s.titulo }}</h3>
                            <p class="sx-row__desc">{{ s.desc }}</p>
                            <span class="sx-row__aside">
                                <span><b>{{ s.precio }}</b>{{ s.nota }}</span>
                                <svg class="sx-row__arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
                            </span>
                        </Link>
                    </li>
                </ol>
            </div>
        </section>

        <!-- 4 · Por qué elegirnos -->
        <section class="sx-section sx-tone-dark">
            <div class="sx-container">
                <span class="sx-kicker">Por qué Selecto Asesores</span>
                <h2 class="sx-title">Lo que puedes esperar <em>de trabajar con nosotros</em></h2>
                <ol class="sx-points">
                    <li v-for="(p, i) in puntos" :key="p.titulo">
                        <span class="sx-points__num">{{ String(i + 1).padStart(2, '0') }}</span>
                        <h3>{{ p.titulo }}</h3>
                        <p>{{ p.desc }}</p>
                    </li>
                </ol>
            </div>
        </section>

        <!-- 5 · Cómo trabajamos y herramientas -->
        <section class="sx-section sx-tone-mid">
            <div class="sx-container">
                <div class="sx-head">
                    <div>
                        <span class="sx-kicker">Cómo trabajamos</span>
                        <h2 class="sx-title">Un proceso en cuatro pasos</h2>
                    </div>
                </div>
                <ProcessSteps :pasos="pasos" />

                <div v-if="herramientas.length" class="sx-tools">
                    <div>
                        <span class="sx-kicker">Herramientas gratuitas</span>
                        <h2 class="sx-title sx-title--sm">Compruébalo tú mismo, sin dejar datos</h2>
                    </div>
                    <ul class="sx-rows">
                        <li v-for="h in herramientas" :key="h.href">
                            <Link :href="h.href" class="sx-row">
                                <h3 class="sx-row__title">{{ h.titulo }}</h3>
                                <p class="sx-row__desc">{{ h.desc }}</p>
                                <span class="sx-row__aside">
                                    <span>{{ h.etiqueta }}</span>
                                    <svg class="sx-row__arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
                                </span>
                            </Link>
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <!-- 6 · Confianza -->
        <section class="sx-section sx-tone-lift">
            <div class="sx-container sx-trust">
                <div>
                    <span class="sx-kicker">Confianza</span>
                    <h2 class="sx-title">Quién está detrás y <em>qué puedes comprobar</em></h2>
                    <p class="sx-lead">
                        Quien firma estos textos es la misma persona que atiende tu caso.
                        Lo que prometemos está publicado y lo que no incluye cada plan se dice antes de empezar.
                    </p>
                    <FounderProfile minimo />
                </div>
                <div>
                    <dl class="sx-facts-list">
                        <div><dt>Teléfono</dt><dd><a :href="`tel:${contacto.telefono}`">{{ contacto.telefono_visible }}</a></dd></div>
                        <div><dt>Email</dt><dd><a :href="`mailto:${contacto.email}`">{{ contacto.email }}</a></dd></div>
                        <div><dt>Horario</dt><dd>{{ contacto.horario }}</dd></div>
                    </dl>
                    <ul class="sx-checks">
                        <li>Precios publicados en la web; cada encargo se formaliza en una hoja de encargo.</li>
                        <li>Lo que no incluye cada plan se dice antes de empezar.</li>
                        <li>
                            Textos legales completos:
                            <Link href="/aviso-legal">aviso legal</Link>,
                            <Link href="/politica-de-privacidad">privacidad</Link> y
                            <Link href="/politica-de-cookies">cookies</Link>.
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <!-- 7 · Preguntas frecuentes -->
        <section class="sx-section sx-tone-mid">
            <div class="sx-container sx-faq-layout">
                <div>
                    <span class="sx-kicker">Preguntas frecuentes</span>
                    <h2 class="sx-title">Lo que más nos preguntan</h2>
                    <p class="sx-lead">¿Tienes otra duda? Escríbenos y te respondemos.</p>
                </div>
                <FaqList :items="preguntas" />
            </div>
        </section>

        <!-- 8 · Llamada a la acción -->
        <CierreCta
            foto="firma"
            texto="Cuéntanos tu situación y te decimos si podemos ayudarte y cómo. La primera consulta es gratuita y sin compromiso."
            posicion="home-final"
        >
            <template #titulo>¿No sabes si esto es <em>para ti</em>?</template>
        </CierreCta>

        <PopupInicio />
    </PublicLayout>
</template>
