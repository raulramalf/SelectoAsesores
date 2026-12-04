// WCAG 2.2 AA automatizable con axe-core. Cubre ~30-40 % de los criterios: el resto (lector de
// pantalla real, orden lógico, textos alternativos con sentido…) sigue exigiendo revisión manual.
import { test, expect } from '@playwright/test'
import { ADMIN, CLIENTE, PANEL_ADMIN, PANEL_CLIENTE, RUTAS_PUBLICAS, auditar, entrar } from './ayudas.js'

for (const [nombre, viewport] of [['escritorio', { width: 1280, height: 900 }], ['móvil', { width: 390, height: 844 }]]) {
    test.describe(`axe · web pública · ${nombre}`, () => {
        test.use({ viewport, bypassCSP: true }) // axe se inyecta como script; la CSP se prueba aparte
        for (const ruta of RUTAS_PUBLICAS) {
            test(ruta, async ({ page }) => {
                await page.goto(ruta, { waitUntil: 'networkidle' })
                expect(await auditar(page)).toEqual([])
            })
        }
    })
}

test.describe('axe · menú móvil abierto', () => {
    test.use({ viewport: { width: 390, height: 844 }, bypassCSP: true })
    test('/', async ({ page }) => {
        await page.goto('/', { waitUntil: 'networkidle' })
        await page.locator('.sx-burger').click()
        expect(await auditar(page)).toEqual([])
    })
})

for (const [nombre, viewport] of [['escritorio', { width: 1280, height: 900 }], ['móvil', { width: 390, height: 844 }]]) {
    test.describe(`axe · ventana emergente abierta · ${nombre}`, () => {
        test.use({ viewport, bypassCSP: true })
        test('/', async ({ page }) => {
            await page.goto('/', { waitUntil: 'networkidle' })
            await page.evaluate(() => window.scrollTo({ top: 1e6, behavior: 'instant' }))
            await expect(page.locator('[role=dialog]')).toBeVisible()
            await page.waitForTimeout(500) // fin de la transición de entrada
            expect(await auditar(page)).toEqual([])
        })
    })
}

test.describe('axe · paneles', () => {
    test.use({ viewport: { width: 1280, height: 900 }, bypassCSP: true })
    test.skip(!ADMIN || !CLIENTE, 'Define E2E_ADMIN_EMAIL y E2E_CLIENT_EMAIL (ver playwright.config.js)')

    for (const [titulo, email, rutas] of [['administración', ADMIN, PANEL_ADMIN], ['cliente', CLIENTE, PANEL_CLIENTE]]) {
        for (const ruta of rutas) {
            test(`${titulo} ${ruta}`, async ({ page }) => {
                await entrar(page, email)
                await page.goto(ruta, { waitUntil: 'networkidle' })
                expect(page.url()).toContain(ruta) // no nos ha devuelto al login
                expect(await auditar(page)).toEqual([])
            })
        }
    }
})
