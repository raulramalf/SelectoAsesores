<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Aviso interno de cada solicitud nueva que llega por la web
 * (reserva, landings, contacto, test de orden fiscal y calculadora).
 */
class NuevaSolicitud extends Mailable
{
    /**
     * @param  array<string, mixed>  $datos  tipo, nombre, email, telefono, motivo, origen, mensaje, utm_*
     */
    public function __construct(public array $datos)
    {
    }

    public function envelope(): Envelope
    {
        $quien = $this->datos['nombre'] ?? 'sin nombre';
        $origen = $this->datos['origen'] ?? 'web';

        return new Envelope(
            subject: "Nueva solicitud web ({$origen}): {$quien}",
            replyTo: ! empty($this->datos['email']) ? [$this->datos['email']] : [],
        );
    }

    public function content(): Content
    {
        return new Content(text: 'emails.nueva-solicitud');
    }
}
