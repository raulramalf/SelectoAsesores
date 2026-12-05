<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('crea una cuenta de administración con la contraseña elegida y el correo ya verificado', function () {
    $this->artisan('usuario:crear', ['email' => 'Info@SelectoAsesores.es', '--nombre' => 'Titular'])
        ->expectsQuestion('Contraseña (mínimo 10 caracteres, con letras y números)', 'Clave-segura-2026')
        ->expectsQuestion('Repite la contraseña', 'Clave-segura-2026')
        ->expectsOutputToContain('Cuenta creada: info@selectoasesores.es (admin)')
        ->assertSuccessful();

    $usuario = User::where('email', 'info@selectoasesores.es')->firstOrFail();
    expect($usuario->role)->toBe('admin')
        ->and($usuario->name)->toBe('Titular')
        ->and($usuario->email_verified_at)->not->toBeNull()
        ->and(Hash::check('Clave-segura-2026', $usuario->password))->toBeTrue();
});

it('no crea nada si las contraseñas no coinciden o no cumplen la política', function () {
    $this->artisan('usuario:crear', ['email' => 'a@selectoasesores.es', '--nombre' => 'A'])
        ->expectsQuestion('Contraseña (mínimo 10 caracteres, con letras y números)', 'Clave-segura-2026')
        ->expectsQuestion('Repite la contraseña', 'otra-distinta-123')
        ->expectsOutputToContain('no coinciden')
        ->assertFailed();

    $this->artisan('usuario:crear', ['email' => 'a@selectoasesores.es', '--nombre' => 'A'])
        ->expectsQuestion('Contraseña (mínimo 10 caracteres, con letras y números)', 'corta1')
        ->expectsQuestion('Repite la contraseña', 'corta1')
        ->assertFailed();

    expect(User::count())->toBe(0);
});

it('rechaza un rol desconocido y un correo repetido', function () {
    $this->artisan('usuario:crear', ['email' => 'a@selectoasesores.es', '--rol' => 'superusuario'])
        ->expectsOutputToContain('El rol debe ser admin, asesor o cliente')
        ->assertFailed();

    User::factory()->create(['email' => 'repetido@selectoasesores.es']);
    $this->artisan('usuario:crear', ['email' => 'repetido@selectoasesores.es'])
        ->expectsOutputToContain('Ya existe una cuenta')
        ->assertFailed();
});

it('con --sql imprime el INSERT con la contraseña cifrada y no toca la base de datos', function () {
    $this->artisan('usuario:crear', ['email' => "o'brien@selectoasesores.es", '--nombre' => "Ana O'Brien", '--rol' => 'asesor', '--sql' => true])
        ->expectsQuestion('Contraseña (mínimo 10 caracteres, con letras y números)', 'Clave-segura-2026')
        ->expectsQuestion('Repite la contraseña', 'Clave-segura-2026')
        ->expectsOutputToContain("VALUES ('Ana O''Brien', 'o''brien@selectoasesores.es', 'asesor', '\$2y\$")
        ->assertSuccessful();

    expect(User::count())->toBe(0);
});
