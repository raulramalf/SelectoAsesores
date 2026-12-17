// Consentimiento para las cookies de Google: «Analítica» (Google Analytics 4) y, si hay GOOGLE_ADS_ID, «Publicidad»
// (medir qué anuncios de Google Ads acaban en una consulta; sin anuncios personalizados ni remarketing).
//
// Reglas que cumple (LSSI art. 22.2, RGPD y guía de cookies de la AEPD):
//  · Nada de Google se descarga ni se envía antes de que el visitante acepte alguna categoría.
//  · «Aceptar» y «Rechazar» tienen el mismo peso y el mismo nivel (primera capa). Con dos categorías, el
//    visitante puede elegir cada una por separado en «Configurar»; las casillas empiezan sin marcar.
//  · La decisión se recuerda 12 meses y después se vuelve a preguntar. Se guarda en el almacenamiento
//    local del navegador (clave sx_cookies): es lo imprescindible para respetar la elección y está
//    declarado en la política de cookies. Sin almacenamiento (modo privado), se pregunta en cada visita.
//  · Si se añade la categoría «Publicidad» después de que alguien ya hubiera decidido (solo con analítica),
//    se vuelve a preguntar: su decisión anterior no cubría la publicidad.
//  · Se puede cambiar o retirar en cualquier momento (enlace «Configurar cookies» del pie y de la política
//    de cookies): al retirarlo se detienen las mediciones y se borran las cookies de Google.
//
// La lógica no toca el DOM: recibe «almacén», «reloj» y la función que aplica la decisión, y así se puede
// probar con node --test (tests/js/consentimiento.test.mjs).
import { reactive } from 'vue'

export const CLAVE = 'sx_cookies'
export const VIGENCIA_MS = 365 * 24 * 60 * 60 * 1000
const VERSION = 2

/** Estado compartido con el banner y los enlaces «Configurar cookies». */
export const estado = reactive({
    disponible: false, // hay Google Analytics configurado (si no, no existe banner)
    hayPublicidad: false, // además hay Google Ads: el banner tiene dos categorías
    analitica: false, // decisión vigente por categoría
    publicidad: false,
    decision: null, // 'aceptado' (alguna categoría) | 'rechazado' | null (sin decidir)
    abierto: false, // el banner está a la vista
    configurando: false, // el panel de categorías está desplegado
})

let categoriasConfig = { publicidad: false }
let deps = null
let hayGoogle = false

const normalizar = (analitica, publicidad) => ({ analitica: !!analitica, publicidad: !!publicidad })

/**
 * Lee la decisión guardada. Devuelve { analitica, publicidad } o null si no hay, está caducada, no es válida o
 * no cubre todas las categorías que ahora existen.
 */
export function leerDecision(almacen, ahora = Date.now(), categorias = { publicidad: false }) {
    try {
        const bruto = almacen?.getItem(CLAVE)
        if (!bruto) return null
        const d = JSON.parse(bruto)
        if (!d || !Number.isFinite(d.fecha)) return null
        if (d.fecha > ahora + 60_000) return null // fecha del futuro: no es de fiar
        if (ahora - d.fecha > VIGENCIA_MS) return null // más de 12 meses: hay que volver a preguntar

        if (d.v === VERSION) {
            if (typeof d.analitica !== 'boolean' || typeof d.publicidad !== 'boolean') return null
            if (categorias.publicidad && !d.conPublicidad) return null // no se le preguntó por la publicidad
            return normalizar(d.analitica, categorias.publicidad && d.publicidad)
        }

        // Formato anterior ({ decision, fecha }): solo cubría la analítica.
        if (!['aceptado', 'rechazado'].includes(d.decision)) return null
        if (categorias.publicidad) return null
        return normalizar(d.decision === 'aceptado', false)
    } catch {
        return null
    }
}

export function guardarDecision(almacen, decision, ahora = Date.now(), categorias = { publicidad: false }) {
    try {
        almacen?.setItem(CLAVE, JSON.stringify({
            v: VERSION,
            analitica: !!decision.analitica,
            publicidad: !!decision.publicidad,
            conPublicidad: !!categorias.publicidad,
            fecha: ahora,
        }))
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

function aplicar(decision) {
    estado.analitica = decision.analitica
    estado.publicidad = decision.publicidad
    estado.decision = decision.analitica || decision.publicidad ? 'aceptado' : 'rechazado'
    estado.abierto = false
    estado.configurando = false
    deps.aplicar({ ...decision })
}

/**
 * Arranca el consentimiento. `config` = { analytics: 'G-…' | null, publicidad: boolean }: sin ID de Analytics no hay
 * banner ni Google. Se acepta también el ID suelto (texto) por compatibilidad.
 * `dependencias` solo se usa en las pruebas: { almacen, ahora, aplicar }.
 */
export function iniciarConsentimiento(config, dependencias = {}) {
    const cfg = typeof config === 'string' || config == null ? { analytics: config, publicidad: false } : config
    hayGoogle = !!cfg.analytics
    categoriasConfig = { publicidad: hayGoogle && !!cfg.publicidad }
    deps = {
        almacen: dependencias.almacen !== undefined ? dependencias.almacen : almacenReal(),
        ahora: dependencias.ahora || Date.now,
        aplicar: dependencias.aplicar || (() => {}),
    }

    estado.disponible = hayGoogle
    estado.hayPublicidad = categoriasConfig.publicidad
    estado.analitica = false
    estado.publicidad = false
    estado.decision = null
    estado.abierto = false
    estado.configurando = false
    if (!hayGoogle) return

    const guardada = leerDecision(deps.almacen, deps.ahora(), categoriasConfig)
    if (guardada === null) {
        estado.abierto = true // primera visita (o decisión caducada o sin cubrir la publicidad): se pregunta
        return
    }
    aplicar(guardada) // también al rechazar: deja a Google parado sin más
}

function decidir(analitica, publicidad) {
    if (!hayGoogle) return
    const decision = normalizar(analitica, categoriasConfig.publicidad && publicidad)
    guardarDecision(deps.almacen, decision, deps.ahora(), categoriasConfig)
    aplicar(decision)
}

/** «Aceptar»: todas las categorías que existen. */
export function aceptar() {
    decidir(true, true)
}

/** «Rechazar»: ninguna. Si antes había aceptado, detiene las mediciones y borra las cookies de Google. */
export function rechazar() {
    decidir(false, false)
}

/** «Guardar selección» del panel de categorías. */
export function guardarSeleccion(analitica, publicidad) {
    decidir(analitica, publicidad)
}

/** Despliega o recoge el panel de categorías (solo con dos categorías). */
export function alternarConfiguracion() {
    if (estado.hayPublicidad) estado.configurando = !estado.configurando
}

/** «Configurar cookies»: vuelve a mostrar el banner para cambiar la decisión. */
export function reabrir() {
    if (!hayGoogle) return
    estado.abierto = true
    estado.configurando = estado.hayPublicidad && estado.decision !== null // con decisión previa, abre ya el panel
}

/** Cierra el banner sin cambiar nada (solo si ya había una decisión previa). */
export function cerrarSinCambios() {
    if (estado.decision !== null) {
        estado.abierto = false
        estado.configurando = false
    }
}
