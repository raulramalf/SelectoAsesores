<?php

use App\Services\CalculadoraAutonomo;

// Calculadora de autónomo. No necesita el framework: recibe los parámetros.
// Parámetros revisados el 05/12/2026 (ver config/calculadora.php): se aplica la deducción del 7 %
// para elegir el tramo y el 18,5 % de la escala andaluza llega hasta 60.000 €.
function calculadora(): CalculadoraAutonomo
{
    return new CalculadoraAutonomo(require __DIR__ . '/../../config/calculadora.php');
}

it('calcula el caso de referencia: 40.000 € de ingresos y 10.000 € de gastos', function () {
    $r = calculadora()->calcular(40000, 10000);

    expect($r['rendimiento_neto_anual'])->toBe(30000.0);
    expect($r['rendimiento_neto_mensual'])->toBe(2500.0);
    // 30.000 € × 0,93 ÷ 12 = 2.325 €/mes: cae en «hasta 2.330 €», no en el tramo siguiente.
    expect($r['rendimiento_cotizacion_mensual'])->toBe(2325.0);
    expect($r['tramo']['nombre'])->toBe('General 6');
    expect($r['cuota_mensual'])->toBe(401.47);
    expect($r['cuota_anual'])->toBe(4817.65);
    expect($r['irpf_estatal'])->toBe(2332.85);
    expect($r['irpf_autonomico'])->toBe(2269.3);
    expect($r['irpf_total'])->toBe(4602.16);
    expect($r['te_queda_anual'])->toBe(20580.2);
    expect($r['te_queda_mensual'])->toBe(1715.02);
    expect($r['presion_porcentaje'])->toBe(31.4);
});

it('aplica la deducción del 7 % antes de elegir el tramo de cotización', function () {
    $sin = new CalculadoraAutonomo(array_merge(
        require __DIR__ . '/../../config/calculadora.php',
        ['deduccion_cotizacion' => 0.0],
    ));

    // Sin deducción, 2.500 €/mes serían «General 7»; con el 7 % bajan a «General 6».
    expect($sin->calcular(40000, 10000)['tramo']['nombre'])->toBe('General 7');
    expect(calculadora()->calcular(40000, 10000)['tramo']['nombre'])->toBe('General 6');
});

it('calcula un caso de rendimientos altos con el último tramo y la escala andaluza completa', function () {
    $r = calculadora()->calcular(120000, 10000);

    expect($r['tramo']['nombre'])->toBe('General 12');
    expect($r['cuota_mensual'])->toBe(607.35);
    expect($r['irpf_estatal'])->toBe(18033.65);
    expect($r['irpf_autonomico'])->toBe(17970.1);
    expect($r['irpf_total'])->toBe(36003.75);
});

it('aplica la tarifa plana en lugar de la cuota del tramo', function () {
    $r = calculadora()->calcular(40000, 10000, true);

    expect($r['tarifa_plana'])->toBeTrue();
    expect($r['cuota_mensual'])->toBe(88.64);
    expect($r['cuota_anual'])->toBe(1063.68);
    expect($r['te_queda_mensual'])->toBe(1934.0);
});

it('elige el tramo según el rendimiento mensual, con el límite superior incluido', function () {
    expect(calculadora()->tramo(670.0)['nombre'])->toBe('Reducida 1');
    expect(calculadora()->tramo(670.01)['nombre'])->toBe('Reducida 2');
    expect(calculadora()->tramo(6000.0)['nombre'])->toBe('General 11');
    expect(calculadora()->tramo(6000.01)['nombre'])->toBe('General 12');
});

it('mantiene la tabla de 15 tramos de 2026 y sus cuotas extremas', function () {
    $parametros = require __DIR__ . '/../../config/calculadora.php';
    $tramos = $parametros['tramos'];

    expect($tramos)->toHaveCount(15);
    expect($parametros['tipo_cotizacion'])->toBe(0.315);

    // Cuota mínima y máxima de 2026: 653,59 € y 5.101,20 € de base al 31,5 %.
    expect(round($tramos[0]['base_min'] * 0.315, 2))->toBe(205.88);
    expect(round(end($tramos)['base_max'] * 0.315, 2))->toBe(1606.88);

    // Los límites suben de un tramo al siguiente y la base mínima nunca baja.
    $limites = array_filter(array_column($tramos, 'hasta'), fn ($h) => $h !== null);
    expect(array_values($limites))->toBe(collect($limites)->sort()->values()->all());
    $minimas = array_column($tramos, 'base_min');
    expect($minimas)->toBe(collect($minimas)->sort()->values()->all());
});

it('usa las escalas del IRPF de 2026: la estatal y la de Andalucía hasta 60.000 € al 18,5 %', function () {
    $parametros = require __DIR__ . '/../../config/calculadora.php';
    $c = calculadora();

    expect(round($c->cuotaEscala(60000, $parametros['irpf']['estatal']), 2))->toBe(8950.75);
    expect(round($c->cuotaEscala(60000, $parametros['irpf']['andalucia']), 2))->toBe(8910.0);
    expect(round($c->cuotaEscala(70000, $parametros['irpf']['andalucia']), 2))->toBe(11160.0);
    expect($parametros['irpf']['minimo_estatal'])->toBe(5550);
    expect($parametros['irpf']['minimo_andalucia'])->toBe(5790);
});

it('no rompe con rendimiento cero o negativo y no calcula porcentaje', function () {
    $r = calculadora()->calcular(10000, 12000);

    expect($r['rendimiento_neto_anual'])->toBe(-2000.0);
    expect($r['tramo']['nombre'])->toBe('Reducida 1');
    expect($r['irpf_total'])->toBe(0.0);
    expect($r['presion_porcentaje'])->toBeNull();
});

it('trata importes negativos como cero', function () {
    $r = calculadora()->calcular(-500, -100);

    expect($r['rendimiento_neto_anual'])->toBe(0.0);
});
