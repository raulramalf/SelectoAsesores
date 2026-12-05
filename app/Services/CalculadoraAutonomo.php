<?php

namespace App\Services;

/**
 * Calculadora de cuota y neto para autónomos (versión 1).
 *
 * Alcance: autónomo persona física, estimación directa, residente en Andalucía.
 *
 * Cálculo (auditoría web, apartado «Calculadora fiscal»):
 *  1. Rendimiento neto anual = ingresos − gastos (sin contar la cuota de autónomo). Para fijar el
 *     tramo de cotización se le aplica la deducción del 7 % por gastos genéricos y se divide
 *     entre 12 (art. 308 LGSS); el rendimiento neto que se muestra no lleva esa deducción.
 *  2. Cuota mensual = base mínima del tramo × tipo de cotización (o la tarifa plana).
 *  3. IRPF = escala estatal + escala de Andalucía sobre (rendimiento neto − cuotas anuales
 *     de Seguridad Social), menos la cuota correspondiente a los mínimos personales.
 *  4. Te queda = rendimiento neto − cuotas − IRPF, en total anual y por mes.
 *
 * La clase no depende del framework: recibe los parámetros (config/calculadora.php)
 * por constructor, de modo que se puede probar de forma aislada.
 *
 * Los importes intermedios se mantienen SIN redondear y solo se redondean al devolver
 * el resultado, que es como cuadra el caso de prueba de la auditoría.
 */
class CalculadoraAutonomo
{
    /** @param array<string, mixed> $parametros Contenido de config/calculadora.php */
    public function __construct(private array $parametros)
    {
    }

    public static function desdeConfig(): self
    {
        return new self(config('calculadora'));
    }

    /**
     * @return array<string, mixed>
     */
    public function calcular(float $ingresos, float $gastos, bool $tarifaPlana = false): array
    {
        $ingresos = max(0.0, $ingresos);
        $gastos = max(0.0, $gastos);

        $netoAnual = $ingresos - $gastos;
        $netoMensual = $netoAnual / 12;

        // Rendimiento computable para cotizar: neto menos la deducción por gastos genéricos.
        $deduccion = (float) ($this->parametros['deduccion_cotizacion'] ?? 0);
        $computableMensual = $netoAnual * (1 - $deduccion) / 12;

        $tramo = $this->tramo($computableMensual);
        $tipo = (float) $this->parametros['tipo_cotizacion'];

        $cuotaMensual = $tarifaPlana
            ? (float) $this->parametros['tarifa_plana']
            : $tramo['base_min'] * $tipo;

        $cuotasAnuales = $cuotaMensual * 12;

        $baseIrpf = max(0.0, $netoAnual - $cuotasAnuales);
        $irpf = $this->parametros['irpf'];

        $estatal = max(0.0, $this->cuotaEscala($baseIrpf, $irpf['estatal'])
            - $this->cuotaEscala((float) $irpf['minimo_estatal'], $irpf['estatal']));

        $autonomico = max(0.0, $this->cuotaEscala($baseIrpf, $irpf['andalucia'])
            - $this->cuotaEscala((float) $irpf['minimo_andalucia'], $irpf['andalucia']));

        $irpfTotal = $estatal + $autonomico;
        $teQueda = $netoAnual - $cuotasAnuales - $irpfTotal;

        return [
            'rendimiento_neto_anual'   => round($netoAnual, 2),
            'rendimiento_neto_mensual' => round($netoMensual, 2),
            'rendimiento_cotizacion_mensual' => round($computableMensual, 2),
            'tramo' => [
                'nombre'     => $tramo['nombre'],
                'base_min'   => $tramo['base_min'],
                'base_max'   => $tramo['base_max'],
                'cuota_min'  => round($tramo['base_min'] * $tipo, 2),
                'cuota_max'  => round($tramo['base_max'] * $tipo, 2),
            ],
            'tarifa_plana'      => $tarifaPlana,
            'cuota_mensual'     => round($cuotaMensual, 2),
            'cuota_anual'       => round($cuotasAnuales, 2),
            'irpf_estatal'      => round($estatal, 2),
            'irpf_autonomico'   => round($autonomico, 2),
            'irpf_total'        => round($irpfTotal, 2),
            'te_queda_anual'    => round($teQueda, 2),
            'te_queda_mensual'  => round($teQueda / 12, 2),
            // Parte del rendimiento neto que se va en cuota + IRPF (null si no hay rendimiento).
            'presion_porcentaje' => $netoAnual > 0
                ? round(($cuotasAnuales + $irpfTotal) / $netoAnual * 100, 1)
                : null,
        ];
    }

    /**
     * Tramo de cotización según el rendimiento neto mensual (límite superior incluido).
     *
     * @return array{nombre: string, hasta: ?float, base_min: float, base_max: float}
     */
    public function tramo(float $netoMensual): array
    {
        foreach ($this->parametros['tramos'] as $tramo) {
            if ($tramo['hasta'] === null || $netoMensual <= $tramo['hasta']) {
                return $tramo;
            }
        }

        return end($this->parametros['tramos']);
    }

    /**
     * Cuota íntegra de una escala progresiva.
     *
     * @param  list<array{hasta: int|float|null, tipo: float}>  $escala
     */
    public function cuotaEscala(float $base, array $escala): float
    {
        $cuota = 0.0;
        $desde = 0.0;

        foreach ($escala as $tramo) {
            if ($base <= $desde) {
                break;
            }

            $hasta = $tramo['hasta'] === null ? $base : min($base, (float) $tramo['hasta']);
            $cuota += ($hasta - $desde) * $tramo['tipo'];
            $desde = (float) $tramo['hasta'];
        }

        return $cuota;
    }
}
