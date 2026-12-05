<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

const CLAVE_VALIDA = 'Clave-segura-2026';

function datosCliente(array $extra = []): array
{
    return array_merge([
        'name' => 'Cliente Nuevo',
        'email' => 'nuevo@cliente.example',
        'phone' => '600000000',
        'password' => CLAVE_VALIDA,
        'password_confirmation' => CLAVE_VALIDA,
    ], $extra);
}

it('no existe registro público: /register da 404 y no crea ninguna cuenta', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', datosCliente())->assertNotFound();

    expect(User::count())->toBe(0);
    $this->assertGuest();
});

it('la pantalla de acceso no ofrece crear una cuenta', function () {
    $this->get('/login')->assertOk();

    expect(route('login'))->not->toBeEmpty()
        ->and(\Illuminate\Support\Facades\Route::has('register'))->toBeFalse();
});

it('solo el equipo (asesor o administrador) puede dar de alta clientes', function () {
    // Sin sesión: al login. Un cliente: prohibido.
    $this->post(route('admin.clientes.store'), datosCliente())->assertRedirect('/login');

    $cliente = User::factory()->create(['role' => 'cliente']);
    $this->actingAs($cliente)->post(route('admin.clientes.store'), datosCliente())->assertForbidden();

    expect(User::where('email', 'nuevo@cliente.example')->exists())->toBeFalse();
});

it('el asesor y el administrador crean cuentas de cliente que pueden iniciar sesión', function (string $rol) {
    $equipo = User::factory()->create(['role' => $rol]);

    $this->actingAs($equipo)->post(route('admin.clientes.store'), datosCliente())
        ->assertRedirect(route('admin.clientes'))
        ->assertSessionHasNoErrors();

    $nuevo = User::where('email', 'nuevo@cliente.example')->firstOrFail();
    expect($nuevo->role)->toBe('cliente')
        ->and(Hash::check(CLAVE_VALIDA, $nuevo->password))->toBeTrue();

    auth()->logout();
    $this->post('/login', ['email' => 'nuevo@cliente.example', 'password' => CLAVE_VALIDA])
        ->assertRedirect(route('client.index'));
})->with(['asesor', 'admin']);

it('la cuenta creada es siempre de cliente aunque se intente enviar otro rol', function () {
    $asesor = User::factory()->create(['role' => 'asesor']);

    $this->actingAs($asesor)->post(route('admin.clientes.store'), datosCliente(['role' => 'admin']));

    expect(User::where('email', 'nuevo@cliente.example')->value('role'))->toBe('cliente');
});

it('exige la misma contraseña que el resto del sitio: 10 caracteres con letras y números', function (string $clave) {
    $asesor = User::factory()->create(['role' => 'asesor']);

    $this->actingAs($asesor)
        ->post(route('admin.clientes.store'), datosCliente(['password' => $clave, 'password_confirmation' => $clave]))
        ->assertSessionHasErrors('password');

    expect(User::where('email', 'nuevo@cliente.example')->exists())->toBeFalse();
})->with(['corta1', 'sololetrasaquimuchas', '1234567890123']);

it('rechaza un correo que ya existe', function () {
    $asesor = User::factory()->create(['role' => 'asesor']);
    User::factory()->create(['email' => 'nuevo@cliente.example']);

    $this->actingAs($asesor)->post(route('admin.clientes.store'), datosCliente())->assertSessionHasErrors('email');
});
