<script setup>
// «Cuéntanos tu caso»: asistente de cinco pasos cortos (casi todo se responde con un clic).
// No es un formulario de contacto (para eso está /contacto): sirve para que, cuando te llamemos,
// ya sepamos qué necesitas. Envía a la misma ruta que el formulario anterior (reserva.store) con
// los mismos campos: las respuestas libres viajan resumidas en «description».
//
//   1 Motivo (obligatorio)  2 Situación  3 Qué quieres resolver  4 Cómo y cuándo  5 Tus datos
//
// Pasos 2–4 opcionales: se pueden saltar. Obligatorios en total: motivo, nombre, teléfono o email
// y consentimiento informado (igual que antes).
import { Link, useForm, usePage } from '@inertiajs/vue3'
import { computed, nextTick, ref } from 'vue'
import PrivacyFirstLayer from './PrivacyFirstLayer.vue'
import Calendario from '@/Components/Calendario.vue'
import { obtenerUtm, track } from '@/analytics'

const props = defineProps({
    // Página de origen (se guarda con la solicitud) y nombre para la medición
    origen: { type: String, default: 'reserva' },
    formulario: { type: String, default: 'reserva' },
    segmento: { type: String, default: '' },
    // Respuestas ya marcadas (landings): el visitante puede cambiarlas
    motivoInicial: { type: String, default: '' },
    actividadInicial: { type: String, default: '' },
    idPrefijo: { type: String, default: 'caso' },
})

const page = usePage()
const selecto = computed(() => page.props.selecto)
const motivos = computed(() => Object.entries(selecto.value.formulario.motivos).map(([valor, etiqueta]) => ({ valor, etiqueta })))
const actividades = computed(() => Object.entries(selecto.value.formulario.actividades).map(([valor, etiqueta]) => ({ valor, etiqueta })))
const horario = computed(() => selecto.value.contacto.horario)
const testFiscal = computed(() => selecto.value.funciones?.test_fiscal)

const PREOCUPACIONES_GENERALES = [
    { valor: 'no_se', etiqueta: 'No sé qué impuestos me tocan' },
    { valor: 'alta', etiqueta: 'Darme de alta (Hacienda y Seguridad Social)' },
    { valor: 'cuanto', etiqueta: 'Saber cuánto voy a pagar' },
    { valor: 'facturas', etiqueta: 'Tener facturas y contabilidad al día' },
    { valor: 'aviso', etiqueta: 'Un aviso o requerimiento de Hacienda' },
    { valor: 'gestor', etiqueta: 'Cambiar de gestor' },
    { valor: 'otra', etiqueta: 'Otra cosa' },
]
const PREOCUPACIONES_RENTA = [
    { valor: 'primera', etiqueta: 'Es mi primera vez' },
    { valor: 'varios_pagadores', etiqueta: 'Tuve varios pagadores o ingresos distintos' },
    { valor: 'inmuebles', etiqueta: 'Alquileres o compraventa de inmuebles' },
    { valor: 'herencia', etiqueta: 'Herencias o donaciones' },
    { valor: 'borrador', etiqueta: 'Revisar mi borrador' },
    { valor: 'otra', etiqueta: 'Otra cosa' },
]
const CANALES = [
    { valor: 'llamada', etiqueta: 'Llamada o videollamada' },
    { valor: 'whatsapp', etiqueta: 'WhatsApp' },
    { valor: 'email', etiqueta: 'Email' },
]
const FRANJAS = [
    { valor: 'pronto', etiqueta: 'Lo antes posible' },
    { valor: 'manana', etiqueta: 'Por la mañana' },
    { valor: 'tarde', etiqueta: 'Por la tarde' },
]

const form = useForm({
    name: '',
    contact: '',
    reason: motivos.value.some((m) => m.valor === props.motivoInicial) ? props.motivoInicial : '',
    activity_type: actividades.value.some((a) => a.valor === props.actividadInicial) ? props.actividadInicial : '',
    date: '',
    description: '',
    consent: false,
    origin: props.origen,
    website: '', // campo trampa del filtro antispam: las personas no lo ven y siempre queda vacío
})

const preocupaciones = ref([])
const canal = ref('')
const franja = ref('')
const comentario = ref('')
const avisoPaso = ref('')
const enviado = ref(false)
const paso = ref(0)
const titulo = ref(null)

const TITULOS = [
    { t: '¿Qué necesitas ahora?', a: 'Elige lo que más se parezca. Si dudas, «Otra consulta» y lo vemos juntos.' },
    { t: '¿Cuál es tu situación?', a: 'Así sabemos desde el principio con qué tipo de actividad trabajamos. Puedes saltarte este paso.' },
    { t: '¿Qué quieres resolver?', a: 'Marca todo lo que te encaje. Es opcional, pero nos ayuda a preparar la primera consulta.' },
    { t: '¿Cómo y cuándo prefieres que te contactemos?', a: '' },
    { t: '¿A quién y dónde te respondemos?', a: 'Revisa el resumen y envíanos tu caso.' },
]
const TOTAL = TITULOS.length

const opcionesPreocupacion = computed(() => (form.reason === 'declaracion_renta' ? PREOCUPACIONES_RENTA : PREOCUPACIONES_GENERALES))
const etiquetaDe = (lista, valor) => lista.find((o) => o.valor === valor)?.etiqueta ?? ''
// Mañana en hora local (el backend exige una fecha posterior a hoy)
const manana = computed(() => {
    const d = new Date()
    d.setDate(d.getDate() + 1)
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
})

// Solo se muestran las respuestas que hay en el resumen del último paso.
const resumen = computed(() => {
    const filas = []
    if (form.reason) filas.push({ paso: 0, k: 'Necesitas', v: etiquetaDe(motivos.value, form.reason) })
    if (form.activity_type) filas.push({ paso: 1, k: 'Tu situación', v: etiquetaDe(actividades.value, form.activity_type) })
    const marcadas = preocupaciones.value.map((v) => etiquetaDe(opcionesPreocupacion.value, v)).filter(Boolean)
    if (marcadas.length) filas.push({ paso: 2, k: 'Quieres resolver', v: marcadas.join(' · ') })
    const pref = [etiquetaDe(CANALES, canal.value), etiquetaDe(FRANJAS, franja.value), form.date ? `el ${form.date.split('-').reverse().join('/')}` : '']
        .filter(Boolean)
    if (pref.length) filas.push({ paso: 3, k: 'Contacto', v: pref.join(' · ') })
    return filas
})

function componerDescripcion() {
    const lineas = []
    const marcadas = preocupaciones.value.map((v) => etiquetaDe(opcionesPreocupacion.value, v)).filter(Boolean)
    if (marcadas.length) lineas.push(`Quiere resolver: ${marcadas.join('; ')}.`)
    const pref = [etiquetaDe(CANALES, canal.value), etiquetaDe(FRANJAS, franja.value)].filter(Boolean)
    if (pref.length) lineas.push(`Prefiere: ${pref.join(', ')}.`)
    if (comentario.value.trim()) lineas.push(`Comentario: ${comentario.value.trim()}`)
    return lineas.join('\n').slice(0, 1000)
}

// Las UTM de la primera visita viajan con la solicitud (llegan a tu hoja LEADS).
// website (campo trampa, siempre vacío) y _ts (cuándo se abrió el formulario): filtro antispam del servidor
const abiertoEn = Date.now()
form.transform((datos) => ({ ...datos, description: componerDescripcion(), _ts: abiertoEn, ...obtenerUtm() }))

let empezado = false
function alEmpezar() {
    if (empezado) return
    empezado = true
    track('form_start', { formulario: props.formulario, segmento: props.segmento })
}

async function irA(n) {
    paso.value = Math.min(Math.max(n, 0), TOTAL - 1)
    avisoPaso.value = ''
    await nextTick()
    titulo.value?.focus({ preventScroll: false })
}

function siguiente() {
    if (paso.value === 0 && !form.reason) {
        avisoPaso.value = 'Elige una opción para continuar.'
        return
    }
    irA(paso.value + 1)
}

// Con ratón o toque, elegir una respuesta única pasa al paso siguiente; con teclado no
// (así se pueden recorrer las opciones con las flechas sin saltar de pantalla).
function alPulsar(e) {
    if (e.detail > 0) setTimeout(() => { if (paso.value < TOTAL - 1) siguiente() }, 200)
}

function elegirMotivo(valor) {
    form.reason = valor
    avisoPaso.value = ''
    // Si cambia a o desde «Renta», las opciones del paso 3 son otras
    preocupaciones.value = []
    alEmpezar()
}

function alternar(valor) {
    const i = preocupaciones.value.indexOf(valor)
    if (i >= 0) preocupaciones.value.splice(i, 1)
    else preocupaciones.value.push(valor)
    alEmpezar()
}

function enviar() {
    // Intro dentro de un campo de un paso intermedio (p. ej. la fecha): avanza, no envía
    if (paso.value < TOTAL - 1) {
        siguiente()
        return
    }
    form.post(route('reserva.store'), {
        preserveScroll: true,
        onSuccess: () => {
            // Conversión principal. No se envía ningún dato personal a la analítica.
            track('form_submit', {
                formulario: props.formulario,
                segmento: props.segmento || form.reason,
                origen: props.origen,
                ...obtenerUtm(),
            })
            enviado.value = true
            form.reset('name', 'contact', 'date', 'consent')
            empezado = false
            nextTick(() => document.getElementById(`${props.idPrefijo}-hecho`)?.focus())
        },
        onError: (errores) => {
            // Lleva al paso donde está el primer error
            if (errores.reason) irA(0)
            else if (errores.date) irA(3)
            else irA(TOTAL - 1)
        },
    })
}
</script>

<template>
    <div class="sx-wizard" :id="`${idPrefijo}-asistente`">

        <!-- Hecho -->
        <div v-if="enviado" class="sx-wizard__hecho">
            <span class="sx-kicker">Recibido</span>
            <h2 :id="`${idPrefijo}-hecho`" tabindex="-1" class="sx-title sx-title--sm">Gracias, ya tenemos tu caso</h2>
            <p class="sx-lead">
                {{ page.props.flash?.success || 'Revisaremos lo que nos cuentas y te contactaremos para concretar una primera consulta.' }}
            </p>
            <div class="sx-actions sx-mt">
                <Link v-if="testFiscal" href="/test-orden-fiscal" class="sx-btn sx-btn--outline">Haz el test de orden fiscal</Link>
                <Link href="/" class="sx-link">Volver al inicio</Link>
            </div>
        </div>

        <form v-else novalidate @submit.prevent="enviar" @focusin="alEmpezar">

            <!-- Progreso -->
            <div class="sx-wizard__progreso">
                <p class="sx-wizard__paso">Paso {{ paso + 1 }} de {{ TOTAL }}</p>
                <div class="sx-wizard__barra" aria-hidden="true">
                    <span v-for="n in TOTAL" :key="n" :class="{ 'is-hecho': n - 1 <= paso }"></span>
                </div>
            </div>

            <h2 :id="`${idPrefijo}-titulo`" ref="titulo" tabindex="-1" class="sx-wizard__titulo">{{ TITULOS[paso].t }}</h2>
            <p v-if="paso === 3" class="sx-wizard__ayuda">Atendemos {{ horario.charAt(0).toLowerCase() + horario.slice(1) }}. La hora definitiva la acordamos contigo.</p>
            <p v-else-if="TITULOS[paso].a" class="sx-wizard__ayuda">{{ TITULOS[paso].a }}</p>

            <!-- 1 · Motivo -->
            <div v-show="paso === 0" role="radiogroup" :aria-labelledby="`${idPrefijo}-titulo`" class="sx-wizard__opciones">
                <label v-for="m in motivos" :key="m.valor" class="sx-opcion" :class="{ 'is-on': form.reason === m.valor }">
                    <input type="radio" :name="`${idPrefijo}-motivo`" :value="m.valor" :checked="form.reason === m.valor"
                        @change="elegirMotivo(m.valor)" @click="alPulsar" />
                    <span class="sx-opcion__marca" aria-hidden="true"></span>
                    <span>{{ m.etiqueta }}</span>
                </label>
            </div>
            <p v-if="paso === 0 && motivoInicial && form.reason === motivoInicial" class="sx-note">
                Hemos marcado lo que más encaja con esta página; cámbialo si no es tu caso.
            </p>

            <!-- 2 · Situación -->
            <div v-show="paso === 1" role="radiogroup" :aria-labelledby="`${idPrefijo}-titulo`" class="sx-wizard__opciones sx-wizard__opciones--2">
                <label v-for="a in actividades" :key="a.valor" class="sx-opcion" :class="{ 'is-on': form.activity_type === a.valor }">
                    <input type="radio" :name="`${idPrefijo}-actividad`" :value="a.valor" :checked="form.activity_type === a.valor"
                        @change="form.activity_type = a.valor" @click="alPulsar" />
                    <span class="sx-opcion__marca" aria-hidden="true"></span>
                    <span>{{ a.etiqueta }}</span>
                </label>
            </div>

            <!-- 3 · Qué quieres resolver (varias) -->
            <div v-show="paso === 2" role="group" :aria-labelledby="`${idPrefijo}-titulo`" class="sx-wizard__opciones sx-wizard__opciones--2">
                <label v-for="o in opcionesPreocupacion" :key="o.valor" class="sx-opcion sx-opcion--check" :class="{ 'is-on': preocupaciones.includes(o.valor) }">
                    <input type="checkbox" :checked="preocupaciones.includes(o.valor)" @change="alternar(o.valor)" />
                    <span class="sx-opcion__marca" aria-hidden="true"></span>
                    <span>{{ o.etiqueta }}</span>
                </label>
            </div>

            <!-- 4 · Cómo y cuándo -->
            <div v-show="paso === 3" class="sx-wizard__cuerpo sx-form">
                <fieldset class="sx-wizard__grupo">
                    <legend>Canal</legend>
                    <div class="sx-wizard__chips" role="radiogroup">
                        <label v-for="c in CANALES" :key="c.valor" class="sx-opcion sx-opcion--chip" :class="{ 'is-on': canal === c.valor }">
                            <input type="radio" :name="`${idPrefijo}-canal`" :value="c.valor" :checked="canal === c.valor" @change="canal = c.valor" />
                            <span>{{ c.etiqueta }}</span>
                        </label>
                    </div>
                </fieldset>
                <fieldset class="sx-wizard__grupo">
                    <legend>Franja</legend>
                    <div class="sx-wizard__chips" role="radiogroup">
                        <label v-for="f in FRANJAS" :key="f.valor" class="sx-opcion sx-opcion--chip" :class="{ 'is-on': franja === f.valor }">
                            <input type="radio" :name="`${idPrefijo}-franja`" :value="f.valor" :checked="franja === f.valor" @change="franja = f.valor" />
                            <span>{{ f.etiqueta }}</span>
                        </label>
                    </div>
                </fieldset>
                <div class="form-group">
                    <label class="form-label" :for="`${idPrefijo}-fecha`">Día concreto <span class="lead-form__opt">(opcional)</span></label>
                    <div class="sx-wizard__fecha">
                        <Calendario :id="`${idPrefijo}-fecha`" v-model="form.date" :min="manana" sin-fines-de-semana
                            marcador="Elige un día" :error="!!form.errors.date" />
                    </div>
                    <span v-if="form.errors.date" class="form-error" role="alert">{{ form.errors.date }}</span>
                </div>
            </div>

            <!-- 5 · Datos -->
            <div v-show="paso === 4" class="sx-wizard__cuerpo sx-form">
                <dl v-if="resumen.length" class="sx-resumen">
                    <div v-for="f in resumen" :key="f.paso">
                        <dt>{{ f.k }}</dt>
                        <dd>{{ f.v }}</dd>
                        <button type="button" class="sx-resumen__editar" @click="irA(f.paso)">Cambiar</button>
                    </div>
                </dl>

                <div class="form-group">
                    <label class="form-label" :for="`${idPrefijo}-name`">Nombre *</label>
                    <input :id="`${idPrefijo}-name`" v-model="form.name" type="text" class="form-input"
                        :class="{ 'form-input--error': form.errors.name }" placeholder="Tu nombre" autocomplete="name" />
                    <span v-if="form.errors.name" class="form-error" role="alert">{{ form.errors.name }}</span>
                </div>

                <div class="form-group">
                    <label class="form-label" :for="`${idPrefijo}-contact`">Teléfono o email *</label>
                    <input :id="`${idPrefijo}-contact`" v-model="form.contact" type="text" class="form-input"
                        :class="{ 'form-input--error': form.errors.contact }" placeholder="600 000 000 o tu@email.com"
                        autocomplete="email" />
                    <span v-if="form.errors.contact" class="form-error" role="alert">{{ form.errors.contact }}</span>
                </div>

                <div class="form-group">
                    <label class="form-label" :for="`${idPrefijo}-comentario`">Algo más que quieras contarnos <span class="lead-form__opt">(opcional)</span></label>
                    <textarea :id="`${idPrefijo}-comentario`" v-model="comentario" class="form-input form-textarea" rows="3" maxlength="500"
                        placeholder="Describe brevemente tu situación o tus dudas…"></textarea>
                    <span v-if="form.errors.description" class="form-error" role="alert">{{ form.errors.description }}</span>
                </div>

                <div class="form-group">
                    <label class="lead-form__consent">
                        <input v-model="form.consent" type="checkbox" />
                        <span>
                            He leído la
                            <a :href="route('privacy.policy')" target="_blank" rel="noopener">política de privacidad</a>
                            y acepto que se traten mis datos para responder a mi solicitud. *
                        </span>
                    </label>
                    <span v-if="form.errors.consent" class="form-error" role="alert">{{ form.errors.consent }}</span>
                </div>

                <span v-if="form.errors.reason" class="form-error" role="alert">{{ form.errors.reason }}</span>
            </div>

            <!-- Campo trampa antispam: fuera de pantalla y oculto a lectores de pantalla y teclado -->
            <input v-model="form.website" type="text" name="website" class="sr-only" tabindex="-1" autocomplete="off" aria-hidden="true" />

            <p v-if="avisoPaso" class="form-error sx-wizard__aviso" role="alert">{{ avisoPaso }}</p>

            <!-- Navegación -->
            <div class="sx-wizard__nav">
                <button v-if="paso > 0" type="button" class="sx-link sx-wizard__atras" @click="irA(paso - 1)">
                    <svg class="sx-arrow sx-arrow--atras" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M13 8H3m5-5-5 5 5 5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    Atrás
                </button>
                <span v-else></span>

                <div class="sx-wizard__der">
                    <button v-if="paso > 0 && paso < TOTAL - 1" type="button" class="sx-link" @click="siguiente">Saltar</button>
                    <button v-if="paso < TOTAL - 1" type="button" class="sx-btn" @click="siguiente">Continuar</button>
                    <button v-else type="submit" class="sx-btn" :disabled="form.processing">
                        {{ form.processing ? 'Enviando…' : 'Enviar mi caso' }}
                    </button>
                </div>
            </div>

            <div v-show="paso === TOTAL - 1" class="sx-form">
                <PrivacyFirstLayer />
            </div>
        </form>
    </div>
</template>
