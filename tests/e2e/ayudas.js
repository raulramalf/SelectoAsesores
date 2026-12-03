import AxeBuilder from '@axe-core/playwright'

export const RUTAS_PUBLICAS = [
    '/', '/servicios', '/nosotros', '/autonomos', '/ecommerce', '/contacto', '/reserva',
    '/test-orden-fiscal', '/aviso-legal', '/politica-de-privacidad', '/politica-de-cookies',
    '/noticias', '/login', '/register', '/forgot-password',
]

export const PANEL_ADMIN = ['/admin', '/admin/clientes', '/admin/citas', '/admin/documentos', '/admin/perfil', '/admin/noticias', '/admin/analisis']
export const PANEL_CLIENTE = ['/dashboard', '/dashboard/citas', '/dashboard/documentos', '/dashboard/perfil', '/dashboard/reserva']

export const PASSWORD = process.env.E2E_PASSWORD || 'Passw0rd!xyz'
export const ADMIN = process.env.E2E_ADMIN_EMAIL || ''
export const CLIENTE = process.env.E2E_CLIENT_EMAIL || ''

export async function entrar(page, email) {
    await page.goto('/login')
    await page.fill('input[type=email]', email)
    await page.fill('input[type=password]', PASSWORD)
    await Promise.all([page.waitForURL((u) => !u.pathname.startsWith('/login')), page.click('button[type=submit]')])
}

/** Resumen legible de las violaciones de axe (vacío = todo bien). */
export async function auditar(page) {
    const r = await new AxeBuilder({ page })
        .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice'])
        .analyze()
    return r.violations.map((v) => `[${v.impact}] ${v.id} (${v.nodes.length}): ${v.help} → ${v.nodes[0]?.target.join(' ')}`)
}

/** Registra violaciones de la CSP y errores de consola mientras se usa la página. */
export function vigilar(page) {
    const problemas = []
    page.on('console', (m) => { if (m.type() === 'error') problemas.push(`consola: ${m.text().slice(0, 160)}`) })
    page.on('pageerror', (e) => problemas.push(`excepción: ${e.message.slice(0, 160)}`))
    page.addInitScript(() => document.addEventListener('securitypolicyviolation', (e) => {
        (window.__csp ||= []).push(`${e.violatedDirective} ${e.blockedURI}`)
    }))
    return {
        problemas,
        async csp() { return page.evaluate(() => window.__csp || []) },
    }
}
