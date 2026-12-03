<?php

/*
|--------------------------------------------------------------------------
| Cabeceras de seguridad HTTP (App\Http\Middleware\SecurityHeaders)
|--------------------------------------------------------------------------
| Valores por defecto pensados para producción detrás de HTTPS. Todo se puede
| ajustar por entorno sin tocar código. Ver docs/SEGURIDAD-SERVIDOR.md.
*/

return [
    // Interruptor general (apágalo solo para diagnosticar).
    'headers' => (bool) env('SECURITY_HEADERS', true),

    // HSTS: solo se envía cuando la petición llega por HTTPS.
    'hsts' => [
        'max_age' => (int) env('SECURITY_HSTS_MAX_AGE', 31536000),
        // Actívalo solo si TODOS los subdominios se sirven por HTTPS.
        'include_subdomains' => (bool) env('SECURITY_HSTS_SUBDOMAINS', false),
        // «preload» no se puede deshacer fácilmente: actívalo solo tras valorarlo (ver docs).
        'preload' => (bool) env('SECURITY_HSTS_PRELOAD', false),
    ],

    // Política de contenido (CSP).
    'csp' => [
        'enabled' => (bool) env('SECURITY_CSP', true),
        // true = solo informa en la consola del navegador y no bloquea (útil en el primer despliegue).
        'report_only' => (bool) env('SECURITY_CSP_REPORT_ONLY', false),
        // Orígenes extra permitidos, separados por espacios (p. ej. si se añade un servicio externo).
        'script_extra' => env('SECURITY_CSP_SCRIPT_EXTRA', ''),
        'frame_extra' => env('SECURITY_CSP_FRAME_EXTRA', ''),
        'connect_extra' => env('SECURITY_CSP_CONNECT_EXTRA', ''),
    ],
];
