<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Services\AvisoSolicitud;
use App\Services\CalculadoraAutonomo;
use App\Support\Leads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Endpoints JSON de los recursos gratuitos (test de orden fiscal y calculadora).
 * El resultado de ambos se ve SIN dejar datos; el formulario posterior es opcional.
 */
class RecursoController extends Controller
{
    private const RECURSOS = [
        'diagnostico' => 'Test de orden fiscal',
        'calculadora' => 'Calculadora de autónomo',
    ];

    /** Calcula cuota, IRPF y neto. No guarda nada. */
    public function calcular(Request $request): JsonResponse
    {
        abort_unless(config('selecto.funciones.calculadora'), 404);

        // Sin convertir el límite a entero: en un PHP de 32 bits (el de Dinahosting lo es) un (int) de
        // 1.000.000.000.000.000 se desborda y daba «no pueden superar los -1.530.494.976 €». Se trabaja
        // con el número como decimal y con su texto exacto, que valen igual con enteros de 32 o de 64 bits.
        $maximo = (float) config('calculadora.importe_maximo');
        $maximoRegla = number_format($maximo, 0, '', '');
        $maximoEscrito = number_format($maximo, 0, ',', '.');

        $datos = $request->validate([
            'ingresos'     => ['required', 'numeric', 'min:0', 'max:' . $maximoRegla],
            'gastos'       => ['required', 'numeric', 'min:0', 'max:' . $maximoRegla],
            'tarifa_plana' => ['nullable', 'boolean'],
        ], [
            'ingresos.required' => 'Indica tus ingresos anuales previstos.',
            'ingresos.numeric'  => 'Los ingresos deben ser un número.',
            'ingresos.min'      => 'Los ingresos no pueden ser negativos.',
            'ingresos.max'      => "Los ingresos no pueden superar los {$maximoEscrito} €.",
            'gastos.required'   => 'Indica tus gastos deducibles anuales (0 si no tienes).',
            'gastos.numeric'    => 'Los gastos deben ser un número.',
            'gastos.min'        => 'Los gastos no pueden ser negativos.',
            'gastos.max'        => "Los gastos no pueden superar los {$maximoEscrito} €.",
        ]);

        $resultado = CalculadoraAutonomo::desdeConfig()->calcular(
            (float) $datos['ingresos'],
            (float) $datos['gastos'],
            (bool) ($datos['tarifa_plana'] ?? false),
        );

        return response()->json($resultado);
    }

    /**
     * Formulario opcional tras ver el resultado: «Recibe este cálculo y revisamos tu caso».
     * Guarda el lead con su origen y avisa por email. El consentimiento de contacto es
     * una casilla propia, sin marcar de inicio.
     */
    public function lead(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'recurso'      => ['required', Rule::in(array_keys(self::RECURSOS))],
            'name'         => ['required', 'string', 'max:100'],
            'contact'      => ['required', 'string', 'max:150', Leads::reglaContacto()],
            'consent'      => ['accepted'],
            'resumen'      => ['nullable', 'string', 'max:1500'],
            'utm_source'   => ['nullable', 'string', 'max:100'],
            'utm_medium'   => ['nullable', 'string', 'max:100'],
            'utm_campaign' => ['nullable', 'string', 'max:100'],
        ], [
            'name.required'    => 'Dinos tu nombre.',
            'contact.required' => 'Indica un teléfono o un email para poder escribirte.',
            'consent.accepted' => 'Marca la casilla para que podamos contactarte con tu resultado.',
        ]);

        $contacto = Leads::separarContacto($datos['contact']);
        $titulo = self::RECURSOS[$datos['recurso']];

        ContactMessage::create([
            'name'         => $datos['name'],
            'email'        => $contacto['email'],
            'phone'        => $contacto['phone'],
            'subject'      => $titulo,
            'message'      => $datos['resumen'] ?: 'Sin resumen del resultado.',
            'origin'       => $datos['recurso'],
            'utm_source'   => $datos['utm_source'] ?? null,
            'utm_medium'   => $datos['utm_medium'] ?? null,
            'utm_campaign' => $datos['utm_campaign'] ?? null,
            'consent_at'   => now(),
        ]);

        AvisoSolicitud::enviar([
            'tipo'           => $titulo,
            'origen'         => $datos['recurso'],
            'nombre'         => $datos['name'],
            'telefono'       => $contacto['phone'],
            'email'          => $contacto['email'],
            'motivo'         => $titulo,
            'mensaje'        => $datos['resumen'] ?? null,
            'utm'            => AvisoSolicitud::resumenUtm(
                $datos['utm_source'] ?? null,
                $datos['utm_medium'] ?? null,
                $datos['utm_campaign'] ?? null,
            ),
            'consentimiento' => now('Europe/Madrid')->format('d/m/Y H:i'),
        ]);

        return response()->json(['ok' => true], 201);
    }
}
