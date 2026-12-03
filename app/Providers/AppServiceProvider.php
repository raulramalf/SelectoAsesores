<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        // Webhook de n8n: 60 peticiones por minuto y por IP (un flujo normal envía unas pocas al día)
        RateLimiter::for('n8n', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));

        // Formularios públicos (contacto, reserva, recursos): 5 por minuto y 30 por hora y por IP
        RateLimiter::for('formularios', fn (Request $request) => [
            Limit::perMinute(5)->by($request->ip()),
            Limit::perHour(30)->by($request->ip()),
        ]);

        // Altas de cuentas: 5 por hora y por IP
        RateLimiter::for('registro', fn (Request $request) => Limit::perHour(5)->by($request->ip()));
    }
}
