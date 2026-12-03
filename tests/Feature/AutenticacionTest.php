<?php

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;

/** Usuario con 2FA activado; devuelve [usuario, secreto]. */
function usuarioCon2fa(string $rol = 'cliente'): array
{
    $secreto = (new Google2FA())->generateSecretKey();
    $usuario = User::factory()->create([
        'role' => $rol, 'password' => Hash::make('Clave-segura-123'),
        'two_factor_secret' => Crypt::encrypt($secreto), 'two_factor_confirmed_at' => now(),
    ]);

    return [$usuario, $secreto];
}

function iniciarLoginHasta2fa(User $usuario): void
{
    test()->post('/login', ['email' => $usuario->email, 'password' => 'Clave-segura-123'])->assertRedirect(route('2fa.challenge'));
}

it('cada rol entra en su panel al iniciar sesión (el asesor ya no acaba en un 403)', function (string $rol, string $destino) {
    $usuario = User::factory()->create(['role' => $rol, 'password' => Hash::make('Clave-segura-123')]);

    $this->post('/login', ['email' => $usuario->email, 'password' => 'Clave-segura-123'])->assertRedirect(route($destino));
    $this->get(route($destino))->assertOk();
})->with([['cliente', 'client.index'], ['asesor', 'admin.index'], ['admin', 'admin.index']]);

it('registrarse crea una cuenta de cliente y lleva a su panel (antes: error 500)', function () {
    $this->post('/register', [
        'name' => 'Nueva Cliente', 'email' => 'nueva@example.com',
        'password' => 'Clave-segura-123', 'password_confirmation' => 'Clave-segura-123',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticated();
    expect(User::where('email', 'nueva@example.com')->value('role'))->toBe('cliente');
    $this->get('/panel')->assertRedirect(route('client.index'));
});

it('no se puede elegir el rol al registrarse', function () {
    $this->post('/register', [
        'name' => 'Intruso', 'email' => 'intruso@example.com', 'role' => 'admin',
        'password' => 'Clave-segura-123', 'password_confirmation' => 'Clave-segura-123',
    ]);

    expect(User::where('email', 'intruso@example.com')->value('role'))->toBe('cliente');
});

it('limita los registros por IP', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->post('/register', ['name' => "U$i", 'email' => "u$i@example.com", 'password' => 'x', 'password_confirmation' => 'y']);
    }

    $this->post('/register', ['name' => 'U', 'email' => 'u@example.com', 'password' => 'x', 'password_confirmation' => 'y'])
        ->assertStatus(429);
});

it('bloquea el login tras cinco contraseñas incorrectas', function () {
    $usuario = User::factory()->create(['password' => Hash::make('Clave-segura-123')]);

    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', ['email' => $usuario->email, 'password' => 'mal']);
    }

    $this->post('/login', ['email' => $usuario->email, 'password' => 'Clave-segura-123'])->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('con 2FA activo, la contraseña sola no abre sesión', function () {
    [$usuario] = usuarioCon2fa();

    iniciarLoginHasta2fa($usuario);
    $this->assertGuest();
    $this->get('/dashboard')->assertRedirect('/login');
});

it('un código 2FA correcto abre sesión una sola vez (no se puede reutilizar)', function () {
    [$usuario, $secreto] = usuarioCon2fa('asesor');
    $codigo = (new Google2FA())->getCurrentOtp($secreto);

    iniciarLoginHasta2fa($usuario);
    $this->post('/2fa-challenge', ['code' => $codigo])->assertRedirect(route('admin.index'));
    $this->assertAuthenticatedAs($usuario);

    $this->post('/logout');
    iniciarLoginHasta2fa($usuario);
    $this->post('/2fa-challenge', ['code' => $codigo])->assertSessionHasErrors('code');
    $this->assertGuest();
});

it('bloquea los intentos de adivinar el código 2FA, aunque se reinicie el login', function () {
    [$usuario] = usuarioCon2fa();

    iniciarLoginHasta2fa($usuario);
    for ($i = 0; $i < 5; $i++) {
        $this->post('/2fa-challenge', ['code' => '000000'])->assertSessionHasErrors('code');
    }

    // Sexto intento: bloqueado y la sesión del reto se descarta
    $this->post('/2fa-challenge', ['code' => '000000'])->assertRedirect('/login');

    // Reiniciar el login (la contraseña es correcta) no da cinco intentos nuevos
    iniciarLoginHasta2fa($usuario);
    $this->post('/2fa-challenge', ['code' => '000000'])->assertRedirect('/login');
    $this->assertGuest();
});

it('el reto 2FA sin sesión previa o con datos dañados no da error 500', function () {
    $this->post('/2fa-challenge', ['code' => '123456'])->assertRedirect('/login');

    $usuario = User::factory()->create([
        'password' => Hash::make('Clave-segura-123'),
        'two_factor_secret' => 'no-es-un-dato-cifrado', 'two_factor_confirmed_at' => now(),
    ]);
    iniciarLoginHasta2fa($usuario);
    $this->post('/2fa-challenge', ['code' => '123456'])->assertRedirect('/login');
});

it('recuperar contraseña responde igual exista o no la cuenta', function () {
    $usuario = User::factory()->create();

    $existente = $this->post('/forgot-password', ['email' => $usuario->email]);
    $inexistente = $this->post('/forgot-password', ['email' => 'nadie@example.com']);

    $existente->assertSessionHasNoErrors();
    $inexistente->assertSessionHasNoErrors();
    expect(session('status'))->toBe('Si ese email tiene cuenta, te hemos enviado un enlace para restablecer la contraseña.');
});

it('un asesor solo puede borrar clientes: no administradores, ni asesores, ni a sí mismo', function () {
    $asesor = User::factory()->create(['role' => 'asesor']);
    $admin = User::factory()->create(['role' => 'admin']);
    $cliente = User::factory()->create(['role' => 'cliente']);

    $this->actingAs($asesor)->delete(route('admin.clientes.destroy', $admin->id))->assertNotFound();
    $this->actingAs($asesor)->delete(route('admin.clientes.destroy', $asesor->id))->assertNotFound();
    expect(User::whereKey([$admin->id, $asesor->id])->count())->toBe(2);

    $this->actingAs($asesor)->delete(route('admin.clientes.destroy', $cliente->id))->assertRedirect();
    expect(User::find($cliente->id))->toBeNull();
});

it('desactivar el 2FA exige confirmar la contraseña', function () {
    [$usuario] = usuarioCon2fa();

    $this->actingAs($usuario)->delete(route('2fa.disable'))->assertRedirect(route('password.confirm'));
    expect($usuario->fresh()->two_factor_confirmed_at)->not->toBeNull();

    $this->actingAs($usuario)->withSession(['auth.password_confirmed_at' => time()])
        ->delete(route('2fa.disable'))->assertRedirect();
    expect($usuario->fresh()->two_factor_confirmed_at)->toBeNull();
});

it('confirmar la contraseña ya no da error 500 y devuelve al panel', function () {
    $usuario = User::factory()->create(['role' => 'cliente', 'password' => Hash::make('Clave-segura-123')]);

    $this->actingAs($usuario)->post('/confirm-password', ['password' => 'Clave-segura-123'])
        ->assertRedirect(route('dashboard'));
});

it('las citas creadas por el equipo solo admiten clientes y una hora con formato', function () {
    $asesor = User::factory()->create(['role' => 'asesor']);
    $cliente = User::factory()->create(['role' => 'cliente']);
    $base = ['reason' => 'contabilidad', 'date' => '2027-02-01'];

    $this->actingAs($asesor)->post(route('admin.citas.store'), $base + ['client_id' => $asesor->id, 'time' => '10:00'])
        ->assertSessionHasErrors('client_id');
    $this->actingAs($asesor)->post(route('admin.citas.store'), $base + ['client_id' => $cliente->id, 'time' => 'cualquier cosa'])
        ->assertSessionHasErrors('time');
    $this->actingAs($asesor)->post(route('admin.citas.store'), $base + ['client_id' => $cliente->id, 'time' => '10:30'])
        ->assertSessionHasNoErrors();
});

it('exige una contraseña de al menos 10 caracteres con letras y números', function (string $clave) {
    $this->post('/register', [
        'name' => 'Alta Prueba',
        'email' => 'alta@ejemplo.test',
        'password' => $clave,
        'password_confirmation' => $clave,
    ])->assertSessionHasErrors('password');

    $this->assertGuest();
})->with(['corta1', 'sololetrasaquimuchas', '1234567890123']);
