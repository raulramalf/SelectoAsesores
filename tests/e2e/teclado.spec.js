// Operabilidad con teclado (WCAG 2.1.1, 2.4.1, 2.4.3, 3.3.1, 4.1.2, 1.4.13).
import { test, expect } from '@playwright/test'
import { ADMIN, entrar } from './ayudas.js'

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
