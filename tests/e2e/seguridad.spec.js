// Cabeceras de seguridad y CSP en un navegador real: la política no debe bloquear nada de lo que usa la web.
import { test, expect } from '@playwright/test'
import { ADMIN, CLIENTE, PANEL_ADMIN, PANEL_CLIENTE, RUTAS_PUBLICAS, entrar, vigilar } from './ayudas.js'

test('las respuestas HTML llevan las cabeceras de seguridad y una CSP con nonce', async ({ request }) => {
    const r = await request.get('/')
    const h = r.headers()
    expect(h['x-content-type-options']).toBe('nosniff')
    expect(h['x-frame-options']).toBe('SAMEORIGIN')
    expect(h['referrer-policy']).toBe('strict-origin-when-cross-origin')
    expect(h['permissions-policy']).toContain('camera=()')
    expect(h['x-powered-by']).toBeUndefined()
    const csp = h['content-security-policy']
    expect(csp).toContain("default-src 'self'")
    expect(csp).toMatch(/script-src 'self' 'nonce-[^']+'/)
    expect(csp).not.toContain('unsafe-inline')
    expect(csp).not.toContain('unsafe-eval')
})

test.describe('sin violaciones de la CSP ni errores de consola', () => {
    for (const ruta of RUTAS_PUBLICAS) {
        test(ruta, async ({ page }) => {
            const v = vigilar(page)
            await page.goto(ruta, { waitUntil: 'networkidle' })
            expect(await v.csp()).toEqual([])
            expect(v.problemas).toEqual([])
        })
    }

    test.describe('paneles', () => {
        test.skip(!ADMIN || !CLIENTE, 'Define E2E_ADMIN_EMAIL y E2E_CLIENT_EMAIL')
        for (const [titulo, email, rutas] of [['administración', ADMIN, PANEL_ADMIN], ['cliente', CLIENTE, PANEL_CLIENTE]]) {
            test(titulo, async ({ page }) => {
                const v = vigilar(page)
                await entrar(page, email)
                for (const ruta of rutas) await page.goto(ruta, { waitUntil: 'networkidle' })
                expect(await v.csp()).toEqual([])
                expect(v.problemas).toEqual([])
            })
        }
    })
})

test('un invitado no entra en los paneles', async ({ page }) => {
    for (const ruta of ['/admin', '/admin/clientes', '/dashboard', '/dashboard/documentos']) {
        await page.goto(ruta)
        expect(new URL(page.url()).pathname).toBe('/login')
    }
})
