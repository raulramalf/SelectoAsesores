<?php

// Cabeceras de seguridad de las respuestas dinámicas (ver App\Http\Middleware\SecurityHeaders).

function cspDe($respuesta): string
{
    return (string) $respuesta->headers->get('Content-Security-Policy');
}

it('añade las cabeceras básicas a las páginas públicas', function () {
    $r = $this->get('/')->assertOk();

    expect($r->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($r->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN')
        ->and($r->headers->get('Referrer-Policy'))->toBe('strict-origin-when-cross-origin')
        ->and($r->headers->get('Cross-Origin-Opener-Policy'))->toBe('same-origin')
        ->and($r->headers->get('Permissions-Policy'))->toContain('camera=()')->toContain('microphone=()')
        ->and($r->headers->has('X-Powered-By'))->toBeFalse();
});

it('también las añade a las respuestas de la API y a los errores', function () {
    $this->postJson('/noticias/n8n', [])->assertUnauthorized()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->get('/ruta-que-no-existe')->assertNotFound()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
});

it('envía una CSP estricta: sin unsafe-inline ni unsafe-eval en scripts, sin objetos ni marcos', function () {
    $csp = cspDe($this->get('/')->assertOk());

    expect($csp)
        ->toContain("default-src 'self'")
        ->toContain("object-src 'none'")
        ->toContain("frame-ancestors 'self'")
        ->toContain("base-uri 'self'")
        ->toContain("form-action 'self'")
        ->toContain("frame-src 'none'");

    $script = collect(explode('; ', $csp))->first(fn ($d) => str_starts_with($d, 'script-src'));
    expect($script)->toContain("'self'")->toContain("'nonce-")
        ->not->toContain('unsafe-inline')->not->toContain('unsafe-eval');
});

it('el nonce de la CSP es el que llevan los scripts en línea de la página y cambia en cada petición', function () {
    $r1 = $this->get('/')->assertOk();
    preg_match("/'nonce-([^']+)'/", cspDe($r1), $m1);
    expect($m1[1] ?? null)->not->toBeNull();

    // @routes (Ziggy) y @vite pintan el mismo nonce
    $html = $r1->getContent();
    expect($html)->toContain('<script type="text/javascript" nonce="'.$m1[1].'">');
    expect($html)->toContain('nonce="'.$m1[1].'"');

    // Ningún script ejecutable sin nonce ni src (los JSON de Inertia/JSON-LD no se ejecutan)
    preg_match_all('/<script(?![^>]*\b(?:nonce|src)=)(?![^>]*type="application\/(?:ld\+)?json")[^>]*>/i', $html, $sinNonce);
    expect($sinNonce[0])->toBe([]);

    $r2 = $this->get('/');
    preg_match("/'nonce-([^']+)'/", cspDe($r2), $m2);
    expect($m2[1])->not->toBe($m1[1]);
});

it('HSTS solo se envía por HTTPS y respeta la configuración', function () {
    expect($this->get('http://localhost/')->headers->has('Strict-Transport-Security'))->toBeFalse();

    $r = $this->get('https://localhost/');
    expect($r->headers->get('Strict-Transport-Security'))->toBe('max-age=31536000');
    expect(cspDe($r))->toContain('upgrade-insecure-requests');

    config(['security.hsts.include_subdomains' => true, 'security.hsts.preload' => true]);
    expect($this->get('https://localhost/')->headers->get('Strict-Transport-Security'))
        ->toBe('max-age=31536000; includeSubDomains; preload');

    config(['security.hsts.max_age' => 0]);
    expect($this->get('https://localhost/')->headers->has('Strict-Transport-Security'))->toBeFalse();
});

it('permite el modo «solo informar» de la CSP para el primer despliegue', function () {
    config(['security.csp.report_only' => true]);

    $r = $this->get('/')->assertOk();
    expect($r->headers->has('Content-Security-Policy'))->toBeFalse()
        ->and($r->headers->get('Content-Security-Policy-Report-Only'))->toContain("default-src 'self'");
});

it('se puede apagar entera o solo la CSP', function () {
    config(['security.csp.enabled' => false]);
    $r = $this->get('/')->assertOk();
    expect($r->headers->has('Content-Security-Policy'))->toBeFalse()
        ->and($r->headers->get('X-Content-Type-Options'))->toBe('nosniff');

    config(['security.headers' => false]);
    expect($this->get('/')->headers->has('X-Content-Type-Options'))->toBeFalse();
});

it('admite orígenes extra por configuración sin abrir nada más', function () {
    config(['security.csp.frame_extra' => 'https://www.ejemplo.test', 'security.csp.script_extra' => 'https://cdn.ejemplo.test']);

    $csp = cspDe($this->get('/')->assertOk());
    expect($csp)->toContain('frame-src https://www.ejemplo.test')->toContain('https://cdn.ejemplo.test')
        ->not->toContain("frame-src 'none'");
});

it('la CSP permite blob: en imágenes (vista previa del avatar) pero no en scripts', function () {
    $csp = $this->get('/')->headers->get('Content-Security-Policy');

    preg_match('/script-src ([^;]+)/', $csp, $scripts);

    expect($csp)->toContain("img-src 'self' data: blob: https:")
        ->and($scripts[1])->not->toContain('blob:');
});
