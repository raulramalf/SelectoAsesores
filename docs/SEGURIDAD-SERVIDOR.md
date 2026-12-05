# Seguridad del servidor y de producción

Guía operativa para poner (y mantener) la web en IIS/Windows Server. Complementa
`docs/AUDITORIA-SEGURIDAD.md` (hallazgos) y `docs/N8N.md` (webhook).

> Lo marcado **(verificado)** se comprobó con una petición `HEAD` de solo lectura a
> `https://selectoasesores.es` el 3-dic-2026 o con tests/Chromium sobre el código.
> Lo marcado **(a verificar)** necesita acceso al servidor y no se pudo comprobar desde fuera.

## 1. Estado observado en producción (solo lectura)

| Comprobación | Resultado |
|---|---|
| Cabeceras `Strict-Transport-Security`, `Content-Security-Policy`, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy` | **Ausentes** (verificado) |
| `Server: Microsoft-IIS/10.0` y `X-Powered-By: ASP.NET` | **Expuestos** (verificado) |
| `http://selectoasesores.es` | Responde `200`, **sin redirigir a HTTPS** (verificado) |
| `/.env` y `/.git/HEAD` | `404` (verificado; ver nota de la raíz) |
| `/public/build/manifest.json` | `200` (verificado) → **la raíz del sitio es la carpeta del proyecto, no `public/`** |
| `/noticias/n8n` (ruta antigua que llamaba a un método inexistente) | `500` (verificado) |
| Si el 500 muestra trazas (`APP_DEBUG=true`) | **a verificar** (el `HEAD` no devuelve cuerpo; el encargo habla de ~868 KB con trazas de Laravel). Cierre: `APP_DEBUG=false` y desplegar esta rama (la ruta ya no existe como `GET`). |
| CORS: `Access-Control-Allow-Origin: https://www.selectoasesores.es` (GET, OPTIONS) | Lo añade el servidor, no este repositorio. Es razonable (un único origen); no lo ampliéis a `*`. |

Que `/.env` dé `404` hoy no demuestra que esté protegido: con la raíz en la carpeta del proyecto
depende de que alguna regla del servidor lo bloquee. Mover la raíz a `public/` lo elimina de raíz.

## 2. Cabeceras: qué pone cada capa

| Capa | Dónde | Qué pone |
|---|---|---|
| Laravel (respuestas dinámicas) | `app/Http/Middleware/SecurityHeaders.php`, `config/security.php` | CSP con *nonce*, HSTS (solo por HTTPS), `nosniff`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `COOP` |
| Apache (Dinahosting y hostings con `.htaccess`) | `public/.htaccess` | HTTPS y dominio único con `www`, ficheros ocultos bloqueados, `nosniff` y caché de `build/`, sin `X-Powered-By`. Guía: [`DESPLIEGUE-DINAHOSTING.md`](DESPLIEGUE-DINAHOSTING.md) |
| IIS (estáticos y servidor) | `public/web.config` | `nosniff` y caché en `build/`, `images/`, `storage/`; quita `X-Powered-By` y `Server`; HTTPS; bloqueo de rutas internas |
| nginx (Docker) | `docker/nginx/default.conf` | Equivalente al `web.config` |

Variables de entorno (`.env`), todas opcionales:

```dotenv
SECURITY_HEADERS=true            # interruptor general
SECURITY_CSP=true                # CSP
SECURITY_CSP_REPORT_ONLY=false   # true = solo avisa en la consola, no bloquea
SECURITY_HSTS_MAX_AGE=31536000   # 0 = no enviar HSTS
SECURITY_HSTS_SUBDOMAINS=false   # true solo si TODOS los subdominios van por HTTPS
SECURITY_HSTS_PRELOAD=false      # ver 2.2
SECURITY_CSP_SCRIPT_EXTRA=       # orígenes extra (p. ej. si se añade un servicio externo)
SECURITY_CSP_FRAME_EXTRA=
SECURITY_CSP_CONNECT_EXTRA=
```

### 2.1 Política CSP

```
default-src 'self'; script-src 'self' 'nonce-…'; style-src 'self'; img-src 'self' data: blob: https:;
font-src 'self'; connect-src 'self'; frame-src 'none'; object-src 'none'; base-uri 'self';
form-action 'self'; frame-ancestors 'self'; manifest-src 'self'; worker-src 'self'
```

- Sin `unsafe-inline` ni `unsafe-eval`. Los dos scripts en línea que existen (Ziggy `@routes`) y los de
  Vite llevan el *nonce* de la petición.
- Las fuentes (Inter, Instrument Serif) están **autoalojadas**: no hay peticiones a Google Fonts.
- No se carga ningún tercero por defecto (la analítica es propia y sin cookies). La única excepción es **Google Analytics 4**: solo con
  `GOOGLE_ANALYTICS_ID` la CSP admite `*.googletagmanager.com` (scripts) y `*.google-analytics.com`, `*.analytics.google.com` y
  `*.googletagmanager.com` (conexiones), y el script solo se descarga si el visitante acepta el banner (`docs/ANALITICA-GOOGLE.md`). Si algún día se añade otro
  (Trustpilot, mapa…), se amplía con `SECURITY_CSP_*_EXTRA` y se actualizan la política de cookies
  y la de privacidad **antes**.
- `img-src https:` es necesario porque las noticias que llegan por n8n pueden traer una imagen remota. `blob:` permite la vista previa del avatar antes de subirlo (la genera el propio navegador, no es contenido externo).
  Si todas se guardan en local, se puede estrechar a `'self' data:`.
- **Comprobado en Chromium con el Laravel real**: 0 violaciones en páginas públicas, formularios,
  desplegables, calendario y paneles de admin y cliente. Para que fuera así hubo que sacar a CSS la
  barra de progreso de Inertia y tres `onmouseover` en línea. **No añadáis `style="…"` por JS con
  `setAttribute` ni manejadores `onclick="…"` en las plantillas**: la CSP los bloqueará.
- Despliegue prudente: primero `SECURITY_CSP_REPORT_ONLY=true`, navegar por la web con la consola
  abierta y, sin avisos, pasar a `false`.

### 2.2 HSTS

`max-age=31536000` (1 año). `includeSubDomains` y `preload` están **desactivados** a propósito:
`preload` mete el dominio en una lista de los navegadores de la que es lento salir. Actívalo solo si
(a) todo el dominio y sus subdominios van por HTTPS de forma permanente y (b) se decide conscientemente.

## 3. IIS paso a paso

1. **Raíz del sitio = `public/`.** En el Administrador de IIS → el sitio → *Configuración básica* →
   *Ruta de acceso física* → `C:\…\SelectoAsesores\public`. (La regla *Compatibilidad prefijo /public*
   de `web.config` redirige las URLs antiguas `/public/build/…` durante la transición; revisa
   `ASSET_URL` en `.env`: debe estar vacío, las URLs deben ser `/build/…`.)
2. **Requisitos**: módulo *URL Rewrite*, PHP por FastCGI (PHP Manager o registro manual) y el
   `web.config` de esta carpeta. La regla de HTTPS sobra si hay un balanceador que termina TLS delante.
3. **Permisos NTFS mínimos**: el grupo del *Application Pool* (`IIS AppPool\<nombre>`) con *Lectura y
   ejecución* sobre el proyecto y *Modificar* **solo** en `storage\` y `bootstrap\cache\`. Nada de
   escritura en `public\`, `app\`, `vendor\` ni `.env` (solo lectura).
4. **`.env` de producción**:

   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://www.selectoasesores.es
   SESSION_SECURE_COOKIE=true
   SESSION_ENCRYPT=true
   SESSION_SAME_SITE=lax
   N8N_WEBHOOK_TOKEN=<secreto largo y aleatorio, ver docs/N8N.md>
   ```

5. **Caché de Laravel** tras cada despliegue (desde la carpeta del proyecto):

   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   php artisan migrate --force
   php artisan documentos:privatizar   # una sola vez: mueve los documentos antiguos al disco privado
   ```

   Con `config:cache`, `env()` ya no se lee fuera de `config/`: todo lo anterior va por `config()`.
6. **`php.ini`**: `expose_php=Off`, `display_errors=Off`, `log_errors=On`, `error_log` fuera de `public\`,
   `upload_max_filesize=10M`, `post_max_size=12M` (coherente con `maxAllowedContentLength=12582912`
   de `web.config`, con `client_max_body_size 12M` de nginx y con el límite de 10 MB de los documentos).
7. **TLS**: certificado válido y renovación automática; desactivar TLS 1.0/1.1 y suites débiles (con
   IIS Crypto o la política de SChannel). Probar con `https://www.ssllabs.com/ssltest/` (a verificar).
8. **Cola y programador**: con `QUEUE_CONNECTION=database` hace falta un *worker* permanente
   (`php artisan queue:work --tries=3 --max-time=3600`) como servicio con NSSM, y una tarea programada
   cada minuto para `php artisan schedule:run` si se añade algo al scheduler. Sin worker, los correos
   en cola (avisos de solicitud) **no salen**. (a verificar en producción)
9. **Copias de seguridad**: la base de datos y `storage\app\private\` (documentos de clientes). Cifradas,
   fuera del servidor, con prueba de restauración trimestral. (a verificar: qué hay hoy)
10. **Actualizaciones**: mantener PHP en la última versión de parche de su rama (el encargo de auditoría
    cita 8.2.35 / 8.3.36 / 8.4.27 / 8.5.12 o posterior por dos CVE; no verificado por mí), Windows Update,
    y revisar `composer audit` y `npm audit` en cada entrega (CI lo hace).

## 4. Comprobación posterior (solo lectura)

```bash
curl -sI https://selectoasesores.es | grep -iE "strict-transport|content-security|x-frame|x-content-type|referrer|permissions|server|x-powered"
curl -sI http://selectoasesores.es | head -3          # debe ser 301 hacia https
curl -sI https://selectoasesores.es/.env | head -1     # 404
curl -sI https://selectoasesores.es/build/manifest.json | head -1
```

Esperado: todas las cabeceras de la tabla del apartado 2, sin `Server` ni `X-Powered-By`, y
`http://` → `301`.

## 5. Si el HEAD sigue sin mostrar cabeceras tras desplegar

1. ¿Se desplegó esta rama y se ejecutó `php artisan config:cache`? (el middleware es global).
2. ¿Hay `SECURITY_HEADERS=false` en el `.env`?
3. ¿Hay un proxy/CDN delante que reescribe cabeceras?
4. `php artisan about` y `php artisan route:list` en el servidor confirman qué versión corre.
