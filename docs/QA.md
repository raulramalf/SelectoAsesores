# Pruebas automáticas (QA)

Tres capas. Las tres se ejecutan solas en cada *push* y *pull request* con GitHub Actions
([`.github/workflows/ci.yml`](../.github/workflows/ci.yml)) y se pueden lanzar en tu PC.

| Capa | Herramienta | Qué comprueba | Comando |
|---|---|---|---|
| PHP | Pest | Rutas y permisos (matriz rol × ruta), webhook de n8n, documentos privados, autenticación y 2FA, formularios y antispam, cabeceras, SEO, calculadora | `php artisan test` |
| JavaScript | `node --test` | Lógica del test de orden fiscal (semáforo, prioridades, acciones) y lectura de importes de la calculadora | `npm run test:js` |
| Navegador | Playwright + axe-core | WCAG 2.2 AA en 41 vistas, CSP sin violaciones, teclado y diálogos | `npm run test:e2e` |

Además, la CI ejecuta `composer audit --locked --no-dev` y `npm audit --audit-level=high`
(falla si aparece algo de producción o una vulnerabilidad alta/crítica).

## 1. Pest (PHP)

Requiere PHP 8.4 (el repositorio lo exige) y `npm run build` hecho una vez, porque algunos tests pintan
la página completa con los recursos compilados.

```bash
composer install
cp .env.example .env && php artisan key:generate
npm ci && npm run build
php artisan test
```

Los tests usan SQLite en memoria; no tocan tu base de datos. Ficheros que conviene conocer:

| Fichero | Qué fija |
|---|---|
| `tests/Feature/MatrizAccesoTest.php` | 24 rutas × 4 perfiles (invitado, cliente, asesor, admin) y que un cliente solo ve lo suyo. **Si cambias quién puede ver qué, cambia este test a propósito.** |
| `tests/Feature/N8nWebhookTest.php` | Clave obligatoria, validación, idempotencia, límite. Es el contrato de [`N8N.md`](N8N.md). |
| `tests/Feature/DocumentosPrivadosTest.php` | Descarga solo para el propietario, el equipo y nadie más; subida; migración al disco privado. |
| `tests/Feature/AutenticacionTest.php` | Límite del 2FA, un solo uso del código, recuperar contraseña sin revelar emails, borrado de cuentas. |
| `tests/Feature/CabecerasSeguridadTest.php` | Cabeceras y CSP con *nonce* en respuestas HTML y JSON. |
| `tests/Feature/FormulariosCaptacionTest.php` | Límite por IP y antispam (campo trampa y tiempo mínimo). |

## 2. Pruebas de navegador (Playwright + axe)

Usan un Chromium real contra la web en marcha.

```bash
# una sola vez
npx playwright install chromium

# preparar y arrancar la web (en otra terminal déjala abierta)
cp .env.example .env && php artisan key:generate
php artisan migrate
npm run build
php artisan serve                 # http://127.0.0.1:8000
```

Sin usuarios, se prueba solo la web pública y las pantallas de acceso:

```bash
npm run test:e2e
```

Para probar también los **paneles**, crea un usuario de administración y otro de cliente y dile a las pruebas cuáles son
(en PowerShell: `$env:E2E_ADMIN_EMAIL="…"`; en Bash: `export …`):

```bash
php artisan tinker --execute='foreach ([["admin","admin@e2e.test"],["cliente","cliente@e2e.test"]] as [$rol,$email]) { \App\Models\User::forceCreate(["name"=>ucfirst($rol),"email"=>$email,"password"=>bcrypt("Passw0rd!xyz"),"role"=>$rol,"email_verified_at"=>now()]); }'
export E2E_ADMIN_EMAIL=admin@e2e.test E2E_CLIENT_EMAIL=cliente@e2e.test E2E_PASSWORD='Passw0rd!xyz'
npm run test:e2e
```

> Usa una base de datos de pruebas, **no la de producción**: estas pruebas inician sesión.
> Los usuarios del ejemplo solo existen en tu entorno local o en la CI.

| Variable | Para qué |
|---|---|
| `E2E_BASE_URL` | Dirección de la web (por defecto `http://127.0.0.1:8000`) |
| `E2E_ADMIN_EMAIL`, `E2E_CLIENT_EMAIL`, `E2E_PASSWORD` | Usuarios de prueba; sin ellas, las pruebas de paneles se **omiten** |
| `E2E_BASE_URL_GA` | Dirección de un segundo servidor **con** `GOOGLE_ANALYTICS_ID=G-TEST123456` (p. ej. `php artisan serve --port=8001`); sin ella se omiten las pruebas del banner de cookies |
| `E2E_BASE_URL_ADS` | Dirección de un tercer servidor con `GOOGLE_ANALYTICS_ID=G-TEST123456`, `GOOGLE_ADS_ID=AW-123456789` y `GOOGLE_ADS_CONVERSIONES="form_submit=AbC123xyz-1,phone_click=Ph0ne-Label2"` (p. ej. `--port=8002`); sin ella se omiten las pruebas de `tests/e2e/ads.spec.js` (banner con «Analítica» y «Publicidad») |
| `E2E_CHROMIUM` | Ruta de un Chromium ya instalado (contenedores), si no quieres que Playwright descargue el suyo |

Qué hay en `tests/e2e/`:

| Fichero | Qué comprueba |
|---|---|
| `accesibilidad.spec.js` | axe-core (WCAG 2.0/2.1/2.2 A y AA + buenas prácticas) en 14 páginas públicas × escritorio y móvil, el menú móvil abierto y 12 vistas de panel |
| `seguridad.spec.js` | Cabeceras y CSP con *nonce*; **ninguna violación de la CSP ni error de consola** al navegar; un invitado no entra en los paneles |
| `teclado.spec.js` | «Saltar al contenido», panel de Servicios con Esc, menú móvil (foco, `aria-expanded`, Esc), errores del formulario de contacto, diálogos de administración (foco atrapado, Esc, devolución del foco) y la ventana emergente de la portada (a los ~2 s o al bajar, oferta de 200 €, `?popup=1`, una vez por sesión, no para clientes con sesión) |
| `cookies.spec.js` | Banner de cookies y Google Analytics 4 (con Google **simulado**, sin tráfico real): antes de decidir no hay ninguna petición, cookie ni script de Google; «Aceptar» y «Rechazar» idénticos; rechazar no carga nada nunca; aceptar carga `gtag.js` sin bloqueos de la CSP, sin publicidad y con una visita por página (sin parámetros ajenos a la campaña); retirar el consentimiento borra `_ga…`; el login y los paneles no cargan Google; foco y Esc; política de cookies y de privacidad; axe y maquetación en escritorio, móvil y 320 px |

**Alcance de axe.** Detecta alrededor de un tercio de los problemas de accesibilidad. Que pase no sustituye
una revisión con lector de pantalla (NVDA, VoiceOver), zoom al 200 % y reflujo a 320 px: ver
[`AUDITORIA-SEGURIDAD.md`](AUDITORIA-SEGURIDAD.md#6-accesibilidad-wcag-22-aa).

### Cuando falla la CSP

Un error del tipo `securitypolicyviolation … script-src-elem` significa que algo intenta ejecutar código o estilos
en línea. Reglas del proyecto: **nada de `style="…"` puesto con `setAttribute` desde JavaScript ni de `onclick="…"`
en las plantillas**; usa clases CSS y `addEventListener`. Un servicio externo nuevo (analítica, mapa…) hay que
declararlo en `SECURITY_CSP_*_EXTRA` y en la política de cookies **antes** de activarlo.

## 3. Integración continua

`.github/workflows/ci.yml` tiene tres trabajos independientes:

| Trabajo | Pasos |
|---|---|
| `php` | PHP 8.4, `composer install`, `composer audit --locked --no-dev`, `npm run build`, Pest |
| `node` | `npm ci`, `npm audit --audit-level=high`, `npm run test:js`, `npm run build` |
| `e2e` | PHP 8.4 + Node 22, migraciones sobre SQLite, dos usuarios de prueba, `php artisan serve` y `npx playwright test`; si falla, sube el informe y el registro del servidor como *artifact* (7 días) |

Si el trabajo `php` falla por `composer audit`, hay un aviso nuevo en una dependencia de producción: actualiza esa
dependencia (`composer update vendor/paquete`) y vuelve a lanzar. El aviso conocido de `symfony/yaml` es de
desarrollo (no se instala con `--no-dev`) y no entra en esta comprobación.

## 4. Resultado de la última ejecución local

Ejecutado el 5-dic-2026 en un entorno con **PHP 8.3** (el repositorio pide 8.4), sobre una copia con `php ^8.3`:

| Capa | Resultado |
|---|---|
| Pest (SQLite) | 196 tests, 1068 aserciones, todos correctos |
| Pest (MariaDB 10.11) | 187 correctos (migraciones incluidas); los 8 nuevos (seeder, purga de solicitudes, Aviso legal) usan solo Eloquent y no dependen del motor |
| `npm run test:js` | 19 correctos |
| Playwright + axe | 73 correctos (con los dos usuarios de prueba) |
| `npm audit` | 0 vulnerabilidades |
| `composer audit` | 2 avisos de `symfony/yaml` (solo desarrollo) |

La confirmación definitiva en PHP 8.4 la da la primera ejecución de la CI.

## 5. Qué no cubre

- **Rendimiento y carga:** no hay pruebas de carga (k6 u otras). Si se hacen, solo contra un entorno de pruebas, nunca contra producción.
- **Servidor real:** `public/web.config` (IIS) y `docker/nginx/default.conf` no se ejecutan en estas pruebas. `public/.htaccess` y el paquete de Dinahosting se probaron en un Apache de pruebas (redirecciones, ficheros bloqueados, HTTPS, inicio de sesión, avatar), **no** en el servidor de Dinahosting: sigue la lista de comprobaciones de [`DESPLIEGUE-DINAHOSTING.md`](DESPLIEGUE-DINAHOSTING.md#7-comprobar-que-todo-funciona). Compruébalos con los `curl -I` de [`SEGURIDAD-SERVIDOR.md`](SEGURIDAD-SERVIDOR.md#4-comprobación-posterior-solo-lectura) tras desplegar.
- **Correo real, n8n real y copias de seguridad:** se prueban con `MAIL_MAILER=log` y peticiones simuladas; hay que verificarlos en el servidor.
- **Otros navegadores:** solo Chromium. Firefox y Safari quedan para una revisión manual.
