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
 * Google Analytics 4 (opcional, CON cookies) es otra cosa y va aparte: solo se carga si
 * hay GOOGLE_ANALYTICS_ID y el visitante acepta el banner (lib/consentimiento.js llama a
 * activarGoogle). Antes de aceptar no se descarga ni un byte de Google. Recibe los mismos
 * eventos y las mismas propiedades de la lista blanca, y solo desde las páginas públicas.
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

// Google Analytics 4: id = ID de medición (G-…); consentido = el visitante ha aceptado; cargado = gtag.js ya está en la
// página; activo = está midiendo ahora mismo (consentido + una página pública a la vista).
const google = { id: null, consentido: false, cargado: false, activo: false }
// Cuántos layouts públicos hay montados (en una navegación pueden solaparse un instante: por eso un contador).
let capasPublicas = 0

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

/**
 * El layout público avisa de que está en pantalla. Google solo se descarga y solo mide con una página pública
 * a la vista: ni el panel, ni el área de clientes ni el login cargan nada de Google, aunque el visitante ya
 * haya aceptado (en ese caso se carga al llegar a la primera página pública).
 */
export function zonaPublica(entra) {
    capasPublicas = Math.max(0, capasPublicas + (entra ? 1 : -1))
    if (entra) cargarGoogle()
}

// G-… = Google Analytics 4 directo (solo análisis). GTM-… = Google Tag Manager (análisis + conversiones de Google Ads;
// las etiquetas se configuran en el contenedor). Con GTM el consentimiento cubre también la publicidad.
const ID_GOOGLE = /^(G-[A-Z0-9]{4,20}|GTM-[A-Z0-9]{4,12})$/
const esGtm = () => typeof google.id === 'string' && google.id.startsWith('GTM-')
// Con Tag Manager, el evento de «reserva enviada» tiene un nombre propio. `form_submit` lo usa también la medición mejorada de
// Google (detecta sola los formularios, incluso antes de que el servidor responda) y una etiqueta de conversión asociada a
// ese nombre se dispararía varias veces y con envíos que fallan. Este nombre solo lo manda esta web, tras guardar la reserva.
const EVENTO_GTM = { form_submit: 'reserva_enviada' }
const nombreGtm = (evento) => EVENTO_GTM[evento] || evento
const CONSENTIMIENTO_GTM = (valor) => ({ analytics_storage: valor, ad_storage: valor, ad_user_data: valor, ad_personalization: valor })

/** El visitante ha aceptado las cookies de análisis. Si hay una página pública a la vista, empieza a medir ya. */
export function activarGoogle(id) {
    if (typeof document === 'undefined' || !ID_GOOGLE.test(String(id))) return
    google.id = id
    google.consentido = true
    if (capasPublicas > 0 && cargarGoogle()) paginaVista()
}

/**
 * Descarga gtag.js (solo la primera vez) y empieza a medir. SOLO se llega aquí con consentimiento y con una
 * página pública a la vista. Con GA4 directo (G-…) no hay publicidad: se deniegan ad_storage, ad_user_data y ad_personalization y se
 * apagan las señales de Google. Las visitas se envían a mano (página a página), porque la web navega sin recargar.
 * Devuelve true si acaba de empezar a medir.
 */
function cargarGoogle() {
    if (!google.consentido || google.activo || !google.id) return false
    const id = google.id

    window['ga-disable-' + id] = false
    window.dataLayer = window.dataLayer || []

    if (!google.cargado && id.startsWith('GTM-')) {
        // Google Tag Manager: se carga SOLO tras «Aceptar», así que el consentimiento nace concedido (analítica y publicidad).
        // Las etiquetas (conversiones de Google Ads, GA4…) viven en el contenedor y se disparan con los eventos de abajo.
        window.gtag = function gtag() { window.dataLayer.push(arguments) }
        window.gtag('consent', 'default', CONSENTIMIENTO_GTM('granted'))
        window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' })

        const script = document.createElement('script')
        script.async = true
        script.src = 'https://www.googletagmanager.com/gtm.js?id=' + encodeURIComponent(id)
        document.head.appendChild(script)
        google.cargado = true
    } else if (!google.cargado) {
        // gtag necesita el objeto «arguments» (no un array): por eso es una función normal.
        window.gtag = function gtag() { window.dataLayer.push(arguments) }
        window.gtag('consent', 'default', {
            analytics_storage: 'granted',
            ad_storage: 'denied',
            ad_user_data: 'denied',
            ad_personalization: 'denied',
        })
        window.gtag('js', new Date())
        window.gtag('config', id, {
            send_page_view: false,
            allow_google_signals: false,
            allow_ad_personalization_signals: false,
            cookie_expires: 31536000, // 1 año (lo que dice la política de cookies)
            cookie_flags: window.location.protocol === 'https:' ? 'SameSite=Lax;Secure' : 'SameSite=Lax',
        })

        const script = document.createElement('script')
        script.async = true
        script.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id)
        document.head.appendChild(script)
        google.cargado = true
    } else {
        // Ya estaba cargado (rechazó y volvió a aceptar sin recargar): solo se reanuda.
        window.gtag('consent', 'update', id.startsWith('GTM-') ? CONSENTIMIENTO_GTM('granted') : { analytics_storage: 'granted' })
    }

    google.activo = true
    return true
}

/** Retirar el consentimiento: se detienen las mediciones y se borran las cookies de Google (_ga, _ga_XXXX…). */
export function desactivarGoogle(id) {
    const eraActivo = google.activo
    google.consentido = false
    google.activo = false
    if (typeof document === 'undefined') return

    const clave = id || google.id
    if (clave) window['ga-disable-' + clave] = true // gtag.js, si sigue cargado, deja de enviar
    if (google.cargado && typeof window.gtag === 'function') {
        window.gtag('consent', 'update', clave && String(clave).startsWith('GTM-') ? CONSENTIMIENTO_GTM('denied') : { analytics_storage: 'denied' })
    }

    if (!eraActivo && !/_ga|_gcl_/.test(document.cookie)) return
    const partes = window.location.hostname.split('.')
    const dominios = [undefined, window.location.hostname]
    for (let i = 0; i < partes.length - 1; i++) dominios.push('.' + partes.slice(i).join('.'))

    for (const trozo of document.cookie.split(';')) {
        const nombre = trozo.split('=')[0].trim()
        if (!/^_ga(_|$)|^_gid$|^_gat|^_gcl_/.test(nombre)) continue
        for (const dominio of dominios) {
            document.cookie = `${nombre}=; Max-Age=0; Path=/` + (dominio ? `; Domain=${dominio}` : '')
        }
    }
}

/** Visita a la página actual. El título se lee un instante después, cuando Inertia ya lo ha actualizado. */
export function paginaVista() {
    if (!google.activo || capasPublicas < 1) return

    setTimeout(() => {
        if (!google.activo || typeof window.gtag !== 'function') return
        // De la dirección solo viajan la ruta y las UTM de campaña; nunca otros parámetros.
        const actual = new URL(window.location.href)
        const utm = new URLSearchParams()
        for (const clave of ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content']) {
            const valor = actual.searchParams.get(clave)
            if (valor) utm.set(clave, valor.slice(0, 100))
        }
        const consulta = utm.toString()
        const datos = {
            page_title: document.title,
            page_location: actual.origin + actual.pathname + (consulta ? '?' + consulta : ''),
        }
        // Con Tag Manager, el evento va a la capa de datos como objeto (lo que esperan los activadores del contenedor).
        if (esGtm()) window.dataLayer.push({ event: 'page_view', ...datos })
        else window.gtag('event', 'page_view', datos)
    }, 150)
}

export function track(evento, propiedades = {}) {
    if (!proveedor && !google.activo) return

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
        if (google.activo && capasPublicas > 0 && typeof window.gtag === 'function') {
            if (esGtm()) window.dataLayer.push({ event: nombreGtm(evento), ...limpias })
            else window.gtag('event', evento, limpias)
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
