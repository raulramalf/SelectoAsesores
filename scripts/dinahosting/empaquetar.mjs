#!/usr/bin/env node
/**
 * Prepara la carpeta que se sube por FTP a Dinahosting (o a cualquier hosting compartido con Apache).
 *
 *   npm run empaquetar:dinahosting                 → opción A (recomendada): la aplicación va FUERA de «www»
 *   npm run empaquetar:dinahosting -- --dentro-de-www   → opción B: todo dentro de «www» (si no puedes subir nada fuera)
 *
 * Qué hace, paso a paso (sin tocar tus carpetas de trabajo):
 *   1. Compila la parte visual (npm run build) → public/build
 *   2. Copia SOLO lo necesario de la aplicación (sin tests, sin node_modules, sin .env tuyo, sin la base de datos local)
 *   3. Instala las dependencias de PHP de producción (composer install --no-dev) dentro de la copia
 *   4. Coloca la carpeta pública (con el nuevo index.php) donde va la web
 *   5. Crea el .env de producción a partir de .env.dinahosting.example, con una APP_KEY nueva
 *   6. Prueba que la copia arranca y te dice qué falta por rellenar
 *
 * Requisitos en tu PC: PHP 8.4, Composer y Node.js (los mismos que para trabajar en local).
 * Opciones: --sin-frontend (no vuelve a compilar), --salida=<carpeta>, --composer-args="<opciones extra>",
 *           --bd=mysql (por defecto) o --bd=pgsql si la base de datos de Dinahosting es PostgreSQL
 *           (también: npm run empaquetar:dinahosting:postgres). Cambia el .env y el SQL que acompaña al paquete.
 *
 *   npm run comprobar:dinahosting     → revisa el paquete YA generado y con el .env rellenado, ANTES de subirlo:
 *                                       sin valores de prueba (localhost, depuración, SQLite…), sin datos locales
 *                                       dentro y con todo lo necesario. No modifica nada; sale con error si algo falla.
 */
import { spawnSync } from 'node:child_process'
import { copyFileSync, cpSync, existsSync, mkdirSync, readFileSync, readdirSync, rmSync, statSync, writeFileSync } from 'node:fs'
import { basename, dirname, join, relative, resolve, sep } from 'node:path'
import { fileURLToPath } from 'node:url'

const RAIZ = resolve(dirname(fileURLToPath(import.meta.url)), '..', '..')
const argumentos = process.argv.slice(2)
const opcion = (nombre) => argumentos.find((a) => a.startsWith(`--${nombre}=`))?.slice(nombre.length + 3)
const dentroDeWww = argumentos.includes('--dentro-de-www')
const sinFrontend = argumentos.includes('--sin-frontend')
const composerExtra = (opcion('composer-args') ?? '').split(/\s+/).filter(Boolean)
const SALIDA = resolve(RAIZ, opcion('salida') ?? 'dinahosting-paquete')
const MARCA = '.paquete-selecto-asesores'

// Motor de la base de datos del hosting. El .env y el SQL de importación dependen de él.
const MOTORES = {
    mysql: { nombre: 'MySQL', puerto: '3306', sql: 'esquema-mysql.sql', herramienta: 'phpMyAdmin' },
    pgsql: { nombre: 'PostgreSQL', puerto: '5432', sql: 'esquema-postgres.sql', herramienta: 'la herramienta de PostgreSQL del panel (phpPgAdmin, Adminer…)' },
}
const bd = opcion('bd') ?? 'mysql'
if (!MOTORES[bd]) {
    console.error(`\n\x1b[31m✗ --bd debe ser mysql o pgsql (has puesto «${bd}»).\x1b[0m\n`)
    process.exit(1)
}

const WWW = join(SALIDA, 'www')
const APP = dentroDeWww ? join(WWW, 'laravel') : join(SALIDA, 'laravel')
const enWindows = process.platform === 'win32'

const titulo = (texto) => console.log(`\n\x1b[1m▸ ${texto}\x1b[0m`)
const aviso = (texto) => console.log(`\x1b[33m  ! ${texto}\x1b[0m`)
function fallar(texto) {
    console.error(`\n\x1b[31m✗ ${texto}\x1b[0m\n`)
    process.exit(1)
}

// En Windows las órdenes se lanzan con shell (composer y npm son .bat/.cmd) y Node no pone comillas
// a los argumentos: una ruta con espacios (C:\Users\Mi Nombre\…) se partiría en dos.
const preparar = (args) => (enWindows ? args.map((a) => (/[\s&()^]/.test(a) ? `"${a}"` : a)) : args)

function ejecutar(orden, args, opciones = {}) {
    const r = spawnSync(orden, preparar(args), { cwd: RAIZ, stdio: 'inherit', shell: enWindows, ...opciones })
    if (r.error || r.status !== 0) fallar(`Ha fallado «${[orden, ...args].join(' ')}»${r.error ? `: ${r.error.message}` : ''}`)
}

function capturar(orden, args, opciones = {}) {
    const r = spawnSync(orden, preparar(args), { cwd: RAIZ, encoding: 'utf8', shell: enWindows, ...opciones })
    return { ok: !r.error && r.status === 0, salida: (r.stdout ?? '').trim(), error: (r.stderr ?? '').trim() }
}

// --- Modo --comprobar: revisa un paquete ya generado y editado -------------------------------------
function comprobarPaquete() {
    const resultados = []
    const bien = (texto) => resultados.push({ tipo: 'ok', texto })
    const mal = (texto) => resultados.push({ tipo: 'mal', texto })
    const ojo = (texto) => resultados.push({ tipo: 'ojo', texto })

    const app = [join(SALIDA, 'laravel'), join(WWW, 'laravel')].find((c) => existsSync(join(c, '.env')))
    if (!app) {
        console.error(`\n\x1b[31m✗ No encuentro ningún .env en ${SALIDA}. Genera antes el paquete con «npm run empaquetar:dinahosting».\x1b[0m\n`)
        process.exit(1)
    }
    const opcionB = app === join(WWW, 'laravel')
    const env = readFileSync(join(app, '.env'), 'utf8')
    const valor = (clave) => env.match(new RegExp(`^${clave}=(.*)$`, 'm'))?.[1].trim().replace(/^["']|["']$/g, '') ?? ''
    const local = (url) => {
        try {
            const host = new URL(url).hostname.toLowerCase()
            return /^(localhost|127\.|0\.0\.0\.0|\[?::1\]?)/.test(host) || /\.(test|local|localhost|invalid)$/.test(host)
        } catch {
            return true
        }
    }

    console.log(`\n\x1b[1mRevisando ${app}\x1b[0m (opción ${opcionB ? 'B' : 'A'})\n`)

    // Valores de producción
    const sinRellenar = [...env.matchAll(/^([A-Z_]+)=RELLENAR\s*$/gm)].map((m) => m[1])
    sinRellenar.length ? mal(`Faltan por rellenar en el .env: ${sinRellenar.join(', ')}`) : bien('No queda ningún «RELLENAR» en el .env')
    valor('APP_ENV') === 'production' ? bien('APP_ENV=production') : mal(`APP_ENV debe ser production (es «${valor('APP_ENV')}»)`)
    valor('APP_DEBUG') === 'false' ? bien('APP_DEBUG=false (la web no enseña errores internos)') : mal(`APP_DEBUG debe ser false (es «${valor('APP_DEBUG')}»): enseñaría rutas y contraseñas en pantalla`)
    const url = valor('APP_URL')
    if (!url.startsWith('https://') || local(url)) {
        mal(`APP_URL debe ser la dirección pública con https (es «${url}»): de ahí salen el canonical, el sitemap y los enlaces`)
    } else {
        bien(`APP_URL=${url}`)
        if (new URL(url).hostname !== 'www.selectoasesores.es') ojo(`APP_URL no es www.selectoasesores.es (es ${new URL(url).hostname}): el .htaccess redirige a ese dominio`)
    }
    /^base64:.{40,}$/.test(valor('APP_KEY')) ? bien('APP_KEY generada') : mal('Falta APP_KEY: vuelve a generar el paquete')
    const motor = valor('DB_CONNECTION')
    if (MOTORES[motor]) {
        bien(`Base de datos: ${MOTORES[motor].nombre}`)
        // El fallo típico al cambiar de motor: dejar el puerto del otro (3306 de MySQL, 5432 de PostgreSQL).
        const puerto = valor('DB_PORT')
        if (puerto && puerto !== MOTORES[motor].puerto) ojo(`DB_PORT=${puerto}, pero el puerto habitual de ${MOTORES[motor].nombre} es ${MOTORES[motor].puerto}: confírmalo en el panel`)
        if (['localhost', '127.0.0.1'].includes(valor('DB_HOST'))) ojo(`DB_HOST=${valor('DB_HOST')}: si el panel de Dinahosting indica otro servidor de ${MOTORES[motor].nombre}, cámbialo`)
    } else {
        mal(`DB_CONNECTION debe ser mysql o pgsql (es «${motor}»)`)
    }
    valor('MAIL_MAILER') === 'smtp' ? bien('Correo: SMTP') : ojo(`MAIL_MAILER=${valor('MAIL_MAILER')}: los avisos de solicitudes NO se enviarán por email`)
    valor('SESSION_SECURE_COOKIE') === 'true' ? bien('Cookies de sesión solo por HTTPS') : mal('SESSION_SECURE_COOKIE debe ser true')
    const esperado = opcionB ? '../storage' : '../www/storage'
    valor('FILESYSTEM_PUBLIC_ROOT') === esperado ? bien(`Avatares en ${esperado}`) : mal(`FILESYSTEM_PUBLIC_ROOT debería ser ${esperado} (es «${valor('FILESYSTEM_PUBLIC_ROOT')}»)`)
    if (valor('MAIL_MAILER') === 'smtp' && /localhost|127\.0\.0\.1|mailpit|mailhog/i.test(valor('MAIL_HOST'))) {
        mal('MAIL_HOST apunta a un servidor de pruebas: pon el servidor SMTP de tu cuenta de correo')
    }

    // Ficheros imprescindibles y nada de desarrollo
    existsSync(join(WWW, 'index.php')) ? bien('www/index.php') : mal('Falta www/index.php')
    existsSync(join(WWW, '.htaccess')) ? bien('www/.htaccess (redirecciones y bloqueos)') : mal('Falta www/.htaccess: sin él no funcionan las subpáginas ni la seguridad')
    existsSync(join(WWW, 'build', 'manifest.json')) ? bien('www/build (parte visual compilada)') : mal('Falta www/build/manifest.json: la web saldría sin estilo')
    // La parte visual no debe llevar grabada ninguna dirección absoluta (ASSET_URL del .env local al compilar)
    const assets = join(WWW, 'build', 'assets')
    const absolutas = new Set()
    if (existsSync(assets)) {
        for (const nombre of readdirSync(assets)) {
            if (!/\.(js|css)$/i.test(nombre)) continue
            for (const m of readFileSync(join(assets, nombre), 'utf8').matchAll(/https?:\/\/[^"'\s)]*?\/build\//g)) absolutas.add(m[0])
        }
    }
    absolutas.size
        ? mal(`www/build trae grabada la dirección ${[...absolutas][0]} (la de un ASSET_URL de tu .env LOCAL al compilar): la web cargaría estilos y fuentes de ahí y saldría en blanco. Borra ASSET_URL del .env de la raíz del proyecto y vuelve a generar el paquete`)
        : bien('www/build sin direcciones absolutas grabadas')
    const analiticaGoogle = valor('GOOGLE_ANALYTICS_ID')
    if (analiticaGoogle) {
        /^G-[A-Z0-9]{4,20}$/i.test(analiticaGoogle)
            ? bien(`Google Analytics 4: ${analiticaGoogle.toUpperCase()} (con banner de cookies; Google solo se carga si el visitante acepta)`)
            : mal(`GOOGLE_ANALYTICS_ID debe tener la forma G-XXXXXXXXXX (es «${analiticaGoogle}»). Si no usas Google Analytics, déjalo vacío`)
    }
    const anunciosGoogle = valor('GOOGLE_ADS_ID')
    if (anunciosGoogle) {
        /^AW-[0-9]{6,15}$/i.test(anunciosGoogle)
            ? bien(`Google Ads: ${anunciosGoogle.toUpperCase()} (categoría «Publicidad» en el banner; solo se carga si el visitante la acepta)`)
            : mal(`GOOGLE_ADS_ID debe tener la forma AW-1234567890 (es «${anunciosGoogle}»). Si no usas Google Ads, déjalo vacío`)
        const conversiones = valor('GOOGLE_ADS_CONVERSIONES')
        if (conversiones) {
            const malas = conversiones.split(',').map((p) => p.trim()).filter((p) => p && !/^[a-z][a-z0-9_]{1,40}=[A-Za-z0-9_-]{6,40}$/.test(p))
            malas.length
                ? mal(`GOOGLE_ADS_CONVERSIONES tiene partes que no valen: ${malas.join(' | ')}. Forma correcta: evento=ETIQUETA, separados por comas`)
                : bien(`Conversiones de Google Ads: ${conversiones.split(',').filter((p) => p.trim()).length}`)
        } else {
            aviso('GOOGLE_ADS_ID sin GOOGLE_ADS_CONVERSIONES: se carga la etiqueta pero no se envía ninguna conversión')
        }
    }
    valor('ASSET_URL') ? mal(`ASSET_URL del .env del paquete debe estar vacío (es «${valor('ASSET_URL')}»): la web pediría sus ficheros a esa dirección`) : bien('Sin ASSET_URL en el .env')
    existsSync(join(WWW, 'hot')) ? mal('Existe www/hot: es del servidor de desarrollo y rompería la web. Bórralo') : bien('Sin fichero «hot» de desarrollo')
    existsSync(join(app, 'vendor', 'autoload.php')) ? bien('vendor/ instalado') : mal('Falta vendor/autoload.php')

    // Nada de datos locales dentro del paquete
    const ajenos = []
    const buscar = (carpeta, permitidos) => {
        if (!existsSync(carpeta)) return
        for (const nombre of readdirSync(carpeta)) {
            const ruta = join(carpeta, nombre)
            if (statSync(ruta).isDirectory()) buscar(ruta, permitidos)
            else if (!permitidos.includes(nombre)) ajenos.push(relative(SALIDA, ruta))
        }
    }
    buscar(join(app, 'storage'), ['.gitignore'])
    buscar(join(WWW, 'storage'), ['.htaccess', '.gitignore'])
    const bases = []
    const sqlite = (carpeta) => {
        for (const nombre of readdirSync(carpeta)) {
            const ruta = join(carpeta, nombre)
            if (statSync(ruta).isDirectory()) sqlite(ruta)
            else if (/\.(sqlite3?|db)$/i.test(nombre)) bases.push(relative(SALIDA, ruta))
        }
    }
    sqlite(join(app, 'database'))
    ajenos.length ? mal(`Hay ficheros locales dentro de storage (documentos, avatares o registros de pruebas): ${ajenos.slice(0, 3).join(', ')}${ajenos.length > 3 ? '…' : ''}`) : bien('storage vacío: ningún documento, avatar ni registro local')
    bases.length ? mal(`Hay una base de datos local dentro del paquete: ${bases.join(', ')}`) : bien('Ninguna base de datos local en el paquete')
    existsSync(join(app, 'database', 'dinahosting')) ? ojo('database/dinahosting no debería estar en el servidor (el SQL se importa desde la herramienta de base de datos del panel)') : bien('Sin el SQL de importación en el servidor')

    const marcas = { ok: '\x1b[32m✓\x1b[0m', mal: '\x1b[31m✗\x1b[0m', ojo: '\x1b[33m!\x1b[0m' }
    for (const r of resultados) console.log(`  ${marcas[r.tipo]} ${r.texto}`)
    const fallos = resultados.filter((r) => r.tipo === 'mal').length
    const avisos = resultados.filter((r) => r.tipo === 'ojo').length
    console.log(fallos ? `\n\x1b[31m✗ ${fallos} problema(s): corrígelos y vuelve a ejecutar la comprobación antes de subir.\x1b[0m\n` : `\n\x1b[32m✓ Todo correcto${avisos ? ` (${avisos} aviso(s) a revisar)` : ''}. Ya puedes subirlo.\x1b[0m\n`)
    process.exit(fallos ? 1 : 0)
}
if (argumentos.includes('--comprobar')) comprobarPaquete()

// --- 0. Comprobaciones ----------------------------------------------------------------------------
titulo('Comprobando herramientas')
const php = capturar('php', ['-r', 'echo PHP_VERSION;'])
const composer = capturar('composer', ['--version'])
const node = capturar('node', ['--version'])
if (!php.ok) fallar('No encuentro PHP. Instálalo (8.4) y comprueba que «php -v» funciona en esta terminal.')
if (!composer.ok) fallar('No encuentro Composer. Instálalo y comprueba que «composer --version» funciona.')
console.log(`  PHP ${php.salida} · ${composer.salida.split('\n')[0]} · Node ${node.salida}`)
if (!/^8\.4\./.test(php.salida)) {
    aviso(`Tu PHP local es ${php.salida} y la aplicación pide 8.4. Usa PHP 8.4 aquí y el mismo en Dinahosting.`)
}

if (existsSync(SALIDA)) {
    if (!existsSync(join(SALIDA, MARCA))) {
        fallar(`${SALIDA} ya existe y no es un paquete generado por este script. Bórralo tú o usa --salida=<otra carpeta>.`)
    }
    rmSync(SALIDA, { recursive: true, force: true })
}
if (relative(RAIZ, SALIDA) === '' || relative(RAIZ, SALIDA).startsWith('..')) {
    aviso('La carpeta de salida está fuera del proyecto; asegúrate de que es la que quieres.')
}
mkdirSync(WWW, { recursive: true })
writeFileSync(join(SALIDA, MARCA), 'Carpeta generada por scripts/dinahosting/empaquetar.mjs. Se puede borrar y volver a generar.\n')

// --- 1. Parte visual ------------------------------------------------------------------------------
if (sinFrontend) {
    titulo('Parte visual: se usa public/build tal como está (--sin-frontend)')
} else {
    titulo('Compilando la parte visual (npm run build)')
    if (!existsSync(join(RAIZ, 'node_modules'))) ejecutar('npm', ['ci'])
    // Si el .env local de desarrollo trae un ASSET_URL (por ejemplo copiado del servidor de una web anterior),
    // Vite lo graba dentro de los ficheros compilados y la web cargaría estilos, fuentes y scripts desde
    // esa dirección ajena. Aquí se fuerza vacío: en producción los ficheros se piden a la propia web.
    ejecutar('npm', ['run', 'build'], { env: { ...process.env, ASSET_URL: '' } })
}
if (!existsSync(join(RAIZ, 'public', 'build', 'manifest.json'))) fallar('Falta public/build/manifest.json: la compilación no ha generado nada.')

// --- 2. Copia de la aplicación --------------------------------------------------------------------
titulo(`Copiando la aplicación a ${relative(RAIZ, APP) || APP}`)
mkdirSync(APP, { recursive: true })

const copiar = (origen, destino, filtro) => {
    const desde = join(RAIZ, origen)
    if (existsSync(desde)) cpSync(desde, join(APP, destino ?? origen), { recursive: true, filter: filtro })
}
const sinRastros = (ruta) => !/\.(sqlite|sqlite3|log)$/i.test(ruta)

copiar('app')
copiar('config')
copiar('lang')
copiar('routes')
copiar('resources/views')
copiar('database', 'database', (ruta) => sinRastros(ruta) && !ruta.includes(`${sep}database${sep}dinahosting`))
copiar('bootstrap', 'bootstrap', (ruta) => !ruta.includes(`${sep}bootstrap${sep}cache${sep}`) || basename(ruta) === '.gitignore')
copyFileSync(join(RAIZ, 'artisan'), join(APP, 'artisan'))
copyFileSync(join(RAIZ, 'composer.json'), join(APP, 'composer.json'))
copyFileSync(join(RAIZ, 'composer.lock'), join(APP, 'composer.lock'))
mkdirSync(join(APP, 'bootstrap', 'cache'), { recursive: true })

// storage: solo la estructura de carpetas (los .gitignore sirven de marcador), nunca documentos ni registros locales
const esqueleto = (carpeta) => {
    for (const nombre of readdirSync(join(RAIZ, carpeta))) {
        const ruta = join(carpeta, nombre)
        if (statSync(join(RAIZ, ruta)).isDirectory()) {
            mkdirSync(join(APP, ruta), { recursive: true })
            esqueleto(ruta)
        } else if (nombre === '.gitignore') {
            copyFileSync(join(RAIZ, ruta), join(APP, ruta))
        }
    }
}
mkdirSync(join(APP, 'storage'), { recursive: true })
esqueleto('storage')
for (const carpeta of ['app/private', 'framework/cache/data', 'framework/sessions', 'framework/views', 'logs']) {
    mkdirSync(join(APP, 'storage', carpeta), { recursive: true })
    const marcador = join(APP, 'storage', carpeta, '.gitignore')
    if (!existsSync(marcador)) writeFileSync(marcador, '*\n!.gitignore\n')
}

// --- 3. Dependencias de PHP de producción ---------------------------------------------------------
titulo('Instalando dependencias de PHP de producción (composer install --no-dev)')
ejecutar('composer', ['install', '--no-dev', '--optimize-autoloader', '--no-interaction', '--prefer-dist', ...composerExtra], { cwd: APP })

// Si Composer no ha podido bajar los paquetes ya preparados y los ha instalado desde el código fuente, cada
// librería trae su historial de git (cientos de MB que el servidor no usa y que alargan la subida por FTP).
function quitarHistorialGit(carpeta, profundidad = 0) {
    for (const nombre of readdirSync(carpeta)) {
        const ruta = join(carpeta, nombre)
        if (nombre === '.git' || nombre === '.github') {
            rmSync(ruta, { recursive: true, force: true })
        } else if (profundidad < 2 && statSync(ruta).isDirectory()) {
            quitarHistorialGit(ruta, profundidad + 1)
        }
    }
}
quitarHistorialGit(join(APP, 'vendor'))

function medir(carpeta) {
    let ficheros = 0
    let bytes = 0
    for (const nombre of readdirSync(carpeta)) {
        const ruta = join(carpeta, nombre)
        const info = statSync(ruta)
        if (info.isDirectory()) {
            const dentro = medir(ruta)
            ficheros += dentro.ficheros
            bytes += dentro.bytes
        } else {
            ficheros += 1
            bytes += info.size
        }
    }
    return { ficheros, bytes }
}
const vendor = medir(join(APP, 'vendor'))
console.log(`  vendor: ${vendor.ficheros.toLocaleString('es-ES')} ficheros, ${Math.round(vendor.bytes / 1048576)} MB`)
if (vendor.bytes > 200 * 1048576) {
    aviso('El vendor pesa mucho más de lo normal (unos 70-120 MB). Revisa que Composer pueda descargar paquetes (sin --prefer-source).')
}

// --- 4. Carpeta web -------------------------------------------------------------------------------
titulo('Preparando la carpeta web (www)')
cpSync(join(RAIZ, 'public'), WWW, {
    recursive: true,
    filter: (ruta) => {
        const rel = relative(join(RAIZ, 'public'), ruta)
        return !['index.php', 'web.config', 'hot', 'storage'].includes(rel)
    },
})

const rutaApp = dentroDeWww ? "__DIR__.'/laravel'" : "__DIR__.'/../laravel'"
writeFileSync(join(WWW, 'index.php'), `<?php

use Illuminate\\Foundation\\Application;
use Illuminate\\Http\\Request;

define('LARAVEL_START', microtime(true));

// Carpeta de la aplicación Laravel, ${dentroDeWww ? 'dentro de esta misma carpeta (opción B de la guía)' : 'fuera de la carpeta web (opción A de la guía)'}.
// La fija scripts/dinahosting/empaquetar.mjs.
$aplicacion = ${rutaApp};

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = $aplicacion.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require $aplicacion.'/vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once $aplicacion.'/bootstrap/app.php';

// La carpeta pública es esta (public_path()): de ella lee Vite los ficheros compilados (build/).
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
`)

// Avatares: carpeta con URL pública donde NO se puede ejecutar código
mkdirSync(join(WWW, 'storage'), { recursive: true })
writeFileSync(join(WWW, 'storage', '.htaccess'), `# Archivos subidos por usuarios (avatares): se muestran, pero nunca se ejecutan.
Options -Indexes -ExecCGI
<FilesMatch "(?i)\\.(php[0-9]*|phtml|phar|pl|py|cgi|sh)$">
    <IfModule mod_authz_core.c>
        Require all denied
    </IfModule>
    <IfModule !mod_authz_core.c>
        Order allow,deny
        Deny from all
    </IfModule>
</FilesMatch>
`)

if (dentroDeWww) {
    writeFileSync(join(APP, '.htaccess'), `# Aplicación Laravel dentro de la carpeta web: NADA de aquí debe verse desde internet
# (código, .env con las contraseñas, documentos de clientes, registros).
<IfModule mod_authz_core.c>
    Require all denied
</IfModule>
<IfModule !mod_authz_core.c>
    Order allow,deny
    Deny from all
</IfModule>
`)
}

// --- 5. .env de producción ------------------------------------------------------------------------
titulo('Creando el .env de producción')
const clave = capturar('php', ['artisan', 'key:generate', '--show'], { cwd: APP })
if (!clave.ok || !clave.salida.startsWith('base64:')) fallar(`No se pudo generar APP_KEY: ${clave.error || clave.salida}`)

let env = readFileSync(join(RAIZ, '.env.dinahosting.example'), 'utf8')
env = env.replace(/^APP_KEY=.*$/m, `APP_KEY=${clave.salida}`)
env = env.replace(/^FILESYSTEM_PUBLIC_ROOT=.*$/m, `FILESYSTEM_PUBLIC_ROOT=${dentroDeWww ? '../storage' : '../www/storage'}`)
// La plantilla viene preparada para MySQL; con --bd=pgsql se cambian el motor y el puerto.
env = env.replace(/^DB_CONNECTION=.*$/m, `DB_CONNECTION=${bd}`)
env = env.replace(/^DB_PORT=.*$/m, `DB_PORT=${MOTORES[bd].puerto}`)
writeFileSync(join(APP, '.env'), env)

// --- 6. Prueba de arranque ------------------------------------------------------------------------
titulo('Comprobando que la copia arranca')
const lint = capturar('php', ['-l', join(WWW, 'index.php')])
if (!lint.ok) fallar(`El index.php generado tiene un error de sintaxis: ${lint.salida}`)
const arranque = capturar('php', ['artisan', 'route:list', '--json'], {
    cwd: APP,
    // Las variables del sistema mandan sobre el .env: así la prueba no intenta conectar con ninguna base de datos
    env: { ...process.env, DB_CONNECTION: 'sqlite', DB_DATABASE: ':memory:', SESSION_DRIVER: 'array', CACHE_STORE: 'array' },
})
if (!arranque.ok) fallar(`La aplicación empaquetada no arranca:\n${arranque.error || arranque.salida}`)
const rutas = JSON.parse(arranque.salida).length
console.log(`  Arranca bien (${rutas} rutas registradas)`)

copyFileSync(join(RAIZ, 'database', 'dinahosting', MOTORES[bd].sql), join(SALIDA, MOTORES[bd].sql))

// --- Resumen --------------------------------------------------------------------------------------
const pendientes = [...env.matchAll(/^([A-Z_]+)=RELLENAR\s*$/gm)].map((m) => m[1])
const carpetaApp = relative(SALIDA, APP).split(sep).join('/')
console.log(`
\x1b[32m✓ Paquete listo en ${SALIDA}\x1b[0m

  Base de datos: ${MOTORES[bd].nombre}

  ${relative(SALIDA, WWW)}/        → contenido de la carpeta «www» de Dinahosting
  ${carpetaApp}/    → ${dentroDeWww ? 'se sube DENTRO de www (opción B)' : 'se sube al lado de «www», no dentro (opción A)'}
  ${MOTORES[bd].sql} → se importa en ${MOTORES[bd].herramienta} (no se sube por FTP)

  ANTES de subir, abre ${join(relative(RAIZ, APP) || APP, '.env')} y rellena:
${pendientes.length ? pendientes.map((p) => `    · ${p}`).join('\n') : '    (nada pendiente)'}

  Cuando lo hayas rellenado, compruébalo antes de subir:  npm run comprobar:dinahosting
  Guía paso a paso: docs/DESPLIEGUE-DINAHOSTING.md
`)
