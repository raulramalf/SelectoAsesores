<script setup>
import { usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import LandingPage from '@/Components/Public/LandingPage.vue'
import OfertaLanzamiento from '@/Components/Public/OfertaLanzamiento.vue'

const selecto = computed(() => usePage().props.selecto)
const precio = computed(() => selecto.value.precios.autonomos)

// Copy de la landing para autónomos (informe de auditoría del 12/11/2026).
// Lo que depende de tus decisiones (oferta, títulos…) NO está aquí: sale de config/selecto.php.
const contenido = {
    etiqueta: 'Asesoría para autónomos',
    h1: 'Empieza como autónomo sabiendo qué pagas y cuándo',
    subtitulo: 'Te acompañamos desde el alta hasta tu primer trimestre: cuota de la Seguridad Social, IVA, IRPF y facturas. Te explicamos cada paso, sin tecnicismos.',
    secundario: { href: '/calculadora-autonomos', texto: 'Calcula tu cuota de autónomo', funcion: 'calculadora' },
    problemas: [
        'No sabes qué modelos presentar ni en qué fecha.',
        'No sabes cuánto te va a costar de verdad ser autónomo: cuota, IVA e IRPF.',
        'Tu gestor presenta los impuestos, pero nadie te explica los números.',
    ],
    pasos: [
        { titulo: 'Primera consulta', desc: '15 minutos, gratuita y sin compromiso, para entender tu actividad.' },
        { titulo: 'Plan de obligaciones', desc: 'Qué presentas, cuándo y qué documentos preparar.' },
        { titulo: 'Gestión trimestral', desc: 'Presentamos tus impuestos y te contamos qué sale y por qué.' },
        { titulo: 'Seguimiento', desc: 'Resolvemos tus dudas dentro del alcance de tu plan.' },
    ],
    incluye: [
        'Alta en Hacienda y Seguridad Social.',
        'Declaraciones trimestrales de IVA e IRPF.',
        'Consultas por WhatsApp en horario de atención.',
        'Informe trimestral.',
    ],
    noIncluye: [
        'Nóminas y gestión laboral.',
        'Trabajos extraordinarios.',
        'Recursos y requerimientos.',
    ],
    noIncluyeNota: 'Se presupuestan aparte antes de empezar.',
    faq: [
        {
            pregunta: '¿Cuánto pago de cuota el primer año?',
            respuesta: 'Si cumples los requisitos, la tarifa plana fija una cuota reducida durante los 12 primeros meses. Te confirmamos el importe exacto vigente en la primera consulta. Después se cotiza por rendimientos netos.',
        },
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
    ],
    cierre: {
        origen: 'autonomos',
        segmento: 'autonomo',
        motivo: 'empezar_autonomo',
        actividad: '',
        texto: 'Cinco preguntas cortas y te respondemos para concretar una primera consulta gratuita.',
    },
}
</script>

<template>
    <LandingPage :contenido="contenido" foto="trabajo">
        <template #precio>
            <p class="sx-price-line">
                Desde <b>{{ precio.desde }} €</b> al mes <small>+ IVA</small>
            </p>
            <p class="sx-lead">El plan de autónomos incluye todo lo de la lista de arriba. Lo que no incluye se presupuesta aparte, antes de empezar.</p>
            <div class="sx-mt"><OfertaLanzamiento /></div>
        </template>
    </LandingPage>
</template>
