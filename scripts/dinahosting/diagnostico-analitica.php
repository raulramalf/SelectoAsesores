<?php
/**
 * DIAGNÓSTICO TEMPORAL de Google Analytics en el servidor (sin consola ni SSH).
 *
 * Cómo se usa (docs/ANALITICA-GOOGLE.md → «Si el banner no sale»):
 *   1. Súbelo por FTP a la carpeta web (la misma donde está index.php): /selectoasesores/www/
 *   2. Ábrelo en el navegador: https://www.selectoasesores.es/diagnostico-analitica.php
 *   3. Copia el texto que sale y pégalo donde te lo pidan.
 *   4. Se BORRA SOLO al terminar. Si al final dice que no ha podido, bórralo tú desde FileZilla.
 *
 * Qué hace: cuenta, sin enseñar nada secreto, qué ve la web de GOOGLE_ANALYTICS_ID (la lee de
 * verdad arrancando Laravel, como cada visita), si hay otra línea que la tapa, si los ficheros
 * nuevos están en su sitio y cómo está la memoria de PHP (OPcache). El ID de medición no es un
 * secreto (va a la vista en el código de la página), pero aun así se muestra recortado.
 * No escribe nada en la web ni en la base de datos.
 */
header('Content-Type: text/plain; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

$sal = [];
$terminado = false;
$p = function (string $t = '') use (&$sal): void { $sal[] = $t; };
// Si Laravel se para al arrancar (por ejemplo un .env mal escrito), aun así se enseña lo recogido
// hasta ese momento y el fichero se borra solo.
register_shutdown_function(function () use (&$sal, &$terminado): void {
    if ($terminado) {
        return;
    }
    $borrado = @unlink(__FILE__);
    echo implode("\n", $sal), "\n\n", str_repeat('=', 64), "\n";
    echo "CONCLUSIÓN: la aplicación se ha PARADO al arrancar (sin llegar al apartado 6). Lo más probable es un\n";
    echo "  error de formato en el .env (un valor con espacios o símbolos debe ir entre comillas) o un fichero\n";
    echo "  a medio subir. Mira el apartado 3 y los ficheros del apartado 4.\n\n";
    echo $borrado ? "Este fichero de diagnóstico se ha borrado solo del servidor.\n"
        : "⚠ NO se ha podido borrar este fichero: BÓRRALO TÚ ahora desde FileZilla (diagnostico-analitica.php).\n";
});
$ok = fn (bool $b): string => $b ? 'SÍ' : 'NO';
$recorta = function (string $v): string {
    $n = strlen($v);

    return $n === 0 ? '(vacío)' : substr($v, 0, 4).'…'.($n > 6 ? substr($v, -2) : '').' ('.$n.' caracteres)';
};

$p('DIAGNÓSTICO DE GOOGLE ANALYTICS · '.date('Y-m-d H:i:s').' (hora del servidor)');
$p(str_repeat('=', 64));
$p('PHP '.PHP_VERSION.' · enteros de '.(PHP_INT_SIZE * 8).' bits · '.PHP_SAPI);

// --- 1. Dónde está la aplicación -----------------------------------------------------------
$base = null;
foreach ([__DIR__.'/../laravel', __DIR__.'/laravel'] as $candidata) {
    if (is_file($candidata.'/bootstrap/app.php')) {
        $base = realpath($candidata);
        break;
    }
}
$p();
$p('1) Aplicación');
if ($base === null) {
    $p('   NO encuentro la carpeta «laravel» junto a esta (ni ../laravel ni ./laravel).');
    $p('   Sube este fichero a la misma carpeta que index.php.');
    $base = '';
} else {
    $p('   Carpeta de la aplicación encontrada: '.basename($base).'/');
}

// --- 2. ¿El servidor ya define la variable por su cuenta? (taparía al .env) -----------------
$previoGetenv = getenv('GOOGLE_ANALYTICS_ID');
$previoServer = $_SERVER['GOOGLE_ANALYTICS_ID'] ?? null;
$previoEnv = $_ENV['GOOGLE_ANALYTICS_ID'] ?? null;
$p();
$p('2) ¿El propio servidor define GOOGLE_ANALYTICS_ID antes de leer el .env?');
$definida = ($previoGetenv !== false) || $previoServer !== null || $previoEnv !== null;
$p('   '.($definida
    ? 'SÍ: valor '.$recorta((string) ($previoGetenv !== false ? $previoGetenv : ($previoServer ?? $previoEnv))).'. Eso manda sobre el .env.'
    : 'No (correcto).'));

// --- 3. Lo que hay escrito en el .env -------------------------------------------------------
$p();
$p('3) Líneas de GOOGLE_ANALYTICS_ID en el .env');
$valorUtil = null;
if ($base !== '' && is_file($base.'/.env')) {
    $crudo = (string) file_get_contents($base.'/.env');
    if (str_starts_with($crudo, "\xEF\xBB\xBF")) {
        $p('   ⚠ El .env empieza con una marca invisible (BOM): ábrelo con un editor que guarde en UTF-8 sin BOM.');
    }
    $encontradas = 0;
    $lineas = preg_split('/\r\n|\n|\r/', $crudo);
    foreach ($lineas as $n => $linea) {
        if (! preg_match('/^\s*(#\s*)?GOOGLE_ANALYTICS_ID\s*=(.*)$/', $linea, $m)) {
            continue;
        }
        $encontradas++;
        $comentada = trim($m[1] ?? '') !== '';
        $crudoValor = $m[2];
        if (! preg_match('/^\s*["\']/', $crudoValor)) {
            $crudoValor = preg_replace('/\s+#.*$/', '', $crudoValor); // comentario al final de la línea
        }
        $limpio = trim($crudoValor, " \t\"'");
        $sinComillas = ! preg_match('/^\s*["\']/', $crudoValor);
        if (! $comentada && $sinComillas && preg_match('/^\s*[^\s#]+\s+[^#\s]/', $crudoValor)) {
            $p('   ⚠ línea '.($n + 1).': el valor lleva espacios sin comillas; Laravel NO puede leer así el .env (la web daría error).');
        }
        $valida = preg_match('/^G-[A-Z0-9]{4,20}$/i', $limpio) === 1;
        $p(sprintf('   · línea %d: %s · valor %s · %s', $n + 1, $comentada ? 'COMENTADA con # (no vale)' : 'activa', $recorta($limpio), $valida ? 'formato correcto' : 'FORMATO INCORRECTO'));
        if (! $valida && ! $comentada) {
            if ($limpio === '') {
                $p('       Está vacía: no hay ID.');
            } elseif (! preg_match('/^G-/i', $limpio)) {
                $p('       Debe empezar por G- (el «ID de medición»). No sirven UA-…, GTM-…, el ID de flujo ni el número de propiedad.');
            }
            if (preg_match('/\s/', $limpio) || preg_match('/[^A-Za-z0-9\-]/', $limpio)) {
                $p('       Contiene espacios o símbolos: solo se admiten letras, números y el guion de G-.');
            }
            if (strlen($limpio) > 24) {
                $p('       Es demasiado largo: ¿has pegado el script entero? Solo va el código que empieza por G-.');
            }
        }
        if (! $comentada) {
            $valorUtil = $limpio; // Laravel se queda con la ÚLTIMA línea activa si se repite la variable
        }
    }
    if ($encontradas === 0) {
        $p('   NO HAY ninguna línea GOOGLE_ANALYTICS_ID en el .env (¿está guardado el cambio en ESTE .env, el de la carpeta laravel?).');
        // Líneas parecidas: nombre mal escrito, o pegada detrás de otra línea sin salto de línea.
        foreach ($lineas as $n => $linea) {
            if (preg_match('/[A-Za-z_]*analytic[A-Za-z_]*/i', $linea, $mm, PREG_OFFSET_CAPTURE)) {
                $p(sprintf('   Parecida en la línea %d: nombre escrito «%s»%s', $n + 1, $mm[0][0],
                    $mm[0][1] > 0 ? ' · hay texto DELANTE en la misma línea (falta un salto de línea antes de ella)' : ' · no se llama exactamente GOOGLE_ANALYTICS_ID'));
            }
        }
    } elseif ($encontradas > 1) {
        $p('   ⚠ Hay '.$encontradas.' líneas: si se repite, gana la ÚLTIMA activa. Deja solo una.');
    }
    // Estado del fichero y nombres (sin valores) de sus últimas variables: ¿se subió el cambio?
    $nombres = [];
    foreach ($lineas as $n => $linea) {
        if (preg_match('/^\s*(#\s*)?([A-Za-z_][A-Za-z0-9_.]*)\s*=/', $linea, $mm)) {
            $nombres[] = ($n + 1).': '.($mm[1] !== '' ? '#' : '').$mm[2];
        }
    }
    $p(sprintf('   Fichero .env: %d bytes · %d líneas · guardado por última vez el %s', strlen($crudo), count($lineas), date('Y-m-d H:i:s', (int) filemtime($base.'/.env'))));
    $p('   Últimas variables (solo nombres): '.implode(' | ', array_slice($nombres, -6)));
    $p('   Última línea del fichero '.(preg_match('/[\r\n]$/', $crudo) ? 'termina' : 'NO termina').' con salto de línea.');
} elseif ($base !== '') {
    $p('   NO existe el fichero .env en la carpeta de la aplicación.');
}
// ¿Hay otros ficheros .env* cerca con esa variable? (por si se editó otro, no el que lee la web)
if ($base !== '') {
    $otros = [];
    $sitios = array_unique(array_filter([$base, dirname($base), __DIR__, $base.'/public']));
    foreach ($sitios as $dir) {
        foreach (glob($dir.'/.env*') ?: [] as $fichero) {
            if (is_file($fichero) && realpath($fichero) !== realpath($base.'/.env')) {
                $otros[] = sprintf('%s/%s (%s · %s)', basename($dir), basename($fichero),
                    str_contains((string) file_get_contents($fichero), 'GOOGLE_ANALYTICS_ID') ? 'CONTIENE GOOGLE_ANALYTICS_ID' : 'sin esa variable',
                    date('Y-m-d H:i', (int) filemtime($fichero)));
            }
        }
    }
    $p('   Otros ficheros .env* cercanos: '.($otros === [] ? 'ninguno' : ''));
    foreach ($otros as $o) {
        $p('     · '.$o);
    }
}

// --- 4. Ficheros nuevos en su sitio ---------------------------------------------------------
$p();
$p('4) Ficheros de esta versión en el servidor');
if ($base !== '') {
    $f = function (string $ruta, ?string $contiene = null) use ($base, $p, $ok): void {
        $r = $base.'/'.$ruta;
        if (! is_file($r)) {
            $p(sprintf('   %-48s FALTA', $ruta));

            return;
        }
        $txt = $contiene === null ? '' : (string) file_get_contents($r);
        $p(sprintf('   %-48s %s · modificado %s%s', $ruta, 'existe', date('Y-m-d H:i', (int) filemtime($r)),
            $contiene === null ? '' : ' · contiene «'.$contiene.'»: '.$ok(str_contains($txt, $contiene))));
    };
    $f('app/Support/GoogleAnalytics.php');
    $f('app/Http/Middleware/HandleInertiaRequests.php', 'GoogleAnalytics::id()');
    $f('app/Http/Middleware/SecurityHeaders.php', 'GoogleAnalytics');
    $f('config/selecto.php', 'GOOGLE_ANALYTICS_ID');
    $p('   Copia guardada de la configuración (bootstrap/cache/config.php): '.(is_file($base.'/bootstrap/cache/config.php') ? 'EXISTE → ignora el .env, hay que borrarla' : 'no existe (correcto)'));
}

// --- 5. Memoria de PHP (OPcache) -----------------------------------------------------------
$p();
$p('5) Memoria de PHP (OPcache)');
if (function_exists('opcache_reset') && filter_var(ini_get('opcache.enable'), FILTER_VALIDATE_BOOLEAN)) {
    $p('   Activa · comprobar cambios en ficheros: '.(ini_get('opcache.validate_timestamps') ? 'sí' : 'NO (no se entera de ficheros nuevos)').' · cada '.ini_get('opcache.revalidate_freq').' s');
    $p('   Vaciada ahora mismo con opcache_reset(): '.(@opcache_reset() ? 'hecho' : 'no se ha podido'));
} else {
    $p('   No está activa o no se puede consultar.');
}

// --- 6. Lo que ve la web de verdad (arrancando Laravel) -------------------------------------
$p();
$p('6) Lo que lee la web de verdad (arrancando Laravel como en cada visita)');
$idWeb = null;
if ($base !== '') {
    try {
        require $base.'/vendor/autoload.php';
        $app = require $base.'/bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        $deConfig = config('selecto.google_analytics.id');
        $p('   config(selecto.google_analytics.id) = '.($deConfig === null ? 'null' : $recorta((string) $deConfig)));
        $p('   config(selecto.legal_actualizado)   = '.(string) config('selecto.legal_actualizado').' (la versión nueva trae 2026-12-05)');
        $idWeb = class_exists('App\\Support\\GoogleAnalytics') ? App\Support\GoogleAnalytics::id() : null;
        $p('   ID que acepta y comparte la web      = '.($idWeb === null ? 'NINGUNO (null)' : $recorta($idWeb)));
    } catch (Throwable $e) {
        $p('   Error al arrancar la aplicación: '.get_class($e).': '.substr($e->getMessage(), 0, 160));
    }
}

// --- 7. Parte visual compilada (www/build): ¿trae el banner de cookies? ---------------------
$p();
$p('7) Parte visual compilada (carpeta build junto a esta)');
$buildBanner = null; // true = el código compilado trae el banner · false = es de la versión vieja · null = no se pudo mirar
$carpetaBuild = __DIR__.'/build';
$manifest = null;
foreach ([$carpetaBuild.'/manifest.json', $carpetaBuild.'/.vite/manifest.json'] as $mf) {
    if (is_file($mf)) {
        $manifest = $mf;
        break;
    }
}
if ($manifest === null) {
    $p('   NO encuentro build/manifest.json junto a esta carpeta: falta subir la carpeta «build» del paquete nuevo.');
} else {
    $p('   manifest.json · '.number_format((int) filesize($manifest), 0, ',', '.').' bytes · modificado '.date('Y-m-d H:i', (int) filemtime($manifest)));
    $datos = json_decode((string) file_get_contents($manifest), true);
    $entrada = is_array($datos) ? ($datos['resources/js/app.js'] ?? null) : null;
    if (! is_array($entrada) || ! isset($entrada['file'])) {
        $p('   El manifest no tiene la entrada resources/js/app.js: la carpeta build está incompleta o dañada.');
    } else {
        $rutaApp = $carpetaBuild.'/'.$entrada['file'];
        $p('   Fichero principal que carga la web: '.$entrada['file'].(is_file($rutaApp)
            ? ' · '.number_format((int) filesize($rutaApp), 0, ',', '.').' bytes · modificado '.date('Y-m-d H:i', (int) filemtime($rutaApp))
            : ' · ¡NO EXISTE en el servidor! (subida a medias)'));
    }
    $js = glob($carpetaBuild.'/assets/*.js') ?: [];
    $css = glob($carpetaBuild.'/assets/*.css') ?: [];
    $conBanner = [];
    $conGoogle = [];
    foreach ($js as $fichero) {
        $t = (string) file_get_contents($fichero);
        if (str_contains($t, 'sx_cookies')) {
            $conBanner[] = basename($fichero);
        }
        if (str_contains($t, 'googletagmanager.com/gtag/js')) {
            $conGoogle[] = basename($fichero);
        }
    }
    $estilo = false;
    foreach ($css as $fichero) {
        if (str_contains((string) file_get_contents($fichero), 'sx-cookies')) {
            $estilo = true;
            break;
        }
    }
    $p('   Ficheros .js en build/assets: '.count($js).' · .css: '.count($css));
    $p('   Código del banner (sx_cookies) en: '.($conBanner === [] ? 'NINGÚN fichero → es la versión VIEJA' : implode(', ', $conBanner)));
    $p('   Carga de Google (gtag) en: '.($conGoogle === [] ? 'NINGÚN fichero' : implode(', ', $conGoogle)));
    $p('   Estilos del banner (sx-cookies) en los .css: '.($estilo ? 'SÍ' : 'NO'));
    $buildBanner = $conBanner !== [] && $conGoogle !== [] && $estilo;
    $viejos = array_filter($js, fn ($f) => filemtime($f) < filemtime($manifest) - 3600);
    if ($viejos !== []) {
        $p('   Aviso: '.count($viejos).' ficheros .js son más antiguos que el manifest en más de 1 hora: se mezclan versiones. Borra la carpeta build entera y sube la nueva.');
    }
}

// --- Conclusión ----------------------------------------------------------------------------
$p();
$p(str_repeat('=', 64));
if ($idWeb !== null && $buildBanner === true) {
    $p('CONCLUSIÓN: el servidor lee tu ID y la parte visual (build) trae el banner. Todo está en su sitio:');
    $p('  · abre la web en una ventana de incógnito y pulsa Ctrl+F5 (el navegador puede guardar la versión vieja);');
    $p('  · si aun así no sale, mira en F12 → Consola si hay algún error en rojo y envíalo.');
} elseif ($idWeb !== null && $buildBanner === false) {
    $p('CONCLUSIÓN: el servidor lee tu ID, pero la carpeta «build» del servidor es de la versión VIEJA o está subida a medias (sin el banner completo).');
    $p('  · en tu PC: git pull y npm run empaquetar:dinahosting:postgres (o la variante que uses);');
    $p('  · en FileZilla: borra la carpeta /selectoasesores/www/build y sube la carpeta build nueva del paquete.');
} elseif ($idWeb !== null) {
    $p('CONCLUSIÓN: el servidor lee tu ID, pero no encuentro la carpeta «build» junto a esta: sube la del paquete nuevo a www/.');
} elseif ($definida) {
    $p('CONCLUSIÓN: el servidor define la variable por su cuenta y tapa al .env. Hay que quitarla de ahí');
    $p('  (panel de Dinahosting, variables de entorno) o poner en ella el ID correcto.');
} elseif ($valorUtil === null || $valorUtil === '') {
    $p('CONCLUSIÓN: en el .env no hay un ID utilizable (falta, está vacío o comentado). Revisa el apartado 3.');
} else {
    $p('CONCLUSIÓN: el .env tiene un ID pero la web no lo acepta. Mira los apartados 3, 4 (¿faltan ficheros o');
    $p('  contienen la versión vieja?) y 6.');
}

// --- Se borra solo -------------------------------------------------------------------------
$terminado = true;
$borrado = @unlink(__FILE__);
$p();
$p($borrado
    ? 'Este fichero de diagnóstico se ha borrado solo del servidor.'
    : '⚠ NO se ha podido borrar este fichero: BÓRRALO TÚ ahora desde FileZilla (diagnostico-analitica.php).');

echo implode("\n", $sal), "\n";
