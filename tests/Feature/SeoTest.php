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

it('publica en la portada los datos estructurados del sitio web y del despacho con logo', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect(preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m))->toBe(1);
    $datos = json_decode($m[1], true, 512, JSON_THROW_ON_ERROR);

    $tipos = collect($datos)->pluck('@type')->all();
    expect($tipos)->toBe(['WebSite', 'ProfessionalService']);

    $sitio = $datos[0];
    expect($sitio['name'])->toBe('Selecto Asesores')
        ->and($sitio['url'])->toBe(Seo::url('/'))
        ->and($sitio['inLanguage'])->toBe('es-ES');

    $despacho = $datos[1];
    expect($despacho['logo'])->toBe(Seo::url('/favicon.png'))
        ->and($despacho['name'])->toBe('Selecto Asesores');
});

it('no repite los datos estructurados del despacho en las páginas interiores', function () {
    expect($this->get('/servicios')->assertOk()->getContent())->not->toContain('application/ld+json');
});

it('declara los iconos de la web y existen con el formato que pide Google', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)
        ->toContain('<link rel="icon" href="/favicon.ico" sizes="any">')
        ->toContain('<link rel="icon" href="/favicon.png" type="image/png" sizes="192x192">')
        ->toContain('<link rel="apple-touch-icon" href="/apple-touch-icon.png">');

    // Google exige un cuadrado cuyo lado sea múltiplo de 48 px
    [$ancho, $alto] = getimagesize(public_path('favicon.png'));
    expect($ancho)->toBe($alto)->and($ancho % 48)->toBe(0)->and($ancho)->toBeGreaterThanOrEqual(48);
    expect(filesize(public_path('favicon.png')))->toBeLessThan(50 * 1024);

    // favicon.ico: cabecera ICO con las medidas 16, 32 y 48 y peso ligero (el antiguo pesaba 1,4 MB)
    $ico = file_get_contents(public_path('favicon.ico'));
    ['tipo' => $tipo, 'n' => $n] = unpack('vreservado/vtipo/vn', $ico);
    expect($tipo)->toBe(1);
    $medidas = [];
    for ($i = 0; $i < $n; $i++) {
        $ancho = ord($ico[6 + $i * 16]);
        $medidas[] = $ancho === 0 ? 256 : $ancho;
    }
    expect($medidas)->toContain(16)->toContain(32)->toContain(48);
    expect(filesize(public_path('favicon.ico')))->toBeLessThan(50 * 1024);

    [$a, $b] = getimagesize(public_path('apple-touch-icon.png'));
    expect([$a, $b])->toBe([180, 180]);
});
