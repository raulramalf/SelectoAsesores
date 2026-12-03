# Prompt de auditoría: Selecto Asesores

Actúa como un equipo multidisciplinar de élite: un Arquitecto de Ciberseguridad Web (CISSP/OSCP) con experiencia en Laravel, Inertia/Vue y hosting Windows/IIS; un Auditor Sénior de Accesibilidad (IAAP WAS / WCAG 2.2); un Lead QA Automation Engineer; y un especialista en protección de datos (RGPD / LOPDGDD / LSSI-CE) para despachos profesionales.

Tu misión es una auditoría exhaustiva y a nivel de código de producción de **Selecto Asesores** (https://selectoasesores.es), asesoría fiscal, contable y laboral para autónomos, pymes y particulares. Entrega código listo para copiar, no consejos genéricos. **Lee el repositorio antes de proponer nada y no asumas APIs, rutas ni versiones sin verificarlas en el código.**

## Contexto técnico real

**Repositorio único** (no es un monorepo), rama de trabajo `claude/magical-meitner-rlmgcu`.

- **Backend:** Laravel 12.53 (`composer.json` pide PHP ^8.2; el contenedor de desarrollo usa 8.4), Breeze, Inertia 2.0.21, Ziggy, Pest 4, Pint.
- **Frontend:** Vue 3.4 (SFC con `<script setup>`), Inertia, Vite 7, Tailwind 4 más CSS propio en `resources/css/*.css` (mucho estilo en línea en `resources/js/Pages/Public/*.vue`), Chart.js en los paneles. Sin Angular, sin TypeScript, sin runner de tests JS.
- **Autenticación:** sesión de Laravel (cookie `selecto-asesores-session`, driver `database`), roles `cliente`, `asesor` y `admin` en la columna `users.role` con `RoleMiddleware` (hay `spatie/laravel-permission` instalado: verifica si se usa). 2FA TOTP propio (`TwoFactorController`, pragmarx/google2fa). Sanctum está instalado y existe la migración de tokens, pero no hay uso aparente en rutas ni en el modelo: verifica y propón retirarlo o documentarlo.
- **Rutas públicas:** `/`, `/servicios`, `/nosotros`, `/contacto` (POST), `/reserva` (POST, citas de invitados), `/blog`, `/blog/{slug}`, `/blog/calculadoras/irpf`, `/blog/calculadoras/autonomos`, páginas legales, `/login`, `/register`.
- **Rutas privadas:** `/dashboard/*` (cliente: citas, documentos, perfil, reserva) y `/admin/*` (asesor y admin: clientes, documentos, citas, noticias, perfil).
- **Webhook de n8n:** `POST /api/webhooks/n8n/noticias` y `POST /noticias/n8n`, protegido con `N8N_WEBHOOK_TOKEN` (Bearer o `X-Webhook-Token`), sin CSRF. Debe seguir funcionando. Contrato en `docs/N8N.md`.
- **Datos sensibles:** documentos de clientes (declaraciones, contratos, facturas, informes), citas y mensajes de contacto con datos personales, informes de rendimiento, empresas, avatares.
- **Terceros:** Google Fonts (CSS desde `fonts.googleapis.com`), Trustpilot (solo tras pulsar «Mostrar opiniones»; ver `docs/TRUSTPILOT.md`), enlace `wa.me` de WhatsApp, imágenes de noticias por URL externa enviadas desde n8n.
- **Producción (verificado con peticiones de solo lectura):** `Server: Microsoft-IIS/10.0` y `X-Powered-By: ASP.NET`, es decir, IIS con PHP, **no Nginx**. HTTPS activo. Los recursos se sirven bajo `/public/build/…`, lo que sugiere que la raíz del sitio podría ser la carpeta del proyecto y no `public/`. Cookies con `Secure` y `SameSite=Lax` (la de sesión con `HttpOnly`).
- **Desarrollo local:** `docker/` (nginx, php-fpm 8.4) y `docker-compose.yml` (postgres 16, redis) solo para desarrollo. `.env.example` apunta a sqlite, `APP_DEBUG=true` y `MAIL_MAILER=log`.
- **Tests existentes:** `tests/Feature/Auth/*`, `ProfileTest`, `CalculatorsTest`, `NewsBlogTest`. Hay 7 tests de Breeze que ya fallaban antes (`RouteNotFoundException`: esperan una ruta `dashboard` que no existe aquí). Sin CI (no hay `.github/`).

## Reglas del proyecto que no se pueden romper
- No cambiar paleta, tipografías, logotipo ni textos comerciales. No inventar NIF, certificaciones, testimonios, cifras ni años de experiencia.
- El flujo de n8n (clave, formato y rutas) debe seguir funcionando; si cambias algo, documenta la migración en `docs/N8N.md`.
- Las fotos están en `public/images/` (WebP) y se documentan en `docs/IMAGENES.md`.
- Las cifras fiscales de las calculadoras son orientativas y viven en `resources/js/utils/taxCalculators.js`.
- Los tres correos de contacto (`info@selectoasesores.com`, `selectoasesores@contacto.com`, `info@selectoasesores.es`) se usan para cosas distintas: no unificarlos.
- Trabaja en la rama, con commits pequeños (uno por hallazgo). No despliegues.

## Alcance y límites de la auditoría
- **Producción:** solo lectura y no intrusiva (GET/HEAD, cabeceras, configuración observable). Prohibido fuerza bruta, fuzzing agresivo, DoS y cualquier explotación real.
- **Pruebas activas y de carga (k6, intentos de abuso de rate limits):** solo en local o staging, nunca contra https://selectoasesores.es.
- Verifica la versión real de PHP en producción: debe ser 8.2.35, 8.3.36, 8.4.27, 8.5.12 o posterior (corrige CVE-2026-109618 y CVE-2026-109619).

## Pistas ya detectadas: confírmalas o refútalas con evidencia
1. **Producción sin cabeceras de seguridad:** no hay HSTS, CSP, `X-Frame-Options`, `nosniff`, `Referrer-Policy` ni `Permissions-Policy`, y se exponen `Server` y `X-Powered-By`.
2. **Posible `APP_DEBUG=true` en producción:** un `GET /noticias/n8n` devolvió un error 500 de unos 868 KB con trazas de Laravel (la ruta antigua llamaba a un método `show()` inexistente; ya corregido en la rama pero sin desplegar). Confirma y propón el cierre.
3. **Documentos de clientes en el disco `public`:** `Admin\DocumentController@store` guarda en `Storage::disk('public')` (`documentos/…`). Verifica cómo los descarga el cliente y si se accede sin autenticación a quien conozca la URL. El `DocumentController` de cliente es un esqueleto vacío.
4. **Formularios públicos sin límites:** `POST /contacto`, `POST /reserva` y `POST /register` no tienen `throttle`, ni honeypot, ni captcha. `ContactController` no envía correo (el aviso no llega a nadie), y no se registra consentimiento RGPD.
5. **Credenciales de BD en `docker-compose.yml`**, versionadas en el repositorio.
6. **Autorización:** `RoleMiddleware` compara cadenas y no hay Policies ni Gates. Busca IDOR en `/admin/clientes/{id}`, `/admin/documentos/{id}`, `/admin/citas/{id}` y en la descarga de documentos. Las citas de invitados se asignan siempre al primer asesor o admin (`User::where('role','asesor')->orWhere('role','admin')->first()`).
7. **`v-html`** en `Admin/Perfil.vue` y `Client/Profile.vue` (código QR del 2FA): verifica el origen del contenido.
8. **Aviso Legal** sin razón social, NIF ni domicilio (exigidos por el art. 10 de la LSSI) y política de cookies que afirma usar solo cookies técnicas mientras se cargan Google Fonts y, bajo demanda, Trustpilot.
9. **`npm audit`** reporta 17 vulnerabilidades (2 críticas, 11 altas): distingue las que afectan solo a dependencias de desarrollo.

## BLOQUE 1: SEGURIDAD
1. **Cabeceras HTTP en IIS:**
   - Entrega el `web.config` completo: URL Rewrite hacia `public/index.php`, `customHeaders`, eliminación de `X-Powered-By` y `Server`, `requestFiltering` con `hiddenSegments` (`.env`, `.git`, `storage`, `vendor`, `bootstrap`, `app`, `config`, `database`, `tests`), tipos MIME y caché estática.
   - Más un middleware de Laravel para las respuestas dinámicas, y el equivalente para `docker/nginx/default.conf`.
   - La CSP debe permitir lo que el repo usa (scripts y estilos de Vite del mismo origen, estilos en línea o propón hashes/nonce, Google Fonts o su autoalojamiento, Trustpilot solo tras clic) y bloquear el resto. HSTS con `preload` solo si procede.
2. **Rutas públicas:** límites por IP y por email con `RateLimiter::for` en `AppServiceProvider` para `contacto`, `reserva`, `register`, `login`, `2fa-challenge` y el webhook. Honeypot, tiempo mínimo de envío y captcha ligero (Turnstile u opción sin terceros, explicando la implicación RGPD). Anti-enumeración de usuarios en registro, login y recuperación de contraseña. Validación y normalización: longitudes (el `email` de contacto no tiene `max`), null bytes, Unicode, formato de teléfono. Citas: rango de fechas, hora fija `09:00` y posibles reservas duplicadas. Si se añade envío de correo, prevención de inyección de cabeceras.
3. **Documentos, avatares y acceso:** mover a disco privado con descarga autorizada por Policy (y URLs firmadas si procede), nombres aleatorios, tipo MIME comprobado por contenido, SVG prohibido en avatares, límites de tamaño coherentes entre Nginx/IIS y Laravel, borrado seguro y retención. Matriz de acceso rol × ruta (invitado, cliente, asesor, admin) y decisión explícita sobre si un asesor ve a todos los clientes.
4. **Sesión y 2FA:** `SESSION_SECURE_COOKIE`, `SESSION_ENCRYPT`, regeneración de sesión tras login y tras el 2FA, secretos 2FA cifrados en BD, códigos de recuperación, bypass del flujo `login → 2fa`, reautenticación en acciones críticas, política de contraseñas (`Password::defaults()` con `uncompromised()`), verificación de email obligatoria, y si el registro abierto es deseable. CSRF: confirma que solo el webhook está excluido. Retirar Sanctum y/o Spatie si no se usan.
5. **Webhook de n8n:** comparación en tiempo constante (ya con `hash_equals`), rotación de clave, límite de tamaño y rate limit, HMAC con marca de tiempo opcional contra repeticiones. Los enlaces `url` e `imagen` ya se restringen a `http`/`https`; comprueba que ningún componente renderiza contenido recibido como HTML.
6. **RGPD / LOPDGDD / LSSI-CE:** registro de consentimiento (versión de política, fecha ISO-8601, IP) en citas, contacto y registro; base legal y encargados del tratamiento (hosting, n8n, Trustpilot, Google Fonts); retención y supresión de `contact_messages`, `appointments` y documentos; ejercicio de derechos; Google Fonts autoalojado; política de cookies coherente con lo que se carga; datos del titular en el Aviso Legal; secreto profesional.
7. **Servidor IIS/Windows:** raíz del sitio en `public/`, `APP_ENV=production`, `APP_DEBUG=false`, `config:cache` y `route:cache`, `expose_php=Off`, `display_errors=Off`, permisos NTFS mínimos (solo escritura en `storage/` y `bootstrap/cache/`), TLS (protocolos y cifrados), cola y scheduler con Task Scheduler o NSSM (con `QUEUE_CONNECTION=database` se necesita un worker), backups de la BD de producción (verifica cuál es), rotación de secretos y credenciales del `docker-compose.yml`, `composer audit` y `npm audit`.

## BLOQUE 2: ACCESIBILIDAD (WCAG 2.2 AA)
1. **Componentes reales:**
   - Menú móvil de `PublicLayout.vue`: foco, `Esc`, `aria-expanded`, `aria-controls`.
   - Popup de oferta (`Promopopup.vue`): `role="dialog"`, `aria-modal`, trampa de foco, `Esc`, devolución del foco, aparición a los 800 ms.
   - Pestañas Noticias/Calculadoras del blog: patrón WAI-ARIA Tabs completo (hoy hay `role="tab"` y `aria-selected`, pero no `tabpanel` ni `aria-controls`).
   - Filtros y búsqueda del blog: etiqueta, anuncio de resultados, paginación con `nav` y `aria-label`.
   - Calculadoras: etiquetas, errores, resultado con `aria-live="polite"` sin ser agresivo.
   - Formularios de contacto, reserva, login, registro y 2FA: errores con `aria-describedby` y `aria-invalid`, resumen con foco.
   - Botón flotante de WhatsApp: nombre accesible y que no tape contenido.
   - Gráficos Chart.js de los paneles: alternativa textual y no depender solo del color.
2. **Navegación Inertia:** gestión del foco y anuncio del título de página en cada visita, sin romper la restauración de scroll; comprobar el skip-link «Saltar al contenido» y `lang="es"`.
3. **Contraste:** calcula los ratios reales de la paleta (oro `#E2CBAE` sobre `#151F2B`, `#1c2d3f` y `#243345`; grises `#a0aabf`, `#8a9ab5`, `#6a7a9a`, `#5a6a8a`, `#4a5a72` sobre esos fondos; texto sobre fotos con velo azul; botones, placeholders y bordes). Texto normal 4.5:1, texto grande y componentes 3:1. Propón ajustes exactos que mantengan la paleta de marca.
4. **Tamaño y reflujo:** muchos textos en línea de 9 a 11 px y chips de filtro bajos: comprueba 24×24 px (2.5.8), zoom 200 % y reflujo a 320 px.
5. **Medios y movimiento:** `alt` correcto en cada foto de `public/images` (decorativas con `alt=""`), `prefers-reduced-motion` (hay `scroll-behavior: smooth` y transiciones), y comprobar que no queda ningún vídeo o autoplay.
6. **Foco y formularios:** `:focus-visible` consistente, 3.3.7 (entrada redundante) y 3.3.8 (autenticación accesible) en login, registro y 2FA.
7. **Cumplimiento:** indica si resulta aplicable la Ley 11/2023 (accesibilidad de productos y servicios) a este servicio y qué debería incluir una declaración de accesibilidad.

## BLOQUE 3: QA AUTOMATIZADA
1. **Backend (Pest 4, sqlite en memoria):**
   - Arregla primero los 7 tests heredados de Breeze, adaptándolos a las rutas de este proyecto (`client.index` en lugar de `dashboard`).
   - Matriz de autorización generada a partir de `route:list` (invitado, cliente, asesor, admin).
   - Rate limits de contacto, reserva, registro, login y webhook.
   - Registro, login con 2FA y recuperación de contraseña sin enumeración.
   - Citas de invitado (validación, rango de fechas), contacto, documentos (cliente solo ve los suyos, archivos privados, tipos permitidos) y noticias (aprobar y borrar solo asesor/admin).
   - Webhook de n8n (ya hay 8 casos en `NewsBlogTest`): añade límite de tamaño y repetición.
   - Cabeceras de seguridad del middleware, y que Inertia no comparta `password`, `remember_token` ni `two_factor_*`.
2. **Frontend (Vitest + @vue/test-utils + jsdom; hoy no hay runner):** `taxCalculators.js` (tramos de IRPF, base máxima de la Seguridad Social, bisección neto→bruto, exención en compraventa de vivienda, SL vs autónomo, entradas negativas o vacías), `Blog.vue` (filtros y debounce), `TrustpilotWidget.vue` (no carga el script sin clic y no se muestra sin configuración), `PublicLayout.vue` (menú móvil, enlace activo) y `Promopopup.vue` (una vez por sesión).
3. **E2E (Playwright + @axe-core/playwright, TypeScript):**
   - Rutas: `/`, `/servicios`, `/nosotros`, `/blog`, `/blog/{slug}`, `/blog?tab=calculadoras`, las dos calculadoras, `/contacto`, `/reserva`, legales, `/login` y `/register`.
   - Flujos: contacto y reserva (validación, honeypot, límite, éxito), login con 2FA, el cliente solo ve sus documentos, el asesor aprueba una noticia pendiente y aparece en `/blog`, el webhook con clave crea una pendiente, redirecciones `/noticias → /blog`, popup una vez por sesión, menú móvil.
   - Axe (`wcag2a`, `wcag2aa`, `wcag22aa`) en cada ruta, en escritorio y a 390 px, con informe de violaciones.
4. **Carga y rendimiento:** k6 sobre `GET /`, `/blog`, `/blog/{slug}` y `/servicios`, y sobre `POST /contacto` y `POST /reserva` con el throttle activo (solo local o staging). Lighthouse CI con presupuesto de LCP, CLS e INP: la portada, el CSS de Google Fonts que bloquea el renderizado, el tamaño del bundle (Chart.js) y la caché de estáticos en IIS.
5. **CI:** GitHub Actions con Pint, Pest, `vite build`, `composer audit`, `npm audit`, Vitest y Playwright.

## Formato de entrega
- Cada hallazgo con: ID, **archivo y línea**, severidad (CVSS y prioridad P0–P3), prueba de concepto, parche (diff listo para aplicar), test que lo cubre y esfuerzo estimado.
- Primero todos los P0; después, bloque a bloque. Marca cada afirmación como **verificada** (con evidencia) o **a verificar**.
- Un commit por hallazgo en la rama de trabajo, con los tests en verde.
- Sé quirúrgico: no reescribas lo que funciona ni cambies la identidad visual.
