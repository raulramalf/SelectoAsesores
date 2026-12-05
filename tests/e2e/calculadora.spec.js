import { test, expect } from '@playwright/test'

// La calculadora está apagada por defecto en producción (SELECTO_CALCULADORA=false): si está apagada, se omite.
test.describe('calculadora de autónomo: importes a la española', () => {
    test.beforeEach(async ({ page, request }) => {
        const respuesta = await request.get('/calculadora-autonomos')
        test.skip(respuesta.status() === 404, 'La calculadora está apagada en este entorno')
        await page.addInitScript(() => sessionStorage.setItem('sx_popup_visto', '1'))
        await page.goto('/calculadora-autonomos', { waitUntil: 'networkidle' })
    })

    async function calcula(page, ingresos, gastos) {
        await page.fill('#calc-ingresos', ingresos)
        await page.fill('#calc-gastos', gastos)
        await page.click('button.calc-submit')
    }

    test('«10.000» se lee como diez mil euros, no como diez', async ({ page }) => {
        await calcula(page, '40.000', '10.000')
        const resultado = page.locator('.calc-result')
        await expect(resultado.locator('.calc-result__big')).toHaveText('1.715 €')
        await expect(resultado).toContainText('General 6')
        await expect(resultado).toContainText('401,47')
    })

    test('da el mismo resultado escribiendo 40000, 40.000 o 40.000,00', async ({ page }) => {
        const resultados = []
        for (const escrito of ['40000', '40.000', '40.000,00']) {
            await calcula(page, escrito, '10000')
            await expect(page.locator('.calc-result__big')).toBeVisible()
            resultados.push(await page.locator('.calc-result__big').innerText())
        }
        expect(new Set(resultados).size).toBe(1)
    })

    test('los puntos de miles aparecen solos mientras se escribe', async ({ page }) => {
        const campo = page.locator('#calc-gastos')
        await campo.click()
        await page.keyboard.type('1234567')
        await expect(campo).toHaveValue('1.234.567')
    })

    test('no deja escribir letras', async ({ page }) => {
        const campo = page.locator('#calc-ingresos')
        await campo.click()
        await page.keyboard.type('diez mil')
        await expect(campo).toHaveValue('')
        await page.keyboard.type('4a0b0€0')
        await expect(campo).toHaveValue('4.000')
    })

    test('escribir en medio de la cifra mantiene el cursor en su sitio', async ({ page }) => {
        const campo = page.locator('#calc-ingresos')
        await campo.click()
        await page.keyboard.type('123456')
        await expect(campo).toHaveValue('123.456')
        for (let i = 0; i < 3; i++) await page.keyboard.press('ArrowLeft')
        await page.keyboard.type('90')
        await expect(campo).toHaveValue('12.390.456')
    })

    test('admite billones y trillones, y no deja pasar de mil billones de euros', async ({ page }) => {
        const campo = page.locator('#calc-gastos')
        await campo.click()
        await page.keyboard.type('3000000000000')
        await expect(campo).toHaveValue('3.000.000.000.000')
        await campo.fill('')
        await page.keyboard.type('1000000000000000')
        await expect(campo).toHaveValue('1.000.000.000.000.000')
        await page.keyboard.type('0')
        await expect(campo).toHaveValue('1.000.000.000.000.000')
        await page.keyboard.type('9')
        await expect(campo).toHaveValue('1.000.000.000.000.000')
    })

    test('con cifras enormes todo cabe en pantalla, también en un móvil estrecho', async ({ page }) => {
        await page.setViewportSize({ width: 320, height: 700 })
        await page.click('#calc-ingresos')
        await page.keyboard.type('1000000000000000')
        await page.click('#calc-gastos')
        await page.keyboard.type('123456789012345')
        await page.click('button.calc-submit')
        await expect(page.locator('.calc-result__big')).toBeVisible()
        const sobra = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)
        expect(sobra).toBeLessThanOrEqual(0)
    })

    test('un campo vacío pide el dato con el mensaje de siempre', async ({ page }) => {
        await calcula(page, '40000', '')
        await expect(page.locator('.form-error')).toContainText('Indica tus gastos deducibles anuales')
        await expect(page.locator('.calc-result')).toHaveCount(0)
    })
})
