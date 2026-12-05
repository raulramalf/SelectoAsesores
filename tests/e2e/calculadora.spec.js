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

    test('si no es un número, lo dice sin enviar nada al servidor', async ({ page }) => {
        let envios = 0
        page.on('request', (r) => r.url().includes('/calcular') && envios++)
        await calcula(page, '40000', 'diez mil')
        await expect(page.locator('.form-error')).toContainText('Escribe solo números')
        expect(envios).toBe(0)
        await expect(page.locator('.calc-result')).toHaveCount(0)
    })

    test('un importe absurdo da un mensaje claro y no el texto técnico', async ({ page }) => {
        await calcula(page, '40000', '6.000.000')
        const error = page.locator('.form-error')
        await expect(error).toContainText('Los gastos no pueden superar los 5.000.000 €')
        await expect(error).not.toContainText('El campo gastos')
    })
})
