<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash; 

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    
    public function run(): void
    {
        // Estas cuentas tienen contraseñas conocidas (están en el README): solo sirven para trabajar en local.
        // En producción se crea la cuenta real con «php artisan usuario:crear».
        if (app()->isProduction()) {
            throw new \RuntimeException('DatabaseSeeder crea usuarios de prueba con contraseñas conocidas y no se ejecuta en producción. Usa: php artisan usuario:crear');
        }

        // Crear el Asesor
        User::factory()->create([
            'name' => 'Asesor de Prueba',
            'email' => 'asesor@selecto.com',
            'password' => Hash::make('admin1234'),
            'role' => 'asesor',
        ]);

       User::factory()->create([
            'name' => 'Cliente de Prueba',
            'email' => 'cliente@gmail.com',
            'password' => Hash::make('cliente1234'),
            'role' => 'cliente',
        ]);
    }
}
