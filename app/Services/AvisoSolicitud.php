<?php

namespace App\Services;

use App\Mail\NuevaSolicitud;
use Illuminate\Support\Facades\Mail;

class AvisoSolicitud
{
    /**
     * Avisa por email al titular de una solicitud nueva.
     * Un fallo de correo NO debe impedir que el visitante vea su confirmación:
     * la solicitud ya está guardada en la base de datos; se registra el error y se sigue.
     *
     * @param  array<string, mixed>  $datos
     */
    public static function enviar(array $datos): void
    {
        $destino = config('selecto.avisos.email');

        if (empty($destino)) {
            return;
        }

        try {
            Mail::to($destino)->send(new NuevaSolicitud($datos));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** UTM en una sola línea legible, o null si no hay ninguna. */
    public static function resumenUtm(?string $fuente, ?string $medio, ?string $campana): ?string
    {
        $partes = array_filter([
            $fuente ? "source={$fuente}" : null,
            $medio ? "medium={$medio}" : null,
            $campana ? "campaign={$campana}" : null,
        ]);

        return $partes ? implode(', ', $partes) : null;
    }
}
