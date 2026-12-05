<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Models\ContactMessage;
use Illuminate\Console\Command;

/**
 * Borra las solicitudes que no llegaron a contratación una vez pasado el plazo que promete la
 * Política de privacidad (apartado 3: «como máximo doce meses»).
 *
 *   php artisan solicitudes:purgar              → solo cuenta lo que se borraría (no toca nada)
 *   php artisan solicitudes:purgar --borrar     → borra de verdad
 *   php artisan solicitudes:purgar --meses=6    → otro plazo (nunca menos de 1)
 *
 * Qué se borra: los mensajes de contacto, test y calculadora, y las reservas de personas que no
 * tienen cuenta de cliente (invitados), creados hace más del plazo. NO se borra nada de clientes
 * (cuentas, documentos, citas con cuenta): esos datos siguen los plazos legales de conservación.
 *
 * Se ejecuta solo cada mes si el hosting tiene la tarea programada de Laravel (cron); si no, lánzalo
 * tú a mano una vez al mes. Guía: docs/DESPLIEGUE-DINAHOSTING.md
 */
class PurgarSolicitudes extends Command
{
    protected $signature = 'solicitudes:purgar
                            {--meses=12 : Antigüedad mínima, en meses, para borrar una solicitud}
                            {--borrar : Borra de verdad (sin esta opción solo se muestra el recuento)}';

    protected $description = 'Borra las solicitudes sin contratar con más de 12 meses (plazo de la política de privacidad)';

    public function handle(): int
    {
        $meses = (int) $this->option('meses');
        if ($meses < 1) {
            $this->error('El plazo mínimo es de 1 mes.');

            return self::FAILURE;
        }

        $limite = now()->subMonths($meses);
        $mensajes = ContactMessage::where('created_at', '<', $limite);
        $reservas = Appointment::whereNull('client_id')->where('created_at', '<', $limite);

        $totalMensajes = $mensajes->count();
        $totalReservas = $reservas->count();

        $this->line("Anteriores al {$limite->format('d/m/Y')} ({$meses} meses): {$totalMensajes} mensaje(s) y {$totalReservas} reserva(s) de invitados.");

        if (! $this->option('borrar')) {
            $this->comment('No se ha borrado nada. Añade --borrar para eliminarlos.');

            return self::SUCCESS;
        }

        $mensajes->delete();
        $reservas->delete();

        $this->info("Borrados {$totalMensajes} mensaje(s) y {$totalReservas} reserva(s).");

        return self::SUCCESS;
    }
}
