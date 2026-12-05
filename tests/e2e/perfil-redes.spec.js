import { test, expect } from '@playwright/test'

const LINKEDIN_EMPRESA = 'https://www.linkedin.com/company/selecto-asesores/'
const INSTAGRAM = 'https://www.instagram.com/selectoasesores/'
const LINKEDIN_ALEJANDRO = 'https://www.linkedin.com/in/alejandro-ram%C3%ADrez-alfaro-28a040189/'

async function compruebaIcono(enlace, href) {
    await expect(enlace).toHaveAttribute('href', href)
    await expect(enlace).toHaveAttribute('target', '_blank')
    await expect(enlace).toHaveAttribute('rel', /noopener/)
    await expect(enlace.locator('svg')).toBeVisible()
    const caja = await enlace.boundingBox()
    expect(caja.width).toBeGreaterThanOrEqual(24) // WCAG 2.5.8: tamaño mínimo del objetivo
    expect(caja.height).toBeGreaterThanOrEqual(24)
}

test.describe('redes, perfil de Alejandro y financiación', () => {
    test('el pie lleva iconos de LinkedIn e Instagram con nombre accesible, sin enlaces de texto sueltos', async ({ page }) => {
        await page.goto('/contacto', { waitUntil: 'networkidle' })
        const pie = page.locator('footer')
        await compruebaIcono(pie.getByRole('link', { name: /LinkedIn de Selecto Asesores/ }), LINKEDIN_EMPRESA)
        await compruebaIcono(pie.getByRole('link', { name: /Instagram de Selecto Asesores/ }), INSTAGRAM)
        await expect(pie.getByRole('link', { name: /^(LinkedIn|Instagram)$/ })).toHaveCount(0)
    })

    test('la página de contacto muestra las redes como iconos, no como texto', async ({ page }) => {
        await page.goto('/contacto', { waitUntil: 'networkidle' })
        const bloque = page.locator('.sx-contact-block')
        await compruebaIcono(bloque.getByRole('link', { name: /LinkedIn de Selecto Asesores/ }), LINKEDIN_EMPRESA)
        await compruebaIcono(bloque.getByRole('link', { name: /Instagram de Selecto Asesores/ }), INSTAGRAM)
        await expect(bloque.getByText(/^(LinkedIn|Instagram)$/)).toHaveCount(0)
    })

    for (const ruta of ['/', '/nosotros']) {
        test(`${ruta}: perfil de Alejandro con su foto y el icono de LinkedIn con su enlace directo`, async ({ page }) => {
            await page.goto(ruta, { waitUntil: 'networkidle' })
            const perfil = page.locator('.sx-profile').first()
            await perfil.scrollIntoViewIfNeeded()
            const foto = perfil.locator('img')
            await expect(foto).toBeVisible()
            await expect(foto).toHaveAttribute('alt', /Foto de Alejandro Ramírez/)
            expect(await foto.evaluate((i) => i.complete && i.naturalWidth > 0)).toBe(true)
            const enlace = perfil.getByRole('link', { name: /Contactar con Alejandro Ramírez por LinkedIn/ })
            await compruebaIcono(enlace, LINKEDIN_ALEJANDRO)
        })
    }

    test('la financiación pública está en la política de privacidad, con sus logotipos, y ya no en Nosotros', async ({ page }) => {
        await page.goto('/politica-de-privacidad', { waitUntil: 'networkidle' })
        const bloque = page.locator('#subvencion')
        await expect(bloque).toBeVisible()
        await expect(bloque).toContainText('Subvención para el fomento del trabajo autónomo en Andalucía')
        await expect(bloque).toContainText('Línea')
        await expect(bloque.locator('img')).toHaveCount(3)
        for (const img of await bloque.locator('img').all()) {
            await img.scrollIntoViewIfNeeded() // loading="lazy"
            await expect.poll(() => img.evaluate((i) => i.complete && i.naturalWidth > 0)).toBe(true)
        }

        await page.goto('/nosotros', { waitUntil: 'networkidle' })
        await expect(page.locator('#subvencion')).toHaveCount(0)
        // …pero el pie, en todas las páginas, mantiene los logotipos y enlaza a la nueva ubicación
        const enlace = page.locator('footer').getByRole('link', { name: 'Más información' })
        await expect(enlace).toHaveAttribute('href', '/politica-de-privacidad#subvencion')
        await expect(page.locator('footer .sx-fondos img')).toHaveCount(3)
    })

    test('el enlace «Más información» del pie lleva al apartado de financiación', async ({ page }) => {
        await page.goto('/servicios', { waitUntil: 'networkidle' })
        await page.locator('footer').getByRole('link', { name: 'Más información' }).click()
        await expect(page).toHaveURL(/\/politica-de-privacidad#subvencion$/)
        await expect(page.locator('#subvencion')).toBeInViewport()
    })
})
