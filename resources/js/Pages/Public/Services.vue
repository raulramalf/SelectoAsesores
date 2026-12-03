<script setup>
import { usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import CtaLink from '@/Components/Public/CtaLink.vue'

const precios = computed(() => usePage().props.selecto.precios)

// Una sola tabla de precios para toda la web: los importes salen de config/selecto.php.
const planes = computed(() => [
    {
        nombre: 'Autónomos',
        target: 'Para autónomos',
        desc: 'Gestión fiscal y asesoramiento continuo para trabajadores por cuenta propia.',
        precio: precios.value.autonomos,
        motivo: 'autonomos',
        features: [
            'Alta en Hacienda y Seguridad Social',
            'Declaraciones trimestrales (IVA, IRPF)',
            'Consultas por WhatsApp en horario de atención',
            'Informe trimestral',
            'Resolución de dudas dentro del alcance de tu plan',
        ],
        noIncluye: 'No incluye nóminas ni gestión laboral, trabajos extraordinarios, recursos ni requerimientos: se presupuestan aparte antes de empezar.',
    },
    {
        nombre: 'Empresas',
        target: 'Para pymes y sociedades',
        desc: 'Contabilidad y gestión laboral adaptadas a tu empresa.',
        precio: precios.value.empresas,
        motivo: 'sociedades',
        destacado: true,
        features: [
            'Contabilidad adaptada al PGC',
            'Presentación de impuestos (mensual o trimestral)',
            'Gestión de nóminas y contratos, altas y bajas en la Seguridad Social',
            'Asesoramiento financiero y fiscal',
            'Seguimiento y resolución de dudas dentro del alcance acordado',
        ],
    },
    {
        nombre: 'Particulares',
        target: 'Para personas físicas',
        desc: 'Acompañamiento en cada trámite: rentas, herencias, prestaciones y gestiones del día a día, explicado en un lenguaje que entiendas.',
        precio: precios.value.particulares,
        motivo: 'declaracion_renta',
        features: [
            'Declaración anual de la Renta (IRPF), con revisión de deducciones aplicables',
            'Gestión de herencias, donaciones y particiones entre herederos',
            'Impuesto de transmisiones patrimoniales (ITP) en compraventas',
            'Tramitación de prestaciones sociales (paro, IMV, jubilación…)',
            'Asesoramiento y comparativa en seguros (vida, hogar, vehículos…)',
            'Gestión de transferencias y cambios de titularidad de vehículos',
            'Atención por videollamada, teléfono o WhatsApp',
        ],
    },
])

const servicios = [
    {
        nombre: 'Asesoría contable',
        items: [
            'Libros contables, conciliaciones, balances y seguimiento.',
            'Informes mensuales o trimestrales.',
            'Análisis y control financiero.',
        ],
    },
    {
        nombre: 'Asesoría laboral',
        items: [
            'Altas y bajas en Seguridad Social.',
            'Nóminas, contratos y finiquitos.',
            'Bonificaciones y bajas médicas.',
        ],
    },
    {
        nombre: 'Asesoría fiscal',
        items: [
            'IVA, IRPF, pagos fraccionados, modelos 130, 303, 390…',
            'Impuesto de sociedades (IS).',
            'Alta, baja y modificación censal (modelos 036/037).',
        ],
    },
    {
        nombre: 'Servicios para particulares',
        items: [
            'Declaración de la Renta (IRPF): revisión de borrador y deducciones autonómicas.',
            'Herencias y donaciones: cálculo y presentación del impuesto, reparto entre herederos.',
            'Impuesto de Transmisiones Patrimoniales (ITP) en compraventa de vivienda o vehículos.',
            'Prestaciones sociales: solicitud de paro, IMV, jubilación y otras ayudas públicas.',
            'Transferencia y cambio de titularidad de vehículos ante Tráfico.',
            'Gestión de alquileres: contratos, fianzas y declaración de rendimientos.',
        ],
    },
]
</script>

<template>
    <PublicLayout>

        <section class="lp-hero lp-hero--compact lp-hero--art lp-hero--servicios">
            <div class="lp-hero__content">
                <span class="lp-kicker">Servicios y precios</span>
                <h1 class="lp-hero__title">Asesoría fiscal y contable, <em>con precios claros</em></h1>
                <p class="lp-hero__lead">
                    Mira qué incluye cada servicio y desde qué precio, antes de empezar.
                </p>
            </div>
        </section>

        <section class="lp-section lp-section--alt">
            <div class="lp-container">
                <div class="plans">
                    <article v-for="plan in planes" :key="plan.nombre" class="plan" :class="{ 'plan--destacado': plan.destacado }">
                        <div v-if="plan.destacado" class="plan__badge">Para empresas</div>
                        <h2 class="plan__name">{{ plan.nombre }}</h2>
                        <p class="plan__target">{{ plan.target }}</p>
                        <p class="plan__desc">{{ plan.desc }}</p>

                        <ul class="plan__features">
                            <li v-for="feat in plan.features" :key="feat">{{ feat }}</li>
                        </ul>

                        <p v-if="plan.noIncluye" class="plan__no">{{ plan.noIncluye }}</p>

                        <div class="plan__price">
                            <span v-if="plan.precio.periodo" class="plan__from">Desde</span>
                            <span class="plan__amount">{{ plan.precio.desde }} €</span>
                            <span v-if="plan.precio.periodo" class="plan__period">/ {{ plan.precio.periodo }}</span>
                            <span class="plan__iva">{{ plan.precio.iva === 'incluido' ? 'IVA incluido' : '+ IVA' }}</span>
                        </div>

                        <CtaLink :href="`/reserva?motivo=${plan.motivo}&origen=servicios`" :posicion="`servicios-${plan.nombre.toLowerCase()}`" class="lp-btn lp-btn--block" />
                    </article>
                </div>
                <p class="lp-note lp-center">
                    Los precios para autónomos y empresas se indican sin IVA; los dirigidos a particulares lo incluyen.
                    A cada encargo se le aplica el precio de la hoja de encargo aceptada.
                </p>
            </div>
        </section>

        <section class="lp-section">
            <div class="lp-container">
                <h2 class="lp-title lp-center">Qué puedo hacer por ti</h2>
                <div class="lp-grid lp-grid--2">
                    <article v-for="srv in servicios" :key="srv.nombre" class="lp-card lp-card--accent">
                        <h3 class="lp-card__title">{{ srv.nombre }}</h3>
                        <ul class="lp-list">
                            <li v-for="item in srv.items" :key="item">{{ item }}</li>
                        </ul>
                    </article>
                </div>
            </div>
        </section>

        <section class="home-cta">
            <h2 class="lp-title">¿No sabes qué servicio necesitas?</h2>
            <p class="lp-lead">Cuéntanos tu caso y te decimos por dónde empezar.</p>
            <CtaLink posicion="servicios-final" class="home-cta__btn" />
        </section>

    </PublicLayout>
</template>
