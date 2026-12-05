<?php

use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\URL;

afterEach(fn () => URL::forceScheme('http'));

it('en producción con APP_URL https, los enlaces generados son https aunque la petición llegue por http', function () {
    config(['app.url' => 'https://www.selectoasesores.es']);
    app()['env'] = 'production';

    (new AppServiceProvider(app()))->boot();

    expect(route('contacto'))->toStartWith('https://')
        ->and(url('/servicios'))->toStartWith('https://');
});

it('fuera de producción no fuerza https (el entorno local sigue funcionando con http)', function () {
    config(['app.url' => 'https://www.selectoasesores.es']);
    app()['env'] = 'local';
    URL::forceScheme('http');

    (new AppServiceProvider(app()))->boot();

    expect(url('/servicios'))->toStartWith('http://');
});
