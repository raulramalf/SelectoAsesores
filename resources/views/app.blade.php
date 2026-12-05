@php
    // Metadatos SEO de la ruta (los comparte HandleInertiaRequests). Valor de respaldo por si
    // esta vista se renderiza sin pasar por ese middleware.
    $seo = $seo ?? \App\Support\Seo::para(null);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title inertia>{{ $seo['title'] }}</title>

        {{-- SEO: las etiquetas con el atributo "inertia" las sustituye SeoHead.vue al navegar sin recargar --}}
        @if (! empty($seo['description']))
            <meta inertia="description" name="description" content="{{ $seo['description'] }}">
        @endif
        <meta inertia="robots" name="robots" content="{{ $seo['robots'] }}">
        @if (! empty($seo['canonical']))
            <link inertia="canonical" rel="canonical" href="{{ $seo['canonical'] }}">
            <meta inertia="og:url" property="og:url" content="{{ $seo['canonical'] }}">
        @endif
        <meta inertia="og:type" property="og:type" content="{{ $seo['type'] }}">
        <meta inertia="og:site_name" property="og:site_name" content="Selecto Asesores">
        <meta inertia="og:locale" property="og:locale" content="es_ES">
        <meta inertia="og:title" property="og:title" content="{{ $seo['title'] }}">
        @if (! empty($seo['description']))
            <meta inertia="og:description" property="og:description" content="{{ $seo['description'] }}">
        @endif
        <meta inertia="og:image" property="og:image" content="{{ $seo['image'] }}">
        <meta inertia="twitter:card" name="twitter:card" content="summary_large_image">

        {{-- Iconos propios y ligeros (antes el logo era un favicon.ico de 1,4 MB). Google pide un cuadrado múltiplo de 48 px (aquí 192) --}}
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.png" type="image/png" sizes="192x192">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @if (! empty($seo['jsonld']))
            <script type="application/ld+json">{!! json_encode($seo['jsonld'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
        @endif

        {{-- El nonce de la CSP lo pone App\Http\Middleware\SecurityHeaders (null si la CSP está desactivada) --}}
        @routes(null, \Illuminate\Support\Facades\Vite::cspNonce())
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased bg-brand-dark text-white selection:bg-brand-gold selection:text-brand-dark">
        @inertia
    </body>
</html>
