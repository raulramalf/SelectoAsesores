<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Services\AvisoSolicitud;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'         => 'required|string|max:100',
            'email'        => 'required|email|max:150',
            'phone'        => 'nullable|string|max:20',
            'subject'      => 'required|string|max:150',
            'message'      => 'required|string|max:1000',
            'consent'      => 'accepted',
            'utm_source'   => 'nullable|string|max:100',
            'utm_medium'   => 'nullable|string|max:100',
            'utm_campaign' => 'nullable|string|max:100',
        ], [
            'consent.accepted' => 'Necesitamos que aceptes la política de privacidad para atender tu mensaje.',
        ]);

        ContactMessage::create([
            'name'         => $validated['name'],
            'email'        => $validated['email'],
            'phone'        => $validated['phone'] ?? null,
            'subject'      => $validated['subject'],
            'message'      => $validated['message'],
            'origin'       => 'contacto',
            'utm_source'   => $validated['utm_source'] ?? null,
            'utm_medium'   => $validated['utm_medium'] ?? null,
            'utm_campaign' => $validated['utm_campaign'] ?? null,
            'consent_at'   => now(),
        ]);

        AvisoSolicitud::enviar([
            'tipo'           => 'Mensaje de contacto',
            'origen'         => 'contacto',
            'nombre'         => $validated['name'],
            'telefono'       => $validated['phone'] ?? null,
            'email'          => $validated['email'],
            'motivo'         => $validated['subject'],
            'mensaje'        => $validated['message'],
            'utm'            => AvisoSolicitud::resumenUtm(
                $validated['utm_source'] ?? null,
                $validated['utm_medium'] ?? null,
                $validated['utm_campaign'] ?? null,
            ),
            'consentimiento' => now('Europe/Madrid')->format('d/m/Y H:i'),
        ]);

        session()->flash('success', 'Mensaje recibido. Te responderemos lo antes posible.');

        return redirect()->route('contacto');
    }
}
