<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;

/**
 * El seeder crea asesor@selecto.com / admin1234 y cliente@gmail.com / cliente1234 (README).
 * Esas cuentas no pueden existir nunca en la web publicada.
 */
it('el seeder de pruebas se niega a ejecutarse en producción y no crea ninguna cuenta', function () {
    app()['env'] = 'production';

    // Con «db:seed --force» (que se salta la confirmación de Laravel) sigue sin crear nada.
    expect(fn () => (new DatabaseSeeder())->run())->toThrow(RuntimeException::class, 'no se ejecuta en producción');
    expect(User::count())->toBe(0);
});

it('en local el seeder sigue creando las dos cuentas de prueba', function () {
    app()['env'] = 'local';

    $this->seed(DatabaseSeeder::class);

    expect(User::pluck('email')->sort()->values()->all())->toBe(['asesor@selecto.com', 'cliente@gmail.com']);
});
