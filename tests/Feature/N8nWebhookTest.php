<?php

use App\Models\News;

beforeEach(fn () => config(['services.n8n.token' => 'clave-de-prueba']));

function noticiaN8n(array $extra = []): array
{
    return array_merge([
        'titulo'    => 'Nueva ayuda para autónomos',
        'resumen'   => 'Resumen breve.',
        'fuente'    => 'BOE',
        'url'       => 'https://www.boe.es/ejemplo',
        'categoria' => 'FISCAL',
    ], $extra);
}

it('rechaza el webhook sin clave y no guarda nada', function (string $ruta) {
    $this->postJson($ruta, noticiaN8n())->assertUnauthorized();

    expect(News::count())->toBe(0);
})->with(['/noticias/n8n', '/api/webhooks/n8n/noticias']);

it('rechaza una clave incorrecta', function () {
    $this->postJson('/noticias/n8n', noticiaN8n(), ['Authorization' => 'Bearer otra-clave'])->assertUnauthorized();
    $this->postJson('/noticias/n8n', noticiaN8n(), ['X-Webhook-Token' => 'otra-clave'])->assertUnauthorized();

    expect(News::count())->toBe(0);
});

it('queda cerrado si el servidor no tiene clave configurada', function () {
    config(['services.n8n.token' => '']);

    // Aunque el atacante mande una cabecera vacía o cualquier valor
    $this->postJson('/noticias/n8n', noticiaN8n())->assertUnauthorized();
    $this->postJson('/noticias/n8n', noticiaN8n(), ['Authorization' => 'Bearer '])->assertUnauthorized();
    $this->postJson('/noticias/n8n', noticiaN8n(), ['X-Webhook-Token' => 'x'])->assertUnauthorized();

    expect(News::count())->toBe(0);
});

it('crea la noticia como pendiente con Bearer o con X-Webhook-Token, en las dos rutas', function () {
    $this->postJson('/api/webhooks/n8n/noticias', noticiaN8n(), ['Authorization' => 'Bearer clave-de-prueba'])
        ->assertCreated()->assertJson(['status' => 'created']);

    $this->postJson('/noticias/n8n', noticiaN8n(['titulo' => 'Otra noticia distinta']), ['X-Webhook-Token' => 'clave-de-prueba'])
        ->assertCreated();

    expect(News::count())->toBe(2);
    expect(News::pluck('status')->unique()->all())->toBe(['pending']);
    expect(News::first()->source_url)->toBe('https://www.boe.es/ejemplo');
});

it('no modifica ni despublica una noticia existente al reenviarla', function () {
    $existente = News::create([
        'slug' => 'nueva-ayuda-para-autonomos', 'title' => 'Nueva ayuda para autónomos',
        'summary' => 'Texto original', 'content' => 'Texto original', 'category' => 'FISCAL', 'status' => 'published',
    ]);

    $this->postJson('/noticias/n8n', noticiaN8n(['resumen' => 'Texto malicioso']), ['Authorization' => 'Bearer clave-de-prueba'])
        ->assertOk()->assertJson(['status' => 'duplicate']);

    $existente->refresh();
    expect($existente->status)->toBe('published');
    expect($existente->summary)->toBe('Texto original');
    expect(News::count())->toBe(1);
});

it('rechaza enlaces que no son http o https (XSS almacenado) y el título vacío', function () {
    $cabecera = ['Authorization' => 'Bearer clave-de-prueba'];

    $this->postJson('/noticias/n8n', noticiaN8n(['url' => 'javascript:alert(1)']), $cabecera)
        ->assertStatus(422)->assertJsonValidationErrors('url');
    $this->postJson('/noticias/n8n', noticiaN8n(['imagen' => 'data:text/html,<script>x</script>']), $cabecera)
        ->assertStatus(422)->assertJsonValidationErrors('imagen');
    $this->postJson('/noticias/n8n', noticiaN8n(['titulo' => '']), $cabecera)
        ->assertStatus(422)->assertJsonValidationErrors('titulo');

    expect(News::count())->toBe(0);
});

it('limita las peticiones al webhook por IP', function () {
    for ($i = 0; $i < 60; $i++) {
        $this->postJson('/noticias/n8n', noticiaN8n())->assertUnauthorized();
    }

    $this->postJson('/noticias/n8n', noticiaN8n())->assertStatus(429);
});

it('las URLs antiguas de una noticia ya no dan error 500: llevan al listado', function () {
    $this->get('/noticias/lo-que-sea')->assertRedirect('/noticias')->assertStatus(301);
    $this->get('/noticias/n8n')->assertStatus(301);
});
