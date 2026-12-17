<?php

namespace App\Support;

/**
 * Google Ads (opcional): medición de conversiones de anuncios. Un solo sitio donde se validan el ID y las
 * etiquetas de conversión, para que el panel (props de Inertia) y la CSP decidan lo mismo: sin ID válido no
 * existe la categoría «Publicidad» del banner y no se admite ningún origen de Google Ads en la CSP.
 *
 * El ID tiene la forma AW-1234567890 y NO es un secreto (va en el código de la página). Solo se carga si el
 * visitante acepta la categoría «Publicidad»; sin personalización de anuncios ni remarketing.
 */
class GoogleAds
{
    /**
     * El ID de Google Ads configurado, normalizado, o null si no hay, no tiene forma de ID o falta Google Analytics:
     * «Publicidad» es una segunda categoría del banner que se añade a «Analítica», no una sustituta.
     */
    public static function id(): ?string
    {
        if (GoogleAnalytics::id() === null) {
            return null;
        }

        $id = strtoupper(trim((string) config('selecto.google_ads.id')));

        return preg_match('/^AW-[0-9]{6,15}$/', $id) === 1 ? $id : null;
    }

    /**
     * Etiquetas de conversión por evento de la web: «form_submit=AbC-123,phone_click=XyZ_456» →
     * ['form_submit' => 'AbC-123', 'phone_click' => 'XyZ_456']. Se descarta lo que no tenga forma válida.
     *
     * @return array<string, string>
     */
    public static function conversiones(): array
    {
        if (self::id() === null) {
            return [];
        }

        $salida = [];
        foreach (explode(',', (string) config('selecto.google_ads.conversiones')) as $par) {
            [$evento, $etiqueta] = array_pad(array_map('trim', explode('=', $par, 2)), 2, '');
            if (preg_match('/^[a-z][a-z0-9_]{1,40}$/', $evento) === 1 && preg_match('/^[A-Za-z0-9_-]{6,40}$/', $etiqueta) === 1) {
                $salida[$evento] = $etiqueta;
            }
        }

        return $salida;
    }

    /** Orígenes de scripts que la CSP debe admitir mientras Google Ads esté configurado. */
    public static function origenesScript(): array
    {
        return ['https://*.googletagmanager.com', 'https://www.googleadservices.com'];
    }

    /** Orígenes a los que gtag.js envía las conversiones (connect-src). */
    public static function origenesConexion(): array
    {
        return [
            'https://*.googletagmanager.com',
            'https://www.google.com',
            'https://www.googleadservices.com',
            'https://*.doubleclick.net',
        ];
    }
}
