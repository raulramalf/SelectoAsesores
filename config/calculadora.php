<?php

/*
|--------------------------------------------------------------------------
| Calculadora de cuota y neto para autónomos — parámetros fiscales 2026
|--------------------------------------------------------------------------
|
| Alcance de la versión 1: autónomo persona física, estimación directa,
| residente en Andalucía.
|
| ⚠ NO PUBLICAR (SELECTO_CALCULADORA=false) hasta contrastar con el BOE y la
| AEAT los parámetros marcados como PENDIENTE_VERIFICACION / «Confirmar».
| Las cifras fiscales cambian y un error aquí cuesta credibilidad.
| Estado de cada parámetro según la auditoría del 12/11/2026 (ver 'parametros').
*/

return [

    'ejercicio' => 2026,

    // Tipo de cotización RETA 2026: 31,50 % (28,30 comunes + 1,30 profesionales
    // + 0,90 cese + 0,10 formación + 0,90 MEI).
    'tipo_cotizacion' => 0.315,

    // Tarifa plana (cuota reducida los 12 primeros meses). 80 € de cuota reducida;
    // el prototipo usa 88,64 € efectivos (80 € + MEI). PENDIENTE_VERIFICACION.
    'tarifa_plana' => 88.64,

    // Tabla de 15 tramos de rendimientos netos mensuales (RETA 2026).
    // 'hasta' = límite superior del tramo (null = sin límite).
    'tramos' => [
        ['nombre' => 'Reducida 1', 'hasta' => 670.00,  'base_min' => 653.59,  'base_max' => 718.94],
        ['nombre' => 'Reducida 2', 'hasta' => 900.00,  'base_min' => 718.95,  'base_max' => 900.00],
        ['nombre' => 'Reducida 3', 'hasta' => 1166.70, 'base_min' => 849.67,  'base_max' => 1166.70],
        ['nombre' => 'General 1',  'hasta' => 1300.00, 'base_min' => 950.98,  'base_max' => 1300.00],
        ['nombre' => 'General 2',  'hasta' => 1500.00, 'base_min' => 960.78,  'base_max' => 1500.00],
        ['nombre' => 'General 3',  'hasta' => 1700.00, 'base_min' => 960.78,  'base_max' => 1700.00],
        ['nombre' => 'General 4',  'hasta' => 1850.00, 'base_min' => 1143.79, 'base_max' => 1850.00],
        ['nombre' => 'General 5',  'hasta' => 2030.00, 'base_min' => 1209.15, 'base_max' => 2030.00],
        ['nombre' => 'General 6',  'hasta' => 2330.00, 'base_min' => 1274.51, 'base_max' => 2330.00],
        ['nombre' => 'General 7',  'hasta' => 2760.00, 'base_min' => 1356.21, 'base_max' => 2760.00],
        ['nombre' => 'General 8',  'hasta' => 3190.00, 'base_min' => 1437.91, 'base_max' => 3190.00],
        ['nombre' => 'General 9',  'hasta' => 3620.00, 'base_min' => 1519.61, 'base_max' => 3620.00],
        ['nombre' => 'General 10', 'hasta' => 4050.00, 'base_min' => 1601.31, 'base_max' => 4050.00],
        ['nombre' => 'General 11', 'hasta' => 6000.00, 'base_min' => 1732.03, 'base_max' => 5101.20],
        ['nombre' => 'General 12', 'hasta' => null,    'base_min' => 1928.10, 'base_max' => 5101.20],
    ],

    // Escalas del IRPF (base liquidable general). 'hasta' = límite superior del tramo.
    'irpf' => [
        // Escala estatal (sin cambios en 2026 según la OIE). Confirmar en la AEAT.
        'estatal' => [
            ['hasta' => 12450,  'tipo' => 0.095],
            ['hasta' => 20200,  'tipo' => 0.12],
            ['hasta' => 35200,  'tipo' => 0.15],
            ['hasta' => 60000,  'tipo' => 0.185],
            ['hasta' => 300000, 'tipo' => 0.225],
            ['hasta' => null,   'tipo' => 0.245],
        ],
        // Escala autonómica de Andalucía. PENDIENTE_VERIFICACION contra la Ley 5/2021.
        'andalucia' => [
            ['hasta' => 13000, 'tipo' => 0.095],
            ['hasta' => 21100, 'tipo' => 0.12],
            ['hasta' => 35200, 'tipo' => 0.15],
            ['hasta' => 50000, 'tipo' => 0.185],
            ['hasta' => null,  'tipo' => 0.225],
        ],
        // Mínimo personal y familiar (solo el del contribuyente). PENDIENTE_VERIFICACION.
        'minimo_estatal'   => 5550,
        'minimo_andalucia' => 5790,
    ],

    // Estado de verificación de cada parámetro (para el equipo; no se muestra en la web).
    'parametros' => [
        ['parametro' => 'Tipo de cotización RETA 2026 (31,50 %)', 'estado' => 'Coincide en dos fuentes. Confirmar en el BOE (Orden PJC/297/2026).'],
        ['parametro' => 'Tabla de 15 tramos',                     'estado' => 'Coinciden UPTA y cuestioneslaborales.es. Confirmar en el BOE.'],
        ['parametro' => 'Tarifa plana (80 € / 88,64 €)',          'estado' => 'PENDIENTE_VERIFICACION en la Seguridad Social.'],
        ['parametro' => 'Escala estatal IRPF',                    'estado' => 'Verificada con un ejemplo resuelto. Confirmar en la AEAT.'],
        ['parametro' => 'Escala IRPF Andalucía',                  'estado' => 'PENDIENTE_VERIFICACION contra la Ley 5/2021.'],
        ['parametro' => 'Mínimos personales (5.550 € / 5.790 €)', 'estado' => 'PENDIENTE_VERIFICACION.'],
    ],
];
