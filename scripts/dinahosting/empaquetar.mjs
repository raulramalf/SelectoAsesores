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
 * Opciones: --sin-frontend (no vuelve a compilar), --salida=<carpeta>, --composer-args="<opciones extra>"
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
    ejecutar('npm', ['run', 'build'])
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

copyFileSync(join(RAIZ, 'database', 'dinahosting', 'esquema-mysql.sql'), join(SALIDA, 'esquema-mysql.sql'))

// --- Resumen --------------------------------------------------------------------------------------
const pendientes = [...env.matchAll(/^([A-Z_]+)=RELLENAR\s*$/gm)].map((m) => m[1])
const carpetaApp = relative(SALIDA, APP).split(sep).join('/')
console.log(`
\x1b[32m✓ Paquete listo en ${SALIDA}\x1b[0m

  ${relative(SALIDA, WWW)}/        → contenido de la carpeta «www» de Dinahosting
  ${carpetaApp}/    → ${dentroDeWww ? 'se sube DENTRO de www (opción B)' : 'se sube al lado de «www», no dentro (opción A)'}
  esquema-mysql.sql → se importa en phpMyAdmin (no se sube por FTP)

  ANTES de subir, abre ${join(relative(RAIZ, APP) || APP, '.env')} y rellena:
${pendientes.length ? pendientes.map((p) => `    · ${p}`).join('\n') : '    (nada pendiente)'}

  Guía paso a paso: docs/DESPLIEGUE-DINAHOSTING.md
`)
