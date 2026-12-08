<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Construye los metadatos SEO (title, description, canonical, robots, Open Graph)
 * y el JSON-LD del negocio a partir de config/seo.php.
 *
 * Se calcula en el servidor y se pinta en el HTML inicial (resources/views/app.blade.php),
 * así que lo ven Google y los rastreadores de IA aunque no ejecuten JavaScript.
 */
class Seo
{
    public static function forRequest(Request $request): array
    {
        $name  = $request->route()?->getName();
        $page  = $name ? config("seo.pages.{$name}") : null;
        $brand = config('seo.name');

        // Cualquier ruta que no esté en config('seo.pages') (login, paneles, perfil...) no se indexa.
        if (! $page) {
            return [
                'title'       => $brand,
                'description' => null,
                'canonical'   => null,
                'robots'      => 'noindex,nofollow',
                'image'       => null,
                'schema'      => null,
            ];
        }

        return [
            'title'       => $page['title'],
            'description' => $page['description'],
            // Canónica sin querystring (evita duplicados por ?utm_..., ?page=...).
            'canonical'   => url($request->path()),
            'robots'      => 'index,follow,max-snippet:-1,max-image-preview:large',
            'image'       => url(config('seo.default_image')),
            'schema'      => ! empty($page['schema']) ? self::localBusiness() : null,
        ];
    }

    /**
     * schema.org ProfessionalService. Solo incluye campos que estén configurados:
     * nunca se publican datos de ejemplo.
     */
    public static function localBusiness(): array
    {
        $c = config('seo');

        $data = [
            '@context'    => 'https://schema.org',
            '@type'       => 'ProfessionalService',
            '@id'         => url('/') . '#negocio',
            'name'        => $c['name'],
            'url'         => url('/'),
            'logo'        => url('/favicon.png'),
            'image'       => url($c['default_image']),
            'description' => $c['pages']['home']['description'],
            'areaServed'  => [
                '@type' => 'City',
                'name'  => $c['city'],
            ],
            'knowsAbout'  => $c['services'],
        ];

        if (! empty($c['legal_name'])) {
            $data['legalName'] = $c['legal_name'];
        }
        if (! empty($c['phone'])) {
            $data['telephone'] = $c['phone'];
        }
        if (! empty($c['email'])) {
            $data['email'] = $c['email'];
        }
        if (! empty($c['maps_url'])) {
            $data['hasMap'] = $c['maps_url'];
        }
        if (! empty($c['same_as'])) {
            $data['sameAs'] = $c['same_as'];
        }

        // La dirección solo se publica si está completa.
        if (! empty($c['street']) && ! empty($c['postal_code'])) {
            $data['address'] = [
                '@type'           => 'PostalAddress',
                'streetAddress'   => $c['street'],
                'postalCode'      => $c['postal_code'],
                'addressLocality' => $c['city'],
                'addressRegion'   => $c['region'],
                'addressCountry'  => $c['country'],
            ];
        }

        if (! empty($c['opening_hours'])) {
            $data['openingHoursSpecification'] = array_map(fn ($h) => [
                '@type'     => 'OpeningHoursSpecification',
                'dayOfWeek' => $h['days'],
                'opens'     => $h['opens'],
                'closes'    => $h['closes'],
            ], $c['opening_hours']);
        }

        return $data;
    }
}
