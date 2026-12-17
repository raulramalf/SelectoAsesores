// Banner de cookies y Google Analytics 4 en un navegador real.
//
// Necesita un servidor con Google Analytics configurado (el resto de pruebas corre sin él):
//   GOOGLE_ANALYTICS_ID=G-TEST123456 php artisan serve --port=8001
//   E2E_BASE_URL_GA=http://127.0.0.1:8001 npx playwright test tests/e2e/cookies.spec.js
// Sin E2E_BASE_URL_GA estas pruebas se omiten. Google se simula (no se hace ninguna petición real): lo que se
// comprueba es QUÉ pide la web, CUÁNDO y que la CSP lo permite, no el servicio de Google.
import { test, expect } from '@playwright/test'
import { ADMIN, auditar, entrar, vigilar } from './ayudas.js'

const BASE_GA = process.env.E2E_BASE_URL_GA
const ID = process.env.E2E_GA_ID || 'G-TEST123456'

test.skip(!BASE_GA, 'Define E2E_BASE_URL_GA con un servidor que tenga GOOGLE_ANALYTICS_ID')
test.use({ baseURL: BASE_GA })

const ES_GOOGLE = /googletagmanager\.com|google-analytics\.com|analytics\.google\.com/

/** Anota toda petición a Google y la sustituye por una respuesta vacía (no sale nada a internet). */
async function preparar(page) {
    const peticiones = []
    page.on('request', (r) => { if (ES_GOOGLE.test(r.url())) peticiones.push(r.url()) })
    await page.route(/^https:\/\/([^/]+\.)?(googletagmanager|google-analytics)\.com\//, (route) =>
        route.fulfill({ status: 200, contentType: 'application/javascript', body: '/* simulado */' }))
    // La ventana emergente de la portada (sale al hacer scroll) taparía el pie: se da por vista, salvo en la prueba
    // que la necesita (/?popup=1 la fuerza aunque ya se haya visto).
    await page.addInitScript(() => { try { sessionStorage.setItem('sx_popup_visto', '1') } catch { /* sin almacenamiento */ } })
    return { peticiones, vigia: vigilar(page) }
}

const banner = (page) => page.locator('[data-cookies="banner"]')
const aceptar = (page) => banner(page).locator('[data-cookies="aceptar"]')
const rechazar = (page) => banner(page).locator('[data-cookies="rechazar"]')
const configurar = (page) => page.locator('[data-cookies="configurar"]')
const capa = (page) => page.evaluate(() => (window.dataLayer || []).map((a) => Array.from(a)))
const vistas = async (page) => (await capa(page)).filter((e) => e[0] === 'event' && e[1] === 'page_view').map((e) => e[2])
const decision = (page) => page.evaluate(() => {
    try {
        const d = JSON.parse(localStorage.getItem('sx_cookies') || 'null')
        if (!d) return null
        return d.analitica || d.publicidad ? 'aceptado' : 'rechazado'
    } catch { return 'ilegible' }
})
const esperar = (ms) => new Promise((r) => setTimeout(r, ms))

test.describe('antes de decidir', () => {
    test('sale el banner y NO hay ni una petición, cookie ni script de Google', async ({ page }) => {
        const { peticiones } = await preparar(page)
        await page.goto('/', { waitUntil: 'networkidle' })

        await expect(banner(page)).toBeVisible()
        await expect(banner(page)).toHaveAttribute('role', 'region')
        await expect(aceptar(page)).toBeVisible()
        await expect(rechazar(page)).toBeVisible()
        await expect(banner(page).getByRole('link', { name: 'Política de cookies' })).toBeVisible()

        await page.mouse.wheel(0, 800)
        await esperar(600)
        expect(peticiones).toEqual([])
        expect(await page.locator('script[src*="googletagmanager"]').count()).toBe(0)
        expect(await page.evaluate(() => typeof window.gtag)).toBe('undefined')
        expect(await page.evaluate(() => document.cookie)).not.toMatch(/_ga/)
        expect(await decision(page)).toBeNull()
    })

    test('«Aceptar» y «Rechazar» pesan lo mismo: mismo tamaño, color y tipografía', async ({ page }) => {
        await preparar(page)
        await page.goto('/', { waitUntil: 'networkidle' })

        const estilo = (el) => {
            const s = getComputedStyle(el)
            return [s.backgroundColor, s.color, s.fontSize, s.fontWeight, s.borderTopColor, s.borderTopWidth, s.opacity].join('|')
        }
        expect(await aceptar(page).evaluate(estilo)).toBe(await rechazar(page).evaluate(estilo))

        const a = await aceptar(page).boundingBox()
        const r = await rechazar(page).boundingBox()
        expect(Math.abs(a.width - r.width)).toBeLessThanOrEqual(1)
        expect(a.height).toBe(r.height)
        expect(Math.abs(a.y - r.y)).toBeLessThanOrEqual(1)
    })

    test('el banner es el primero que alcanza el teclado tras «Saltar al contenido» y Esc no lo descarta', async ({ page }) => {
        await preparar(page)
        await page.goto('/', { waitUntil: 'networkidle' })

        await page.keyboard.press('Tab')
        await expect(page.locator('.sx-skip')).toBeFocused()
        await page.keyboard.press('Tab')
        await expect(banner(page).locator('a, button').first()).toBeFocused()

        await page.keyboard.press('Escape')
        await expect(banner(page)).toBeVisible() // sin decisión previa no se puede ignorar
        await expect(banner(page).locator('[data-cookies="cerrar"]')).toHaveCount(0)
    })

    test('la ventana emergente de la portada espera a que se decida', async ({ page }) => {
        await preparar(page)
        await page.goto('/?popup=1', { waitUntil: 'networkidle' })

        await esperar(2500)
        await expect(page.locator('.sx-popup')).toHaveCount(0)
        await expect(banner(page)).toBeVisible()

        await rechazar(page).click()
        await expect(page.locator('.sx-popup')).toBeVisible({ timeout: 6000 })
    })
})

test.describe('rechazar', () => {
    test('se recuerda, no se carga Google nunca y el banner no vuelve', async ({ page }) => {
        const { peticiones } = await preparar(page)
        await page.goto('/', { waitUntil: 'networkidle' })

        await rechazar(page).click()
        await expect(banner(page)).toHaveCount(0)
        expect(await decision(page)).toBe('rechazado')

        // navegación sin recargar, página nueva y recarga
        await page.locator('.sx-nav__list').getByRole('link', { name: 'Contacto' }).click()
        await page.waitForURL('**/contacto')
        await page.goto('/servicios', { waitUntil: 'networkidle' })
        await page.reload({ waitUntil: 'networkidle' })
        await esperar(500)

        await expect(banner(page)).toHaveCount(0)
        expect(peticiones).toEqual([])
        expect(await capa(page)).toEqual([])
        expect(await page.evaluate(() => document.cookie)).not.toMatch(/_ga/)
    })
})

test.describe('aceptar', () => {
    test('carga gtag.js con el ID, sin publicidad y sin que la CSP bloquee nada', async ({ page }) => {
        const { peticiones, vigia } = await preparar(page)
        await page.goto('/', { waitUntil: 'networkidle' })

        await aceptar(page).click()
        await expect(banner(page)).toHaveCount(0)
        await expect.poll(() => peticiones.some((u) => u.includes(`googletagmanager.com/gtag/js?id=${ID}`))).toBe(true)
        expect(await decision(page)).toBe('aceptado')

        const eventos = await capa(page)
        const consentimiento = eventos.find((e) => e[0] === 'consent' && e[1] === 'default')
        expect(consentimiento[2]).toMatchObject({ analytics_storage: 'granted', ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied' })
        const config = eventos.find((e) => e[0] === 'config')
        expect(config[1]).toBe(ID)
        expect(config[2]).toMatchObject({ send_page_view: false, allow_google_signals: false, allow_ad_personalization_signals: false })

        await expect.poll(async () => (await vistas(page)).length).toBe(1)
        expect((await vistas(page))[0].page_location).toBe(`${BASE_GA}/`)

        expect(await vigia.csp()).toEqual([])
        expect(vigia.problemas).toEqual([])
    })

    test('la CSP de la respuesta admite Google solo en scripts y conexiones', async ({ request }) => {
        const csp = (await request.get('/')).headers()['content-security-policy']
        expect(csp).toMatch(/script-src [^;]*https:\/\/\*\.googletagmanager\.com/)
        expect(csp).toMatch(/connect-src [^;]*https:\/\/\*\.google-analytics\.com/)
        expect(csp).toContain("style-src 'self'")
        expect(csp).toContain("frame-src 'none'")
        expect(csp).not.toContain('doubleclick')
    })

    test('una visita por página, con el título de la página nueva y sin parámetros ajenos a la campaña', async ({ page }) => {
        await preparar(page)
        await page.goto('/?utm_source=boletin&utm_medium=email&email=ana@correo.es&otro=1', { waitUntil: 'networkidle' })
        await aceptar(page).click()
        await expect.poll(async () => (await vistas(page)).length).toBe(1)

        const primera = (await vistas(page))[0]
        expect(primera.page_location).toBe(`${BASE_GA}/?utm_source=boletin&utm_medium=email`)
        expect(JSON.stringify(primera)).not.toContain('ana@correo.es')

        await page.locator('.sx-nav__list').getByRole('link', { name: 'Contacto' }).click()
        await page.waitForURL('**/contacto')
        await expect.poll(async () => (await vistas(page)).length).toBe(2)

        const segunda = (await vistas(page))[1]
        expect(segunda.page_location).toBe(`${BASE_GA}/contacto`)
        expect(segunda.page_title).toBe(await page.title())
        expect(segunda.page_title).not.toBe(primera.page_title)
    })

    test('desde un anuncio de Google conserva el identificador del clic y descarta lo demás', async ({ page }) => {
        await preparar(page)
        await page.goto('/?utm_source=google&utm_medium=cpc&gclid=Cj0KCQ_test-123&wbraid=x%3Cscript%3E&email=ana@correo.es', { waitUntil: 'networkidle' })
        await aceptar(page).click()
        await expect.poll(async () => (await vistas(page)).length).toBe(1)

        const primera = (await vistas(page))[0]
        expect(primera.page_location).toBe(`${BASE_GA}/?utm_source=google&utm_medium=cpc&gclid=Cj0KCQ_test-123`)
        expect(JSON.stringify(primera)).not.toContain('ana@correo.es')
        expect(JSON.stringify(primera)).not.toContain('script')
    })

    test('al volver (con la decisión guardada) no pregunta y mide una sola vez la página cargada', async ({ page }) => {
        const { peticiones } = await preparar(page)
        await page.goto('/', { waitUntil: 'networkidle' })
        await aceptar(page).click()
        await expect.poll(() => peticiones.length).toBeGreaterThan(0)

        peticiones.length = 0
        await page.goto('/servicios', { waitUntil: 'networkidle' })
        await expect(banner(page)).toHaveCount(0)
        await expect.poll(() => peticiones.some((u) => u.includes('gtag/js'))).toBe(true)
        await expect.poll(async () => (await vistas(page)).length).toBe(1)
        await esperar(500)
        expect((await vistas(page)).length).toBe(1)
    })

    test('envía los eventos de la lista blanca (sin datos personales) y solo desde páginas públicas', async ({ page }) => {
        await preparar(page)
        await page.goto('/', { waitUntil: 'networkidle' })
        await aceptar(page).click()
        await expect.poll(async () => (await vistas(page)).length).toBe(1)

        await page.evaluate(() => document.addEventListener('click', (e) => { if (e.target.closest('a[href^="tel:"]')) e.preventDefault() }, true))
        await page.locator('a[href^="tel:"]:visible').first().click()

        const evento = (await capa(page)).find((e) => e[0] === 'event' && e[1] === 'phone_click')
        expect(evento).toBeTruthy()
        expect(evento[2]).toEqual({ pagina: '/' })
        expect(JSON.stringify(await capa(page))).not.toMatch(/\d{9}/) // ningún teléfono en lo enviado
    })

    test('el login, el panel y el área de clientes no cargan Google aunque ya se haya aceptado', async ({ page }) => {
        const { peticiones } = await preparar(page)
        await page.goto('/', { waitUntil: 'networkidle' })
        await aceptar(page).click()
        await expect.poll(() => peticiones.length).toBeGreaterThan(0)

        peticiones.length = 0
        await page.goto('/login', { waitUntil: 'networkidle' })
        await esperar(700)
        expect(peticiones).toEqual([])
        expect(await capa(page)).toEqual([])

        if (ADMIN) {
            await entrar(page, ADMIN)
            await esperar(700)
            expect(peticiones).toEqual([])
            expect(await capa(page)).toEqual([])
        }
    })
})

test.describe('retirar el consentimiento', () => {
    test('«Configurar cookies» reabre el banner con el foco dentro; rechazar para las mediciones y borra _ga', async ({ page }) => {
        const { peticiones } = await preparar(page)
        await page.goto('/', { waitUntil: 'networkidle' })
        await aceptar(page).click()
        await expect.poll(async () => (await vistas(page)).length).toBe(1)

        // Cookies que habría puesto Google (la carga real está simulada) y una ajena que no se debe tocar
        await page.evaluate((id) => {
            document.cookie = '_ga=GA1.1.111.222; Path=/'
            document.cookie = `_ga_${id.slice(2)}=GS2.1.s1; Path=/`
            document.cookie = 'otra=1; Path=/'
        }, ID)

        await configurar(page).click()
        await expect(banner(page)).toBeVisible()
        await expect(banner(page)).toBeFocused()
        await expect(banner(page).locator('[data-cookies="cerrar"]')).toBeVisible()

        await rechazar(page).click()
        await expect(banner(page)).toHaveCount(0)
        expect(await decision(page)).toBe('rechazado')
        const cookies = await page.evaluate(() => document.cookie)
        expect(cookies).not.toMatch(/_ga/)
        expect(cookies).toContain('otra=1')
        expect(await page.evaluate((id) => window['ga-disable-' + id], ID)).toBe(true)

        // Ya no se mide nada más: ni visitas ni eventos
        const antes = (await capa(page)).length
        await page.locator('.sx-nav__list').getByRole('link', { name: 'Contacto' }).click()
        await page.waitForURL('**/contacto')
        await page.evaluate(() => document.addEventListener('click', (e) => { if (e.target.closest('a[href^="tel:"]')) e.preventDefault() }, true))
        await page.locator('a[href^="tel:"]:visible').first().click()
        await esperar(600)
        expect((await capa(page)).filter((e) => e[0] === 'event').length).toBe((await capa(page)).slice(0, antes).filter((e) => e[0] === 'event').length)
        expect(peticiones.filter((u) => u.includes('gtag/js')).length).toBe(1)
    })

    test('se puede volver a aceptar sin recargar y no se descarga dos veces gtag.js', async ({ page }) => {
        const { peticiones } = await preparar(page)
        await page.goto('/', { waitUntil: 'networkidle' })
        await aceptar(page).click()
        await expect.poll(async () => (await vistas(page)).length).toBe(1)

        await configurar(page).click()
        await rechazar(page).click()
        await configurar(page).click()
        await aceptar(page).click()
        await expect.poll(async () => (await vistas(page)).length).toBe(2)

        expect(peticiones.filter((u) => u.includes('gtag/js')).length).toBe(1)
        expect(await page.locator('script[src*="googletagmanager"]').count()).toBe(1)
        expect(await page.evaluate((id) => window['ga-disable-' + id], ID)).toBe(false)
    })

    test('Esc y «Cerrar sin cambiar» cierran sin tocar la decisión y el foco vuelve al pie', async ({ page }) => {
        await preparar(page)
        await page.goto('/', { waitUntil: 'networkidle' })
        await rechazar(page).click()

        await configurar(page).focus()
        await page.keyboard.press('Enter')
        await expect(banner(page)).toBeFocused()
        await page.keyboard.press('Escape')
        await expect(banner(page)).toHaveCount(0)
        await expect(configurar(page)).toBeFocused()
        expect(await decision(page)).toBe('rechazado')

        await configurar(page).click()
        await banner(page).locator('[data-cookies="cerrar"]').click()
        await expect(banner(page)).toHaveCount(0)
        expect(await decision(page)).toBe('rechazado')
    })

    test('la decisión caducada (más de 12 meses) vuelve a preguntar y no carga Google', async ({ page }) => {
        const { peticiones } = await preparar(page)
        await page.addInitScript((id) => {
            const hace13Meses = Date.now() - 400 * 24 * 60 * 60 * 1000
            if (!localStorage.getItem('sx_cookies')) localStorage.setItem('sx_cookies', JSON.stringify({ decision: 'aceptado', fecha: hace13Meses }))
            window.__id = id
        }, ID)
        await page.goto('/', { waitUntil: 'networkidle' })

        await expect(banner(page)).toBeVisible()
        await esperar(500)
        expect(peticiones).toEqual([])
    })
})

test.describe('políticas', () => {
    test('la política de cookies describe las cookies de Google y deja cambiar la decisión', async ({ page }) => {
        await preparar(page)
        await page.goto('/politica-de-cookies', { waitUntil: 'networkidle' })

        const tabla = page.locator('[data-cookies="tabla-google"]')
        await expect(tabla).toContainText('_ga')
        await expect(tabla).toContainText('_ga_' + ID.slice(2))
        await expect(page.getByText('no usamos Google Analytics para personalizar anuncios')).toBeVisible()
        await expect(page.getByText('Por eso no mostramos un banner de cookies')).toHaveCount(0)

        await rechazar(page).click()
        await expect(page.getByText('has rechazado las cookies de análisis')).toBeVisible()
        await page.locator('[data-cookies="configurar-politica"]').click()
        await expect(banner(page)).toBeVisible()
    })

    test('la política de privacidad lista el tratamiento de Google solo con consentimiento', async ({ page }) => {
        await preparar(page)
        await page.goto('/politica-de-privacidad', { waitUntil: 'networkidle' })
        await expect(page.getByText('solo si aceptas las cookies de análisis').first()).toBeVisible()
        await expect(page.getByText('Marco de Privacidad de Datos UE-EE. UU.')).toBeVisible()
    })
})

for (const [nombre, viewport] of [['escritorio', { width: 1280, height: 900 }], ['móvil', { width: 390, height: 844 }], ['móvil pequeño', { width: 320, height: 568 }]]) {
    test.describe(`accesibilidad y maquetación · ${nombre}`, () => {
        test.use({ viewport, bypassCSP: true }) // axe se inyecta como script; la CSP se prueba aparte

        for (const ruta of ['/', '/politica-de-cookies']) {
            test(`${ruta} con el banner abierto cumple axe`, async ({ page }) => {
                await preparar(page)
                await page.goto(ruta, { waitUntil: 'networkidle' })
                await expect(banner(page)).toBeVisible()
                expect(await auditar(page)).toEqual([])
            })
        }

        test('el banner cabe en la pantalla y sus dos botones se pueden pulsar', async ({ page }) => {
            await preparar(page)
            await page.goto('/', { waitUntil: 'networkidle' })

            const caja = await banner(page).boundingBox()
            expect(caja.x).toBeGreaterThanOrEqual(0)
            expect(caja.y).toBeGreaterThanOrEqual(0)
            expect(caja.x + caja.width).toBeLessThanOrEqual(viewport.width)
            expect(caja.y + caja.height).toBeLessThanOrEqual(viewport.height)
            expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true)

            for (const boton of [aceptar(page), rechazar(page)]) {
                const b = await boton.boundingBox()
                expect(b.height).toBeGreaterThanOrEqual(40)
                expect(b.y + b.height).toBeLessThanOrEqual(viewport.height)
            }
            await rechazar(page).click()
            await expect(banner(page)).toHaveCount(0)
        })
    })
}
