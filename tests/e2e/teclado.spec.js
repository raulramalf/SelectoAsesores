// Operabilidad con teclado (WCAG 2.1.1, 2.4.1, 2.4.3, 3.3.1, 4.1.2, 1.4.13).
import { test, expect } from '@playwright/test'
import { ADMIN, CLIENTE, entrar } from './ayudas.js'

test('«Saltar al contenido» es lo primero que recibe el foco y lleva a <main>', async ({ page }) => {
    await page.goto('/servicios', { waitUntil: 'networkidle' })
    await page.keyboard.press('Tab')
    await expect(page.locator('.sx-skip')).toBeFocused()
    await expect.poll(() => page.locator('.sx-skip').evaluate((e) => e.getBoundingClientRect().top)).toBeGreaterThanOrEqual(0)
    await page.keyboard.press('Enter')
    await expect(page.locator('#contenido')).toBeFocused()
})

test('el panel de Servicios se abre con el foco y Esc lo descarta sin mover el foco', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 900 })
    await page.goto('/', { waitUntil: 'networkidle' })
    const enlace = page.locator('.sx-nav__link', { hasText: 'Servicios' }).first()
    const panel = page.locator('.sx-nav__panel').first()
    await enlace.focus()
    await expect(panel).toBeVisible()
    await page.keyboard.press('Escape')
    await expect(panel).toBeHidden()
    await expect(enlace).toBeFocused()
})

test.describe('menú móvil', () => {
    test.use({ viewport: { width: 390, height: 844 } })
    test('aria-expanded, aria-label, main inerte, Esc devuelve el foco', async ({ page }) => {
        await page.goto('/', { waitUntil: 'networkidle' })
        const boton = page.locator('.sx-burger')
        await expect(boton).toHaveAttribute('aria-expanded', 'false')
        await expect(boton).toHaveAttribute('aria-label', 'Abrir menú')
        await boton.focus()
        await page.keyboard.press('Enter')
        await expect(boton).toHaveAttribute('aria-expanded', 'true')
        await expect(boton).toHaveAttribute('aria-label', 'Cerrar menú')
        expect(await page.evaluate(() => document.querySelector('main').inert)).toBe(true)
        await page.keyboard.press('Tab')
        expect(await page.evaluate(() => !!document.activeElement.closest('#menu-movil'))).toBe(true)
        await page.keyboard.press('Escape')
        await expect(boton).toBeFocused()
        expect(await page.evaluate(() => document.querySelector('main').inert)).toBe(false)
    })
})

test('formulario de contacto: errores asociados al campo, anunciados y con el foco en el primero', async ({ page }) => {
    await page.goto('/contacto', { waitUntil: 'networkidle' })
    await page.waitForTimeout(2300) // el filtro antispam exige 2 s desde que se abre el formulario
    await page.click('button.form-submit')
    await expect(page.locator('#contacto-name-error')).toBeVisible()
    await expect(page.locator('#contacto-name')).toBeFocused()
    await expect(page.locator('#contacto-name')).toHaveAttribute('aria-invalid', 'true')
    await expect(page.locator('#contacto-name')).toHaveAttribute('aria-describedby', 'contacto-name-error')
    await expect(page.locator('#contacto-name-error')).toHaveAttribute('role', 'alert')
})

test.describe('diálogos de administración', () => {
    test.skip(!ADMIN, 'Define E2E_ADMIN_EMAIL')
    test('role=dialog, foco atrapado, Esc cierra y el foco vuelve al botón', async ({ page }) => {
        await entrar(page, ADMIN)
        await page.goto('/admin/clientes', { waitUntil: 'networkidle' })
        const abrir = page.getByRole('button', { name: /añadir cliente/i }).first()
        await abrir.focus()
        await page.keyboard.press('Enter')
        const dialogo = page.locator('[role=dialog]')
        await expect(dialogo).toHaveCount(1)
        await expect(dialogo).toHaveAttribute('aria-modal', 'true')
        await expect(dialogo).toHaveAttribute('aria-labelledby', /.+/)
        const controles = await dialogo.locator('input, button, select, textarea').count()
        for (let i = 0; i < controles + 2; i++) await page.keyboard.press('Tab')
        expect(await page.evaluate(() => !!document.activeElement.closest('[role=dialog]'))).toBe(true)
        await page.keyboard.press('Escape')
        await expect(page.locator('[role=dialog]')).toHaveCount(0)
        await expect(abrir).toBeFocused()
    })
})

test.describe('ventana emergente de la portada', () => {
    const bajar = (page) => page.evaluate(() => window.scrollTo({ top: 1e6, behavior: 'instant' }))

    test('no salta al cargar ni por tiempo; aparece en cuanto se hace scroll, como diálogo, con el foco dentro y Esc la cierra', async ({ page }) => {
        await page.goto('/', { waitUntil: 'networkidle' })
        const dialogo = page.locator('[role=dialog]')
        await page.waitForTimeout(2500) // sin scroll no hay ventana: ya no depende de un temporizador
        await expect(dialogo).toHaveCount(0)
        await page.mouse.wheel(0, 120) // basta con un primer scroll
        await expect(dialogo).toBeVisible({ timeout: 2000 })
        await expect(dialogo).toHaveAttribute('aria-modal', 'true')
        await expect(dialogo).toHaveAttribute('aria-labelledby', /.+/)
        expect(await page.evaluate(() => !!document.activeElement.closest('[role=dialog]'))).toBe(true)
        // sin promesas que no se pueden cumplir
        const texto = (await dialogo.innerText()).toLowerCase()
        for (const prohibido of ['plazas limitadas', 'asesor personal', 'reclamar']) expect(texto).not.toContain(prohibido)
        expect(await dialogo.locator('s, del, [style*="line-through"]').count()).toBe(0)
        // Tab no se sale del diálogo
        for (let i = 0; i < 8; i++) await page.keyboard.press('Tab')
        expect(await page.evaluate(() => !!document.activeElement.closest('[role=dialog]'))).toBe(true)
        await page.keyboard.press('Escape')
        await expect(page.locator('[role=dialog]')).toHaveCount(0)
        expect(await page.evaluate(() => document.body.style.overflow)).toBe('')
    })

    test('solo se muestra una vez por sesión', async ({ page }) => {
        await page.goto('/', { waitUntil: 'networkidle' })
        await bajar(page)
        await expect(page.locator('[role=dialog]')).toBeVisible()
        await page.getByRole('button', { name: 'Ahora no' }).click()
        await expect(page.locator('[role=dialog]')).toHaveCount(0)
        await page.evaluate(() => window.scrollTo({ top: 0, behavior: 'instant' }))
        await bajar(page)
        await page.waitForTimeout(800)
        await expect(page.locator('[role=dialog]')).toHaveCount(0)
    })

    test('anuncia la tarifa especial de 200 € + IVA de pago único para nuevos autónomos, sin inventar plazos', async ({ page }) => {
        await page.goto('/', { waitUntil: 'networkidle' })
        await bajar(page)
        const dialogo = page.locator('[role=dialog]')
        await expect(dialogo).toBeVisible({ timeout: 2000 })
        const texto = (await dialogo.innerText()).toLowerCase()
        expect(texto).toContain('nuevos autónomos')
        expect(texto).toContain('200 €')
        expect(texto).toContain('+ iva')
        expect(texto).toContain('pago único')
        expect(texto).toContain('hasta nuevo aviso')
        expect(texto).toContain('sin permanencia')
        for (const inventado of ['3 primeros meses', 'al mes durante']) expect(texto).not.toContain(inventado)
    })

    test('?popup=1 la muestra enseguida, aunque ya se hubiera visto en esta pestaña', async ({ page }) => {
        await page.goto('/', { waitUntil: 'networkidle' })
        await bajar(page)
        await page.getByRole('button', { name: 'Ahora no' }).click()
        await page.goto('/?popup=1', { waitUntil: 'networkidle' })
        await expect(page.locator('[role=dialog]')).toBeVisible({ timeout: 3000 })
    })

    test('si se recarga sin haberla cerrado, vuelve a salir (solo se da por vista al cerrarla)', async ({ page }) => {
        await page.goto('/', { waitUntil: 'networkidle' })
        await bajar(page)
        await expect(page.locator('[role=dialog]')).toBeVisible()
        await page.reload({ waitUntil: 'networkidle' })
        await bajar(page)
        await expect(page.locator('[role=dialog]')).toBeVisible()
    })

    test('el equipo la ve (para poder revisarla) y un cliente con sesión no', async ({ page }) => {
        test.skip(!ADMIN || !CLIENTE, 'Define E2E_ADMIN_EMAIL y E2E_CLIENT_EMAIL')
        await entrar(page, CLIENTE)
        await page.goto('/', { waitUntil: 'networkidle' })
        await bajar(page)
        await page.waitForTimeout(1000)
        await expect(page.locator('[role=dialog]')).toHaveCount(0)
        await page.context().clearCookies()
        await page.evaluate(() => sessionStorage.clear())
        await entrar(page, ADMIN)
        await page.goto('/', { waitUntil: 'networkidle' })
        await bajar(page)
        await expect(page.locator('[role=dialog]')).toBeVisible()
    })

    test('«Cuéntanos tu caso» lleva al formulario y cierra la ventana', async ({ page }) => {
        await page.goto('/', { waitUntil: 'networkidle' })
        await bajar(page)
        await page.locator('[role=dialog]').getByRole('link', { name: /cuéntanos tu caso/i }).click()
        await expect(page).toHaveURL(/\/reserva/)
        await expect(page.locator('[role=dialog]')).toHaveCount(0)
    })
})
