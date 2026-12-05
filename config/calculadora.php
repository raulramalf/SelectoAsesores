<?php

/*
|--------------------------------------------------------------------------
| Calculadora de cuota y neto para autónomos — parámetros fiscales 2026
|--------------------------------------------------------------------------
|
| Alcance de la versión 1: autónomo persona física, estimación directa,
| residente en Andalucía.
|
| Revisada el 05/12/2026 contra fuentes públicas (ver 'parametros', con el estado
| y la fuente de cada cifra). Desde el entorno de desarrollo no se pudo abrir el BOE
| ni la sede de la AEAT, así que las cifras se contrastaron con ≥ 2 fuentes y con las
| páginas de la AEAT que aparecen en búsqueda. Está publicada (SELECTO_CALCULADORA=true en el
| paquete de Dinahosting); conviene abrir el BOE y comprobar los puntos marcados «Confirmar en
| el BOE». Las cifras cambian cada enero: a partir del 1 de enero del año siguiente al
| 'ejercicio', la página avisa de que los importes están sin actualizar. Revisa este archivo.
*/

return [

    'ejercicio' => 2026,

    // Importe máximo que admiten los campos de ingresos y gastos: 1.000.000.000.000.000 € (mil
    // billones; 999 «trillions» en inglés). Es lo más alto que se puede calcular sin perder
    // exactitud con números normales (el límite técnico está en unos 9 × 10^15). El campo no
    // deja escribir más.
    'importe_maximo' => 1000000000000000,

    // Tipo de cotización RETA 2026: 31,50 % (28,30 comunes + 1,30 profesionales
    // + 0,90 cese + 0,10 formación + 0,90 MEI).
    'tipo_cotizacion' => 0.315,

    // Deducción por gastos genéricos que se aplica al rendimiento neto para elegir el tramo:
    // 7 % para el autónomo persona física (3 % para el societario, que esta calculadora no
    // recoge). Las cuotas de autónomo no se restan: se vuelven a sumar antes de aplicarla,
    // así que basta con ingresos − gastos (sin contar la cuota). Art. 308 LGSS.
    'deduccion_cotizacion' => 0.07,

    // Tarifa plana (cuota reducida los 12 primeros meses): 80 € más el MEI (0,9 % en 2026),
    // que suman 88,64 € al mes. La cifra coincide en varias fuentes, no en una oficial.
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
        // Escala autonómica de Andalucía (Ley 5/2021, deflactada en 2022). El tramo del 18,5 %
        // llega hasta 60.000 € (la versión anterior de este archivo decía 50.000 €).
        // Ojo: la Junta tiene en trámite (presupuestos 2027, efectos desde el 1/1/2026) una
        // rebaja de 0,25 puntos en los cuatro primeros tipos (9,25 / 11,75 / 14,75 / 18,25 %).
        // No consta aprobada: cuando se publique en el BOJA, actualiza estos tipos.
        'andalucia' => [
            ['hasta' => 13000, 'tipo' => 0.095],
            ['hasta' => 21100, 'tipo' => 0.12],
            ['hasta' => 35200, 'tipo' => 0.15],
            ['hasta' => 60000, 'tipo' => 0.185],
            ['hasta' => null,  'tipo' => 0.225],
        ],
        // Mínimo personal (solo el del contribuyente, sin edad ni familia): 5.550 € estatal
        // y 5.790 € en Andalucía, según la AEAT (Manual práctico de Renta, mínimo autonómico).
        // Con más de 65 años se suman 1.200 €, caso que la calculadora deja fuera.
        'minimo_estatal'   => 5550,
        'minimo_andalucia' => 5790,
    ],

    // Estado de verificación de cada parámetro (para el equipo; no se muestra en la web).
    'parametros' => [
        ['parametro' => 'Tipo de cotización RETA 2026 (31,50 %)', 'estado' => 'Verificado: 28,30 + 1,30 + 0,90 + 0,10 + 0,90 (MEI) = 31,50 %, en varias fuentes. Confirmar en el BOE (Orden PJC/297/2026, de 31/03/2026).'],
        ['parametro' => 'Tabla de 15 tramos y bases',             'estado' => 'Verificado en varias fuentes: la Orden PJC/297/2026 mantiene las bases de 2025 y solo sube a 5.101,20 € la base máxima de los dos últimos tramos. Confirmar en el BOE.'],
        ['parametro' => 'Deducción del 7 % para elegir tramo',    'estado' => 'Corregido el 05/12/2026: antes no se aplicaba. Art. 308 LGSS; fuentes: Vademecum Legal y Cuestiones Laborales. Confirmar en el BOE.'],
        ['parametro' => 'Tarifa plana (88,64 €)',                 'estado' => 'Verificado en varias fuentes (80 € + MEI). Falta ver la cifra en la sede de la Seguridad Social.'],
        ['parametro' => 'Escala estatal IRPF',                    'estado' => 'Verificado: 12.450 / 20.200 / 35.200 / 60.000 / 300.000 € al 9,5 / 12 / 15 / 18,5 / 22,5 / 24,5 %.'],
        ['parametro' => 'Escala IRPF Andalucía',                  'estado' => 'Corregido el 05/12/2026: el 18,5 % llega hasta 60.000 € (no 50.000 €). Rebaja de 0,25 puntos en trámite, no aprobada.'],
        ['parametro' => 'Mínimos personales (5.550 € / 5.790 €)', 'estado' => 'Verificado en la AEAT (mínimo estatal y autonómico de Andalucía).'],
        ['parametro' => 'Reducciones del IRPF (no incluidas)',    'estado' => 'No se aplican: inicio de actividad (20 %), reducción de 2.000 €, gastos de difícil justificación (5 % / 2.000 €; el RDL 43/2026 de 25/11/2026 está pendiente de convalidación). El resultado tiende a sobrestimar el IRPF.'],
    ],
];
