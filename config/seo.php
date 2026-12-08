<?php

/*
|--------------------------------------------------------------------------
| SEO y datos del negocio (SEO local)
|--------------------------------------------------------------------------
|
| Estos datos alimentan los metadatos de cada página y el JSON-LD
| (schema.org "ProfessionalService") que leen Google y los buscadores de IA.
|
| IMPORTANTE: el nombre, la dirección y el teléfono (NAP) deben ser
| IDÉNTICOS a los de la ficha de Google Business Profile y a los de
| cualquier directorio donde aparezcas. Rellena los valores en el .env;
| lo que esté vacío simplemente no se publica (no se inventa nada).
|
*/

return [

    'name'        => env('SEO_BUSINESS_NAME', 'Selecto Asesores'),
    'legal_name'  => env('SEO_LEGAL_NAME'),
    'city'        => env('SEO_CITY', 'Sevilla'),
    'region'      => env('SEO_REGION', 'Andalucía'),
    'country'     => env('SEO_COUNTRY', 'ES'),

    // Dirección física (la misma que en Google Business Profile)
    'street'      => env('SEO_STREET'),        // p. ej. "Calle Ejemplo, 12, 1ºA"
    'postal_code' => env('SEO_POSTAL_CODE'),   // p. ej. "41001"

    // Contacto (formato internacional para el teléfono)
    'phone'       => env('SEO_PHONE', '+34684743250'),
    'email'       => env('SEO_EMAIL'),

    // Enlace "Compartir" de tu ficha de Google Business Profile
    // (https://maps.app.goo.gl/...). Se publica como "hasMap".
    'maps_url'    => env('SEO_MAPS_URL'),

    // Perfiles oficiales separados por comas: LinkedIn, Instagram, ficha de Google...
    'same_as'     => array_values(array_filter(array_map('trim', explode(',', (string) env('SEO_SAME_AS', ''))))),

    // Horario (coincide con la página de Contacto)
    'opening_hours' => [
        ['days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'], 'opens' => '09:00', 'closes' => '14:00'],
        ['days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'], 'opens' => '16:00', 'closes' => '19:00'],
    ],

    // Imagen para compartir en redes (1200x630 recomendado). Ruta dentro de /public.
    'default_image' => env('SEO_DEFAULT_IMAGE', '/favicon.png'),

    // Servicios que se anuncian en el schema.org
    'services' => [
        'Asesoría fiscal',
        'Declaración de la Renta',
        'Contabilidad',
        'Asesoría laboral',
        'Asesoría para autónomos y pymes',
    ],

    /*
    | Metadatos por ruta. Las rutas que NO aparezcan aquí (login, paneles,
    | perfil, etc.) se sirven con "noindex" para que no entren en Google.
    | "schema" => true añade el JSON-LD del negocio a esa página.
    */
    'pages' => [
        'home' => [
            'title'       => 'Asesoría fiscal en Sevilla para autónomos y pymes | Selecto Asesores',
            'description' => 'Asesoría fiscal, contable y laboral en Sevilla para autónomos, pymes y particulares. Declaración de la Renta, IVA, impuestos y contabilidad con un asesor personal. Primera consulta gratuita.',
            'schema'      => true,
        ],
        'servicios' => [
            'title'       => 'Servicios de asesoría fiscal, contable y laboral en Sevilla | Selecto Asesores',
            'description' => 'Declaración de la Renta, asesoría fiscal para autónomos y empresas, contabilidad, IVA, impuestos y gestión laboral en Sevilla. Conoce todos los servicios de Selecto Asesores.',
        ],
        'nosotros' => [
            'title'       => 'Sobre nosotros: tu asesoría de confianza en Sevilla | Selecto Asesores',
            'description' => 'Conoce al equipo de Selecto Asesores: asesores fiscales en Sevilla que simplifican la gestión fiscal, contable y laboral de autónomos y pymes con trato cercano y un asesor personal.',
        ],
        'contacto' => [
            'title'       => 'Contacto | Asesoría fiscal en Sevilla | Selecto Asesores',
            'description' => 'Contacta con Selecto Asesores: llámanos, escríbenos o visítanos en Sevilla. Horario de lunes a viernes. Respondemos todas las consultas en menos de 24 horas.',
            'schema'      => true,
        ],
        'reserva' => [
            'title'       => 'Reserva tu cita con un asesor fiscal en Sevilla | Selecto Asesores',
            'description' => 'Reserva online tu primera consulta gratuita con un asesor fiscal de Selecto Asesores en Sevilla: renta, autónomos, sociedades, IVA y contabilidad.',
        ],
        'noticias' => [
            'title'       => 'Actualidad fiscal y laboral para autónomos y empresas | Selecto Asesores',
            'description' => 'Últimas novedades fiscales, laborales y para autónomos seleccionadas por el equipo de Selecto Asesores, asesoría fiscal en Sevilla.',
        ],
        'legal.notice' => [
            'title'       => 'Aviso legal | Selecto Asesores',
            'description' => 'Aviso legal de Selecto Asesores.',
        ],
        'privacy.policy' => [
            'title'       => 'Política de privacidad | Selecto Asesores',
            'description' => 'Política de privacidad de Selecto Asesores.',
        ],
        'cookie.policy' => [
            'title'       => 'Política de cookies | Selecto Asesores',
            'description' => 'Política de cookies de Selecto Asesores.',
        ],
    ],

    // Rutas públicas que entran en sitemap.xml: nombre de ruta => [changefreq, priority]
    'sitemap' => [
        'home'           => ['weekly',  '1.0'],
        'servicios'      => ['monthly', '0.9'],
        'nosotros'       => ['monthly', '0.7'],
        'contacto'       => ['monthly', '0.8'],
        'reserva'        => ['monthly', '0.8'],
        'noticias'       => ['daily',   '0.6'],
        'legal.notice'   => ['yearly',  '0.1'],
        'privacy.policy' => ['yearly',  '0.1'],
        'cookie.policy'  => ['yearly',  '0.1'],
    ],
];
