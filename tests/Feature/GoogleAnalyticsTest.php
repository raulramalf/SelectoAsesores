<?php

use App\Support\GoogleAnalytics;
use Inertia\Testing\AssertableInertia as Assert;

// Google Analytics 4 es opcional: sin un ID válido la web no sabe nada de Google (ni props, ni banner, ni CSP).
// Con ID, el front muestra el banner y solo carga gtag.js tras «Aceptar» (el comportamiento del navegador lo cubre
// tests/e2e/cookies.spec.js y tests/js/consentimiento.test.mjs). Aquí se prueba lo que decide el servidor.

function directiva(string $csp, string $nombre): string
{
    return (string) collect(explode('; ', $csp))->first(fn ($d) => str_starts_with($d, $nombre.' '));
}

it('sin ID no comparte nada de Google ni abre la CSP', function () {
    config(['selecto.google_analytics.id' => null]);

    $r = $this->get('/')->assertOk();
    $r->assertInertia(fn (Assert $page) => $page->where('selecto.google_analytics', null));

    $csp = (string) $r->headers->get('Content-Security-Policy');
    expect($csp)->not->toContain('google')->not->toContain('googletagmanager')
        ->and(directiva($csp, 'script-src'))->toBe("script-src 'self' 'nonce-".(preg_match("/'nonce-([^']+)'/", $csp, $m) ? $m[1] : '')."'")
        ->and(directiva($csp, 'connect-src'))->toBe("connect-src 'self'");
});

it('con un ID válido lo comparte con el front y la CSP admite solo los orígenes de Google Analytics', function () {
    config(['selecto.google_analytics.id' => 'G-TEST123456']);

    $r = $this->get('/')->assertOk();
    $r->assertInertia(fn (Assert $page) => $page->where('selecto.google_analytics', 'G-TEST123456'));

    $csp = (string) $r->headers->get('Content-Security-Policy');
    expect(directiva($csp, 'script-src'))->toContain("'self'")->toContain("'nonce-")->toContain('https://*.googletagmanager.com')
        ->not->toContain('unsafe-inline')->not->toContain('unsafe-eval')
        ->and(directiva($csp, 'connect-src'))
        ->toContain("'self'")
        ->toContain('https://*.google-analytics.com')
        ->toContain('https://*.analytics.google.com')
        ->toContain('https://*.googletagmanager.com')
        // Sin publicidad: nada de doubleclick, ni marcos, ni estilos de terceros
        ->and($csp)->not->toContain('doubleclick')
        ->and(directiva($csp, 'frame-src'))->toBe("frame-src 'none'")
        ->and(directiva($csp, 'style-src'))->toBe("style-src 'self'")
        ->and(directiva($csp, 'default-src'))->toBe("default-src 'self'");
});

it('normaliza el ID (espacios y minúsculas) y descarta lo que no tiene forma de ID de GA4', function () {
    config(['selecto.google_analytics.id' => '  g-abc1234xyz ']);
    expect(GoogleAnalytics::id())->toBe('G-ABC1234XYZ');

    foreach (['UA-12345-1', 'G-', 'G-AB', 'GTM-ABC123', 'G-<script>', "G-ABC123'; alert(1)", 'G-ABC 123', 'ABC123XYZ', '', null] as $malo) {
        config(['selecto.google_analytics.id' => $malo]);
        expect(GoogleAnalytics::id())->toBeNull("«{$malo}» no debería aceptarse");
    }
});

it('un ID mal escrito se comporta como si no hubiera Google Analytics', function () {
    config(['selecto.google_analytics.id' => 'UA-12345-1']);

    $r = $this->get('/')->assertOk();
    $r->assertInertia(fn (Assert $page) => $page->where('selecto.google_analytics', null));
    expect((string) $r->headers->get('Content-Security-Policy'))->not->toContain('google');
});

it('la política de cookies y la de privacidad reciben el ID para describir las cookies de Google solo cuando existe', function () {
    config(['selecto.google_analytics.id' => null]);
    $this->get('/politica-de-cookies')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Public/Legal/CPInfo')->where('selecto.google_analytics', null));

    config(['selecto.google_analytics.id' => 'G-TEST123456']);
    $this->get('/politica-de-cookies')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Public/Legal/CPInfo')->where('selecto.google_analytics', 'G-TEST123456'));
    $this->get('/politica-de-privacidad')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('selecto.google_analytics', 'G-TEST123456'));
});

it('con Google Analytics el resto de cabeceras de seguridad se mantiene', function () {
    config(['selecto.google_analytics.id' => 'G-TEST123456']);

    $r = $this->get('/')->assertOk();
    expect($r->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($r->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN')
        ->and(directiva((string) $r->headers->get('Content-Security-Policy'), 'object-src'))->toBe("object-src 'none'");
});
