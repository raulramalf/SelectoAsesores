<script setup>
import { usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import CtaLink from '@/Components/Public/CtaLink.vue'
import PageHero from '@/Components/Public/PageHero.vue'
import CierreCta from '@/Components/Public/CierreCta.vue'

const precios = computed(() => usePage().props.selecto.precios)

// Una sola tabla de precios para toda la web: los importes salen de config/selecto.php.
const planes = computed(() => [
    {
        id: 'autonomos',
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
        id: 'empresas',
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
        id: 'particulares',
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

        <PageHero etiqueta="Servicios y precios" foto="documentos">
            <template #titulo>Asesoría fiscal y contable, <em>con precios claros</em></template>
            <template #lead>Mira qué incluye cada servicio y desde qué precio, antes de empezar.</template>
        </PageHero>

        <section class="sx-section sx-tone-light">
            <div class="sx-container">
                <div class="sx-plans">
                    <article v-for="plan in planes" :id="plan.id" :key="plan.nombre" class="sx-plan" :class="{ 'sx-plan--main': plan.destacado }">
                        <span class="sx-plan__tag">{{ plan.target }}</span>
                        <h2 class="sx-plan__name">{{ plan.nombre }}</h2>
                        <p class="sx-plan__desc">{{ plan.desc }}</p>

                        <ul class="sx-plan__list">
                            <li v-for="feat in plan.features" :key="feat">{{ feat }}</li>
                        </ul>

                        <p v-if="plan.noIncluye" class="sx-plan__no">{{ plan.noIncluye }}</p>

                        <div class="sx-plan__price">
                            <small v-if="plan.precio.periodo">Desde</small>
                            <b>{{ plan.precio.desde }} €</b>
                            <small v-if="plan.precio.periodo">/ {{ plan.precio.periodo }}</small>
                            <small>{{ plan.precio.iva === 'incluido' ? 'IVA incluido' : '+ IVA' }}</small>
                        </div>

                        <CtaLink :href="`/reserva?motivo=${plan.motivo}&origen=servicios`" :posicion="`servicios-${plan.nombre.toLowerCase()}`" class="sx-btn sx-btn--block" />
                    </article>
                </div>
                <p class="sx-note sx-mt">
                    Los precios para autónomos y empresas se indican sin IVA; los dirigidos a particulares lo incluyen.
                    A cada encargo se le aplica el precio de la hoja de encargo aceptada.
                </p>
            </div>
        </section>

        <section class="sx-section sx-tone-white sx-tone-light">
            <div class="sx-container">
                <div class="sx-head">
                    <div>
                        <span class="sx-kicker">Áreas de trabajo</span>
                        <h2 class="sx-title">Qué puedo hacer por ti</h2>
                    </div>
                </div>
                <div class="sx-areas">
                    <article v-for="srv in servicios" :key="srv.nombre" class="sx-area">
                        <h3>{{ srv.nombre }}</h3>
                        <ul>
                            <li v-for="item in srv.items" :key="item">{{ item }}</li>
                        </ul>
                    </article>
                </div>
            </div>
        </section>

        <CierreCta texto="Cuéntanos tu caso y te decimos por dónde empezar." posicion="servicios-final">
            <template #titulo>¿No sabes qué servicio <em>necesitas</em>?</template>
        </CierreCta>

    </PublicLayout>
</template>
