<?php

namespace App\Support;

/**
 * Metadatos SEO por ruta: título, description, robots, canonical y Open Graph.
 *
 * Los renderiza el servidor en resources/views/app.blade.php (así los ven los
 * rastreadores que no ejecutan JavaScript) y los repite el cliente con el
 * componente SeoHead.vue para que cambien al navegar sin recargar.
 *
 * Reglas de la auditoría: título de hasta 60 caracteres, description de hasta
 * 155, únicos en cada página, con canonical y Open Graph.
 */
class Seo
{
    public const TITULO_MAX = 60;
    public const DESCRIPCION_MAX = 155;

    /**
     * Páginas públicas. 'sitemap' indica si entra en /sitemap.xml;
     * 'funcion' la liga a un interruptor de config/selecto.php.
     */
    public static function paginas(): array
    {
        return [
            'home' => [
                'path'        => '/',
                'title'       => 'Asesoría fiscal para autónomos en Sevilla | Selecto Asesores',
                'description' => 'Asesoría fiscal y contable para autónomos y pequeños negocios. Entiende tus impuestos y ten tus cuentas en orden. Cuéntanos tu caso.',
                'sitemap'     => true,
            ],
            'autonomos' => [
                'path'        => '/autonomos',
                'title'       => 'Alta y gestión fiscal para autónomos | Selecto Asesores',
                'description' => 'Te ayudamos a darte de alta como autónomo, entender tus cuotas e impuestos y presentar cada trimestre sin sorpresas. Cuéntanos tu caso.',
                'sitemap'     => true,
            ],
            'ecommerce' => [
                'path'        => '/ecommerce',
                'title'       => 'Asesoría para ecommerce y marketplaces | Selecto Asesores',
                'description' => 'Ordenamos el IVA, las ventas y las comisiones de tu tienda online o marketplace para que cada trimestre salga con números claros. Cuéntanos tu caso.',
                'sitemap'     => true,
            ],
            'servicios' => [
                'path'        => '/servicios',
                'title'       => 'Servicios y precios de asesoría | Selecto Asesores',
                'description' => 'Asesoría fiscal, contable y laboral para autónomos, empresas y particulares. Mira qué incluye cada servicio y desde qué precio.',
                'sitemap'     => true,
            ],
            'nosotros' => [
                'path'        => '/nosotros',
                'title'       => 'Quién te atiende y cómo trabajamos | Selecto Asesores',
                'description' => 'Conoce a Alejandro Ramírez, la persona que lleva tu caso de principio a fin, y cómo trabajamos en cuatro pasos.',
                'sitemap'     => true,
            ],
            'contacto' => [
                'path'        => '/contacto',
                'title'       => 'Contacto | Selecto Asesores',
                'description' => 'Escríbenos o llámanos para resolver tus dudas fiscales y contables. Datos de contacto y formulario de consulta.',
                'sitemap'     => true,
            ],
            'reserva' => [
                'path'        => '/reserva',
                'title'       => 'Cuéntanos tu caso | Selecto Asesores',
                'description' => 'Cuéntanos tu situación en un minuto: nombre, forma de contacto y motivo. Te respondemos para concretar una primera consulta.',
                'sitemap'     => true,
            ],
            'test.fiscal' => [
                'path'        => '/test-orden-fiscal',
                'title'       => 'Test de orden fiscal gratuito | Selecto Asesores',
                'description' => 'Responde unas preguntas en menos de 2 minutos y descubre en qué punto está tu orden fiscal y qué tres cosas conviene hacer primero.',
                'sitemap'     => true,
                'funcion'     => 'test_fiscal',
            ],
            'calculadora' => [
                'path'        => '/calculadora-autonomos',
                'title'       => 'Calculadora de cuota de autónomo | Selecto Asesores',
                'description' => 'Estima tu cuota de autónomo, el IRPF y cuánto te queda de lo que facturas. Cálculo orientativo para autónomos en Andalucía.',
                'sitemap'     => true,
                'funcion'     => 'calculadora',
            ],
            'noticias' => [
                'path'        => '/noticias',
                'title'       => 'Actualidad fiscal | Selecto Asesores',
                'description' => 'Novedades tributarias seleccionadas y revisadas: AEAT, IRPF, IVA y autónomos.',
                'sitemap'     => true,
                'funcion'     => 'noticias',
            ],
            // Textos legales: se pueden leer, pero no tienen que posicionar.
            'legal.notice' => [
                'path'        => '/aviso-legal',
                'title'       => 'Aviso legal | Selecto Asesores',
                'description' => 'Aviso legal de Selecto Asesores: titular del sitio web, condiciones de uso, precios, propiedad intelectual y legislación aplicable.',
                'robots'      => 'noindex, follow',
            ],
            'privacy.policy' => [
                'path'        => '/politica-de-privacidad',
                'title'       => 'Política de privacidad | Selecto Asesores',
                'description' => 'Quién trata tus datos, para qué, con qué base jurídica, cuánto tiempo los conservamos y cómo ejercer tus derechos.',
                'robots'      => 'noindex, follow',
            ],
            'cookie.policy' => [
                'path'        => '/politica-de-cookies',
                'title'       => 'Política de cookies | Selecto Asesores',
                'description' => 'Cookies que usa este sitio web: solo las técnicas necesarias. No usamos cookies de seguimiento ni publicitarias.',
                'robots'      => 'noindex, follow',
            ],
        ];
    }

    /** URL absoluta con el dominio canónico (APP_URL), no el del host que recibe la petición. */
    public static function url(string $path = '/'): string
    {
        return rtrim((string) config('app.url'), '/') . '/' . ltrim($path, '/');
    }

    /**
     * Metadatos de una ruta. Las rutas que no son públicas (login, paneles,
     * perfil…) salen con noindex.
     *
     * @param  array{noticias_visibles?: bool}  $contexto
     */
    public static function para(?string $ruta, array $contexto = []): array
    {
        $nombre = (string) config('app.name', 'Selecto Asesores');
        $pagina = $ruta !== null ? (self::paginas()[$ruta] ?? null) : null;

        if ($pagina === null) {
            return [
                'title'       => $nombre,
                'description' => null,
                'robots'      => 'noindex, nofollow',
                'canonical'   => null,
                'image'       => self::url('/images/og-default.png'),
                'type'        => 'website',
                'jsonld'      => null,
            ];
        }

        $robots = $pagina['robots'] ?? 'index, follow';

        // La página de noticias no se indexa mientras no tenga artículos revisados.
        if ($ruta === 'noticias' && empty($contexto['noticias_visibles'])) {
            $robots = 'noindex, follow';
        }

        return [
            'title'       => $pagina['title'],
            'description' => $pagina['description'],
            'robots'      => $robots,
            'canonical'   => self::url($pagina['path']),
            'image'       => self::url('/images/og-default.png'),
            'type'        => 'website',
            'jsonld'      => $ruta === 'home' ? self::datosEstructurados($pagina['description']) : null,
        ];
    }

    /**
     * Entradas de /sitemap.xml: solo páginas indexables y con su función activa.
     *
     * @return list<string> URLs absolutas
     */
    public static function urlsSitemap(bool $hayNoticias = false): array
    {
        $urls = [];

        foreach (self::paginas() as $pagina) {
            if (empty($pagina['sitemap'])) {
                continue;
            }

            $funcion = $pagina['funcion'] ?? null;
            if ($funcion === 'noticias') {
                if (! $hayNoticias) {
                    continue;
                }
            } elseif ($funcion !== null && ! config("selecto.funciones.{$funcion}")) {
                continue;
            }

            $urls[] = self::url($pagina['path']);
        }

        return $urls;
    }

    /**
     * JSON-LD de la portada: el sitio web (nombre que Google enseña en los resultados) y el despacho
     * (ProfessionalService, solo datos ya confirmados: sin calle ni horario). Son dos objetos en una lista.
     *
     * @return list<array<string, mixed>>
     */
    private static function datosEstructurados(string $descripcion): array
    {
        $contacto = config('selecto.contacto');
        $titular  = config('selecto.titular');
        $fundador = config('selecto.fundador');
        $redes    = array_values(array_filter([$contacto['linkedin'] ?? null, $contacto['instagram'] ?? null]));

        $sitio = [
            '@context'      => 'https://schema.org',
            '@type'         => 'WebSite',
            'name'          => $titular['nombre_comercial'],
            'alternateName' => parse_url(self::url('/'), PHP_URL_HOST) ?: null,
            'url'           => self::url('/'),
            'inLanguage'    => 'es-ES',
        ];

        $despacho = [
            '@context'    => 'https://schema.org',
            '@type'       => 'ProfessionalService',
            'name'        => $titular['nombre_comercial'],
            'url'         => self::url('/'),
            'logo'        => self::url('/favicon.png'),
            'image'       => self::url('/images/og-default.png'),
            'description' => $descripcion,
            'telephone'   => '+34' . preg_replace('/\D+/', '', (string) $contacto['telefono']),
            'email'       => $contacto['email'],
            'founder'     => array_filter([
                '@type'  => 'Person',
                'name'   => $titular['nombre'],
                'image'  => ! empty($fundador['foto']) ? self::url($fundador['foto']) : null,
                'sameAs' => ! empty($fundador['linkedin']) ? [$fundador['linkedin']] : null,
            ]),
            'address'     => [
                '@type'           => 'PostalAddress',
                'addressLocality' => 'Sevilla',
                'addressCountry'  => 'ES',
            ],
            'areaServed'  => [
                ['@type' => 'City', 'name' => 'Sevilla'],
                ['@type' => 'AdministrativeArea', 'name' => 'Aljarafe'],
                ['@type' => 'Country', 'name' => 'España'],
            ],
            ...($redes ? ['sameAs' => $redes] : []),
        ];

        return [array_filter($sitio), $despacho];
    }
}
