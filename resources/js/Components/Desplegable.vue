<script setup>
// Lista desplegable propia (sustituye al <select> nativo, cuyo menú no se puede estilizar bien).
//  · Accesible: botón + listbox, aria-activedescendant, teclado completo (flechas, Inicio/Fin,
//    Intro/Espacio, Escape, escribir la primera letra) y <label for="id"> funciona con el botón.
//  · El menú se pinta en <body> con posición fija: no lo recortan modales ni tablas con scroll,
//    y se abre hacia arriba si abajo no cabe.
//  · Sirve igual en la web pública y en los paneles (los colores salen de variables con valores
//    por defecto en azul marino).
import { computed, nextTick, onBeforeUnmount, ref } from 'vue'

const props = defineProps({
    modelValue: { type: [String, Number], default: '' },
    // [{ valor, etiqueta }]
    opciones: { type: Array, required: true },
    id: { type: String, default: '' },
    marcador: { type: String, default: 'Elige una opción' },
    error: { type: Boolean, default: false },
    deshabilitado: { type: Boolean, default: false },
    // Color de acento opcional (p. ej. el estado de una cita)
    color: { type: String, default: '' },
    compacto: { type: Boolean, default: false },
})
const emit = defineEmits(['update:modelValue', 'change'])

const uid = props.id || `desp-${Math.random().toString(36).slice(2, 9)}`
const idLista = `${uid}-lista`

const abierto = ref(false)
const activo = ref(0)
const boton = ref(null)
const lista = ref(null)
const posicion = ref({ top: 0, left: 0, width: 0, arriba: false })
let buscar = ''
let temporizador = null

const indiceSeleccionado = computed(() => props.opciones.findIndex((o) => String(o.valor) === String(props.modelValue)))
const etiqueta = computed(() => props.opciones[indiceSeleccionado.value]?.etiqueta ?? '')
const estilo = computed(() => (props.color ? { color: props.color, borderColor: `${props.color}66` } : undefined))

function colocar() {
    const el = boton.value
    if (!el) return
    const r = el.getBoundingClientRect()
    const alto = lista.value?.offsetHeight ?? 0
    const arriba = alto > 0 && r.bottom + alto + 8 > window.innerHeight && r.top > alto + 8
    posicion.value = { top: arriba ? r.top - 6 : r.bottom + 6, left: r.left, width: r.width, arriba }
}

async function abrir() {
    if (props.deshabilitado || abierto.value) return
    abierto.value = true
    activo.value = Math.max(indiceSeleccionado.value, 0)
    colocar()
    await nextTick()
    colocar()
    centrarActivo()
    document.addEventListener('pointerdown', fuera, true)
    window.addEventListener('resize', colocar)
    window.addEventListener('scroll', alDesplazar, true)
}

function cerrar() {
    if (!abierto.value) return
    abierto.value = false
    document.removeEventListener('pointerdown', fuera, true)
    window.removeEventListener('resize', colocar)
    window.removeEventListener('scroll', alDesplazar, true)
}

function fuera(e) {
    if (boton.value?.contains(e.target) || lista.value?.contains(e.target)) return
    cerrar()
}

function alDesplazar(e) {
    // Si lo que se desplaza es la propia lista, no hacemos nada
    if (lista.value && e.target instanceof Node && lista.value.contains(e.target)) return
    colocar()
}

function centrarActivo() {
    lista.value?.querySelector('[data-activo="true"]')?.scrollIntoView({ block: 'nearest' })
}

function elegir(i) {
    const opcion = props.opciones[i]
    if (!opcion) return
    emit('update:modelValue', opcion.valor)
    emit('change', opcion.valor)
    cerrar()
    boton.value?.focus()
}

function mover(delta) {
    const n = props.opciones.length
    if (!n) return
    activo.value = (activo.value + delta + n) % n
    nextTick(centrarActivo)
}

function alTeclear(e) {
    switch (e.key) {
        case 'ArrowDown':
        case 'ArrowUp':
            e.preventDefault()
            if (!abierto.value) abrir()
            else mover(e.key === 'ArrowDown' ? 1 : -1)
            break
        case 'Home':
        case 'End':
            if (!abierto.value) break
            e.preventDefault()
            activo.value = e.key === 'Home' ? 0 : props.opciones.length - 1
            nextTick(centrarActivo)
            break
        case 'Enter':
        case ' ':
            e.preventDefault()
            if (!abierto.value) abrir()
            else elegir(activo.value)
            break
        case 'Escape':
            if (abierto.value) { e.preventDefault(); e.stopPropagation(); cerrar() } // no cierra además el modal que lo contenga
            break
        case 'Tab':
            cerrar()
            break
        default:
            if (e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
                buscar += e.key.toLowerCase()
                clearTimeout(temporizador)
                temporizador = setTimeout(() => { buscar = '' }, 600)
                const i = props.opciones.findIndex((o) => String(o.etiqueta).toLowerCase().startsWith(buscar))
                if (i >= 0) {
                    if (!abierto.value) abrir()
                    activo.value = i
                    nextTick(centrarActivo)
                }
            }
    }
}

onBeforeUnmount(() => {
    cerrar()
    clearTimeout(temporizador)
})
</script>

<template>
    <div class="sx-select" :class="{ 'sx-select--error': error, 'sx-select--compacto': compacto, 'sx-select--abierto': abierto }">
        <button
            :id="uid"
            ref="boton"
            type="button"
            class="sx-select__boton"
            :style="estilo"
            :disabled="deshabilitado"
            aria-haspopup="listbox"
            :aria-expanded="abierto"
            :aria-controls="idLista"
            :aria-invalid="error || undefined"
            @click="abierto ? cerrar() : abrir()"
            @keydown="alTeclear"
        >
            <span class="sx-select__valor" :class="{ 'sx-select__valor--vacio': !etiqueta }">{{ etiqueta || marcador }}</span>
            <svg class="sx-select__flecha" viewBox="0 0 12 8" fill="none" aria-hidden="true">
                <path d="M1 1.5 6 6.5l5-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        </button>

        <Teleport to="body">
            <ul
                v-if="abierto"
                :id="idLista"
                ref="lista"
                class="sx-select__lista"
                :class="{ 'sx-select__lista--arriba': posicion.arriba }"
                role="listbox"
                tabindex="-1"
                :aria-activedescendant="`${uid}-op-${activo}`"
                :style="{ top: posicion.top + 'px', left: posicion.left + 'px', width: posicion.width + 'px' }"
            >
                <li
                    v-for="(o, i) in opciones"
                    :id="`${uid}-op-${i}`"
                    :key="o.valor"
                    class="sx-select__opcion"
                    :class="{ 'sx-select__opcion--activa': i === activo, 'sx-select__opcion--elegida': i === indiceSeleccionado }"
                    :data-activo="i === activo"
                    role="option"
                    :aria-selected="i === indiceSeleccionado"
                    @mousemove="activo = i"
                    @click="elegir(i)"
                >
                    <span>{{ o.etiqueta }}</span>
                    <svg v-if="i === indiceSeleccionado" class="sx-select__marca" viewBox="0 0 14 11" fill="none" aria-hidden="true">
                        <path d="m1 5.5 4 4 8-8.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </li>
            </ul>
        </Teleport>
    </div>
</template>
