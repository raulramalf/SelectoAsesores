// Consentimiento para las cookies de análisis (Google Analytics 4).
//
// Reglas que cumple (LSSI art. 22.2, RGPD y guía de cookies de la AEPD):
//  · Nada de Google se descarga ni se envía antes de que el visitante pulse «Aceptar».
//  · «Aceptar» y «Rechazar» tienen el mismo peso y el mismo nivel (primera capa).
//  · La decisión se recuerda 12 meses y después se vuelve a preguntar. Se guarda en el almacenamiento
//    local del navegador (clave sx_cookies): es lo imprescindible para respetar la elección y está
//    declarado en la política de cookies. Sin almacenamiento (modo privado), se pregunta en cada visita.
//  · Se puede cambiar o retirar en cualquier momento (enlace «Configurar cookies» del pie y de la política
//    de cookies): al retirarlo se detienen las mediciones y se borran las cookies _ga de Google.
//
// La lógica no toca el DOM: recibe «almacén», «reloj» y las funciones que activan o desactivan Google, y así
// se puede probar con node --test (tests/js/consentimiento.test.mjs).
import { reactive } from 'vue'

export const CLAVE = 'sx_cookies'
export const VIGENCIA_MS = 365 * 24 * 60 * 60 * 1000

/** Estado compartido con el banner y los enlaces «Configurar cookies». */
export const estado = reactive({
    disponible: false, // hay Google Analytics configurado (si no, no existe banner)
    decision: null, // 'aceptado' | 'rechazado' | null (sin decidir)
    abierto: false, // el banner está a la vista
})

let id = null
let deps = null

/** Lee la decisión guardada. Devuelve 'aceptado', 'rechazado' o null si no hay, está caducada o no es válida. */
export function leerDecision(almacen, ahora = Date.now()) {
    try {
        const bruto = almacen?.getItem(CLAVE)
        if (!bruto) return null
        const d = JSON.parse(bruto)
        if (!d || !['aceptado', 'rechazado'].includes(d.decision) || !Number.isFinite(d.fecha)) return null
        if (d.fecha > ahora + 60_000) return null // fecha del futuro: no es de fiar
        if (ahora - d.fecha > VIGENCIA_MS) return null // más de 12 meses: hay que volver a preguntar
        return d.decision
    } catch {
        return null
    }
}

export function guardarDecision(almacen, decision, ahora = Date.now()) {
    try {
        almacen?.setItem(CLAVE, JSON.stringify({ decision, fecha: ahora }))
    } catch {
        // Sin almacenamiento: la decisión vale solo mientras esta página siga abierta.
    }
}

function almacenReal() {
    try {
        return window.localStorage
    } catch {
        return null // el acceso puede lanzar un error con el almacenamiento bloqueado
    }
}

/**
 * Arranca el consentimiento. `idGoogle` es el ID de medición (G-…) o null: sin ID no hay banner ni Google.
 * `dependencias` solo se usa en las pruebas: { almacen, ahora, activar, desactivar }.
 */
export function iniciarConsentimiento(idGoogle, dependencias = {}) {
    id = idGoogle || null
    deps = {
        almacen: dependencias.almacen !== undefined ? dependencias.almacen : almacenReal(),
        ahora: dependencias.ahora || Date.now,
        activar: dependencias.activar || (() => {}),
        desactivar: dependencias.desactivar || (() => {}),
    }

    estado.disponible = !!id
    estado.decision = null
    estado.abierto = false
    if (!id) return

    const guardada = leerDecision(deps.almacen, deps.ahora())
    estado.decision = guardada
    if (guardada === 'aceptado') {
        deps.activar(id)
    } else if (guardada === null) {
        estado.abierto = true // primera visita (o decisión caducada): se pregunta
    }
}

export function aceptar() {
    if (!id) return
    guardarDecision(deps.almacen, 'aceptado', deps.ahora())
    estado.decision = 'aceptado'
    estado.abierto = false
    deps.activar(id)
}

export function rechazar() {
    if (!id) return
    guardarDecision(deps.almacen, 'rechazado', deps.ahora())
    estado.decision = 'rechazado'
    estado.abierto = false
    deps.desactivar(id) // si antes había aceptado, detiene las mediciones y borra las cookies de Google
}

/** «Configurar cookies»: vuelve a mostrar el banner para cambiar la decisión. */
export function reabrir() {
    if (id) estado.abierto = true
}

/** Cierra el banner sin cambiar nada (solo si ya había una decisión previa). */
export function cerrarSinCambios() {
    if (estado.decision !== null) estado.abierto = false
}
