# Auditoría de seguridad, accesibilidad y QA · Selecto Asesores

Fecha: 3-dic-2026 · Rama: `claude/bold-bardeen-t0a0dc` · Alcance: código del repositorio + comprobaciones
**de solo lectura** (`HEAD`) sobre `https://selectoasesores.es`.

> **Cómo leer este documento.** Cada afirmación lleva una etiqueta:
> **verificada** = comprobada por mí con un test, el navegador (Chromium) o una petición de solo lectura;
> **a verificar** = necesita acceso al servidor, a n8n o una decisión de la titular y no se pudo comprobar desde aquí.
> No se ha tocado producción, no se ha desplegado nada y no se ha hecho ninguna prueba activa contra el dominio real
> (las pruebas de abuso, límites y CSP se hicieron en local).

## 0. Resumen

| | Antes | Después (en esta rama) |
|---|---|---|
| Rutas que cualquiera podía usar para escribir/borrar datos | 1 (webhook de n8n) | 0 |
| Documentos de clientes accesibles sin sesión si se conocía la URL | Sí (disco `public`) | No (disco privado + Policy) |
| Cabeceras de seguridad / CSP | Ninguna | CSP con *nonce*, HSTS, nosniff, X-Frame-Options, Referrer-Policy, Permissions-Policy, COOP |
| `npm audit` | 17 (2 críticas, 11 altas) | 0 |
| `composer audit` (lock) | 79 avisos en 12 paquetes | 2 (paquete **de desarrollo**, inalcanzable en producción) |
| axe-core WCAG 2.2 AA | 12 vistas de acceso/paneles con fallos + fallos en la web pública | 0 violaciones en 41 vistas |
| Tests | 5 de Breeze rotos, sin tests de seguridad | Pest 173 · Vitest 10 · Playwright 67 |

**Lo que tienes que hacer tú antes o al desplegar** está en el apartado 5; lo más urgente (P0): configurar
`N8N_WEBHOOK_TOKEN` **y** la cabecera en n8n a la vez, y ejecutar `php artisan documentos:privatizar`.

## 1. Discrepancia de rama (importante)

El encargo describe `origin/claude/magical-meitner-rlmgcu` (con `/blog`, `Promopopup`, Trustpilot, webhook ya protegido
y `php ^8.2`). Esta rama es otra línea de trabajo (`/noticias`, solicitudes con aviso por email, páginas legales,
`php ^8.4`). Por eso:

- Lo relativo a **blog, Promopopup y Trustpilot no aplica a esta rama** (no existen aquí: se retiraron antes).
- **Producción sirve hoy el código de la otra rama** (el encargo cita `Promopopup`). Todo lo que sigue se corrige en esta
  rama y **surte efecto cuando se despliegue**. Hasta entonces, las cabeceras, el webhook y los documentos de producción
  están como se observó.
- El encargo pide trabajar en `claude/magical-meitner-rlmgcu`; esta sesión solo permite subir a `claude/bold-bardeen-t0a0dc`. No se ha tocado la otra.

## 2. Hallazgos

Severidad: **P0** crítico (arreglar antes de publicar) · **P1** alto · **P2** medio · **P3** bajo/mejora.
La puntuación CVSS 3.1 es **orientativa** (calculada a mano, sin contexto de negocio). «Esfuerzo»: S ≤ 2 h · M ≤ 1 día · L > 1 día.
Cada hallazgo es **un commit**; el número es el del commit para `git show`.

| ID | Sev. · CVSS | Hallazgo | Dónde (rama actual) | Commit | Prueba | Esfuerzo |
|---|---|---|---|---|---|---|
| SEC-01 | **P0** · 8.2 | Webhook de n8n sin autenticación ni CSRF: un anónimo creaba, **sobrescribía y despublicaba** noticias (`updateOrCreate` por slug) e inyectaba `javascript:` en el enlace «Leer original» | `app/Http/Controllers/NewsController.php:36-41`, `routes/web.php:51`, `routes/api.php:6` | `ebf3c384` | `tests/Feature/N8nWebhookTest.php` | M |
| SEC-02 | **P0** · 7.5 | Documentos de clientes en el disco `public`, servidos por `/storage/documentos/…` a cualquiera con la URL | `Admin/DocumentController.php:26`, `DocumentController.php:20-24`, `DocumentPolicy` | `3dd0516a` | `DocumentosPrivadosTest.php` | M |
| SEC-03 | **P1** · 6.6 | 2FA sin límite de intentos (6 cifras), códigos reutilizables, error 500 sin sesión; el asesor sin 2FA acababa en un 403; recuperar contraseña revelaba qué emails existen; el registro daba 500 tras crear la cuenta | `TwoFactorController.php`, `routes/auth.php:17-32`, `routes/web.php` (ruta `dashboard`) | `bd9545f9` | `AutenticacionTest.php` | M |
| SEC-04 | **P1** · 6.5 | Un asesor podía borrar a un administrador, a otro asesor o a sí mismo desde `/admin/clientes/{id}` | `Admin/UserController.php` | `bd9545f9` | `AutenticacionTest.php` | S |
| SEC-05 | **P1** · 5.3 | `POST /contacto`, `/reserva`, `/recursos/lead` y `/register` sin límite ni filtro antispam: se podía llenar la BD y la bandeja de avisos | `AppServiceProvider.php:38-47`, `Middleware/Antispam.php`, `routes/web.php:26-34` | `9d913f9e` | `FormulariosCaptacionTest.php` | M |
| SEC-06 | **P1** · 5.0 | Desactivar el 2FA con solo la sesión abierta; citas creadas por el equipo con destinatario y hora sin validar | `routes/auth.php:72` (`password.confirm`) | `23a0a8a0` | `AutenticacionTest.php` | S |
| SEC-07 | **P2** · 3.1 | QR del 2FA inyectado con `v-html` | `Pages/Admin/Perfil.vue`, `Pages/Client/Profile.vue` | `83297f03` | revisión + CSP en Chromium | S |
| SEC-08 | **P2** · 5.5 | `docker-compose.yml` con usuario/contraseña de PostgreSQL versionados y todos los puertos (BD, Redis, n8n sin login, Vite) abiertos a la red | `docker-compose.yml` | `e2e4a910` | revisión | S |
| SEC-09 | **P1** · 4.3 | Sin cabeceras de seguridad ni CSP (**verificado en producción** con `HEAD`) | `Middleware/SecurityHeaders.php`, `config/security.php`, `bootstrap/app.php:17` | `5b2d5525` | `CabecerasSeguridadTest.php` + Playwright (0 violaciones CSP) | L |
| SEC-10 | **P1** · 5.3 | IIS: `Server`/`X-Powered-By` expuestos, HTTP sin redirigir a HTTPS, raíz del sitio = carpeta del proyecto (`/public/build/manifest.json` responde 200) | `public/web.config`, `docker/nginx/default.conf`, `docs/SEGURIDAD-SERVIDOR.md` | `1db9d754` | **a verificar** en el servidor (la config no se ha ejecutado en IIS/nginx) | M |
| SEC-11 | **P2** · 3.7 | Contraseñas: 8 caracteres sin más requisitos en el perfil, otra política en el registro | `AppServiceProvider.php:33`, `ProfileController.php` | `2eb1e203` | tests de registro/perfil | S |
| SEC-12 | **P2** · 4.3 | Un cliente recibía 404 o 403 según existiera el id (`/admin/noticias/{id}`): delata qué registros existen; reserva del cliente con 500 si no hay asesores | `bootstrap/app.php` (prioridad), `Client/DashboardController.php` | `ebbf9dcb` | `MatrizAccesoTest.php` (24 rutas × 4 perfiles) | S |
| SEC-13 | **P2** · varía | `npm audit`: 17 vulnerabilidades (2 críticas, 11 altas) | `package-lock.json` | `d2ff18cc` | `npm audit` = 0; build, Vitest y e2e repetidos | S |
| SEC-14 | **P1** · varía | `composer.lock` con Laravel 12.53.0 y 79 avisos (1 crítico de `TokenGuard`, 3 altos, inyección SQL en la gramática de PostgreSQL…) | `composer.lock` | `4e7316ef` | Pest completo sobre Laravel 12.75.0 | S |
| A11Y-01 | **P1** | Web pública: sin «Saltar al contenido», menú móvil sin foco/Esc, enlaces solo por color, errores de formulario no anunciados | `PublicLayout.vue`, `site.css`, `Contact.vue`… | `a64c5328` | `tests/e2e/accesibilidad.spec.js`, `teclado.spec.js` | M |
| A11Y-02 | **P1** | Pantallas de acceso (restos de Breeze, en inglés, contraste 1.36:1) y paneles (etiquetas, contraste, modales sin rol de diálogo); causa raíz de que las utilidades de Tailwind no se aplicaran | `layout.css`, `GuestLayout.vue`, `Pages/Auth/*`, `lib/dialogo.js` | `07a2d100` | axe + diálogos en Playwright | L |
| A11Y-03 | **P2** | Los 3 gráficos Chart.js del panel de análisis (`<canvas>`) no tenían alternativa textual (WCAG 1.1.1) | `resources/js/Pages/Admin/Analisis.vue` | `bf30fe83` | axe + comprobación de `aria-label` en Chromium | S |
| QA-01 | **P2** | Sin pruebas de navegador ni CI | `tests/e2e/`, `.github/workflows/ci.yml`, `playwright.config.js` | `65024383` | `npm run test:e2e` | M |

### Detalle de los P0 y P1 principales

**SEC-01 · Webhook de n8n** — *verificada* en el código y con tests.
- *PoC (solo local):* `curl -X POST http://localhost/noticias/n8n -d '{"titulo":"X","url":"javascript:alert(1)"}'` creaba o machacaba la noticia `x`.
- *Parche:* clave `N8N_WEBHOOK_TOKEN` (`Authorization: Bearer …` o `X-Webhook-Token`) comparada con `hash_equals`; sin clave configurada responde `401` (queda cerrado por defecto);
  validación (`titulo` obligatorio, `url` e `imagen` solo `http/https`, longitudes); idempotente (no modifica ni despublica); 60 peticiones/min por IP; la ruta `GET /noticias/n8n` que daba 500 ahora redirige.
- *Contrato de n8n:* misma URL (`/noticias/n8n`), mismo JSON y mismas claves; **solo se añade la cabecera**. Detalle y migración en [`docs/N8N.md`](N8N.md).
- *Pendiente (tuyo):* poner la clave en el `.env` y en n8n **a la vez**. HMAC con marca de tiempo contra repeticiones: no se implementa; el webhook solo crea noticias **pendientes de aprobación humana** y un título repetido no hace nada, así que una repetición no tiene efecto. Se puede añadir si n8n lo permite (a decidir).

**SEC-02 · Documentos** — *verificada* en el código y con tests; en producción **a verificar** (no se ha pedido ningún documento real).
- *PoC (solo local):* subir un documento como asesor y abrir su URL `/storage/documentos/<fichero>` sin sesión devolvía el archivo.
- *Parche:* disco privado `documentos` (`storage/app/private`), ruta autorizada `documentos.descargar` + `DocumentPolicy` (cliente propietario, asesor o admin; el resto 403, el invitado va al login), `nosniff` + `no-store`, tipo comprobado por contenido, solo clientes como destinatarios. `php artisan documentos:privatizar` migra los antiguos.
- *Pendiente:* ejecutar el comando una vez en el servidor y **retirar** la regla/enlace que servía `public/storage/documentos` si existiera. Los avatares siguen en el disco público a propósito (solo `jpg/jpeg/png/webp`, máx. 2 MB, sin SVG).

**SEC-03/04/06 · Autenticación** — *verificadas* con tests. 5 fallos de 2FA por usuario bloquean 15 min (el límite es por usuario, no por sesión); un código solo vale una vez; recuperar contraseña responde igual exista o no el email; solo se borran clientes; desactivar 2FA pide la contraseña (`password.confirm`).

**SEC-09/10 · Cabeceras y servidor** — Laravel pone las cabeceras en las respuestas dinámicas y `web.config`/nginx en los estáticos (reparto en [`SEGURIDAD-SERVIDOR.md`](SEGURIDAD-SERVIDOR.md)). La CSP (`script-src 'self' 'nonce-…'`, sin `unsafe-inline`/`unsafe-eval`) se comprobó **en Chromium contra el Laravel real**: 0 violaciones. Despliegue prudente: primero `SECURITY_CSP_REPORT_ONLY=true`.

## 3. Las 9 pistas del encargo

| # | Pista | Veredicto | Evidencia / cierre |
|---|---|---|---|
| 1 | Producción sin cabeceras de seguridad; `Server` y `X-Powered-By` expuestos | **Confirmada** (verificada con `HEAD`; además `http://` responde 200 sin redirigir) | SEC-09 y SEC-10. Surte efecto al desplegar. |
| 2 | Posible `APP_DEBUG=true` (500 de ~868 KB con trazas en `GET /noticias/n8n`) | **Parcial.** El 500 en esa ruta está **confirmado** con `HEAD`; la causa (método `show()` inexistente) está **confirmada** en el código y corregida. Que el 500 muestre trazas (`APP_DEBUG=true`) es **a verificar**: un `HEAD` no devuelve cuerpo y no se ha hecho `GET` para no provocar el error. | Cierre: `APP_DEBUG=false` en el `.env` y desplegar. En esta rama la ruta ya no falla. |
| 3 | Documentos de clientes en el disco `public` | **Confirmada** en el código (subida al disco `public`, descarga por URL directa sin autenticación; el `DocumentController` de cliente no autorizaba nada). No comprobado en producción. | SEC-02 |
| 4 | Formularios públicos sin límites; contacto sin correo; sin consentimiento | **Parcial.** En esta rama el contacto **sí envía aviso** (`AvisoSolicitud`) y guarda `consent_at`; faltaban límites y antispam (**confirmado**) y `register` no tenía `throttle`. | SEC-05 (límite por IP, honeypot `website` + tiempo mínimo `_ts`, sin terceros ni captcha). **No se guarda la versión de la política ni la IP** del consentimiento: decisión tuya (ver 5.3). |
| 5 | Credenciales de BD en `docker-compose.yml` | **Confirmada** (estaban versionadas, y los puertos abiertos a la red) | SEC-08. La contraseña antigua sigue en el historial de git: **cámbiala** si se usó en algún sitio. |
| 6 | Autorización: sin Policies, posibles IDOR; citas de invitados al primer asesor/admin | **Parcial.** No hay IDOR de cliente a cliente (las rutas `/dashboard/*` filtran por usuario y las `/admin/*` exigen rol; se fija en `MatrizAccesoTest.php`). Sí había: descarga sin control (SEC-02), borrado de cuentas del equipo (SEC-04) y fuga de existencia por 404/403 (SEC-12). Las citas de invitados siguen asignándose al primer asesor/admin (`AppointmentController.php:56-58`): **sin cambiar** (decisión de negocio, ver 5.3). | SEC-02/04/12; `DocumentPolicy` creada. Decisión explícita: el equipo (asesor/admin) ve a **todos** los clientes. |
| 7 | `v-html` con el QR del 2FA | **Confirmada** en el código; el origen es un SVG generado en el servidor (no entrada de usuario), riesgo bajo. | SEC-07 (ahora `<img src="data:image/svg+xml…">`; un SVG en `<img>` no ejecuta scripts). |
| 8 | Aviso legal sin datos; cookies solo técnicas mientras se cargan Google Fonts y Trustpilot | **Parcial / no aplica.** En esta rama el Aviso legal ya incluye titular y NIF (de tu documento, desde `config/selecto.php`); el **domicilio es solo «Sevilla, España»**: complétalo tú (no lo invento). Google Fonts está **autoalojado** y **no hay Trustpilot**: la política «solo cookies técnicas» es coherente (comprobado: 0 peticiones a terceros, CSP `connect-src 'self'`). En producción, con el otro código, **a verificar**. | Textos legales: que los revise quien los firma. |
| 9 | `npm audit`: 17 vulnerabilidades | **Confirmada**, **todas en `devDependencies`**. Las de `vite`/`esbuild`/`postcss`/`picomatch`/`concurrently` solo afectan a la máquina que compila; las de `vue` y `axios` acaban en el JS que reciben los visitantes. | SEC-13: 0 vulnerabilidades. |

## 4. Matriz de acceso (verificada, `tests/Feature/MatrizAccesoTest.php`)

24 rutas × 4 perfiles; invitado → `/login`, rol incorrecto → `403`, rol correcto → sin error.

| Zona | Invitado | Cliente | Asesor | Admin |
|---|---|---|---|---|
| Web pública, `/noticias`, `/reserva`, `/contacto`, `/login`, `sitemap.xml`, `robots.txt` | ✔ | ✔ | ✔ | ✔ |
| `/dashboard`, `/dashboard/{citas,documentos,perfil,reserva}` | → login | ✔ (solo lo suyo) | 403 | 403 |
| `/admin`, `/admin/{analisis,citas,documentos,perfil,noticias,clientes}` y sus acciones | → login | 403 | ✔ | ✔ |
| Descarga de un documento | → login | solo si es suyo | ✔ | ✔ |
| `POST /noticias/n8n` · `/api/webhooks/n8n/noticias` | solo con la clave (si no, 401) | — | — | — |

Decisión que dejo escrita (y fijada en un test para que cambiarla sea deliberado): **un asesor ve a todos los clientes**.
Si el despacho crece y cada asesor debe ver solo los suyos, hay que añadir `advisor_id` al filtro de `Admin\UserController`/`DocumentController`.

## 5. Lista de despliegue y decisiones

### 5.1 Antes de subir (en este orden)

1. **n8n y clave:** genera `N8N_WEBHOOK_TOKEN`, ponlo en el `.env` y, **a la vez**, añade `Authorization: Bearer …` en el nodo HTTP de n8n ([`N8N.md`](N8N.md)). Si no, el flujo deja de publicar.
2. `composer install --no-dev --optimize-autoloader` en una máquina con **PHP 8.4** (el lock lo exige; en la sesión de pruebas solo había 8.3).
3. `php artisan migrate --force` y **`php artisan documentos:privatizar`** (una vez).
4. `.env`: `APP_ENV=production`, **`APP_DEBUG=false`**, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, `DB_PASSWORD` si usas Docker (y cambia la antigua).
5. `php artisan config:cache && php artisan route:cache && php artisan view:cache`.
6. **Raíz de IIS en `public/`** (así `.env`, `vendor/`, `storage/` no son alcanzables) y usar `public/web.config`. Quitar `ASSET_URL` si apunta a `/public`. Guía: [`SEGURIDAD-SERVIDOR.md`](SEGURIDAD-SERVIDOR.md).
7. CSP: arranca con `SECURITY_CSP_REPORT_ONLY=true`, recorre la web con la consola abierta y, sin avisos, quítalo.
8. Comprobación posterior con `curl -sI` (comandos en `SEGURIDAD-SERVIDOR.md`, apartado 4).

### 5.2 **A verificar** en el servidor (no se pudo desde fuera)

- Versión real de PHP (el encargo pide 8.2.35 / 8.3.36 / 8.4.27 / 8.5.12 o posterior por dos CVE; **no lo he verificado**).
- Si `APP_DEBUG` está activo (pista 2) y si `.env` está protegido hoy (responde 404, pero con la raíz en la carpeta del proyecto eso depende de una regla del servidor).
- TLS (protocolos y cifrados), `expose_php=Off`, `display_errors=Off`, permisos NTFS mínimos.
- **Worker de cola** (`QUEUE_CONNECTION=database`): sin él los avisos por email en cola no salen. NSSM o Task Scheduler.
- **Copias de seguridad** de la BD y de `storage/app/private` (qué hay hoy, dónde y si se ha probado restaurar).
- Que el CORS `Access-Control-Allow-Origin: https://www.selectoasesores.es` que añade el servidor no se amplíe a `*`.

### 5.3 Decisiones tuyas (no las he tomado por ti)

| Tema | Situación | Opción por defecto |
|---|---|---|
| ~~Registro abierto~~ | **Cerrado (diciembre de 2026).** `/register` ya no existe (404): las cuentas de cliente solo las crea el asesor o el administrador desde el panel (`POST /admin/clientes`, con la misma política de contraseña que el resto del sitio). | Nada que hacer. |
| Consentimiento RGPD | Se guarda `consent_at` (contacto y solicitudes). No se guardan versión de la política ni IP. | Es minimización de datos: añade la versión de la política si necesitas acreditarla; la IP, solo si hay motivo. |
| Códigos de recuperación 2FA | No existen: si pierdes el móvil, solo un administrador puede resetearlo. | Añadirlos (esfuerzo M). |
| Asesores ven todos los clientes | Decisión actual, fijada en test. | Revisar si el equipo crece. |
| Citas de invitados | Se asignan al primer asesor/admin. | Repartir o asignar manualmente. |
| Domicilio en el Aviso legal | Solo «Sevilla, España». | Completar con el domicilio real (LSSI art. 10). |
| Retención | `contact_messages`, `appointments` y documentos sin plazo de borrado automático. | Definir plazos (la política de privacidad ya menciona plazos: que coincidan). |
| HSTS `preload` | Desactivado (`SECURITY_HSTS_PRELOAD=false`): es difícil salir de esa lista. | Solo si todo el dominio y subdominios irán siempre por HTTPS. |
| `laravel/sanctum` y `spatie/laravel-permission` | Instalados pero **sin uso** en `app/` (el rol es una columna). | Quitarlos (`composer remove …`) en una máquina con PHP 8.4; no lo hice para no tocar `composer.json`/lock sin poder ejecutar `composer` con PHP 8.4. |
| `symfony/yaml` 8.0.15 | 2 avisos de `composer audit`, **solo desarrollo** (no se instala con `--no-dev`). | Actualizar cuando salga la 8.1.x compatible. |

### 5.4 RGPD / LOPDGDD / LSSI-CE (notas, no asesoramiento jurídico)

- **Terceros:** la web no carga ninguno (fuentes autoalojadas, sin Trustpilot, analítica propia sin cookies y **apagada** hasta configurar `ANALITICA_*`). Si se añade alguno, actualizar **antes** la política de cookies y la de privacidad y ampliar la CSP (`SECURITY_CSP_*_EXTRA`).
- **Encargados del tratamiento** a listar en la política: hosting, n8n (si trata datos), proveedor de correo.
- **Documentos de clientes:** ahora con acceso por Policy y fuera de la raíz pública; el borrado elimina también el fichero del disco privado.
- **Derechos** (acceso, supresión…): respuesta en un mes (la política ya lo dice). No hay procedimiento automático de supresión: se hace a mano desde el panel.
- **Secreto profesional:** el asesor accede a todos los documentos; que conste en el contrato del equipo.

## 6. Accesibilidad (WCAG 2.2 AA)

**Verificada** con axe-core (reglas `wcag2a`, `wcag2aa`, `wcag21aa`, `wcag22aa`) en Chromium sobre **41 vistas**
(web pública en escritorio y móvil, menú móvil abierto, acceso, panel de cliente y de administración): **0 violaciones**;
antes, 12 vistas de acceso y paneles con fallos y varios en la pública (ver A11Y-01/02).

| Criterio | Qué se hizo |
|---|---|
| 2.4.1 Saltar bloques, 2.4.7 foco visible | «Saltar al contenido» y `<main id=contenido>`; `:focus-visible` consistente |
| 1.4.1 Uso del color | Enlaces dentro de texto subrayados (el blanco sobre el gris del párrafo no llegaba a 3:1) |
| 1.4.3 / 1.4.11 Contraste | Panel: `--text-dim` sube a `#8d9cb6` (de 4.4:1 a ≥ 4.5:1); acceso: etiquetas de 1.36:1 a contraste legible; **se mantiene la paleta** (oro `#e2cbae` y azules) |
| 1.4.13 Contenido al pasar el cursor | Paneles de Servicios/Herramientas descartables con Esc |
| 2.1.1/2.1.2 Teclado | Menú móvil con foco, Esc y `main`/pie inertes; 6 modales como `role=dialog`/`alertdialog` con trampa de foco, Esc y devolución del foco |
| 3.3.1/3.3.3 Errores | `aria-required`, `aria-invalid`, `aria-describedby`, `role=alert` y foco en el primer campo con error |
| 4.1.2 Nombre, función, valor | 23 etiquetas asociadas, botón de avisos con nombre, campo 2FA con etiqueta |
| Idioma, estructura | `lang="es"`, `h1` por página, jerarquía de títulos corregida, pantallas de Breeze traducidas |
| Movimiento | `prefers-reduced-motion` desactiva el *smooth scroll*; no hay vídeo ni *autoplay* |

**Revisión manual pendiente** (axe detecta ~⅓ de los problemas): lector de pantalla (NVDA/VoiceOver) sobre el asistente «Cuéntanos tu caso», el calendario propio y los desplegables personalizados; zoom 200 % y reflujo a 320 px; tamaño de objetivo 2.5.8 en los chips de los paneles; comprobar con un lector de pantalla las alternativas de los gráficos.
**Gráficos Chart.js** (`Admin/Analisis.vue`, 3 `<canvas>`): eran imágenes mudas para un lector de pantalla (axe no lo marca). Ahora llevan `role="img"` y un `aria-label` con los mismos datos que se dibujan (A11Y-03). Las dos series del gráfico de citas (completadas/canceladas) se distinguen en pantalla por el color y la leyenda; para quien no ve el color, la alternativa textual da las cifras.

**Ley 11/2023** (accesibilidad de productos y servicios, transposición del Acta Europea de Accesibilidad): afecta, entre otros, a los servicios de comercio electrónico; la norma prevé una excepción para las **microempresas que prestan servicios**, pero no he podido confirmar aquí que Selecto Asesores la cumpla ni cómo afecta a una web con reserva de citas en línea: **a verificar** con quien firme los textos legales (no es consejo jurídico). Si se publica una **declaración de accesibilidad**, debería incluir: estado de conformidad (parcial hasta completar la revisión manual), contenidos no accesibles conocidos, fecha de la última evaluación y método (axe + revisión manual), un canal de contacto para comunicar problemas y el procedimiento de reclamación. No la he publicado: no puedo afirmar una conformidad completa sin la revisión manual.

## 7. Límites de esta auditoría

- Sandbox con **PHP 8.3** (el repositorio exige 8.4): los tests Pest se ejecutaron sobre una copia con `php ^8.3` y su propio lock; el CI (PHP 8.4) es la confirmación definitiva. `composer.json` del repositorio no se ha tocado.
- `web.config` y `default.conf` de nginx **no se han ejecutado** en IIS/nginx (solo revisados). Probarlos en un entorno de pruebas antes de producción.
- Producción: solo `HEAD`. Nada de `GET` a rutas que provoquen errores, ni fuerza bruta, ni fuzzing, ni carga.
- No se han probado MySQL/PostgreSQL (solo SQLite en pruebas); el único punto sensible a PostgreSQL era el aviso de Laravel de SEC-14.
- Pruebas de carga (k6): no se hicieron.
