# Publicar la web en Dinahosting (por FTP)

Guía para subir Selecto Asesores a un hosting de Dinahosting **solo con FTP/SFTP y la herramienta web de la base de datos**
(phpMyAdmin si es MySQL; la de PostgreSQL si es PostgreSQL), sin necesidad de consola.
El proyecto genera por ti la carpeta lista para subir: no tienes que decidir qué copiar.

> **¿MySQL o PostgreSQL?** Sirven las dos. Mira qué tipo de base de datos creaste en el panel: la guía es la misma salvo
> cuatro puntos, que van marcados con **🐘 PostgreSQL** (el comando para generar el paquete, el fichero SQL, el comando del
> usuario administrador y un requisito del PHP del hosting). Si no marcas nada, entiendes MySQL.

> **Qué está comprobado y qué no.** El paquete se ha probado en un servidor **Apache real** con PHP, **MariaDB 10.11**
> (las 20 migraciones, el importador SQL y toda la batería de pruebas), HTTPS, inicio de sesión, subida de avatar y las
> reglas de `.htaccess`. Con **PostgreSQL 16** se han comprobado las 20 migraciones, la importación de `esquema-postgres.sql`
> sobre una base vacía, el alta del administrador con el SQL que genera `usuario:crear --motor=pgsql` y toda la batería de
> pruebas (Pest). Lo que **no** he podido ver es el panel ni el servidor de Dinahosting: los datos que dependen de
> ellos (servidor de la base de datos, herramienta web para importar, servidor SMTP, si puedes crear carpetas al lado de `www`) están marcados con **«Confírmalo»**
> y la lista de comprobaciones del [paso 7](#7-comprobar-que-todo-funciona) detecta cualquier diferencia.

Lo que sí consta en la ayuda de Dinahosting: la carpeta pública es **`www`**; la versión de PHP se cambia en el panel
(**Hosting → Servidor → PHP → Versión PHP**) y **PHP 8.4 está disponible**; phpMyAdmin viene instalado (**Hosting → Bases
de datos**); el FTP y el SFTP se activan en la sección FTP; hay consola SSH en los hostings Linux; y para enviar correo
con autenticación se usa el usuario y la contraseña de una cuenta de correo del hosting. Fuentes:
[FTP](https://dinahosting.com/ayuda/ftp/), [PHP 8.4](https://dinahosting.com/blog/nuevo-php-8-4/),
[correo con PHP](https://dinahosting.com/ayuda/como-puedo-enviar-correos-con-php/),
[tareas programadas](https://dinahosting.com/ayuda/tareas-programadas-linux/).

## Resumen

| # | Dónde | Qué |
|---|---|---|
| 1 | Panel de Dinahosting | PHP 8.4, base de datos (MySQL o PostgreSQL), cuenta de correo, datos de FTP |
| 2 | Tu PC | `npm run empaquetar:dinahosting` (🐘 `…:postgres`) → carpeta `dinahosting-paquete/` |
| 3 | phpMyAdmin / herramienta de PostgreSQL | Importar `esquema-mysql.sql` (🐘 `esquema-postgres.sql`) |
| 4 | Tu PC + herramienta de la base de datos | Crear tu usuario administrador |
| 5 | Tu PC | Rellenar `laravel/.env` |
| 6 | FileZilla | Subir `laravel/` y `www/` |
| 7 | Navegador | Comprobaciones |
| 8 | Unos días después | Subir HSTS a un año |

## 0. Qué necesitas

- En tu PC, lo mismo que para trabajar en local: **PHP 8.4**, **Composer** y **Node.js** (ver el README).
- **FileZilla** (o cualquier cliente FTP). En FileZilla activa *Servidor → Forzar mostrar archivos ocultos*: sin eso no verás
  `.htaccess` ni `.env`, que son imprescindibles.
- Los datos de FTP del panel (servidor, usuario, contraseña). Si el panel ofrece **SFTP**, úsalo: va cifrado.

## 1. En el panel de Dinahosting

1. **PHP 8.4**: *Hosting → Servidor → PHP → Versión PHP*. La aplicación lo exige (`composer.json`).
2. **Base de datos**: *Hosting → Bases de datos* → crea una base de datos y un usuario. Apunta **servidor, nombre,
   usuario y contraseña** (el servidor suele no ser `localhost`: **Confírmalo** en esa pantalla) y **el puerto** si el panel
   lo indica. Anota también si es **MySQL** o **PostgreSQL**.
   **🐘 PostgreSQL:** el PHP de tu hosting necesita la extensión **`pdo_pgsql`**. No he podido verlo en el servidor de
   Dinahosting: **Confírmalo** en el panel (*PHP → extensiones*) o preguntándoles. Si no estuviera, la web daría error 500
   al abrir cualquier página que use la base de datos (en `laravel/storage/logs/` verías «could not find driver»); en ese caso
   pide que la activen o crea una base de datos MySQL y usa el paquete normal.
3. **Cuenta de correo** del propio dominio para los avisos (por ejemplo `info@selectoasesores.es`) y los datos de su
   servidor SMTP (servidor, puerto, cifrado). **Confírmalo** en la ayuda de tu cuenta de correo. La cuenta remitente debe existir en el hosting.

## 2. Generar el paquete (en tu PC)

Dentro de la carpeta del proyecto, con PHP 8.4:

```bash
git pull
composer install
npm ci
npm run empaquetar:dinahosting
```

**🐘 PostgreSQL:** el último comando es este (deja `DB_CONNECTION=pgsql`, `DB_PORT=5432` y el SQL de PostgreSQL):

```bash
npm run empaquetar:dinahosting:postgres
```

El script compila la parte visual, copia solo lo necesario, instala las dependencias de PHP **de producción**, genera una
`APP_KEY` nueva, comprueba que la copia arranca y te dice qué falta por rellenar. Crea esto (no toca tus carpetas de trabajo):

```
dinahosting-paquete/
├── laravel/            ← la aplicación (código, dependencias y .env). NO es pública.
├── www/                ← lo que va dentro de la carpeta «www» de Dinahosting
└── esquema-mysql.sql   ← se importa en phpMyAdmin (no se sube por FTP). 🐘 Con PostgreSQL: esquema-postgres.sql
```

**Dos formas de colocarlo.** Elige según lo que te deje hacer Dinahosting por FTP:

| Opción | Cómo se genera | Dónde queda en el servidor | Seguridad |
|---|---|---|---|
| **A (recomendada)** | `npm run empaquetar:dinahosting` | `laravel/` **al lado** de `www/`, fuera de la carpeta pública | El código y el `.env` no se pueden pedir por URL |
| **B** | `npm run empaquetar:dinahosting -- --dentro-de-www` | todo dentro de `www/` (la aplicación en `www/laravel/`) | Depende de que el servidor respete `.htaccess` (hay dos barreras; compruébalo en el paso 7) |

Para saber si puedes usar la A: conéctate por FTP y mira si, además de `www`, puedes crear una carpeta en el mismo nivel.
**Confírmalo**: si tu cuenta FTP está limitada a `www`, usa la B.

> El paquete pesa unos 80 MB y más de 14.000 ficheros (casi todo es `vendor/`). La primera subida tarda; las siguientes,
> no (ver «Actualizar la web»).

## 3. Crear las tablas (phpMyAdmin / herramienta de PostgreSQL)

**MySQL:**

1. En el panel, abre phpMyAdmin (*Hosting → Bases de datos*) y **selecciona tu base de datos** en la columna izquierda.
2. Pestaña **Importar** → elige `dinahosting-paquete/esquema-mysql.sql` → **Importar**.
3. Deben aparecer **17 tablas** (`users`, `appointments`, `contact_messages`, `documents`…). Está vacío: no contiene
   usuarios ni datos.

**🐘 PostgreSQL:**

1. En el panel, abre la herramienta web de PostgreSQL que ofrezca tu hosting (suele ser phpPgAdmin o Adminer;
   **Confírmalo**) y **entra en tu base de datos** (esquema `public`).
2. Si tiene pestaña **Importar**, sube `dinahosting-paquete/esquema-postgres.sql`. Si no, abre el fichero con el Bloc de
   notas, copia **todo** su contenido y pégalo en la pestaña **SQL** → **Ejecutar**.
3. Deben aparecer **17 tablas** en `public` (`users`, `appointments`, `contact_messages`, `documents`…) y la tabla
   `migrations` con 20 filas. Está vacío: no contiene usuarios ni datos. El fichero no usa ninguna orden propia de `psql`
   (`\restrict`, `\connect`…), así que sirve para cualquier herramienta web.

Si ya había tablas con esos nombres, el importador dará error: usa una base de datos nueva (o borra las tablas
creadas a medias y repite).

## 4. Crear tu usuario administrador

La web **no trae usuarios**. **No ejecutes `php artisan db:seed`** en producción: crea cuentas de prueba con contraseñas
conocidas (`admin1234`). Por seguridad, el seeder se niega a ejecutarse cuando `APP_ENV=production` y termina con un
aviso, así que ni por error puede dejar esas cuentas en la web real.

No hay registro público: `/register` no existe. Tú creas tu cuenta de administrador con este paso y, a partir de ahí, las
cuentas de **clientes** las da de alta el asesor desde el panel (**Admin → Clientes → Añadir cliente**). Ese formulario
exige la misma contraseña que el resto de la web (10 caracteres, con letras y números) y entrega tú la contraseña al cliente
por un canal seguro.

Sin consola, genera la sentencia en tu PC (la contraseña se pide por teclado, no se muestra ni queda en el historial; el
resultado ya lleva la contraseña cifrada):

```bash
php artisan usuario:crear tu-correo@ejemplo.com --nombre="Tu nombre" --sql
```

Copia la línea `INSERT INTO …` que imprime, ve a phpMyAdmin → tu base de datos → pestaña **SQL**, pégala y pulsa
**Continuar**. Para crear un asesor en vez de administrador añade `--rol=asesor`.

**🐘 PostgreSQL:** añade `--motor=pgsql` (la sentencia usa comillas dobles, que es lo que entiende PostgreSQL) y pégala en
la pestaña **SQL** de tu herramienta con la base de datos seleccionada:

```bash
php artisan usuario:crear tu-correo@ejemplo.com --nombre="Tu nombre" --sql --motor=pgsql
```

Con SSH, es más directo (crea el usuario en la base de datos del servidor): `php artisan usuario:crear tu-correo@ejemplo.com`.

La contraseña debe tener al menos 10 caracteres, con letras y números. Cámbiala si alguna vez sospechas que se ha filtrado.

## 5. Rellenar el `.env`

Abre `dinahosting-paquete/laravel/.env` (o `…/www/laravel/.env` en la opción B) con un editor de texto y rellena lo que dice
`RELLENAR`:

| Variable | Qué poner |
|---|---|
| `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Los datos de la base de datos del paso 1. `DB_CONNECTION` y `DB_PORT` ya vienen puestos (MySQL: `mysql` y 3306; 🐘 PostgreSQL: `pgsql` y 5432); cambia el puerto solo si el panel indica otro |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME`, `MAIL_USERNAME`, `MAIL_PASSWORD` | Los de tu cuenta de correo. Puerto 465 → `MAIL_SCHEME=smtps`; puerto 587 → déjalo en `null` |

El resto ya está puesto para producción: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://www.selectoasesores.es`,
cookies de sesión seguras y cifradas, cola `sync` (un hosting compartido no puede mantener procesos en segundo plano: los
avisos por email se envían en la propia petición) y `SECURITY_HSTS_MAX_AGE=300`.

Este fichero lleva contraseñas reales. **No lo subas a git, no lo mandes por correo** y no lo dejes en carpetas compartidas
(la carpeta `dinahosting-paquete/` ya está en `.gitignore`).

### Comprobar el paquete antes de subirlo

Cuando hayas rellenado el `.env`, ejecuta:

```bash
npm run comprobar:dinahosting
```

Revisa el paquete **sin modificar nada** y avisa si queda algo de tu entorno de pruebas: `APP_URL` con `localhost`,
una dirección absoluta grabada en `www/build` (por un `ASSET_URL` del `.env` local), un `ASSET_URL` en el `.env` del paquete,
`APP_DEBUG=true`, `APP_ENV=local`, SQLite en vez de MySQL/PostgreSQL, algún `RELLENAR` sin sustituir, un servidor de correo de
pruebas, el fichero `www/hot` del servidor de desarrollo, una base de datos `.sqlite`, o documentos, avatares y registros
locales dentro de `storage/`. Si hay algún problema, termina con error y te dice qué corregir; si todo está bien, muestra
«Todo correcto. Ya puedes subirlo». Si usaste una carpeta distinta, añade `-- --salida=<carpeta>`.

## 6. Subir por FTP

**Antes, haz copia de lo que hay ahora** en `www` (descárgalo a una carpeta de tu PC): si algo falla, puedes volver atrás.

Opción **A**:

1. Sube la carpeta **`laravel/`** entera al mismo nivel que `www` (no dentro de ella). Es lo que más tarda. Si se corta,
   FileZilla puede reanudar; si queda algún fichero a medias, `vendor/` fallará con un «Class not found»: vuelve a subir.
2. Cuando termine, sube **el contenido** de `www/` (no la carpeta, su contenido: `index.php`, `.htaccess`, `build/`,
   `images/`…) dentro de la carpeta `www` de Dinahosting, sobrescribiendo.

Opción **B**: sube **el contenido** de `www/` dentro de la carpeta `www` de Dinahosting; incluye la subcarpeta `laravel/`.

Ajustes de FileZilla que ayudan: *Transferencias → Número máximo de transferencias simultáneas* a 5–8 y tipo de transferencia
*Binario*. Comprueba al terminar que el servidor tiene los mismos ficheros que tu paquete (el tamaño de `vendor/` es la pista).

Permisos: `laravel/storage/` y `laravel/bootstrap/cache/` deben poder escribirse por el servidor web. Normalmente ya lo están.
Si ves errores de «Permission denied», en FileZilla →
clic derecho en esas carpetas → *Atributos de archivo* → `775`, marcando «Reiniciar a subdirectorios».

## 7. Comprobar que todo funciona

Haz estas comprobaciones en este orden. Cada una dice qué hacer si falla.

| # | Abre | Debe pasar | Si falla |
|---|---|---|---|
| 1 | `https://www.selectoasesores.es/` | Carga la portada y, al hacer scroll, sale el popup de la tarifa de 200 € + IVA | Error 500 → mira el registro (abajo) |
| 2 | `https://www.selectoasesores.es/laravel/.env` (en la opción A también) | **Error 403 o 404. Si ves texto, corta ahí**: borra `laravel/.env` del servidor y avísame | Opción B: el servidor no respeta `.htaccess`: **usa la opción A**; si tampoco puedes, escríbeme y buscamos otra vía |
| 3 | `http://selectoasesores.es/servicios` | Redirige a `https://www.selectoasesores.es/servicios` | `ERR_TOO_MANY_REDIRECTS` → en `.htaccess` borra las dos reglas del apartado «Dominio único» |
| 4 | `/servicios`, `/contacto`, `/reserva`, `/test-orden-fiscal`, `/sitemap.xml`, `/robots.txt`, `/up` | Todas cargan (200) | 404 solo en subpáginas → `.htaccess` no se ha subido (están ocultos) |
| 5 | `/login` con tu usuario | Entras en `/admin` | «Credenciales incorrectas» → repite el paso 4 |
| 6 | Perfil → cambiar la foto | La foto se ve y se guarda en `www/storage/avatars/` | Error al guardar → permisos de `www/storage` |
| 7 | Enviar una solicitud desde `/reserva` | Llega el aviso a tu correo y la solicitud aparece en el panel | Aparece en el panel pero no llega el correo → revisa `MAIL_*` |
| 8 | `https://www.selectoasesores.es/.git/config` y `/web.config` | 403 o 404 | — |

**Dónde ver los errores.** Por FTP, descarga `laravel/storage/logs/laravel-AAAA-MM-DD.log` (solo registra avisos y errores, pero puede
contener correos u otros datos de la consulta que falló: no lo compartas sin revisarlo). Con `APP_DEBUG=false` la web nunca enseña detalles al visitante.

Errores típicos:

| Síntoma | Causa | Arreglo |
|---|---|---|
| «No application encryption key has been specified» | No se subió el `.env` (es un fichero oculto) | Activa «mostrar archivos ocultos» y vuelve a subirlo |
| Página en blanco o `Class … not found` | `vendor/` incompleto | Vuelve a subir `laravel/vendor` |
| `SQLSTATE … Access denied` (MySQL) o `password authentication failed` (PostgreSQL) | Datos de la base de datos mal copiados | Revisa `DB_*` en el `.env` del servidor |
| 🐘 `could not find driver` (en el registro) | El PHP del hosting no tiene la extensión `pdo_pgsql` | Pide a Dinahosting que la active, o usa una base de datos MySQL con el paquete normal |
| 🐘 `relation "users" does not exist` | Falta importar `esquema-postgres.sql`, o se importó en otro esquema/base de datos | Repite el paso 3 con la base de datos correcta seleccionada |
| Las imágenes y el CSS no cargan, la web sale sin estilo | `www/build/` sin subir, o el dominio no es `https://` | Sube `www/build/` completo |
| Página en blanco y, en la consola del navegador (F12), cientos de «violates the following Content Security Policy directive» con direcciones tipo `https://selectoasesores.es/public/build/…` | El `.env` **local** del proyecto (el de la raíz, el de trabajar en tu PC) tenía un `ASSET_URL` copiado del servidor de la web anterior, y al compilar quedó grabado dentro de los ficheros de `www/build` | Borra o vacía `ASSET_URL` en ese `.env` local, `git pull`, vuelve a generar el paquete (desde esta versión el empaquetador compila siempre con `ASSET_URL` vacío y `comprobar:dinahosting` lo detecta), **borra `www/build` del servidor** y sube el `www/build` nuevo. No subas el `.env` del paquete nuevo |
| Error 419 al enviar formularios | Cookies: el sitio se abrió por `http://` | Entra siempre por `https://www.` |

## 8. Subir HSTS a un año

El `.env` empieza con `SECURITY_HSTS_MAX_AGE=300` (5 minutos): si el HTTPS fallara, el navegador no se «acordaría» de
obligar a usarlo durante meses. Cuando lleves un par de días y todo vaya bien por `https://`, edita el `.env` del servidor y pon
`SECURITY_HSTS_MAX_AGE=31536000`. No actives `SECURITY_HSTS_PRELOAD` sin leer [`SEGURIDAD-SERVIDOR.md`](SEGURIDAD-SERVIDOR.md).

## Si ya hay una web publicada en `www` (el caso de Selecto Asesores)

El panel de ficheros de Selecto Asesores muestra en la raíz `db`, `log`, `rewrite`, `stats` y `www`, y dentro de `www`:
`public/`, `selectoasesores/`, `.htaccess`, `check.php`, `favicon.ico` y `favicon.png` (1,4 MB cada uno), `index.php`,
`link.php`, `robots.txt` (24 B) y `web.config`. Es la web anterior. Dos consecuencias:

- **La opción A es posible:** hay carpetas al lado de `www`, así que `laravel/` se crea en la raíz, a su lado
  (**Confírmalo** creando la carpeta; si la raíz no te deja, usa la B).
- **Hay que dejar `www` limpio:** el paquete sobrescribe unos ficheros y deja otros intactos.

**Orden seguro** (la web antigua sigue funcionando hasta el paso 5):

1. **Copia de todo:** descarga `www/` entero y exporta la base de datos antigua (phpMyAdmin → *Exportar*; en PostgreSQL, la opción de volcado/exportar de tu herramienta).
2. **Base de datos nueva y vacía** (no reutilices la antigua: el importador se detiene si ya hay tablas). Importa
   `esquema-mysql.sql` (🐘 `esquema-postgres.sql`) (paso 3 de esta guía). Los datos de la web antigua **no pasan solos** a la nueva: si tenía clientes,
   citas o documentos reales que conservar, hay que migrarlos antes de publicar (dímelo y preparo el traspaso).
3. Crea tu usuario administrador (paso 4) y rellena el `.env` (paso 5), con `npm run comprobar:dinahosting`.
4. Sube **`laravel/`** a la raíz, al lado de `www`. Los visitantes no lo ven.
5. Sube **el contenido de `www/`**. Aquí cambia la web: el nuevo `index.php` y `.htaccess` sustituyen a los antiguos.
6. Haz las comprobaciones del paso 7.
7. **Limpieza**, cuando la nueva funcione:

| En `www` | Qué hacer |
|---|---|
| `.htaccess`, `index.php`, `favicon.ico`, `favicon.png` | Se sobrescriben (los favicon nuevos pesan 11–15 KB, no 1,4 MB) |
| `robots.txt` | **Bórralo.** Un `robots.txt` físico gana al que genera la web (con el sitemap y las áreas privadas bloqueadas). Comprueba que `/robots.txt` muestra la línea `Sitemap:` |
| `web.config` | Bórralo (es de IIS; el `.htaccess` ya lo bloquea) |
| `check.php`, `link.php` | No son de este proyecto. Ábrelos para ver qué hacen y **bórralos**: un script suelto accesible por URL es un riesgo |
| `public/`, `selectoasesores/` | La aplicación antigua (código, `.env` con sus contraseñas, registros). Guarda la copia del paso 1 y **bórralos**. Si dentro hay scripts sueltos de depuración (`debug.php`, `ejecutar.php`, `destructor.php`…), bórralos aunque aún no despliegues |

Las carpetas `db`, `log`, `rewrite` y `stats` de la raíz son del hosting: no las toques (en `log` suelen estar los registros del servidor, útiles si hay un error 500).

## Qué hace cada pieza

| Fichero | Para qué |
|---|---|
| `scripts/dinahosting/empaquetar.mjs` | Genera el paquete (copia, `composer --no-dev`, `index.php` adaptado, `.env`, prueba de arranque) |
| `npm run comprobar:dinahosting` | Revisa el paquete y su `.env` antes de subir: nada de `localhost`, depuración ni datos locales |
| `.env.dinahosting.example` | Plantilla del `.env` de producción (sin contraseñas) |
| `public/.htaccess` | Dominio único con `www`, HTTPS, ficheros ocultos bloqueados, caché de `build/`, compresión |
| `database/dinahosting/esquema-mysql.sql` | Esquema para importar en phpMyAdmin (un test avisa si se queda desfasado) |
| `scripts/dinahosting/generar-esquema-sql.sh` | Regenera ese esquema cuando se añade una migración (necesita MySQL/MariaDB local) |
| `database/dinahosting/esquema-postgres.sql` | Lo mismo para PostgreSQL (otro test avisa si se queda desfasado) |
| `scripts/dinahosting/generar-esquema-postgres.sh` | Regenera el esquema de PostgreSQL (necesita PostgreSQL local, `pdo_pgsql` y `pg_dump`) |
| `php artisan solicitudes:purgar` | Borra las solicitudes sin contratar con más de 12 meses (por defecto solo las cuenta; `--borrar` las elimina) |
| `php artisan usuario:crear` | Crea tu cuenta sin pasar por el seeder de pruebas (con `--sql`, genera el INSERT para phpMyAdmin; con `--sql --motor=pgsql`, el de PostgreSQL) |
| `FILESYSTEM_PUBLIC_ROOT` | Hace que los avatares se guarden dentro de `www/storage`, porque por FTP no se pueden crear enlaces simbólicos |

## Actualizar la web más adelante

1. `git pull`, `composer install`, `npm ci` y `npm run empaquetar:dinahosting`.
2. Sube **`www/`** (siempre, por el contenido de `build/`) y de **`laravel/`** solo `app/`, `config/`, `routes/`,
   `resources/`, `lang/`, `database/` y `bootstrap/`. **No vuelvas a subir `vendor/`** salvo que haya cambiado
   `composer.lock`. **Nunca sobrescribas** `laravel/.env`, ni `laravel/storage/` (ahí están los registros y los
   documentos de tus clientes), ni `www/storage/` (los avatares).
3. Si el cambio incluye una migración nueva (carpeta `database/migrations/`), hay que aplicarla en la base de datos:
   con SSH, `php artisan migrate --force`; sin SSH, pídeme el SQL de esa migración antes de subir.

## Google Analytics (opcional)

Si quieres medir visitas con Google Analytics 4, la web trae banner de cookies y todo lo legal preparado: solo hay que poner
`GOOGLE_ANALYTICS_ID=G-XXXXXXXXXX` en `laravel/.env` y subir la versión nueva. Mientras esté vacío no hay banner ni se carga nada
de Google. Pasos, ajustes recomendados en Google y comprobaciones: [`ANALITICA-GOOGLE.md`](ANALITICA-GOOGLE.md).

## Copias de seguridad

Dinahosting hace sus propias copias, pero **no dependas de ellas**. Guarda de vez en cuando:

- La base de datos (phpMyAdmin → *Exportar*; en PostgreSQL, el volcado/exportación de tu herramienta).
- `laravel/storage/app/private/` (documentos de clientes) y `www/storage/avatars/`.
- Tu `laravel/.env` en un lugar privado (un gestor de contraseñas): sin él no puedes descifrar las sesiones ni restaurar la web igual.

## Qué no hace falta

- **Tareas programadas (cron):** la web funciona sin ellas. Solo hay una tarea de mantenimiento, el borrado mensual de
  solicitudes sin contratar con más de 12 meses (plazo que promete la política de privacidad). Si tu plan permite
  tareas programadas, crea una que ejecute cada minuto `php /ruta/a/laravel/artisan schedule:run`; si no, lanza tú
  una vez al mes `php artisan solicitudes:purgar --borrar` (sin `--borrar` solo cuenta lo que borraría). Nunca toca
  cuentas, documentos ni citas de clientes.
- **Colas:** van en modo `sync`.
- **`php artisan storage:link`:** sustituido por `FILESYSTEM_PUBLIC_ROOT`.
- **`config:cache` y `route:cache`:** opcionales y solo con SSH; la web va bien sin ellos.
