<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Crea una cuenta de la web (por defecto, administrador) sin pasar por el seeder de pruebas,
 * que trae contraseñas conocidas y no debe ejecutarse nunca en producción.
 *
 *   php artisan usuario:crear info@selectoasesores.es --nombre="Tu nombre"
 *   php artisan usuario:crear info@selectoasesores.es --sql
 *
 * La contraseña se pide por teclado (sin mostrarla y sin dejarla en el historial del terminal) y
 * cumple la política de la web (mínimo 10 caracteres, con letras y números).
 *
 * Con --sql no se toca ninguna base de datos: se imprime la sentencia INSERT con la contraseña ya
 * cifrada, para pegarla en phpMyAdmin cuando el hosting no ofrece consola (alta por FTP).
 */
class CrearUsuario extends Command
{
    protected $signature = 'usuario:crear
                            {email : Correo con el que iniciará sesión}
                            {--nombre= : Nombre que se muestra en el panel}
                            {--rol=admin : admin, asesor o cliente}
                            {--sql : Solo imprime el INSERT (no usa la base de datos)}';

    protected $description = 'Crea una cuenta con una contraseña elegida por ti (sin usuarios de prueba)';

    public function handle(): int
    {
        $datos = Validator::make(
            ['email' => $this->argument('email'), 'rol' => $this->option('rol')],
            [
                'email' => ['required', 'email:rfc'],
                'rol'   => ['required', Rule::in(['admin', 'asesor', 'cliente'])],
            ],
            ['rol.in' => 'El rol debe ser admin, asesor o cliente.'],
        );

        if ($datos->fails()) {
            foreach ($datos->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $email = strtolower((string) $this->argument('email'));
        $rol = (string) $this->option('rol');
        $soloSql = (bool) $this->option('sql');

        if (! $soloSql && User::where('email', $email)->exists()) {
            $this->error("Ya existe una cuenta con {$email}.");

            return self::FAILURE;
        }

        $nombre = trim((string) ($this->option('nombre') ?: $this->ask('Nombre que se mostrará')));
        if ($nombre === '') {
            $this->error('El nombre no puede estar vacío.');

            return self::FAILURE;
        }

        $clave = (string) $this->secret('Contraseña (mínimo 10 caracteres, con letras y números)');
        if ($clave !== (string) $this->secret('Repite la contraseña')) {
            $this->error('Las contraseñas no coinciden.');

            return self::FAILURE;
        }

        $reglas = Validator::make(['password' => $clave], ['password' => ['required', Password::default()]]);
        if ($reglas->fails()) {
            foreach ($reglas->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        if ($soloSql) {
            $this->line($this->insert($nombre, $email, $rol, Hash::make($clave)));
            $this->newLine();
            $this->info('Pega la línea anterior en phpMyAdmin (pestaña SQL) con tu base de datos seleccionada.');

            return self::SUCCESS;
        }

        $usuario = new User(['name' => $nombre, 'email' => $email, 'password' => $clave, 'role' => $rol]);
        $usuario->email_verified_at = now();
        $usuario->save();

        $this->info("Cuenta creada: {$email} ({$rol}).");

        return self::SUCCESS;
    }

    private function insert(string $nombre, string $email, string $rol, string $hash): string
    {
        $q = fn (string $v): string => "'".str_replace(['\\', "'"], ['\\\\', "''"], $v)."'";

        return 'INSERT INTO `users` (`name`, `email`, `role`, `password`, `email_verified_at`, `created_at`, `updated_at`) '
            .'VALUES ('.$q($nombre).', '.$q($email).', '.$q($rol).', '.$q($hash).', NOW(), NOW(), NOW());';
    }
}
