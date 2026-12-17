# Selecto Asesores · web y área de clientes

Web pública y área privada de **Selecto Asesores** (asesoría fiscal y contable para autónomos y pequeños negocios).
Hecha con **Laravel 12 + Inertia + Vue 3 + Vite + Tailwind 4**.

> Esta versión incorpora las mejoras de la *Auditoría web y conversión de Selecto Asesores* (12/11/2026) y el *Aviso legal*.
> El resumen de lo que se ha hecho, y de lo que queda pendiente de una decisión tuya, está en
> [`docs/ACTUALIZACION-AUDITORIA.md`](docs/ACTUALIZACION-AUDITORIA.md).

---

## 1. Qué necesitas en Windows

| Programa | Versión | Para qué | Dónde |
|---|---|---|---|
| **PHP** | **8.4 o superior** | Ejecutar Laravel | <https://windows.php.net/download> (o Laragon) |
| **Composer** | 2.x | Dependencias de PHP | <https://getcomposer.org/download/> |
| **Node.js** | 20 o superior (recomendado LTS) | Compilar el frontend | <https://nodejs.org> |
| **Git** | cualquiera | Descargar el código (opcional si usas el ZIP) | <https://git-scm.com> |

**Opción más cómoda: [Laragon](https://laragon.org) (edición Full).** Incluye PHP, Composer, Node.js y Git ya configurados. Asegúrate de que la versión de PHP activa es la 8.4 o superior (Laragon permite añadir otras versiones de PHP desde su menú). Abre la terminal desde Laragon («Terminal») y los comandos de abajo funcionarán tal cual.

Extensiones de PHP necesarias (casi siempre ya activas): `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `curl`, `zip`, `tokenizer`, `xml`, `ctype`. Para comprobarlo:

```bash
php -v
php -m
```

---

## 2. Descargar la web

**Con Git (recomendado):**

```bash
git clone https://github.com/raulramalf/SelectoAsesores.git
cd SelectoAsesores
git checkout claude/bold-bardeen-t0a0dc
```

> La rama `claude/bold-bardeen-t0a0dc` contiene esta actualización. Cuando la fusiones con `main`, basta con `git clone` y ya.

**Sin Git:** en GitHub, entra en el repositorio, elige la rama `claude/bold-bardeen-t0a0dc`, pulsa **Code → Download ZIP**, descomprime y abre una terminal dentro de la carpeta.

---

## 3. Instalar en local (una sola vez)

### Opción A: automática

Haz doble clic en **`instalar-windows.bat`**. Comprueba los requisitos, crea el `.env`, instala las dependencias, prepara la base de datos SQLite con los usuarios de prueba y compila la web.

### Opción B: a mano (PowerShell o CMD)

```bash
copy .env.example .env
composer install
php artisan key:generate
type nul > database\database.sqlite
php artisan migrate --force
php artisan db:seed --force
npm install
npm run build
```

> En PowerShell, si `npm` da un error de «la ejecución de scripts está deshabilitada», usa CMD o ejecuta una vez
> `Set-ExecutionPolicy -Scope CurrentUser RemoteSigned`.

---

## 4. Arrancar la web en local

### Opción A: automática

Doble clic en **`iniciar-windows.bat`**. Abre <http://127.0.0.1:8000> en tu navegador.

### Opción B: a mano

```bash
php artisan serve
```

Y abre <http://127.0.0.1:8000>.

### Modo desarrollo (si vas a tocar el código)

Necesitas **dos terminales**, una para cada comando:

```bash
php artisan serve
```

```bash
npm run dev
```

> En Windows **no uses `composer run dev`**: lanza a la vez cuatro procesos y uno de ellos (`pail`) necesita una extensión de PHP (`pcntl`) que Windows no tiene.
> Cuando termines, cierra `npm run dev` y, si la web sale en blanco, ejecuta `npm run build` (o borra el fichero `public\hot`).

### Direcciones útiles

| Qué | URL |
|---|---|
| Portada | <http://127.0.0.1:8000/> |
| Autónomos / Ecommerce | `/autonomos` · `/ecommerce` |
| Servicios y precios | `/servicios` |
| Cuéntanos tu caso (reserva) | `/reserva` |
| Test de orden fiscal | `/test-orden-fiscal` |
| Calculadora de autónomo | `/calculadora-autonomos` (solo si `SELECTO_CALCULADORA=true`; entonces aparece en el menú y en «Herramientas gratuitas» de la portada) |
| Aviso legal · privacidad · cookies | `/aviso-legal` · `/politica-de-privacidad` · `/politica-de-cookies` |
| Acceso clientes / asesor | `/login` |
| `sitemap.xml` y `robots.txt` | `/sitemap.xml` · `/robots.txt` |

### Usuarios de prueba (solo en local)

Los crea `php artisan db:seed`:

| Rol | Email | Contraseña |
|---|---|---|
| Asesor | `asesor@selecto.com` | `admin1234` |
| Cliente | `cliente@gmail.com` | `cliente1234` |

**No uses estos usuarios en producción.** Crea los reales desde el panel de asesor y elimina los de prueba.

### Dónde caen los mensajes en local

Con `MAIL_MAILER=log` (valor por defecto) los avisos por email de cada solicitud no se envían: se escriben en `storage/logs/laravel.log`. Las solicitudes quedan guardadas igualmente en la base de datos (tablas `appointments` y `contact_messages`).

---

## 5. Pruebas automáticas

```bash
php artisan test
npm run test:js
```

* `php artisan test` (Pest): SEO (títulos y descripciones únicos), páginas públicas, formularios, calculadora y utilidades; permisos por rol (matriz rol × ruta), webhook de n8n, documentos privados, autenticación y 2FA, cabeceras de seguridad.
* `npm run test:js`: lógica del test de orden fiscal (semáforo, prioridades y acciones) y lectura de los importes de la calculadora (`40.000`, `40.000,50`…).
* `npm run test:e2e` (Playwright + axe, necesita la web en marcha): accesibilidad WCAG 2.2 AA en 41 vistas, CSP sin violaciones y manejo con teclado. Cómo prepararlo, variables y qué cubre cada prueba: [`docs/QA.md`](docs/QA.md).

Todo esto se ejecuta solo en GitHub Actions (`.github/workflows/ci.yml`) en cada *push*.

---

## 6. Cambiar textos, datos y precios

| Qué quieres cambiar | Dónde |
|---|---|
| Teléfono, email, titular, precios, oferta, interruptores | **`config/selecto.php`** (y el fichero `.env`) |
| Title y description de cada página | `app/Support/Seo.php` |
| Textos de portada y landings | `resources/js/Pages/Public/` y `resources/js/Components/Public/` |
| Textos legales | `resources/js/Pages/Public/Legal/` (cambia la fecha con `SELECTO_LEGAL_ACTUALIZADO`) |
| Fotografías de la web (cambiarlas por fotos propias) | `public/images/fotos/` (ver `docs/FOTOGRAFIAS.md`) |
| Colores, tipografías y estilo de la web pública | `resources/css/site.css` (variables al principio del fichero) |
| Parámetros de la calculadora (cuotas, IRPF) | `config/calculadora.php` |
| Preguntas del test de orden fiscal | `resources/js/data/diagnostico.js` (y `npm run test:js`) |

Variables del `.env` que controlan la web (todas opcionales; ver `.env.example`):

| Variable | Efecto |
|---|---|
| `SELECTO_INSTAGRAM`, `SELECTO_LINKEDIN` | Iconos de LinkedIn e Instagram en el pie y en Contacto. Ya apuntan a los perfiles de Selecto Asesores; con `=off` se oculta la red, con una URL se cambia |
| `SELECTO_FUNDADOR_FOTO`, `SELECTO_FUNDADOR_LINKEDIN`, `SELECTO_FUNDADOR_FORMACION` | Foto de Alejandro (por defecto `public/images/alejandro-ramirez-288.webp`), su LinkedIn personal (icono en su perfil, con `=off` se oculta) y formación (solo si es acreditable) |
| `SELECTO_SEGURO`, `SELECTO_SEGURO_ASEGURADORA`, `SELECTO_SEGURO_COBERTURA` | Seguro de responsabilidad civil: nota de texto en el pie (enlaza al Aviso legal) y mención en el Aviso legal y en «Nosotros». La aseguradora y la cobertura territorial se añaden solas cuando las rellenes (no se inventan); `SELECTO_SEGURO=false` lo oculta |
| `SELECTO_OFERTA/PRECIO/PAGO/MESES/HASTA/CONDICIONES` | Tarifa especial para nuevos autónomos: **200 € de pago único**, activa por defecto y «vigente hasta nuevo aviso». Con `SELECTO_OFERTA_HASTA=AAAA-MM-DD` se publica con fecha de fin y se retira sola al pasar; `SELECTO_OFERTA=false` la quita. El antiguo `SELECTO_OFERTA_ACTIVA` ya no se lee. Se anuncia solo en la ventana emergente de la portada |
| `SELECTO_TEST_FISCAL` | Activa/desactiva el test de orden fiscal |
| `SELECTO_CALCULADORA` | Activa la calculadora (en el paquete de Dinahosting va en `true`; `false` la retira) |
| `SELECTO_SUBVENCION` | Muestra u oculta la publicidad de la subvención (logotipos y texto en el pie de todas las páginas y el apartado 08 de la Política de privacidad). Por defecto `true` |
| `SELECTO_CABECERA` | Estilo de la cabecera: `izquierda` (monograma a la izquierda y menú a la derecha; por defecto), `bloque` (monograma en un recuadro propio), `centrada` (monograma en el centro) o `clasica` (monograma con el menú pegado) |
| _(sin variable)_ | La ventana emergente de la portada sale en cuanto se hace scroll, una vez por pestaña, y no a clientes con sesión. Para verla siempre al revisarla, abre `/?popup=1` |
| `SELECTO_AVISOS_EMAIL` | Quién recibe el aviso de cada solicitud nueva |
| `ANALITICA_PROVEEDOR/DOMINIO/SCRIPT` | Analítica sin cookies (Plausible o Umami) |
| `GOOGLE_ADS_ID` / `GOOGLE_ADS_CONVERSIONES` | Google Ads (opcional, necesita `GOOGLE_ANALYTICS_ID`): `AW-XXXXXXXXX` y las etiquetas de conversión `evento=ETIQUETA,…`. Añade la categoría «Publicidad» al banner; la etiqueta solo se carga si el visitante la acepta. Ver `docs/GOOGLE-ADS.md` |
| `GOOGLE_ANALYTICS_ID` | Google Analytics 4 (`G-XXXXXXXXXX`). Con ID aparece el banner de cookies y Google solo se carga tras «Aceptar»; vacío = no hay banner ni Google. Ver `docs/ANALITICA-GOOGLE.md` |

---

## 7. Publicar en el servidor (producción)

> **Hosting de Dinahosting por FTP** (el caso de www.selectoasesores.es): no sigas esta sección, usa la guía
> [`docs/DESPLIEGUE-DINAHOSTING.md`](docs/DESPLIEGUE-DINAHOSTING.md). Un solo comando (`npm run empaquetar:dinahosting`)
> deja lista la carpeta que se sube, con el `.htaccess`, el `.env` de producción y el esquema SQL para phpMyAdmin
> (con base de datos PostgreSQL: `npm run empaquetar:dinahosting:postgres`), y
> `npm run comprobar:dinahosting` verifica antes de subir que no queda nada de entorno local (`localhost`, depuración, SQLite…).
> Lo que sigue describe el despliegue con acceso a consola (IIS, Docker, un servidor propio).

Requisitos del hosting: **PHP 8.4+**, Composer y Node.js (o compilar en tu PC y subir `public/build`), con el **document root apuntando a `public/`**.

1. Sube el código y crea el `.env` de producción a partir de `.env.example` con, como mínimo:

   ```ini
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://www.selectoasesores.es
   MAIL_MAILER=smtp          # y MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS
   SELECTO_CALCULADORA=true  # publicada; con false se retira
   SESSION_SECURE_COOKIE=true
   SESSION_ENCRYPT=true
   N8N_WEBHOOK_TOKEN=<clave larga y aleatoria>   # obligatoria: sin ella el webhook de noticias responde 401
   ```

   **Si usas n8n**, pon la misma clave en la cabecera `Authorization: Bearer …` del nodo HTTP **antes** de subir esta versión ([`docs/N8N.md`](docs/N8N.md)); si no, el flujo deja de publicar noticias.

   `APP_URL` importa: se usa en el *canonical*, el sitemap y el aviso legal.
2. Instala y prepara:

   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan key:generate --force   # solo la primera vez
   php artisan migrate --force
   php artisan documentos:privatizar  # una sola vez: mueve los documentos de clientes antiguos al disco privado
   php artisan storage:link
   npm ci && npm run build            # o sube public/build ya compilado
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
3. Da permisos de escritura a `storage/` y `bootstrap/cache/` (y solo ahí).
4. En IIS, apunta la raíz del sitio a **`public/`** y usa el `public/web.config` incluido (HTTPS, cabeceras, rutas internas bloqueadas). Guía completa, variables de las cabeceras de seguridad (CSP, HSTS) y comprobaciones: [`docs/SEGURIDAD-SERVIDOR.md`](docs/SEGURIDAD-SERVIDOR.md). Prueba la CSP primero con `SECURITY_CSP_REPORT_ONLY=true`.
5. Activa HTTPS (certificado) y comprueba <https://www.selectoasesores.es/sitemap.xml> y `/robots.txt`.
6. Envíate a ti mismo una solicitud desde `/reserva` y comprueba que llega el aviso por email.
7. Registra el sitio en Google Search Console y envía el `sitemap.xml`.

La base de datos por defecto es SQLite (un fichero en `database/`). **MySQL/MariaDB está probado**: las 20 migraciones y toda la batería de Pest pasan sobre MariaDB 10.11 (cambia las variables `DB_*` del `.env`). **PostgreSQL 16 también**: las 20 migraciones y los 210 tests de Pest pasan sobre PostgreSQL (`DB_CONNECTION=pgsql`, puerto 5432), y el paquete de Dinahosting tiene su propio esquema (`database/dinahosting/esquema-postgres.sql`) y comando (`npm run empaquetar:dinahosting:postgres`).

### Docker (opcional)

El repositorio conserva su `docker-compose.yml` (PHP-FPM, Nginx, PostgreSQL, Redis, Node y n8n). La contraseña de la base de datos ya **no está escrita** en el repositorio: define `DB_USERNAME` y `DB_PASSWORD` en el `.env` (el compose se niega a arrancar sin contraseña) y los puertos de la BD, Redis y n8n quedan solo en `127.0.0.1`. La contraseña antigua sigue en el historial de git: si la usaste en algún sitio, cámbiala. El compose y el `nginx` endurecido **no se han ejecutado** en esta actualización.

---

## 8. Antes de publicar: decisiones que son tuyas

Resumen (detalle en [`docs/ACTUALIZACION-AUDITORIA.md`](docs/ACTUALIZACION-AUDITORIA.md)):

* **Calculadora:** revisada el 05/12/2026 (se corrigieron la escala de Andalucía y la deducción del 7 % para elegir el tramo). Está publicada en el paquete de Dinahosting por decisión del titular (`SELECTO_CALCULADORA=true`); conviene comprobar en el BOE, cuando se pueda, el tipo de cotización, la tabla de tramos y el art. 308 LGSS (tabla de `docs/ACTUALIZACION-AUDITORIA.md`). Revisa `config/calculadora.php` **cada enero**: a partir del 1 de enero de 2027 la página avisa por sí sola de que los importes son de 2026. Y cuando se apruebe la rebaja del IRPF andaluz.
* **Textos legales:** la política de privacidad y la de cookies se han redactado a partir de los datos del Aviso legal. Que las revise quien firma los textos legales (plazos de conservación, proveedores, etc.).
* **Foto y titulación** de quien da la cara: añádelas solo si puedes acreditarlas.
* **Tarifa especial para nuevos autónomos:** 200 € de pago único, activa por defecto (se retira con `SELECTO_OFERTA=false`). La auditoría recomienda que toda oferta tenga fecha de fin: cuando la conozcas, ponla en `SELECTO_OFERTA_HASTA`. No hay precio tachado ni «plazas limitadas».
* **Precios de empresas (200 €) y particulares (30 €):** se han mantenido los que ya figuraban en la web. Confírmalos.
* **Redes sociales:** no se enseñan hasta que haya una URL real.
* **Analítica:** o bien Plausible/Umami (sin cookies, no requiere banner; rellena `ANALITICA_*`), o bien Google Analytics 4 con banner de cookies (`GOOGLE_ANALYTICS_ID`; Google solo se carga si el visitante acepta). Guía de Google: [`docs/ANALITICA-GOOGLE.md`](docs/ANALITICA-GOOGLE.md).
* **Google (buscador):** sitemap, robots, icono, nombre del sitio y enlaces adicionales: [`docs/GOOGLE-BUSCADOR.md`](docs/GOOGLE-BUSCADOR.md).
* **Google Ads (anuncios):** etiqueta de conversiones con consentimiento («Publicidad» en el banner) y cómo montar la campaña: [`docs/GOOGLE-ADS.md`](docs/GOOGLE-ADS.md).
* **Legal, RGPD y fiscal (revisión de diciembre de 2026):** hallazgos con su norma y evidencia, lo que ya está bien, lo que falta fuera de la web y el orden recomendado en [`docs/AUDITORIA-LEGAL.md`](docs/AUDITORIA-LEGAL.md). Las que más cuentan: domicilio completo en el Aviso legal, fecha de fin de la tarifa especial, si eres sujeto obligado en prevención del blanqueo.
* **Seguridad y accesibilidad (auditoría de diciembre de 2026):** hallazgos, lista de despliegue, decisiones pendientes y lo que queda **a verificar** en el servidor en [`docs/AUDITORIA-SEGURIDAD.md`](docs/AUDITORIA-SEGURIDAD.md). Las que más cuentan: domicilio completo en el Aviso legal, códigos de recuperación del 2FA (no existen) y copias de seguridad.

---

## 9. Solución de problemas (Windows)

| Síntoma | Qué hacer |
|---|---|
| `composer install` dice que PHP no cumple el requisito | Necesitas PHP 8.4+. Comprueba con `php -v` que no usa otra instalación antigua (`where php`). |
| `could not find driver` | Activa `pdo_sqlite` y `sqlite3` en `php.ini` (quita el `;` de `extension=pdo_sqlite` y `extension=sqlite3`). |
| La web sale en blanco o «Vite manifest not found» | Ejecuta `npm run build`. Si existe `public\hot`, bórralo. |
| `The stream or file "storage/logs/laravel.log" could not be opened` | Revisa los permisos de `storage` y `bootstrap\cache`. |
| El puerto 8000 está ocupado | `php artisan serve --port=8001` |
| `npm` bloqueado en PowerShell | Usa CMD, o `Set-ExecutionPolicy -Scope CurrentUser RemoteSigned`. |
| Cambié `.env` y no se nota | `php artisan config:clear` |
| `composer run dev` falla | Es normal en Windows (ver sección 4): usa dos terminales. |

---

## 10. Estructura relevante

```
app/Support/Seo.php            Title, description, canonical y sitemap de cada página
app/Support/Leads.php          Motivos del formulario y validación «teléfono o email»
app/Services/CalculadoraAutonomo.php   Cálculo de cuota, IRPF y neto (sin dependencias del framework)
app/Http/Controllers/          Públicos, recursos (test/calculadora), reserva, contacto, SEO
config/selecto.php             Datos del negocio, precios, oferta e interruptores (fuente única)
config/calculadora.php         Parámetros de la calculadora y estado de verificación
resources/js/Pages/Public/     Páginas de la web (portada, landings, recursos, textos legales)
resources/js/Components/Public Piezas reutilizables (cabecera de página, foto, asistente «Cuéntanos tu caso», FAQ, perfil…)
resources/js/Components/Desplegable.vue   Lista desplegable propia (sustituye al select nativo)
resources/js/Components/Calendario.vue    Selector de día propio (sustituye al calendario nativo)
public/images/financiacion/    Logotipos de la subvención (pie y Política de privacidad)
resources/js/Layouts/PublicLayout.vue   Cabecera, menú, pie y botón de WhatsApp
resources/css/site.css         Sistema de diseño de la web pública (prefijo sx-)
public/images/fotos/           Fotografías en WebP (ver docs/FOTOGRAFIAS.md)
resources/js/analytics.js      Eventos de analítica (sin datos personales) y carga de Google Analytics tras el consentimiento
resources/js/lib/consentimiento.js  Decisión de cookies (12 meses) que gobierna el banner
resources/js/data/diagnostico.js   Preguntas y puntuación del test de orden fiscal
app/Http/Middleware/SecurityHeaders.php   Cabeceras de seguridad y CSP con nonce (config/security.php)
app/Policies/DocumentPolicy.php   Quién puede descargar cada documento de cliente (disco privado «documentos»)
public/web.config              IIS: HTTPS, rutas internas bloqueadas, cabeceras y caché de estáticos
tests/                         Pest (PHP), node:test (JavaScript) y tests/e2e (Playwright + axe)
docs/ACTUALIZACION-AUDITORIA.md    Qué se hizo según la auditoría y qué queda pendiente
docs/FOTOGRAFIAS.md               Origen, licencia y cómo sustituir las fotografías
docs/AUDITORIA-SEGURIDAD.md       Hallazgos de seguridad y accesibilidad, lista de despliegue y decisiones
docs/SEGURIDAD-SERVIDOR.md        IIS/Windows Server: cabeceras, TLS, cola, copias y comprobaciones
docs/N8N.md                       Contrato del webhook de noticias y la clave
docs/QA.md                        Cómo ejecutar Pest, tests JS y Playwright; qué cubre la CI
```

---

*Contenido informativo: los resultados del test y de la calculadora son orientativos y no sustituyen el análisis de un caso concreto.*
