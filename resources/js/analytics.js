/**
 * Analítica SIN cookies (Plausible o Umami) y eventos de conversión.
 *
 * - Si no hay herramienta configurada (config/selecto.php → 'analitica'), no se carga
 *   ningún script y track() no hace nada.
 * - No se envía NUNCA nombre, email, teléfono ni importes: solo las propiedades de la
 *   lista blanca de abajo, con valores cortos.
 * - No se guarda nada en cookies ni en el almacenamiento del navegador. Las UTM de la
 *   primera carga se mantienen en memoria mientras el visitante navega por la web.
 *
 * Eventos (sección «Medición, eventos y KPI» de la auditoría):
 *   cta_click, form_start, form_submit, whatsapp_click, phone_click, email_click,
 *   diag_start, diag_complete, calc_start, calc_result, lead_submit_resource
 */

const PROPIEDADES_PERMITIDAS = [
    'pagina', 'posicion', 'formulario', 'segmento', 'origen',
    'utm_source', 'utm_medium', 'utm_campaign',
    'rama', 'nivel', 'tramo', 'recurso',
]

let proveedor = null

// UTM de la primera carga (en memoria; no se persisten).
const utmInicial = (() => {
    try {
        const params = new URLSearchParams(window.location.search)
        const utm = {}
        for (const clave of ['utm_source', 'utm_medium', 'utm_campaign']) {
            const valor = params.get(clave)
            if (valor) utm[clave] = valor.slice(0, 100)
        }
        return utm
    } catch {
        return {}
    }
})()

export function obtenerUtm() {
    return { ...utmInicial }
}

export function iniciarAnalitica(config) {
    if (!config || proveedor || typeof document === 'undefined') return

    const script = document.createElement('script')
    script.defer = true
    script.src = config.script

    if (config.proveedor === 'plausible') {
        script.setAttribute('data-domain', config.dominio)
        window.plausible = window.plausible || function () {
            (window.plausible.q = window.plausible.q || []).push(arguments)
        }
    } else if (config.proveedor === 'umami') {
        script.setAttribute('data-website-id', config.dominio)
    } else {
        return
    }

    document.head.appendChild(script)
    proveedor = config.proveedor
}

export function track(evento, propiedades = {}) {
    if (!proveedor) return

    const limpias = {}
    for (const clave of PROPIEDADES_PERMITIDAS) {
        const valor = propiedades[clave]
        if (valor !== undefined && valor !== null && valor !== '') {
            limpias[clave] = String(valor).slice(0, 100)
        }
    }

    try {
        if (proveedor === 'plausible' && window.plausible) {
            window.plausible(evento, { props: limpias })
        } else if (proveedor === 'umami' && window.umami) {
            window.umami.track(evento, limpias)
        }
    } catch {
        // La analítica nunca debe romper la web.
    }
}

/**
 * Un solo listener delegado para los clics que no necesitan código en cada enlace:
 *  - data-cta="posicion"  → cta_click
 *  - tel:                 → phone_click
 *  - mailto:              → email_click
 *  - wa.me                → whatsapp_click
 */
export function registrarClics() {
    document.addEventListener('click', (evento) => {
        const enlace = evento.target instanceof Element ? evento.target.closest('a') : null
        if (!enlace) return

        const pagina = window.location.pathname
        const href = enlace.getAttribute('href') || ''

        if (enlace.dataset.cta) track('cta_click', { pagina, posicion: enlace.dataset.cta })

        if (href.startsWith('tel:')) track('phone_click', { pagina })
        else if (href.startsWith('mailto:')) track('email_click', { pagina })
        else if (href.includes('wa.me/')) track('whatsapp_click', { pagina })
    })
}
