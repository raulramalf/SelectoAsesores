<?php

use App\Mail\NuevaSolicitud;
use App\Models\Appointment;
use App\Models\ContactMessage;
use Illuminate\Support\Facades\Mail;

beforeEach(fn () => Mail::fake());

/** Campos que añade el formulario real: la marca de tiempo de apertura (hace 10 s) y el campo trampa vacío. */
function humano(array $datos = []): array
{
    return $datos + ['_ts' => (int) (microtime(true) * 1000) - 10000, 'website' => ''];
}

it('guarda una solicitud de reserva con cuatro campos obligatorios', function () {
    $this->post('/reserva', humano([
        'name' => 'Luis Prueba',
        'contact' => '600123123',
        'reason' => 'empezar_autonomo',
        'consent' => true,
        'origin' => 'autonomos',
        'utm_source' => 'google',
    ]))->assertRedirect();

    $cita = Appointment::first();
    expect($cita->guest_name)->toBe('Luis Prueba');
    expect($cita->guest_phone)->toBe('600123123');
    expect($cita->guest_email)->toBeNull();
    expect($cita->date)->toBeNull();               // la fecha es opcional
    expect($cita->origin)->toBe('autonomos');
    expect($cita->utm_source)->toBe('google');
    expect($cita->consent_at)->not->toBeNull();

    Mail::assertSent(NuevaSolicitud::class);
});

it('guarda el email cuando el contacto es un email', function () {
    $this->post('/reserva', humano(['name' => 'Ana', 'contact' => 'ana@example.com', 'reason' => 'ecommerce', 'consent' => true]));

    expect(Appointment::first()->guest_email)->toBe('ana@example.com');
});

it('exige consentimiento, contacto válido y motivo en la reserva', function () {
    $this->post('/reserva', humano(['name' => 'Luis', 'contact' => 'no-valido', 'reason' => 'inventado']))
        ->assertSessionHasErrors(['contact', 'reason', 'consent']);

    expect(Appointment::count())->toBe(0);
});

it('exige consentimiento en el formulario de contacto', function () {
    $this->post('/contacto', humano(['name' => 'Ana', 'email' => 'ana@example.com', 'subject' => 'Hola', 'message' => 'Quiero información']))
        ->assertSessionHasErrors('consent');

    $this->post('/contacto', humano(['name' => 'Ana', 'email' => 'ana@example.com', 'subject' => 'Hola', 'message' => 'Quiero información', 'consent' => true]))
        ->assertRedirect();

    expect(ContactMessage::first()->origin)->toBe('contacto');
});

it('guarda el lead opcional del test de orden fiscal con su origen', function () {
    $this->postJson('/recursos/lead', [
        'recurso' => 'diagnostico',
        'name' => 'Ana',
        'contact' => '600123123',
        'consent' => true,
        'resumen' => 'Test de orden fiscal. Prioridad alta.',
    ])->assertCreated();

    $mensaje = ContactMessage::first();
    expect($mensaje->origin)->toBe('diagnostico');
    expect($mensaje->phone)->toBe('600123123');
    expect($mensaje->email)->toBeNull();
});

it('no guarda el lead de un recurso sin casilla de consentimiento', function () {
    $this->postJson('/recursos/lead', ['recurso' => 'calculadora', 'name' => 'Ana', 'contact' => 'ana@example.com'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('consent');

    expect(ContactMessage::count())->toBe(0);
});


it('descarta en silencio los envíos de robots (campo trampa, sin marca de tiempo o demasiado rápidos)', function () {
    $valido = ['name' => 'Bot', 'contact' => '600123123', 'reason' => 'ecommerce', 'consent' => true];

    $this->post('/reserva', humano($valido + ['website' => 'http://spam.example']))->assertRedirect()->assertSessionHas('flash.success');
    $this->post('/reserva', $valido)->assertRedirect()->assertSessionHas('flash.success');
    $this->post('/reserva', $valido + ['_ts' => (int) (microtime(true) * 1000), 'website' => ''])->assertRedirect();
    $this->post('/contacto', ['name' => 'Bot', 'email' => 'b@example.com', 'subject' => 'x', 'message' => 'x', 'consent' => true])
        ->assertRedirect(route('contacto'))->assertSessionHas('success');

    // Ninguno se guardó ni avisó por correo
    expect(Appointment::count())->toBe(0);
    expect(ContactMessage::count())->toBe(0);
    Mail::assertNothingSent();
});

it('limita los formularios públicos por IP (5 por minuto)', function () {
    $datos = humano(['name' => 'Ana', 'contact' => 'ana@example.com', 'reason' => 'ecommerce', 'consent' => true]);

    for ($i = 0; $i < 5; $i++) {
        $this->post('/reserva', $datos)->assertRedirect();
    }

    $this->post('/reserva', $datos)->assertStatus(429);
    $this->post('/contacto', humano(['name' => 'Ana', 'email' => 'a@example.com', 'subject' => 's', 'message' => 'm', 'consent' => true]))
        ->assertStatus(429);
});
