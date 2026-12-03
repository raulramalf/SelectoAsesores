<?php

use App\Support\Seo;

it('da a cada página un title único de 60 caracteres como máximo', function () {
    $titulos = collect(Seo::paginas())->map(fn ($p, $ruta) => Seo::para($ruta)['title']);

    expect($titulos->unique())->toHaveCount($titulos->count());
    $titulos->each(fn ($t) => expect(mb_strlen($t))->toBeLessThanOrEqual(60));
});

it('da a cada página una description única de 155 caracteres como máximo', function () {
    $descripciones = collect(Seo::paginas())->map(fn ($p, $ruta) => Seo::para($ruta)['description']);

    expect($descripciones->unique())->toHaveCount($descripciones->count());
    $descripciones->each(fn ($d) => expect(mb_strlen($d))->toBeLessThanOrEqual(155));
});

it('publica sitemap.xml solo con páginas indexables y sin /noticias vacía', function () {
    $respuesta = $this->get('/sitemap.xml')->assertOk();
    $xml = $respuesta->getContent();

    expect($xml)->toContain('/autonomos')->toContain('/ecommerce')->toContain('/servicios');
    expect($xml)->not->toContain('/noticias');
    expect($xml)->not->toContain('/admin');
});

it('declara el sitemap en robots.txt y bloquea las áreas privadas', function () {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertSee('Sitemap:', false)
        ->assertSee('Disallow: /admin', false);
});

it('marca /noticias como noindex mientras no haya artículos publicados', function () {
    expect(Seo::para('noticias', ['noticias_visibles' => false])['robots'])->toContain('noindex');
    expect(Seo::para('noticias', ['noticias_visibles' => true])['robots'])->toContain('index');
});
