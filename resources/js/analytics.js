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
 * Google Analytics 4 y Google Ads (opcionales, CON cookies) son otra cosa y van aparte: solo se cargan si
 * hay GOOGLE_ANALYTICS_ID y el visitante acepta alguna categoría del banner (lib/consentimiento.js llama a
 * aplicarConsentimiento). Antes de aceptar no se descarga ni un byte de Google. Recibe los mismos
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

// Google: ids = identificadores configurados (analytics = G-…, ads = { id: AW-…, conversiones: {evento: etiqueta} });
// permiso = categorías aceptadas por el visitante; cargado = gtag.js ya está en la página; gaConfig/adsConfig = ya se
// ha enviado el «config» de cada servicio; activo = Analytics está midiendo ahora mismo (permiso + página pública a la
// vista); adsActivo = lo mismo para las conversiones de Google Ads.
const google = {
    analytics: null,
    ads: null,
    permiso: { analitica: false, publicidad: false },
    cargado: false,
    gaConfig: false,
    adsConfig: false,
    activo: false,
    adsActivo: false,
}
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
    if (entra) sincronizarGoogle(false) // la visita de la página la envía el propio layout
}

const ID_GA4 = /^G-[A-Z0-9]{4,20}$/
const ID_ADS = /^AW-[0-9]{6,15}$/
const ETIQUETA = /^[A-Za-z0-9_-]{6,40}$/

/**
 * Qué servicios de Google existen en esta web (lo comparte el servidor). Sin ID válido de Analytics no hay nada.
 * `ads` = { id, conversiones } o null.
 */
export function configurarGoogle(analytics, ads) {
    google.analytics = ID_GA4.test(String(analytics)) ? String(analytics) : null
    google.ads = google.analytics && ads && ID_ADS.test(String(ads.id)) ? { id: String(ads.id), conversiones: {} } : null
    if (google.ads) {
        for (const [evento, etiqueta] of Object.entries(ads.conversiones || {})) {
            if (/^[a-z][a-z0-9_]{1,40}$/.test(evento) && ETIQUETA.test(String(etiqueta))) google.ads.conversiones[evento] = String(etiqueta)
        }
    }
}

/**
 * El visitante ha decidido: { analitica, publicidad }. Con una página pública a la vista se aplica ya; si no, se
 * aplica al llegar a la primera. Quitar una categoría detiene su medición y borra sus cookies.
 */
export function aplicarConsentimiento(permiso) {
    if (typeof document === 'undefined') return
    const antes = google.permiso
    google.permiso = { analitica: !!permiso.analitica && !!google.analytics, publicidad: !!permiso.publicidad && !!google.ads }

    if (antes.analitica && !google.permiso.analitica) retirarAnalitica()
    if (antes.publicidad && !google.permiso.publicidad) retirarPublicidad()
    // Sin aceptar nada (o primera carga rechazando) también se limpian restos de una decisión antigua.
    if (!google.permiso.analitica && !google.permiso.publicidad) {
        limpiarCookies(/^_ga(_|$)|^_gid$|^_gat/)
        limpiarCookies(/^_gcl_|^_gac_/)
        if (google.cargado && typeof window.gtag === 'function') {
            // Google ya estaba cargado: se le avisa de que ya no hay ningún permiso
            window.gtag('consent', 'update', { analytics_storage: 'denied', ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied' })
        }
    }
    sincronizarGoogle(true)
}

/**
 * Pone Google al día con lo permitido: descarga gtag.js (solo la primera vez), envía el «config» de cada servicio
 * permitido y actualiza el consentimiento. SOLO hace algo con permiso y con una página pública a la vista.
 * Sin publicidad: ad_storage, ad_user_data y ad_personalization denegados y señales de Google apagadas. Nunca hay
 * personalización de anuncios ni remarketing. Las visitas se envían a mano (página a página): la web navega sin recargar.
 */
function sincronizarGoogle(conVisita) {
    const { analitica, publicidad } = google.permiso
    if ((!analitica && !publicidad) || capasPublicas < 1) return

    window.dataLayer = window.dataLayer || []
    const concedido = (b) => (b ? 'granted' : 'denied')
    let empiezaAnalitica = false

    if (!google.cargado) {
        // gtag necesita el objeto «arguments» (no un array): por eso es una función normal.
        window.gtag = function gtag() { window.dataLayer.push(arguments) }
        window.gtag('consent', 'default', {
            analytics_storage: concedido(analitica),
            ad_storage: concedido(publicidad),
            ad_user_data: concedido(publicidad),
            ad_personalization: 'denied',
        })
        window.gtag('js', new Date())

        const script = document.createElement('script')
        script.async = true
        script.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(analitica ? google.analytics : google.ads.id)
        document.head.appendChild(script)
        google.cargado = true
    } else {
        window.gtag('consent', 'update', {
            analytics_storage: concedido(analitica),
            ad_storage: concedido(publicidad),
            ad_user_data: concedido(publicidad),
            ad_personalization: 'denied',
        })
    }

    if (analitica && google.analytics) {
        window['ga-disable-' + google.analytics] = false
        if (!google.gaConfig) {
            window.gtag('config', google.analytics, {
                send_page_view: false,
                allow_google_signals: false,
                allow_ad_personalization_signals: false,
                cookie_expires: 31536000, // 1 año (lo que dice la política de cookies)
                cookie_flags: window.location.protocol === 'https:' ? 'SameSite=Lax;Secure' : 'SameSite=Lax',
            })
            google.gaConfig = true
        }
        empiezaAnalitica = !google.activo
        google.activo = true
    }

    if (publicidad && google.ads) {
        if (!google.adsConfig) {
            window.gtag('config', google.ads.id, {
                send_page_view: false,
                allow_ad_personalization_signals: false,
                cookie_expires: 7776000, // 90 días (lo que dice la política de cookies)
                cookie_flags: window.location.protocol === 'https:' ? 'SameSite=Lax;Secure' : 'SameSite=Lax',
            })
            google.adsConfig = true
        }
        google.adsActivo = true
    }

    if (empiezaAnalitica && conVisita) paginaVista()
}

function limpiarCookies(patron) {
    const partes = window.location.hostname.split('.')
    const dominios = [undefined, window.location.hostname]
    for (let i = 0; i < partes.length - 1; i++) dominios.push('.' + partes.slice(i).join('.'))

    for (const trozo of document.cookie.split(';')) {
        const nombre = trozo.split('=')[0].trim()
        if (!patron.test(nombre)) continue
        for (const dominio of dominios) {
            document.cookie = `${nombre}=; Max-Age=0; Path=/` + (dominio ? `; Domain=${dominio}` : '')
        }
    }
}

/** Retirar «Analítica»: se detienen las mediciones y se borran las cookies de Google Analytics (_ga, _ga_XXXX…). */
function retirarAnalitica() {
    google.activo = false
    if (google.analytics) window['ga-disable-' + google.analytics] = true // gtag.js, si sigue cargado, deja de enviar
    limpiarCookies(/^_ga(_|$)|^_gid$|^_gat/)
}

/** Retirar «Publicidad»: se dejan de enviar conversiones y se borran las cookies de Google Ads (_gcl_*, _gac_*). */
function retirarPublicidad() {
    google.adsActivo = false
    limpiarCookies(/^_gcl_|^_gac_/)
}

/** Visita a la página actual. El título se lee un instante después, cuando Inertia ya lo ha actualizado. */
export function paginaVista() {
    if (!google.activo || capasPublicas < 1) return

    setTimeout(() => {
        if (!google.activo || typeof window.gtag !== 'function') return
        // De la dirección solo viajan la ruta, las UTM de campaña y el identificador del clic de un anuncio de
        // Google (gclid/gbraid/wbraid: sin él Analytics no sabe qué campaña de Google Ads trajo la visita);
        // nunca otros parámetros (emails, nombres, importes…).
        const actual = new URL(window.location.href)
        const campana = new URLSearchParams()
        for (const clave of ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content']) {
            const valor = actual.searchParams.get(clave)
            if (valor) campana.set(clave, valor.slice(0, 100))
        }
        for (const clave of ['gclid', 'gbraid', 'wbraid']) {
            const valor = actual.searchParams.get(clave)
            if (valor && /^[A-Za-z0-9_-]{1,255}$/.test(valor)) campana.set(clave, valor)
        }
        const consulta = campana.toString()
        window.gtag('event', 'page_view', {
            page_title: document.title,
            page_location: actual.origin + actual.pathname + (consulta ? '?' + consulta : ''),
        })
    }, 150)
}

export function track(evento, propiedades = {}) {
    if (!proveedor && !google.activo && !google.adsActivo) return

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
        if (capasPublicas > 0 && typeof window.gtag === 'function') {
            if (google.activo) window.gtag('event', evento, limpias)
            // Conversión de Google Ads: solo con «Publicidad» aceptada y solo los eventos que tienen etiqueta.
            const etiqueta = google.adsActivo ? google.ads?.conversiones?.[evento] : null
            if (etiqueta) window.gtag('event', 'conversion', { send_to: google.ads.id + '/' + etiqueta })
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
