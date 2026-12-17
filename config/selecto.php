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
    | Dirección del sitio web que se indica en el Aviso legal (art. 10 LSSI-CE: «su nombre de dominio»).
    | Es el dominio de la marca y NO sale del .env: así el Aviso legal no puede mostrar nunca
    | «localhost» ni una dirección de pruebas (APP_URL solo se usa para canonical, sitemap y enlaces).
    */
    'sitio' => 'www.selectoasesores.es',

    /*
    | Contacto. Un solo teléfono y un solo email, en el dominio propio.
    | Instagram y LinkedIn (página de empresa) se muestran como iconos; para ocultar una pon
    | SELECTO_INSTAGRAM=off o SELECTO_LINKEDIN=off, o escribe otra URL para cambiarla.
    */
    'contacto' => [
        'email'            => env('SELECTO_EMAIL', 'info@selectoasesores.es'),
        'telefono'         => env('SELECTO_TELEFONO', '684743250'),
        'telefono_visible' => env('SELECTO_TELEFONO_VISIBLE', '684 743 250'),
        'whatsapp'         => env('SELECTO_WHATSAPP', '34684743250'),
        'horario'          => env('SELECTO_HORARIO', 'Lunes a viernes, 9:00–14:00 y 16:00–19:00'),
        'instagram'        => in_array(strtolower(trim((string) env('SELECTO_INSTAGRAM'))), ['off', 'no', 'false', '0'], true)
            ? ''
            : (env('SELECTO_INSTAGRAM') ?: 'https://www.instagram.com/selectoasesores/'),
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
        'foto'      => env('SELECTO_FUNDADOR_FOTO') ?: '/images/alejandro-ramirez-288.webp',
        'formacion' => env('SELECTO_FUNDADOR_FORMACION'),
        // Perfil personal de LinkedIn (icono «contactar» junto a su nombre). SELECTO_FUNDADOR_LINKEDIN=off lo oculta.
        'linkedin'  => in_array(strtolower(trim((string) env('SELECTO_FUNDADOR_LINKEDIN'))), ['off', 'no', 'false', '0'], true)
            ? ''
            : (env('SELECTO_FUNDADOR_LINKEDIN') ?: 'https://www.linkedin.com/in/alejandro-ram%C3%ADrez-alfaro-28a040189/'),
    ],

    /*
    | Seguro de responsabilidad civil profesional. Se anuncia como nota de texto en el pie (sin enlace), en el
    | Aviso legal y en «Nosotros». Con SELECTO_SEGURO=false deja de mostrarse.
    | Para cumplir la normativa de servicios conviene indicar también la entidad aseguradora y la cobertura
    | territorial: se añaden solos en cuanto los rellenes (no se inventa ninguno). No publiques el número
    | de póliza ni la prima.
    |   SELECTO_SEGURO_ASEGURADORA="Nombre de la aseguradora"
    |   SELECTO_SEGURO_COBERTURA="España"
    */
    'seguro' => [
        'activo'      => (bool) env('SELECTO_SEGURO', true),
        'aseguradora' => trim((string) env('SELECTO_SEGURO_ASEGURADORA')),
        'cobertura'   => trim((string) env('SELECTO_SEGURO_COBERTURA')),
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
    | Tarifa especial para nuevos autónomos: 200 € de pago único (como en la ventana emergente
    | original). Sin precio tachado y sin «plazas limitadas» ni urgencia inventada.
    |   pago   → 'unico' (por defecto) o 'mes' (cuota mensual, con 'meses' si dura un número de meses).
    |   hasta  → fecha de fin (YYYY-MM-DD). Si se deja en blanco, la oferta se publica «vigente hasta
    |            nuevo aviso»: la auditoría recomendaba poner fecha, así que ponla cuando la conozcas.
    |   activa → SELECTO_OFERTA=false la retira. (El antiguo SELECTO_OFERTA_ACTIVA, que la plantilla
    |            traía en false, ya no se lee: así un .env antiguo no apaga la oferta sin querer.)
    | Una fecha de fin que ya ha pasado retira la oferta sola.
    */
    'oferta' => [
        'activa'      => (bool) env('SELECTO_OFERTA', true),
        'precio'      => (int) env('SELECTO_OFERTA_PRECIO', 200),
        'pago'        => env('SELECTO_OFERTA_PAGO', 'unico'),
        'meses'       => env('SELECTO_OFERTA_MESES') ? (int) env('SELECTO_OFERTA_MESES') : null,
        'hasta'       => env('SELECTO_OFERTA_HASTA') ?: null,
        'condiciones' => env('SELECTO_OFERTA_CONDICIONES') ?: 'Para nuevas altas, sin permanencia.',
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
    'legal_actualizado' => env('SELECTO_LEGAL_ACTUALIZADO', '2026-12-17'),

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
    */
    'analitica' => [
        'proveedor' => env('ANALITICA_PROVEEDOR'),
        'dominio'   => env('ANALITICA_DOMINIO'),
        'script'    => env('ANALITICA_SCRIPT'),
    ],

    /*
    | Google Analytics 4 (con cookies). Vacío = no se carga nada de Google y
    | no hay banner. Con un ID de medición (G-XXXXXXXXXX, no es secreto):
    |  · aparece el banner de cookies (Aceptar / Rechazar con el mismo peso);
    |  · gtag.js solo se descarga DESPUÉS de aceptar, nunca antes;
    |  · se amplía la CSP con los orígenes de Google (ver App\Support\GoogleAnalytics);
    |  · las políticas de cookies y de privacidad lo explican solas.
    | Detalle y pasos: docs/ANALITICA-GOOGLE.md
    */
    'google_analytics' => [
        'id' => env('GOOGLE_ANALYTICS_ID'),
    ],

    /*
    | Google Ads (opcional): mide qué anuncios acaban en una consulta.
    |  · GOOGLE_ADS_ID = ID de la etiqueta de Google Ads (AW-1234567890). Vacío = no hay categoría «Publicidad».
    |  · GOOGLE_ADS_CONVERSIONES = «evento=ETIQUETA» separados por comas (la etiqueta sale de cada conversión
    |    creada en Google Ads → Objetivos → Conversiones → Sitio web → Ver la etiqueta de Google).
    |    Eventos de la web: form_submit, phone_click, whatsapp_click, email_click, diag_complete.
    | Solo se carga si el visitante acepta «Publicidad» en el banner. Sin personalización de anuncios.
    | Detalle y pasos: docs/GOOGLE-ADS.md
    */
    'google_ads' => [
        'id' => env('GOOGLE_ADS_ID'),
        'conversiones' => env('GOOGLE_ADS_CONVERSIONES'),
    ],

    /*
    | Aviso por email de cada solicitud nueva (reserva, contacto, test,
    | calculadora). Pon MAIL_MAILER=smtp (y credenciales) en producción.
    */
    'avisos' => [
        'email' => env('SELECTO_AVISOS_EMAIL', env('SELECTO_EMAIL', 'info@selectoasesores.es')),
    ],
];
