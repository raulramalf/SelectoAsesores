<script setup>
// Selector de día propio (sustituye al <input type="date"> nativo, cuyo calendario no se puede
// estilizar y cambia según el navegador).
//  · Valor en formato AAAA-MM-DD, igual que el input nativo (el formulario no cambia).
//  · Semana de lunes a domingo, meses en español, mes a mes con las flechas.
//  · Días no disponibles: antes de `min`, después de `max` y, si se pide, fines de semana.
//  · Teclado: flechas (día/semana), Inicio/Fin (semana), RePág/AvPág (mes; con Mayús, año),
//    Intro o Espacio para elegir, Escape para cerrar. <label for="id"> funciona con el botón.
//  · El calendario se pinta en <body> con posición fija, así que no lo recortan modales ni
//    tablas con scroll, y se abre hacia arriba si abajo no cabe.
import { computed, nextTick, onBeforeUnmount, ref } from 'vue'

const props = defineProps({
    modelValue: { type: String, default: '' },
    id: { type: String, default: '' },
    // Límites opcionales, AAAA-MM-DD
    min: { type: String, default: '' },
    max: { type: String, default: '' },
    marcador: { type: String, default: 'Elige un día' },
    error: { type: Boolean, default: false },
    deshabilitado: { type: Boolean, default: false },
    sinFinesDeSemana: { type: Boolean, default: false },
    // Permite quitar el día elegido (campos opcionales)
    limpiable: { type: Boolean, default: true },
})
const emit = defineEmits(['update:modelValue', 'change'])

const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre']
const DIAS = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado']
const CABECERA = [
    ['L', 'lunes'], ['M', 'martes'], ['X', 'miércoles'], ['J', 'jueves'], ['V', 'viernes'], ['S', 'sábado'], ['D', 'domingo'],
]

const pad = (n) => String(n).padStart(2, '0')
const aIso = (y, m, d) => `${y}-${pad(m + 1)}-${pad(d)}`
function leer(s) {
    const r = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s || '')
    return r ? { y: +r[1], m: +r[2] - 1, d: +r[3] } : null
}
const desdeFecha = (f) => aIso(f.getFullYear(), f.getMonth(), f.getDate())
// Suma días o meses sin salirse de rango (31 de enero + 1 mes → 28/29 de febrero)
function sumar(iso, { dias = 0, meses = 0 } = {}) {
    const p = leer(iso)
    if (meses) {
        const total = p.y * 12 + p.m + meses
        const y = Math.floor(total / 12)
        const m = total - y * 12
        return aIso(y, m, Math.min(p.d, new Date(y, m + 1, 0).getDate()))
    }
    return desdeFecha(new Date(p.y, p.m, p.d + dias))
}
const diaSemana = (iso) => { const p = leer(iso); return new Date(p.y, p.m, p.d).getDay() }
const nombreLargo = (iso) => { const p = leer(iso); return `${DIAS[diaSemana(iso)]}, ${p.d} de ${MESES[p.m]} de ${p.y}` }
const hoy = () => desdeFecha(new Date())

const uid = props.id || `cal-${Math.random().toString(36).slice(2, 9)}`
const idPanel = `${uid}-panel`

const abierto = ref(false)
const vista = ref({ y: 0, m: 0 })
const foco = ref('')
const boton = ref(null)
const panel = ref(null)
const posicion = ref({ top: 0, left: 0, arriba: false })
const ANCHO = 320

const texto = computed(() => {
    const p = leer(props.modelValue)
    return p ? `${p.d} de ${MESES[p.m]} de ${p.y}` : ''
})
const tituloMes = computed(() => `${MESES[vista.value.m]} de ${vista.value.y}`)

function disponible(iso) {
    if (props.min && iso < props.min) return false
    if (props.max && iso > props.max) return false
    if (props.sinFinesDeSemana) {
        const d = diaSemana(iso)
        if (d === 0 || d === 6) return false
    }
    return true
}

const semanas = computed(() => {
    const { y, m } = vista.value
    const hueco = (new Date(y, m, 1).getDay() + 6) % 7 // lunes = 0
    const total = new Date(y, m + 1, 0).getDate()
    const celdas = Array(hueco).fill(null)
    for (let d = 1; d <= total; d++) {
        const iso = aIso(y, m, d)
        celdas.push({ iso, dia: d, libre: disponible(iso), elegido: iso === props.modelValue, hoy: iso === hoy() })
    }
    while (celdas.length % 7) celdas.push(null)
    const filas = []
    for (let i = 0; i < celdas.length; i += 7) filas.push(celdas.slice(i, i + 7))
    return filas
})

const mesAnteriorLibre = computed(() => {
    if (!props.min) return true
    return sumar(aIso(vista.value.y, vista.value.m, 1), { dias: -1 }) >= props.min
})
const mesSiguienteLibre = computed(() => {
    if (!props.max) return true
    return sumar(aIso(vista.value.y, vista.value.m, 1), { meses: 1 }) <= props.max
})
const hoyLibre = computed(() => disponible(hoy()))

function colocar() {
    const el = boton.value
    if (!el) return
    const r = el.getBoundingClientRect()
    const alto = panel.value?.offsetHeight ?? 0
    const ancho = Math.min(ANCHO, window.innerWidth - 16)
    const arriba = alto > 0 && r.bottom + alto + 8 > window.innerHeight && r.top > alto + 8
    const left = Math.min(Math.max(8, r.left), window.innerWidth - ancho - 8)
    posicion.value = { top: arriba ? r.top - 6 : r.bottom + 6, left, arriba, ancho }
}

function enfocarDia() {
    panel.value?.querySelector(`[data-iso="${foco.value}"]`)?.focus({ preventScroll: true })
}

function primerDiaLibre(y, m) {
    const total = new Date(y, m + 1, 0).getDate()
    for (let d = 1; d <= total; d++) if (disponible(aIso(y, m, d))) return aIso(y, m, d)
    return aIso(y, m, 1)
}

async function abrir() {
    if (props.deshabilitado || abierto.value) return
    const base = leer(props.modelValue) ? props.modelValue : (props.min && props.min > hoy() ? props.min : hoy())
    const p = leer(base)
    vista.value = { y: p.y, m: p.m }
    foco.value = disponible(base) ? base : primerDiaLibre(p.y, p.m)
    abierto.value = true
    colocar()
    await nextTick()
    colocar()
    enfocarDia()
    document.addEventListener('pointerdown', fuera, true)
    window.addEventListener('resize', colocar)
    window.addEventListener('scroll', colocar, true)
}

function cerrar(devolverFoco = false) {
    if (!abierto.value) return
    abierto.value = false
    document.removeEventListener('pointerdown', fuera, true)
    window.removeEventListener('resize', colocar)
    window.removeEventListener('scroll', colocar, true)
    if (devolverFoco) boton.value?.focus()
}

function fuera(e) {
    if (boton.value?.contains(e.target) || panel.value?.contains(e.target)) return
    cerrar()
}

function elegir(iso) {
    if (!disponible(iso)) return
    emit('update:modelValue', iso)
    emit('change', iso)
    cerrar(true)
}

function borrar() {
    emit('update:modelValue', '')
    emit('change', '')
    cerrar(true)
}

function elegirHoy() {
    if (hoyLibre.value) elegir(hoy())
}

function cambiarMes(delta) {
    if (delta < 0 && !mesAnteriorLibre.value) return
    if (delta > 0 && !mesSiguienteLibre.value) return
    // El día con foco viaja con el mes, para que la rejilla siempre tenga un día al que llegar con Tab
    let nuevo = sumar(foco.value, { meses: delta })
    if (props.min && nuevo < props.min) nuevo = props.min
    if (props.max && nuevo > props.max) nuevo = props.max
    foco.value = nuevo
    const p = leer(nuevo)
    vista.value = { y: p.y, m: p.m }
}

// Mueve el foco a otro día, cambiando de mes si hace falta y respetando min y max
async function irA(iso) {
    if (props.min && iso < props.min) iso = props.min
    if (props.max && iso > props.max) iso = props.max
    foco.value = iso
    const p = leer(iso)
    if (p.y !== vista.value.y || p.m !== vista.value.m) vista.value = { y: p.y, m: p.m }
    await nextTick()
    enfocarDia()
}

function alTeclearRejilla(e) {
    const actual = foco.value
    const desplazamientos = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }
    if (e.key in desplazamientos) {
        e.preventDefault()
        irA(sumar(actual, { dias: desplazamientos[e.key] }))
    } else if (e.key === 'Home' || e.key === 'End') {
        e.preventDefault()
        const lunes = (diaSemana(actual) + 6) % 7
        irA(sumar(actual, { dias: e.key === 'Home' ? -lunes : 6 - lunes }))
    } else if (e.key === 'PageUp' || e.key === 'PageDown') {
        e.preventDefault()
        const paso = (e.key === 'PageUp' ? -1 : 1) * (e.shiftKey ? 12 : 1)
        irA(sumar(actual, { meses: paso }))
    }
}

function alTeclearPanel(e) {
    if (e.key === 'Escape') {
        e.preventDefault()
        e.stopPropagation()
        cerrar(true)
    } else if (e.key === 'Tab') {
        // Dentro del calendario el Tab recorre sus controles; al salir por un extremo se cierra
        const controles = [...panel.value.querySelectorAll('button')].filter((b) => b.tabIndex >= 0 && !b.disabled)
        const primero = controles[0]
        const ultimo = controles[controles.length - 1]
        if ((!e.shiftKey && document.activeElement === ultimo) || (e.shiftKey && document.activeElement === primero)) {
            cerrar(true)
        }
    }
}

function alTeclearBoton(e) {
    if (['ArrowDown', 'ArrowUp'].includes(e.key) && !abierto.value) {
        e.preventDefault()
        abrir()
    }
}

onBeforeUnmount(() => cerrar())
</script>

<template>
    <div class="sx-select sx-cal-campo" :class="{ 'sx-select--error': error, 'sx-select--abierto': abierto }">
        <button
            :id="uid"
            ref="boton"
            type="button"
            class="sx-select__boton"
            :disabled="deshabilitado"
            aria-haspopup="dialog"
            :aria-expanded="abierto"
            :aria-controls="idPanel"
            :aria-invalid="error || undefined"
            @click="abierto ? cerrar() : abrir()"
            @keydown="alTeclearBoton"
        >
            <span class="sx-select__valor" :class="{ 'sx-select__valor--vacio': !texto }">{{ texto || marcador }}</span>
            <svg class="sx-cal__icono" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                <rect x="2" y="3.5" width="14" height="12.5" rx="1" stroke="currentColor" stroke-width="1.4" />
                <path d="M2 7.5h14M6 1.5v3.5M12 1.5v3.5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" />
            </svg>
        </button>

        <Teleport to="body">
            <div
                v-if="abierto"
                :id="idPanel"
                ref="panel"
                class="sx-cal"
                :class="{ 'sx-cal--arriba': posicion.arriba }"
                role="dialog"
                aria-label="Elegir día"
                :style="{ top: posicion.top + 'px', left: posicion.left + 'px', width: posicion.ancho + 'px' }"
                @keydown="alTeclearPanel"
            >
                <div class="sx-cal__cab">
                    <button type="button" class="sx-cal__nav" :aria-disabled="!mesAnteriorLibre" aria-label="Mes anterior" @click="cambiarMes(-1)">
                        <svg viewBox="0 0 8 12" fill="none" aria-hidden="true"><path d="M6.5 1 1.5 6l5 5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </button>
                    <p class="sx-cal__mes" aria-live="polite">{{ tituloMes }}</p>
                    <button type="button" class="sx-cal__nav" :aria-disabled="!mesSiguienteLibre" aria-label="Mes siguiente" @click="cambiarMes(1)">
                        <svg viewBox="0 0 8 12" fill="none" aria-hidden="true"><path d="m1.5 1 5 5-5 5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </button>
                </div>

                <div role="grid" :aria-label="tituloMes" @keydown="alTeclearRejilla">
                    <div class="sx-cal__fila sx-cal__fila--cab" role="row">
                        <span v-for="[letra, nombre] in CABECERA" :key="nombre" role="columnheader" :aria-label="nombre" class="sx-cal__dia-semana">{{ letra }}</span>
                    </div>
                    <div v-for="(semana, i) in semanas" :key="i" class="sx-cal__fila" role="row">
                        <template v-for="(celda, j) in semana" :key="j">
                            <span v-if="!celda" role="gridcell" class="sx-cal__hueco"></span>
                            <span v-else role="gridcell" class="sx-cal__celda">
                                <button
                                    type="button"
                                    class="sx-cal__dia"
                                    :class="{ 'sx-cal__dia--elegido': celda.elegido, 'sx-cal__dia--hoy': celda.hoy, 'sx-cal__dia--no': !celda.libre }"
                                    :data-iso="celda.iso"
                                    :tabindex="celda.iso === foco ? 0 : -1"
                                    :aria-label="nombreLargo(celda.iso)"
                                    :aria-selected="celda.elegido"
                                    :aria-disabled="!celda.libre"
                                    :aria-current="celda.hoy ? 'date' : undefined"
                                    @click="elegir(celda.iso)"
                                >{{ celda.dia }}</button>
                            </span>
                        </template>
                    </div>
                </div>

                <div class="sx-cal__pie">
                    <button v-if="limpiable" type="button" class="sx-cal__accion" :disabled="!modelValue" @click="borrar">Borrar</button>
                    <span v-else></span>
                    <button type="button" class="sx-cal__accion" :disabled="!hoyLibre" @click="elegirHoy">Hoy</button>
                </div>
            </div>
        </Teleport>
    </div>
</template>
