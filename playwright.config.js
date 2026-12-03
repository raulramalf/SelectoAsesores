// Pruebas de extremo a extremo (navegador real): accesibilidad con axe-core, cabeceras/CSP y teclado.
//
// Cómo ejecutarlas en local (ver docs/QA.md):
//   1) php artisan migrate  y  npm run build            (la CSP se comprueba con los recursos compilados)
//   2) php artisan serve                                  (http://127.0.0.1:8000)
//   3) npx playwright install chromium                    (solo la primera vez)
//   4) npm run test:e2e
// Para probar también los paneles, crea un usuario de cada rol y exporta
// E2E_ADMIN_EMAIL, E2E_CLIENT_EMAIL y E2E_PASSWORD (la CI lo hace sola; ver .github/workflows/ci.yml).
import { defineConfig } from '@playwright/test'

export default defineConfig({
    testDir: './tests/e2e',
    timeout: 60_000,
    expect: { timeout: 10_000 },
    fullyParallel: false,
    workers: 1,
    retries: process.env.CI ? 1 : 0,
    reporter: process.env.CI ? [['list'], ['html', { open: 'never' }]] : 'list',
    use: {
        baseURL: process.env.E2E_BASE_URL || 'http://127.0.0.1:8000',
        trace: 'off',
        locale: 'es-ES',
    },
    // Si el entorno define un Chromium propio (p. ej. el de un contenedor), se usa tal cual.
    ...(process.env.E2E_CHROMIUM ? { projects: [{ name: 'chromium', use: { launchOptions: { executablePath: process.env.E2E_CHROMIUM } } }] } : {}),
})
