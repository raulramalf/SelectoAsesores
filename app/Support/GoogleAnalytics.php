<?php

namespace App\Support;

/**
 * Google Analytics 4 (opcional). Un solo sitio donde se valida el ID de medición, para que el
 * panel (props de Inertia) y la CSP decidan lo mismo: sin ID válido no se carga nada de Google,
 * no se muestra banner y la CSP sigue siendo «solo 'self'».
 *
 * El ID tiene la forma G-XXXXXXXXXX y NO es un secreto (va en el código de la página).
 */
class GoogleAnalytics
{
    /** El ID de medición configurado, normalizado, o null si no hay o no tiene forma de ID de GA4. */
    public static function id(): ?string
    {
        $id = strtoupper(trim((string) config('selecto.google_analytics.id')));

        return preg_match('/^G-[A-Z0-9]{4,20}$/', $id) === 1 ? $id : null;
    }

    /** Orígenes de scripts que la CSP debe admitir mientras Google Analytics esté configurado. */
    public static function origenesScript(): array
    {
        return ['https://*.googletagmanager.com'];
    }

    /** Orígenes a los que gtag.js envía las mediciones (connect-src). */
    public static function origenesConexion(): array
    {
        return ['https://*.google-analytics.com', 'https://*.analytics.google.com', 'https://*.googletagmanager.com'];
    }
}
