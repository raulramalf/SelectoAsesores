<?php

use App\Models\Appointment;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function mensaje(string $email, \DateTimeInterface $creado): ContactMessage
{
    $m = ContactMessage::create([
        'name' => 'Persona', 'email' => $email, 'subject' => 'Consulta', 'message' => 'Hola', 'origin' => 'contacto',
    ]);
    $m->forceFill(['created_at' => $creado, 'updated_at' => $creado])->save();

    return $m;
}

function reserva(array $datos, \DateTimeInterface $creada): Appointment
{
    $a = Appointment::create($datos + ['status' => 'pending']);
    $a->forceFill(['created_at' => $creada, 'updated_at' => $creada])->save();

    return $a;
}

it('por defecto solo cuenta y no borra nada', function () {
    mensaje('viejo@ejemplo.com', now()->subMonths(13));

    $this->artisan('solicitudes:purgar')
        ->expectsOutputToContain('1 mensaje(s)')
        ->expectsOutputToContain('No se ha borrado nada')
        ->assertSuccessful();

    expect(ContactMessage::count())->toBe(1);
});

it('con --borrar elimina mensajes y reservas de invitados de más de 12 meses y conserva lo reciente', function () {
    mensaje('viejo@ejemplo.com', now()->subMonths(13));
    mensaje('reciente@ejemplo.com', now()->subMonths(11));
    reserva(['guest_name' => 'Vieja', 'guest_email' => 'vieja@ejemplo.com'], now()->subMonths(14));
    reserva(['guest_name' => 'Reciente', 'guest_email' => 'reciente@ejemplo.com'], now()->subMonths(2));

    $this->artisan('solicitudes:purgar --borrar')->assertSuccessful();

    expect(ContactMessage::pluck('email')->all())->toBe(['reciente@ejemplo.com'])
        ->and(Appointment::pluck('guest_name')->all())->toBe(['Reciente']);
});

it('nunca borra citas ni datos de clientes con cuenta, por antiguos que sean', function () {
    $cliente = User::factory()->create(['role' => 'cliente']);
    reserva(['client_id' => $cliente->id, 'guest_name' => null], now()->subYears(3));

    $this->artisan('solicitudes:purgar --borrar')->assertSuccessful();

    expect(Appointment::count())->toBe(1)->and(User::count())->toBe(1);
});

it('admite otro plazo y rechaza plazos menores de un mes', function () {
    mensaje('de-siete-meses@ejemplo.com', now()->subMonths(7));

    $this->artisan('solicitudes:purgar --meses=6 --borrar')->assertSuccessful();
    expect(ContactMessage::count())->toBe(0);

    $this->artisan('solicitudes:purgar --meses=0')->assertFailed();
});

it('está programado cada mes', function () {
    $programado = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
        ->contains(fn ($e) => str_contains($e->command, 'solicitudes:purgar --borrar'));

    expect($programado)->toBeTrue();
});
