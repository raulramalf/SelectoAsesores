<?php

namespace App\Http\Middleware;

use App\Support\GoogleAnalytics;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeceras de seguridad de las respuestas dinámicas (Laravel). Los ficheros estáticos
 * (CSS, JS, imágenes) los sirve el servidor web: sus cabeceras van en public/web.config (IIS)
 * y docker/nginx/default.conf. Mantén las tres definiciones alineadas.
 *
 * CSP: los scripts solo se ejecutan si son del propio origen o llevan el «nonce» de la
 * petición (el de @vite y el de @routes de Ziggy). No hay 'unsafe-inline' ni 'unsafe-eval'.
 * Las fuentes están autoalojadas y la web no carga terceros, así que todo es 'self'. La única excepción
 * es Google Analytics 4: solo si hay un ID válido (GOOGLE_ANALYTICS_ID) se admiten los orígenes de Google
 * en script-src y connect-src (y gtag.js solo se descarga si el visitante acepta las cookies de análisis).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('security.headers')) {
            return $next($request);
        }

        // Debe llamarse antes de pintar la vista: @vite y @routes leen este nonce.
        $csp = config('security.csp.enabled') && ! Vite::isRunningHot();
        if ($csp) {
            Vite::useCspNonce();
        }

        $response = $next($request);

        // No pisar lo que ya haya decidido un controlador concreto (p. ej. descargas de documentos).
        $poner = fn (string $nombre, string $valor) => $response->headers->has($nombre) || $response->headers->set($nombre, $valor);

        $poner('X-Content-Type-Options', 'nosniff');
        $poner('X-Frame-Options', 'SAMEORIGIN');
        $poner('Referrer-Policy', 'strict-origin-when-cross-origin');
        $poner('Permissions-Policy', 'accelerometer=(), camera=(), geolocation=(), gyroscope=(), magnetometer=(), microphone=(), payment=(), usb=(), interest-cohort=()');
        $poner('Cross-Origin-Opener-Policy', 'same-origin');
        $poner('X-Permitted-Cross-Domain-Policies', 'none');

        if ($request->isSecure() && ($edad = (int) config('security.hsts.max_age')) > 0) {
            $hsts = "max-age={$edad}";
            if (config('security.hsts.include_subdomains')) {
                $hsts .= '; includeSubDomains';
            }
            if (config('security.hsts.preload')) {
                $hsts .= '; preload';
            }
            $poner('Strict-Transport-Security', $hsts);
        }

        if ($csp) {
            $nombre = config('security.csp.report_only') ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy';
            $poner($nombre, $this->politica($request));
        }

        // El servidor de aplicaciones no debe anunciar la tecnología (IIS lo quita además en web.config).
        if (function_exists('header_remove')) {
            @header_remove('X-Powered-By');
        }
        $response->headers->remove('X-Powered-By');

        return $response;
    }

    private function politica(Request $request): string
    {
        $nonce = Vite::cspNonce();
        $extra = fn (string $clave) => trim((string) config("security.csp.{$clave}"));

        // Google Analytics 4: sus orígenes se añaden solo con un ID de medición válido.
        $google = GoogleAnalytics::idConsentimiento() !== null;
        // Con Google Tag Manager se admiten además los orígenes de Google Ads (conversiones). Con solo GA4, no.
        $publicidad = GoogleAnalytics::gtm() !== null;
        $marcos = array_values(array_filter([
            $extra('frame_extra') !== '' ? $extra('frame_extra') : null,
            ...($publicidad ? GoogleAnalytics::origenesMarco() : []),
        ]));

        $directivas = [
            'default-src' => ["'self'"],
            'script-src' => array_filter(["'self'", $nonce ? "'nonce-{$nonce}'" : null, $extra('script_extra'), ...($google ? GoogleAnalytics::origenesScript($publicidad) : [])]),
            // Vite genera hojas de estilo externas; los estilos de los componentes se aplican por CSSOM.
            'style-src' => ["'self'"],
            // data: para el QR del 2FA y miniaturas; blob: para la vista previa del avatar antes de subirlo
            // (la crea el propio navegador con el archivo elegido); https: para las imágenes de las noticias de n8n.
            'img-src' => ["'self'", 'data:', 'blob:', 'https:'],
            'font-src' => ["'self'"],
            'connect-src' => array_filter(["'self'", $extra('connect_extra'), ...($google ? GoogleAnalytics::origenesConexion($publicidad) : [])]),
            'frame-src' => $marcos !== [] ? $marcos : ["'none'"],
            'object-src' => ["'none'"],
            'base-uri' => ["'self'"],
            'form-action' => ["'self'"],
            'frame-ancestors' => ["'self'"],
            'manifest-src' => ["'self'"],
            'worker-src' => ["'self'"],
        ];

        $partes = [];
        foreach ($directivas as $nombre => $valores) {
            $partes[] = $nombre.' '.implode(' ', $valores);
        }
        if ($request->isSecure()) {
            $partes[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $partes);
    }
}
