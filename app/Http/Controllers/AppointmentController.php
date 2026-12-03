<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\User;
use App\Services\AvisoSolicitud;
use App\Support\Leads;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class AppointmentController extends Controller
{
    public function create(Request $request)
    {
        $motivo = $request->query('motivo');
        $origen = $request->query('origen');

        return Inertia::render('Public/Appointment', [
            // Permite enlazar desde una landing con el motivo ya elegido: /reserva?motivo=ecommerce
            'motivoInicial' => is_string($motivo) && array_key_exists($motivo, Leads::MOTIVOS) ? $motivo : '',
            'origenInicial' => is_string($origen) && in_array($origen, Leads::ORIGENES, true) ? $origen : 'reserva',
        ]);
    }

    /**
     * Recibe «Cuéntanos tu caso». Obligatorios: nombre, teléfono o email, motivo y
     * consentimiento informado. La fecha preferida y el texto libre son opcionales.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:100'],
            'contact'       => ['required', 'string', 'max:150', Leads::reglaContacto()],
            'reason'        => ['required', Rule::in(array_keys(Leads::MOTIVOS))],
            'consent'       => ['accepted'],
            'activity_type' => ['nullable', Rule::in(array_keys(Leads::ACTIVIDADES))],
            'date'          => ['nullable', 'date', 'after:today'],
            'description'   => ['nullable', 'string', 'max:1000'],
            'origin'        => ['nullable', Rule::in(Leads::ORIGENES)],
            'utm_source'    => ['nullable', 'string', 'max:100'],
            'utm_medium'    => ['nullable', 'string', 'max:100'],
            'utm_campaign'  => ['nullable', 'string', 'max:100'],
        ], [
            'name.required'    => 'Dinos tu nombre.',
            'contact.required' => 'Indica un teléfono o un email para poder responderte.',
            'reason.required'  => 'Elige el motivo de tu consulta.',
            'reason.in'        => 'Elige uno de los motivos de la lista.',
            'consent.accepted' => 'Necesitamos que aceptes la política de privacidad para atender tu solicitud.',
            'date.after'       => 'La fecha preferida debe ser posterior a hoy.',
        ]);

        $contacto = Leads::separarContacto($validated['contact']);

        $asesor = User::where('role', 'asesor')
            ->orWhere('role', 'admin')
            ->first();

        $fecha = $validated['date'] ?? null;

        Appointment::create([
            'client_id'     => null,
            'advisor_id'    => $asesor?->id,
            'guest_name'    => $validated['name'],
            'guest_email'   => $contacto['email'],
            'guest_phone'   => $contacto['phone'],
            'reason'        => $validated['reason'],
            'date'          => $fecha,
            'time'          => $fecha ? '09:00' : null,
            'status'        => 'pendiente',
            'description'   => $validated['description'] ?? null,
            'origin'        => $validated['origin'] ?? 'reserva',
            'activity_type' => $validated['activity_type'] ?? null,
            'utm_source'    => $validated['utm_source'] ?? null,
            'utm_medium'    => $validated['utm_medium'] ?? null,
            'utm_campaign'  => $validated['utm_campaign'] ?? null,
            'consent_at'    => now(),
        ]);

        AvisoSolicitud::enviar([
            'tipo'           => 'Cuéntanos tu caso (reserva)',
            'origen'         => $validated['origin'] ?? 'reserva',
            'nombre'         => $validated['name'],
            'telefono'       => $contacto['phone'],
            'email'          => $contacto['email'],
            'motivo'         => Leads::MOTIVOS[$validated['reason']],
            'actividad'      => isset($validated['activity_type']) ? Leads::ACTIVIDADES[$validated['activity_type']] : null,
            'fecha'          => $fecha,
            'mensaje'        => $validated['description'] ?? null,
            'utm'            => AvisoSolicitud::resumenUtm(
                $validated['utm_source'] ?? null,
                $validated['utm_medium'] ?? null,
                $validated['utm_campaign'] ?? null,
            ),
            'consentimiento' => now('Europe/Madrid')->format('d/m/Y H:i'),
        ]);

        // back(): sirve igual desde /reserva que desde una landing con su formulario.
        return redirect()->back()->with('flash', [
            'success' => 'Recibido. Revisaremos tu caso y te contactaremos para concretar una primera consulta.',
        ]);
    }
}
