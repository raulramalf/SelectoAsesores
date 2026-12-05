<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Filtro ligero y sin terceros contra el envío automático de formularios (sin captcha):
 *  - «website» es un campo trampa que las personas no ven: si llega con algo, es un robot.
 *  - «_ts» es el instante (ms) en que se abrió el formulario: un envío antes de 2 segundos o
 *    sin marca de tiempo no lo hace una persona.
 * A un robot se le responde como si hubiera funcionado (sin guardar nada ni avisar) para que no
 * aprenda qué lo delata. El límite por IP (throttle:formularios) cubre el resto.
 */
class Antispam
{
    private const MINIMO_MS = 2000;

    public function handle(Request $request, Closure $next): Response
    {
        // Milisegundos desde 1970 (≈ 1,7 × 10^12) como decimales, no como enteros: en un PHP de 32 bits (el
        // de Dinahosting) un (int) de esa cifra se desborda y, al cruzar el desbordamiento, un envío legítimo
        // parecería un robot y se descartaría sin avisar.
        $ahora = microtime(true) * 1000;
        $marca = (float) $request->input('_ts');

        $robot = filled($request->input('website'))
            || $marca <= 0
            || $marca > $ahora + 60000
            || ($ahora - $marca) < self::MINIMO_MS;

        if (! $robot) {
            return $next($request);
        }

        Log::info('Formulario descartado por el filtro antispam', ['ip' => $request->ip(), 'ruta' => $request->path()]);

        return $request->is('contacto')
            ? redirect()->route('contacto')->with('success', 'Mensaje recibido. Te responderemos lo antes posible.')
            : redirect()->back()->with('flash', ['success' => 'Recibido. Revisaremos tu caso y te contactaremos para concretar una primera consulta.']);
    }
}
