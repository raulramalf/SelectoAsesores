<script setup>
// Test de orden fiscal: menos de 2 minutos, devuelve un semáforo, tres acciones prioritarias
// y una invitación a contarnos el caso. El resultado se ve SIN dejar datos.
import { Link, usePage } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import CtaLink from '@/Components/Public/CtaLink.vue'
import ContenidoOrientativo from '@/Components/Public/ContenidoOrientativo.vue'
import ResourceLeadForm from '@/Components/Public/ResourceLeadForm.vue'
import { RAMAS, calcular, preguntasDeRama } from '@/data/diagnostico'
import { track } from '@/analytics'

const selecto = computed(() => usePage().props.selecto)
const calculadoraPublicada = computed(() => selecto.value.funciones.calculadora)

const rama = ref(null)           // id de la rama elegida
const respuestas = ref({})       // idPregunta → índice de opción
const paso = ref(0)              // índice de la pregunta actual dentro de la rama
const resultado = ref(null)
let empezado = false

const preguntas = computed(() => (rama.value ? preguntasDeRama(rama.value) : []))
const pregunta = computed(() => preguntas.value[paso.value])
const total = computed(() => preguntas.value.length + 1) // +1 por la pregunta de rama
const numero = computed(() => (rama.value ? paso.value + 2 : 1))
const ramaActual = computed(() => RAMAS.find((r) => r.id === rama.value))

function empezar() {
    if (empezado) return
    empezado = true
    track('diag_start')
}

function elegirRama(id) {
    empezar()
    rama.value = id
    respuestas.value = {}
    paso.value = 0
    resultado.value = null
}

function responder(indice) {
    respuestas.value = { ...respuestas.value, [pregunta.value.id]: indice }

    if (paso.value < preguntas.value.length - 1) {
        paso.value += 1
        return
    }

    resultado.value = calcular(rama.value, respuestas.value)
    track('diag_complete', { rama: rama.value, nivel: resultado.value.prioridad })
}

function atras() {
    if (paso.value > 0) paso.value -= 1
    else rama.value = null
}

function reiniciar() {
    rama.value = null
    respuestas.value = {}
    paso.value = 0
    resultado.value = null
    empezado = false
}

const titular = computed(() => {
    switch (resultado.value?.prioridad) {
        case 'alta': return 'Prioridad alta: conviene que lo revises pronto'
        case 'media': return 'Prioridad media: hay cosas que ordenar'
        default: return 'Prioridad baja: vas bien encaminado'
    }
})

// Resumen en texto plano que viaja con el formulario opcional (sin datos personales).
const resumen = computed(() => {
    if (!resultado.value) return ''
    const acciones = resultado.value.acciones.map((a) => `${a.titulo} (${a.nivel})`).join('; ') || 'sin avisos'
    return `Test de orden fiscal. Rama: ${ramaActual.value.texto}. Prioridad ${resultado.value.prioridad} `
        + `(${resultado.value.puntos} puntos). Acciones: ${acciones}.`
})

const hrefCaso = computed(() =>
    `/reserva?motivo=${ramaActual.value?.motivo ?? ''}&origen=diagnostico`
)
</script>

<template>
    <PublicLayout>

        <section class="lp-hero lp-hero--compact lp-hero--art lp-hero--test">
            <div class="lp-hero__content">
                <span class="lp-kicker">Recurso gratuito</span>
                <h1 class="lp-hero__title">Test de <em>orden fiscal</em></h1>
                <p class="lp-hero__lead">
                    Menos de 2 minutos. Responde unas preguntas y te decimos en qué punto está tu orden fiscal
                    y qué tres cosas conviene hacer primero. Es automático y orientativo: no sustituye una consulta.
                </p>
            </div>
        </section>

        <section class="lp-section">
            <div class="lp-container lp-container--narrow">

                <!-- Pregunta 1: la rama -->
                <div v-if="!rama" class="diag">
                    <p class="diag__progress">Pregunta 1 de 6 aprox.</p>
                    <h2 class="diag__question">¿En qué situación estás?</h2>
                    <div class="diag__options">
                        <button v-for="r in RAMAS" :key="r.id" type="button" class="diag__option" @click="elegirRama(r.id)">
                            {{ r.texto }}
                        </button>
                    </div>
                </div>

                <!-- Preguntas de la rama y comunes -->
                <div v-else-if="!resultado" class="diag">
                    <p class="diag__progress">Pregunta {{ numero }} de {{ total }}</p>
                    <div class="diag__bar" aria-hidden="true"><span :style="{ width: `${(numero / total) * 100}%` }"></span></div>
                    <h2 class="diag__question">{{ pregunta.texto }}</h2>
                    <div class="diag__options">
                        <button v-for="(opcion, i) in pregunta.opciones" :key="opcion.texto" type="button"
                            class="diag__option" :aria-pressed="respuestas[pregunta.id] === i" @click="responder(i)">
                            {{ opcion.texto }}
                        </button>
                    </div>
                    <button type="button" class="lp-link diag__back" @click="atras">← Volver</button>
                </div>

                <!-- Resultado -->
                <div v-else class="diag diag--result">
                    <div class="semaforo" :aria-label="`Semáforo: ${resultado.semaforo}`" role="img">
                        <span class="semaforo__luz semaforo__luz--rojo" :class="{ 'semaforo__luz--on': resultado.semaforo === 'rojo' }"></span>
                        <span class="semaforo__luz semaforo__luz--ambar" :class="{ 'semaforo__luz--on': resultado.semaforo === 'ambar' }"></span>
                        <span class="semaforo__luz semaforo__luz--verde" :class="{ 'semaforo__luz--on': resultado.semaforo === 'verde' }"></span>
                    </div>
                    <h2 class="diag__question lp-center">{{ titular }}</h2>

                    <template v-if="resultado.acciones.length">
                        <p class="lp-lead lp-center">Lo que conviene hacer primero:</p>
                        <ol class="actions">
                            <li v-for="accion in resultado.acciones" :key="accion.pregunta" class="actions__item"
                                :class="`actions__item--${accion.nivel}`">
                                <h3 class="actions__title">{{ accion.titulo }}</h3>
                                <p class="actions__text">
                                    {{ accion.mensaje }}
                                    <Link v-if="accion.calculadora && calculadoraPublicada" href="/calculadora-autonomos" class="lp-link">Usa la calculadora.</Link>
                                </p>
                            </li>
                        </ol>
                    </template>
                    <p v-else class="lp-lead lp-center">
                        Con tus respuestas no hemos detectado señales de alerta. Si tienes dudas concretas, cuéntanos tu caso.
                    </p>

                    <p class="lp-center lp-mt">
                        <CtaLink :href="hrefCaso" posicion="test-resultado" class="lp-btn" />
                    </p>

                    <ResourceLeadForm recurso="diagnostico" :resumen="resumen" />

                    <p class="lp-center"><button type="button" class="lp-link" @click="reiniciar">Repetir el test</button></p>
                </div>

                <ContenidoOrientativo />
            </div>
        </section>

    </PublicLayout>
</template>
