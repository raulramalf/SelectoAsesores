<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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

        // En producción la web solo se sirve por HTTPS: los enlaces que genera Laravel (formularios, redirecciones,
        // sitemap, descargas) son siempre https aunque un proxy del hosting le entregue la petición a PHP por HTTP.
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Política de contraseñas única (registro, restablecer, cambiar desde el perfil):
        // mínimo 10, con letras y números. En producción además se rechazan las que constan en
        // filtraciones públicas (Have I Been Pwned, por k-anonimato: solo sale un prefijo del
        // hash SHA-1, nunca la contraseña ni el correo; si el servicio no responde, se acepta).
        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(10)->letters()->numbers()->uncompromised()
            : Password::min(10)->letters()->numbers());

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
