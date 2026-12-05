<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cumple el plazo de conservación de la política de privacidad (12 meses para solicitudes sin contratar).
// Requiere la tarea programada de Laravel (una entrada cron «php artisan schedule:run» cada minuto);
// si el hosting no la ofrece, ejecuta «php artisan solicitudes:purgar --borrar» una vez al mes.
Schedule::command('solicitudes:purgar --borrar')->monthlyOn(1, '03:30')->withoutOverlapping();
