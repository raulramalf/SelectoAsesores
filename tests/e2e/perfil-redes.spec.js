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
            // La foto es de carga diferida (loading=lazy): se espera a que termine de bajar en vez de mirarla al instante
            await expect.poll(() => foto.evaluate((i) => i.complete && i.naturalWidth > 0)).toBe(true)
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
        const enlace = page.locator('footer .sx-footer__fondos p:not(.sx-footer__seguro)').getByRole('link', { name: 'Más información' })
        await expect(enlace).toHaveAttribute('href', '/politica-de-privacidad#subvencion')
        await expect(page.locator('footer .sx-fondos img')).toHaveCount(3) // los 3 logotipos de la subvención
    })

    test('el enlace «Más información» del pie lleva al apartado de financiación', async ({ page }) => {
        await page.goto('/servicios', { waitUntil: 'networkidle' })
        await page.locator('footer .sx-footer__fondos p:not(.sx-footer__seguro)').getByRole('link', { name: 'Más información' }).click()
        await expect(page).toHaveURL(/\/politica-de-privacidad#subvencion$/)
        await expect(page.locator('#subvencion')).toBeInViewport()
    })

    test('el icono de LinkedIn va en la línea del nombre de Alejandro, no suelto debajo del texto', async ({ page }) => {
        for (const ruta of ['/', '/nosotros']) {
            await page.goto(ruta, { waitUntil: 'networkidle' })
            const perfil = page.locator('.sx-profile').first()
            await perfil.scrollIntoViewIfNeeded()
            const nombre = await perfil.locator('.sx-profile__name').boundingBox()
            const icono = await perfil.getByRole('link', { name: /por LinkedIn/ }).boundingBox()
            // Misma franja vertical que el nombre y a su derecha
            expect(icono.y).toBeLessThan(nombre.y + nombre.height + 8)
            expect(icono.y + icono.height).toBeGreaterThan(nombre.y - 8)
            expect(icono.x).toBeGreaterThan(nombre.x + nombre.width - 1)
        }
    })

    test('la portada muestra la foto de Alejandro (y su LinkedIn) en «Quiénes somos», sin las iniciales', async ({ page }) => {
        await page.goto('/', { waitUntil: 'networkidle' })
        const firma = page.locator('.sx-signature')
        await firma.scrollIntoViewIfNeeded()
        const foto = firma.locator('img')
        await expect(foto).toBeVisible()
        await expect(foto).toHaveAttribute('alt', /Foto de Alejandro Ramírez/)
        await expect.poll(() => foto.evaluate((i) => i.complete && i.naturalWidth > 0)).toBe(true)
        await expect(firma.getByText(/^AR$/)).toHaveCount(0)
        await compruebaIcono(firma.getByRole('link', { name: /Contactar con Alejandro Ramírez por LinkedIn/ }), LINKEDIN_ALEJANDRO)
    })

    test('la cabecera de Servicios lleva la foto de la balanza de la justicia', async ({ page }) => {
        await page.goto('/servicios', { waitUntil: 'networkidle' })
        const foto = page.locator('.sx-hero__media img')
        await expect(foto).toHaveAttribute('src', /fotos\/justicia-1600\.webp/)
        await expect.poll(() => foto.evaluate((i) => i.complete && i.naturalWidth > 0)).toBe(true)
    })

    test('el pie lleva la nota del seguro de responsabilidad civil como texto y no anuncia el PAE', async ({ page }) => {
        await page.goto('/contacto', { waitUntil: 'networkidle' })
        const pie = page.locator('footer')
        await pie.scrollIntoViewIfNeeded()

        // Nota de texto (no un recuadro-botón) y sin enlace: no lleva a ninguna parte porque ya lo dice todo
        const seguro = pie.locator('.sx-footer__seguro')
        await expect(seguro).toContainText('Seguro de responsabilidad civil profesional.')
        await expect(seguro.getByRole('link')).toHaveCount(0)
        await expect(pie.locator('.sx-garantia')).toHaveCount(0)

        // Hasta estar acreditado como PAE no se muestra ni su logotipo ni su nombre
        await expect(pie.locator('img[alt*="PAE"]')).toHaveCount(0)
        await expect(pie).not.toContainText(/Punto de Atención al Emprendedor|Red PAE/)
    })

    test('las prohibiciones del Aviso legal son una lista de frases con mayúscula inicial y punto final', async ({ page }) => {
        await page.goto('/aviso-legal', { waitUntil: 'networkidle' })
        const items = await page.locator('.legal-article ul li').allTextContents()
        const prohibiciones = items.filter((t) => /virus|actividades ilícitas|datos falsos/.test(t))
        expect(prohibiciones.length).toBeGreaterThanOrEqual(3)
        for (const t of items.slice(0, 5)) {
            expect(t).toMatch(/^[A-ZÁÉÍÓÚÑ]/)
            expect(t).toMatch(/\.$/)
            expect(t).not.toMatch(/;/)
        }
    })

    test('el Aviso legal y Nosotros indican que hay seguro de responsabilidad civil', async ({ page }) => {
        await page.goto('/aviso-legal', { waitUntil: 'networkidle' })
        await expect(page.getByText('Dispone de seguro de responsabilidad civil profesional')).toBeVisible()
        await page.goto('/nosotros', { waitUntil: 'networkidle' })
        await expect(page.locator('.sx-facts-list')).toContainText('Responsabilidad civil profesional')
    })
})
