// Google Ads con el banner de dos categorías («Analítica» y «Publicidad») en un navegador real.
//
// Necesita un servidor con Analytics y Ads configurados (el resto de pruebas corre sin ellos):
//   GOOGLE_ANALYTICS_ID=G-TEST123456 GOOGLE_ADS_ID=AW-123456789 \
//   GOOGLE_ADS_CONVERSIONES="form_submit=AbC123xyz-1,phone_click=Ph0ne-Label2" php artisan serve --port=8002
//   E2E_BASE_URL_ADS=http://127.0.0.1:8002 npx playwright test tests/e2e/ads.spec.js
// Sin E2E_BASE_URL_ADS estas pruebas se omiten. Google se simula (no se hace ninguna petición real): lo que se
// comprueba es QUÉ pide la web, CUÁNDO, con qué permisos y que la CSP lo admite, no el servicio de Google.
import { test, expect } from '@playwright/test'
import { auditar, vigilar } from './ayudas.js'

const BASE = process.env.E2E_BASE_URL_ADS
const ID_GA = 'G-TEST123456'
const ID_ADS = 'AW-123456789'

test.skip(!BASE, 'Define E2E_BASE_URL_ADS con un servidor que tenga GOOGLE_ANALYTICS_ID y GOOGLE_ADS_ID')
test.use({ baseURL: BASE })

const ES_GOOGLE = /googletagmanager\.com|google-analytics\.com|analytics\.google\.com|googleadservices\.com|doubleclick\.net/

async function preparar(page) {
    const peticiones = []
    page.on('request', (r) => { if (ES_GOOGLE.test(r.url())) peticiones.push(r.url()) })
    await page.route(/^https:\/\/([^/]+\.)?(googletagmanager|google-analytics|googleadservices|doubleclick)\.(com|net)\//, (route) =>
        route.fulfill({ status: 200, contentType: 'application/javascript', body: '/* simulado */' }))
    await page.addInitScript(() => { try { sessionStorage.setItem('sx_popup_visto', '1') } catch { /* sin almacenamiento */ } })
    return { peticiones, vigia: vigilar(page) }
}

const banner = (page) => page.locator('[data-cookies="banner"]')
const boton = (page, nombre) => banner(page).locator(`[data-cookies="${nombre}"]`)
const capa = (page) => page.evaluate(() => (window.dataLayer || []).map((a) => Array.from(a)))
const eventos = async (page, nombre) => (await capa(page)).filter((e) => e[0] === 'event' && e[1] === nombre).map((e) => e[2])
const config = async (page) => (await capa(page)).filter((e) => e[0] === 'config').map((e) => e[1])
const consentimiento = async (page, tipo) => (await capa(page)).filter((e) => e[0] === 'consent' && e[1] === tipo).map((e) => e[2])
const guardado = (page) => page.evaluate(() => JSON.parse(localStorage.getItem('sx_cookies') || 'null'))
const esperar = (ms) => new Promise((r) => setTimeout(r, ms))
const tel = (page) => page.locator('a[href^="tel:"]:visible').first()

async function elegir(page, { analitica, publicidad }) {
    await boton(page, 'configurar-banner').click()
    await expect(page.locator('[data-cookies="categorias"]')).toBeVisible()
    await page.locator('[data-cookies="check-analitica"]').setChecked(analitica)
    await page.locator('[data-cookies="check-publicidad"]').setChecked(publicidad)
    await boton(page, 'guardar').click()
    await expect(banner(page)).toHaveCount(0)
}

test.describe('antes de decidir', () => {
    test('banner de dos categorías: tres botones iguales y ninguna petición a Google', async ({ page }) => {
        const { peticiones } = await preparar(page)
        await page.goto('/', { waitUntil: 'networkidle' })

        await expect(banner(page)).toBeVisible()
        await expect(boton(page, 'rechazar')).toHaveText('Rechazar todas')
        await expect(boton(page, 'aceptar')).toHaveText('Aceptar todas')
        await expect(boton(page, 'configurar-banner')).toHaveText('Configurar')
        await expect(boton(page, 'configurar-banner')).toHaveAttribute('aria-expanded', 'false')

        const estilo = (el) => {
            const s = getComputedStyle(el)
            return [s.backgroundColor, s.color, s.fontSize, s.fontWeight, s.borderTopColor, s.borderTopWidth, s.opacity].join('|')
        }
        const base = await boton(page, 'aceptar').evaluate(estilo)
        expect(await boton(page, 'rechazar').evaluate(estilo)).toBe(base)
        expect(await boton(page, 'configurar-banner').evaluate(estilo)).toBe(base)

        await page.mouse.wheel(0, 800)
        await esperar(600)
        expect(peticiones).toEqual([])
        expect(await page.locator('script[src*="googletagmanager"]').count()).toBe(0)
        expect(await page.evaluate(() => typeof window.gtag)).toBe('undefined')
        expect(await page.evaluate(() => document.cookie)).not.toMatch(/_ga|_gcl/)
        expect(await guardado(page)).toBeNull()
    })

    test('«Configurar» despliega las categorías con las casillas SIN marcar', async ({ page }) => {
        await preparar(page)
        await page.goto('/', { waitUntil: 'networkidle' })

        await boton(page, 'configurar-banner').click()
        await expect(boton(page, 'configurar-banner')).toHaveAttribute('aria-expanded', 'true')
        await expect(page.locator('[data-cookies="check-analitica"]')).not.toBeChecked()
        await expect(page.locator('[data-cookies="check-publicidad"]')).not.toBeChecked()
        await expect(page.getByText('Sin anuncios personalizados')).toBeVisible()
    })

    test('la CSP admite los orígenes de Google Ads sin abrir nada más', async ({ request }) => {
        const csp = (await request.get('/')).headers()['content-security-policy']
        expect(csp).toMatch(/script-src [^;]*https:\/\/www\.googleadservices\.com/)
        expect(csp).toMatch(/connect-src [^;]*https:\/\/\*\.doubleclick\.net/)
        expect(csp).not.toContain('unsafe-inline')
        expect(csp).not.toContain('unsafe-eval')
        expect(csp).toContain("frame-src 'none'")
        expect(csp).toContain("style-src 'self'")
    })
})

test.describe('aceptar todas', () => {
    test('carga Google una vez, concede analítica y publicidad (nunca personalización) y configura los dos servicios', async ({ page }) => {
        const { peticiones, vigia } = await preparar(page)
        await page.goto('/?utm_source=google&utm_medium=cpc&gclid=Cj0KCQ_test-123&email=ana@correo.es', { waitUntil: 'networkidle' })
        await boton(page, 'aceptar').click()
        await expect(banner(page)).toHaveCount(0)
        await expect.poll(async () => (await eventos(page, 'page_view')).length).toBe(1)

        const [por_defecto] = await consentimiento(page, 'default')
        expect(por_defecto).toEqual({ analytics_storage: 'granted', ad_storage: 'granted', ad_user_data: 'granted', ad_personalization: 'denied' })
        expect(await config(page)).toEqual([ID_GA, ID_ADS])
        expect(await page.locator('script[src*="googletagmanager.com/gtag/js"]').count()).toBe(1)
        expect(await page.locator('script[src*="googletagmanager.com/gtag/js"]').getAttribute('src')).toContain('id=' + ID_GA)
        expect((await eventos(page, 'page_view'))[0].page_location).toBe(`${BASE}/?utm_source=google&utm_medium=cpc&gclid=Cj0KCQ_test-123`)
        expect(peticiones.length).toBeGreaterThan(0)
        expect(await guardado(page)).toMatchObject({ v: 2, analitica: true, publicidad: true, conPublicidad: true })
        expect(vigia.problemas).toEqual([])
        expect(await vigia.csp()).toEqual([])
    })

    test('envía la conversión de Google Ads solo para los eventos que tienen etiqueta, y no más de una vez por clic', async ({ page }) => {
        await preparar(page)
        await page.goto('/', { waitUntil: 'networkidle' })
        await boton(page, 'aceptar').click()
        await expect.poll(async () => (await config(page)).length).toBe(2)

        await tel(page).evaluate((a) => a.addEventListener('click', (e) => e.preventDefault(), { once: true }))
        await tel(page).click()
        await expect.poll(async () => (await eventos(page, 'conversion')).length).toBe(1)
        expect((await eventos(page, 'conversion'))[0]).toEqual({ send_to: `${ID_ADS}/Ph0ne-Label2` })
        expect((await eventos(page, 'phone_click')).length).toBe(1)

        // email_click no tiene etiqueta: se mide en Analytics pero NO es conversión de Ads
        await page.evaluate(() => {
            const a = document.createElement('a'); a.href = 'mailto:prueba@selectoasesores.es'; a.textContent = 'x'
            a.addEventListener('click', (e) => e.preventDefault()); a.id = 'correo-prueba'; document.body.appendChild(a)
        })
        await page.locator('#correo-prueba').click()
        await expect.poll(async () => (await eventos(page, 'email_click')).length).toBe(1)
        expect((await eventos(page, 'conversion')).length).toBe(1)
    })
})

test.describe('elegir categorías', () => {
    test('solo Analítica: ad_storage y ad_user_data denegados, sin config de Ads y sin conversiones', async ({ page }) => {
        const { peticiones } = await preparar(page)
        await page.goto('/', { waitUntil: 'networkidle' })
        await elegir(page, { analitica: true, publicidad: false })

        await expect.poll(async () => (await eventos(page, 'page_view')).length).toBe(1)
        expect((await consentimiento(page, 'default'))[0]).toEqual({ analytics_storage: 'granted', ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied' })
        expect(await config(page)).toEqual([ID_GA])
        expect(await guardado(page)).toMatchObject({ analitica: true, publicidad: false })

        await tel(page).evaluate((a) => a.addEventListener('click', (e) => e.preventDefault(), { once: true }))
        await tel(page).click()
        await expect.poll(async () => (await eventos(page, 'phone_click')).length).toBe(1)
        expect((await eventos(page, 'conversion')).length).toBe(0)
        expect(peticiones.some((u) => /googleadservices|doubleclick/.test(u))).toBe(false)
    })

    test('solo Publicidad: se carga con el ID de Ads, sin config ni visitas de Analytics, y las conversiones funcionan', async ({ page }) => {
        await preparar(page)
        await page.goto('/', { waitUntil: 'networkidle' })
        await elegir(page, { analitica: false, publicidad: true })

        await expect.poll(async () => (await config(page)).length).toBe(1)
        expect(await config(page)).toEqual([ID_ADS])
        expect((await consentimiento(page, 'default'))[0]).toEqual({ analytics_storage: 'denied', ad_storage: 'granted', ad_user_data: 'granted', ad_personalization: 'denied' })
        expect(await page.locator('script[src*="googletagmanager.com/gtag/js"]').getAttribute('src')).toContain('id=' + ID_ADS)
        await esperar(500)
        expect((await eventos(page, 'page_view')).length).toBe(0)

        await tel(page).evaluate((a) => a.addEventListener('click', (e) => e.preventDefault(), { once: true }))
        await tel(page).click()
        await expect.poll(async () => (await eventos(page, 'conversion')).length).toBe(1)
        expect((await eventos(page, 'phone_click')).length).toBe(0) // Analytics no concedido: ese evento no sale
    })

    test('«Guardar selección» sin marcar nada equivale a rechazar todo', async ({ page }) => {
        const { peticiones } = await preparar(page)
        await page.goto('/', { waitUntil: 'networkidle' })
        await elegir(page, { analitica: false, publicidad: false })

        await esperar(600)
        expect(peticiones).toEqual([])
        expect(await page.evaluate(() => typeof window.gtag)).toBe('undefined')
        expect(await guardado(page)).toMatchObject({ analitica: false, publicidad: false })
    })

    test('«Rechazar todas» no carga nada y recuerda la decisión al volver', async ({ page }) => {
        const { peticiones } = await preparar(page)
        await page.goto('/', { waitUntil: 'networkidle' })
        await boton(page, 'rechazar').click()
        await expect(banner(page)).toHaveCount(0)

        await page.reload({ waitUntil: 'networkidle' })
        await expect(banner(page)).toHaveCount(0)
        await esperar(500)
        expect(peticiones).toEqual([])
    })
})

test.describe('cambiar o retirar', () => {
    test('retirar «Publicidad» borra _gcl_*, deja de enviar conversiones y conserva Analítica', async ({ page }) => {
        await preparar(page)
        await page.goto('/', { waitUntil: 'networkidle' })
        await boton(page, 'aceptar').click()
        await expect.poll(async () => (await config(page)).length).toBe(2)
        await page.evaluate(() => { document.cookie = '_gcl_aw=GCL.1.prueba; path=/'; document.cookie = '_ga=GA1.1.1.1; path=/' })

        await page.locator('[data-cookies="configurar"]').click()
        await expect(banner(page)).toBeVisible()
        await expect(page.locator('[data-cookies="check-analitica"]')).toBeChecked() // parte de la decisión vigente
        await expect(page.locator('[data-cookies="check-publicidad"]')).toBeChecked()
        await page.locator('[data-cookies="check-publicidad"]').uncheck()
        await boton(page, 'guardar').click()
        await expect(banner(page)).toHaveCount(0)

        expect(await page.evaluate(() => document.cookie)).not.toMatch(/_gcl_aw/)
        expect(await page.evaluate(() => document.cookie)).toMatch(/_ga=/)
        expect((await consentimiento(page, 'update')).at(-1)).toEqual({ analytics_storage: 'granted', ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied' })

        await tel(page).evaluate((a) => a.addEventListener('click', (e) => e.preventDefault(), { once: true }))
        await tel(page).click()
        await expect.poll(async () => (await eventos(page, 'phone_click')).length).toBe(1)
        expect((await eventos(page, 'conversion')).length).toBe(0)
    })

    test('«Rechazar todas» tras haber aceptado borra las cookies de Google y detiene todo', async ({ page }) => {
        await preparar(page)
        await page.goto('/', { waitUntil: 'networkidle' })
        await boton(page, 'aceptar').click()
        await expect.poll(async () => (await config(page)).length).toBe(2)
        await page.evaluate(() => { document.cookie = '_gcl_au=1.1.1.1; path=/'; document.cookie = '_ga_TEST123456=GS1.1; path=/' })

        await page.locator('[data-cookies="configurar"]').click()
        await boton(page, 'rechazar').click()
        await expect(banner(page)).toHaveCount(0)
        const cookies = await page.evaluate(() => document.cookie)
        expect(cookies).not.toMatch(/_gcl_au|_ga_TEST123456/)
        expect((await consentimiento(page, 'update')).at(-1)).toEqual({ analytics_storage: 'denied', ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied' })
        expect(await page.evaluate((id) => window['ga-disable-' + id], ID_GA)).toBe(true)
    })

    test('una decisión antigua (solo analítica) vuelve a preguntar porque no cubría la publicidad', async ({ page }) => {
        const { peticiones } = await preparar(page)
        await page.addInitScript(() => {
            if (!localStorage.getItem('sx_cookies')) localStorage.setItem('sx_cookies', JSON.stringify({ decision: 'aceptado', fecha: Date.now() - 24 * 60 * 60 * 1000 }))
        })
        await page.goto('/', { waitUntil: 'networkidle' })

        await expect(banner(page)).toBeVisible()
        await esperar(500)
        expect(peticiones).toEqual([])
    })

    test('login y paneles no cargan Google aunque se haya aceptado todo', async ({ page }) => {
        const { peticiones } = await preparar(page)
        await page.addInitScript(() => {
            localStorage.setItem('sx_cookies', JSON.stringify({ v: 2, analitica: true, publicidad: true, conPublicidad: true, fecha: Date.now() }))
        })
        await page.goto('/login', { waitUntil: 'networkidle' })
        await esperar(600)
        expect(peticiones).toEqual([])
        expect(await page.evaluate(() => typeof window.gtag)).toBe('undefined')
    })
})

test.describe('políticas', () => {
    test('la política de cookies lista las cookies de publicidad y explica Google Ads', async ({ page }) => {
        await preparar(page)
        await page.goto('/politica-de-cookies', { waitUntil: 'networkidle' })

        const tabla = page.locator('[data-cookies="tabla-ads"]')
        await expect(tabla).toContainText('_gcl_aw')
        await expect(tabla).toContainText('90 días')
        await expect(page.locator('#google-ads')).toContainText('No mostramos anuncios personalizados ni hacemos remarketing')
        await expect(page.locator('#google-ads')).toContainText('no se carga ningún script de Google Ads')
    })

    test('la política de privacidad recoge el tratamiento de Google Ads con su base legal', async ({ page }) => {
        await preparar(page)
        await page.goto('/politica-de-privacidad', { waitUntil: 'networkidle' })

        await expect(page.getByText('solo si aceptas las cookies de publicidad')).toBeVisible()
        await expect(page.getByText('categoría «Publicidad»')).toBeVisible()
        await expect(page.getByText('Google Ireland Limited (Google Ads)')).toBeVisible()
    })

    test('el estado de la decisión distingue las categorías', async ({ page }) => {
        await preparar(page)
        await page.goto('/politica-de-cookies', { waitUntil: 'networkidle' })
        await elegir(page, { analitica: true, publicidad: false })
        await expect(page.locator('.cookies-estado')).toContainText('has aceptado las cookies de análisis')
        await expect(page.locator('.cookies-estado')).not.toContainText('publicidad')
    })
})

for (const [nombre, viewport] of [['escritorio', { width: 1280, height: 900 }], ['móvil', { width: 390, height: 844 }], ['móvil pequeño', { width: 320, height: 568 }]]) {
    test.describe(`accesibilidad y maquetación · ${nombre}`, () => {
        test.use({ viewport, bypassCSP: true })

        test('el banner con el panel de categorías abierto cumple axe y cabe en la pantalla', async ({ page }) => {
            await preparar(page)
            await page.goto('/', { waitUntil: 'networkidle' })
            await boton(page, 'configurar-banner').click()
            await expect(page.locator('[data-cookies="categorias"]')).toBeVisible()

            expect(await auditar(page)).toEqual([])
            const caja = await banner(page).boundingBox()
            expect(caja.x).toBeGreaterThanOrEqual(0)
            expect(caja.x + caja.width).toBeLessThanOrEqual(viewport.width)
            expect(caja.y).toBeGreaterThanOrEqual(0)
            expect(caja.y + caja.height).toBeLessThanOrEqual(viewport.height)
            expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true)
            for (const nombreBoton of ['rechazar', 'aceptar', 'configurar-banner', 'guardar']) {
                const b = await boton(page, nombreBoton).boundingBox()
                expect(b.height).toBeGreaterThanOrEqual(40)
            }
        })
    })
}
