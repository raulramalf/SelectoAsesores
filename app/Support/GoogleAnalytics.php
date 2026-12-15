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

    /**
     * ID de contenedor de Google Tag Manager (GTM-XXXXXXX) o null. Con él, la web carga Tag Manager (solo tras
     * «Aceptar») y las etiquetas de Google Ads / GA4 se configuran dentro del contenedor, no en el código.
     * Tiene prioridad sobre GOOGLE_ANALYTICS_ID: si hay GTM, GA4 se añade desde el contenedor.
     */
    public static function gtm(): ?string
    {
        $id = strtoupper(trim((string) config('selecto.google_tag_manager.id')));

        return preg_match('/^GTM-[A-Z0-9]{4,12}$/', $id) === 1 ? $id : null;
    }

    /** El ID que gobierna el banner y la carga de Google: el de Tag Manager si existe; si no, el de GA4. */
    public static function idConsentimiento(): ?string
    {
        return self::gtm() ?? self::id();
    }

    /** Orígenes de scripts que la CSP debe admitir mientras Google esté configurado. */
    public static function origenesScript(bool $publicidad = false): array
    {
        $origenes = ['https://*.googletagmanager.com'];
        if ($publicidad) {
            array_push($origenes, 'https://www.googleadservices.com', 'https://googleads.g.doubleclick.net', 'https://www.google.com');
        }

        return $origenes;
    }

    /** Orígenes a los que Google envía las mediciones (connect-src). */
    public static function origenesConexion(bool $publicidad = false): array
    {
        $origenes = ['https://*.google-analytics.com', 'https://*.analytics.google.com', 'https://*.googletagmanager.com'];
        if ($publicidad) {
            array_push($origenes, 'https://*.google.com', 'https://*.google.es', 'https://*.doubleclick.net', 'https://*.googleadservices.com', 'https://pagead2.googlesyndication.com');
        }

        return $origenes;
    }

    /** Marcos que Google Ads / Tag Manager pueden necesitar (frame-src). Solo con Tag Manager. */
    public static function origenesMarco(): array
    {
        return ['https://td.doubleclick.net', 'https://www.googletagmanager.com'];
    }
}
