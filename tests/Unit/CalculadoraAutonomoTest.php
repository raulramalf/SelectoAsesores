<?php

use App\Services\CalculadoraAutonomo;

// Calculadora de autónomo (auditoría 12/11/2026). No necesita el framework: recibe los parámetros.
function calculadora(): CalculadoraAutonomo
{
    return new CalculadoraAutonomo(require __DIR__ . '/../../config/calculadora.php');
}

it('cumple el caso de aceptación de la auditoría: 40.000 € de ingresos y 10.000 € de gastos', function () {
    $r = calculadora()->calcular(40000, 10000);

    expect($r['rendimiento_neto_anual'])->toBe(30000.0);
    expect($r['rendimiento_neto_mensual'])->toBe(2500.0);
    expect($r['tramo']['nombre'])->toBe('General 7');
    expect($r['cuota_mensual'])->toBe(427.21);
    expect($r['irpf_estatal'])->toBe(2286.53);
    expect($r['irpf_autonomico'])->toBe(2222.98);
    expect($r['irpf_total'])->toBe(4509.51);
    expect($r['te_queda_anual'])->toBe(20364.02);
    expect($r['te_queda_mensual'])->toBe(1697.0);
    expect($r['presion_porcentaje'])->toBe(32.1);
});

it('aplica la tarifa plana en lugar de la cuota del tramo', function () {
    $r = calculadora()->calcular(40000, 10000, true);

    expect($r['tarifa_plana'])->toBeTrue();
    expect($r['cuota_mensual'])->toBe(88.64);
    expect($r['cuota_anual'])->toBe(1063.68);
    expect($r['te_queda_mensual'])->toBe(1934.0);
});

it('elige el tramo según el rendimiento neto mensual, con el límite superior incluido', function () {
    expect(calculadora()->calcular(8040, 0)['tramo']['nombre'])->toBe('Reducida 1');   // 670,00 €/mes
    expect(calculadora()->calcular(8052, 0)['tramo']['nombre'])->toBe('Reducida 2');   // 671,00 €/mes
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
