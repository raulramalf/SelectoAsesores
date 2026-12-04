<?php

/*
|--------------------------------------------------------------------------
| Datos de negocio de Selecto Asesores (fuente única)
|--------------------------------------------------------------------------
|
| Todo lo que la web muestra sobre contacto, titular, precios y ofertas
| sale de aquí. Así hay UN solo teléfono, UN solo email y UNA sola tabla de
| precios en toda la web (hallazgos 3 y 5 de la auditoría del 12/11/2026).
|
| Lo que dependa de una decisión tuya (oferta, redes sociales, foto, títulos)
| está en blanco por defecto y NO se muestra hasta que lo rellenes en .env.
*/

return [

    /*
    | Titular (art. 10 LSSI-CE). Datos tomados del Aviso legal aprobado.
    */
    'titular' => [
        'nombre'           => 'Alejandro Ramírez Alfaro',
        'nombre_corto'     => 'Alejandro Ramírez',
        'forma'            => 'empresario individual (autónomo)',
        'nombre_comercial' => 'Selecto Asesores',
        'nif'              => '47265771N',
        'domicilio'        => 'Sevilla, España',
    ],

    /*
    | Contacto. Un solo teléfono y un solo email, en el dominio propio.
    | Instagram no se muestra hasta que haya una URL real. LinkedIn es la página de empresa;
    | para ocultarla pon SELECTO_LINKEDIN=off, o otra URL para cambiarla.
    */
    'contacto' => [
        'email'            => env('SELECTO_EMAIL', 'info@selectoasesores.es'),
        'telefono'         => env('SELECTO_TELEFONO', '684743250'),
        'telefono_visible' => env('SELECTO_TELEFONO_VISIBLE', '684 743 250'),
        'whatsapp'         => env('SELECTO_WHATSAPP', '34684743250'),
        'horario'          => env('SELECTO_HORARIO', 'Lunes a viernes, 9:00–14:00 y 16:00–19:00'),
        'instagram'        => env('SELECTO_INSTAGRAM'),   // URL completa, p. ej. https://www.instagram.com/...
        'linkedin'         => in_array(strtolower(trim((string) env('SELECTO_LINKEDIN'))), ['off', 'no', 'false', '0'], true)
            ? ''
            : (env('SELECTO_LINKEDIN') ?: 'https://www.linkedin.com/company/selecto-asesores/'),
    ],

    /*
    | Perfil de quien da la cara (/nosotros y landings).
    | - foto: ruta dentro de public/, p. ej. /images/alejandro.jpg
    | - formacion: SOLO si puedes acreditarla (título exacto y universidad).
    */
    'fundador' => [
        'nombre'    => 'Alejandro Ramírez',
        'foto'      => env('SELECTO_FUNDADOR_FOTO'),
        'formacion' => env('SELECTO_FUNDADOR_FORMACION'),
    ],

    /*
    | Tabla de precios ÚNICA. Autónomos y empresas se indican sin IVA;
    | particulares con IVA incluido (así lo dice el Aviso legal, apartado 5).
    | Decisión recomendada en la auditoría: entrada autónomos = 80 €/mes.
    */
    'precios' => [
        'autonomos'    => ['desde' => 80,  'periodo' => 'mes', 'iva' => 'sin'],
        'empresas'     => ['desde' => 200, 'periodo' => 'mes', 'iva' => 'sin'],
        'particulares' => ['desde' => 30,  'periodo' => null,  'iva' => 'incluido'],
    ],

    /*
    | Oferta de lanzamiento. Desactivada por defecto: la auditoría exige
    | condiciones escritas y FECHA DE FIN reales antes de publicarla, sin
    | precio tachado ni urgencia inventada. Se muestra solo si activa=true,
    | hay fecha de fin (YYYY-MM-DD) y esa fecha no ha pasado.
    */
    'oferta' => [
        'activa'      => (bool) env('SELECTO_OFERTA_ACTIVA', false),
        'precio'      => (int) env('SELECTO_OFERTA_PRECIO', 200),
        'meses'       => (int) env('SELECTO_OFERTA_MESES', 3),
        'hasta'       => env('SELECTO_OFERTA_HASTA'),
        'condiciones' => env('SELECTO_OFERTA_CONDICIONES'),
    ],

    /*
    | Interruptores de funcionalidades.
    | La calculadora NO debe publicarse hasta contrastar con el BOE los
    | parámetros marcados como pendientes (ver config/calculadora.php).
    | La publicidad de la subvención se retira con SELECTO_SUBVENCION=false
    | cuando ya no haga falta mostrarla (confírmalo en las bases de la ayuda).
    */
    'funciones' => [
        'test_fiscal' => (bool) env('SELECTO_TEST_FISCAL', true),
        'calculadora' => (bool) env('SELECTO_CALCULADORA', false),
        // Publicidad de la subvención para el fomento del trabajo autónomo en Andalucía
        // (logotipos y texto en el pie y sección «Financiación pública» de Nosotros).
        'subvencion'  => (bool) env('SELECTO_SUBVENCION', true),
    ],

    /*
    | Estilo de la cabecera (menú superior): izquierda | bloque | centrada | clasica.
    |   izquierda → monograma a la izquierda, menú y acciones agrupados a la derecha.
    |   bloque   → monograma en un recuadro propio pegado al borde, con el menú a su lado.
    |   centrada → monograma en el centro, menú a la izquierda y acciones a la derecha.
    |   clasica  → monograma a la izquierda, menú pegado a él y acciones a la derecha.
    */
    'cabecera' => env('SELECTO_CABECERA', 'izquierda'),

    /*
    | Fecha de la última revisión de los contenidos informativos de la web
    | (se muestra como «Contenido actualizado el …»).
    */
    'contenido_actualizado' => env('SELECTO_CONTENIDO_ACTUALIZADO', '2026-12-03'),

    /*
    | Fecha de la última modificación de los textos legales (aviso legal,
    | privacidad y cookies). Cámbiala cada vez que los edites.
    */
    'legal_actualizado' => env('SELECTO_LEGAL_ACTUALIZADO', '2026-12-03'),

    /*
    | Analítica SIN cookies (Plausible o Umami). Vacía = no se carga nada.
    |
    | plausible: ANALITICA_PROVEEDOR=plausible
    |            ANALITICA_DOMINIO=selectoasesores.es
    |            ANALITICA_SCRIPT=https://plausible.io/js/script.js   (o tu instancia)
    | umami:     ANALITICA_PROVEEDOR=umami
    |            ANALITICA_DOMINIO=<website-id>
    |            ANALITICA_SCRIPT=https://cloud.umami.is/script.js    (o tu instancia)
    |
    | Con una herramienta sin cookies no se necesita banner de cookies.
    | Si algún día usas GA4 o similar, HAY que añadir banner y cambiar la
    | política de cookies.
    */
    'analitica' => [
        'proveedor' => env('ANALITICA_PROVEEDOR'),
        'dominio'   => env('ANALITICA_DOMINIO'),
        'script'    => env('ANALITICA_SCRIPT'),
    ],

    /*
    | Aviso por email de cada solicitud nueva (reserva, contacto, test,
    | calculadora). Pon MAIL_MAILER=smtp (y credenciales) en producción.
    */
    'avisos' => [
        'email' => env('SELECTO_AVISOS_EMAIL', env('SELECTO_EMAIL', 'info@selectoasesores.es')),
    ],
];
