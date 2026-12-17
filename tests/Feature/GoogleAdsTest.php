<?php

use App\Support\GoogleAds;
use Inertia\Testing\AssertableInertia as Assert;

// Google Ads es opcional: sin un ID válido no hay categoría «Publicidad», ni props, ni orígenes en la CSP.
// El comportamiento del navegador (banner de dos categorías, carga solo tras aceptar «Publicidad», conversiones) lo
// cubren tests/js/consentimiento.test.mjs y tests/e2e/cookies.spec.js. Aquí se prueba lo que decide el servidor.

function directivaAds(string $csp, string $nombre): string
{
    return (string) collect(explode('; ', $csp))->first(fn ($d) => str_starts_with($d, $nombre.' '));
}

it('sin ID de Google Ads no comparte nada y la CSP no admite sus orígenes', function () {
    config(['selecto.google_ads.id' => null, 'selecto.google_analytics.id' => null]);

    $r = $this->get('/')->assertOk();
    $r->assertInertia(fn (Assert $page) => $page->where('selecto.google_ads', null));

    $csp = (string) $r->headers->get('Content-Security-Policy');
    expect($csp)->not->toContain('googleadservices')->not->toContain('doubleclick')->not->toContain('googletagmanager');
});

it('con ID válido comparte el ID y las etiquetas de conversión y abre la CSP solo a los orígenes de Google Ads', function () {
    config([
        'selecto.google_ads.id' => 'aw-16506231975',
        'selecto.google_ads.conversiones' => 'form_submit=AbC123xyz-1, phone_click=Ph0ne_Label2',
        'selecto.google_analytics.id' => 'G-TEST123456',
    ]);

    $r = $this->get('/')->assertOk();
    $r->assertInertia(fn (Assert $page) => $page->where('selecto.google_ads', [
        'id' => 'AW-16506231975',
        'conversiones' => ['form_submit' => 'AbC123xyz-1', 'phone_click' => 'Ph0ne_Label2'],
    ]));

    $csp = (string) $r->headers->get('Content-Security-Policy');
    expect(directivaAds($csp, 'script-src'))->toContain('https://*.googletagmanager.com')->toContain('https://www.googleadservices.com')
        ->not->toContain('unsafe-inline')->not->toContain('unsafe-eval')
        ->and(directivaAds($csp, 'connect-src'))->toContain('https://*.doubleclick.net')->toContain('https://www.google.com')
        ->and(directivaAds($csp, 'frame-src'))->toBe("frame-src 'none'")
        ->and(directivaAds($csp, 'style-src'))->toBe("style-src 'self'")
        ->and(directivaAds($csp, 'default-src'))->toBe("default-src 'self'");
});

it('rechaza IDs que no son de Google Ads (por ejemplo el de Analytics o texto suelto)', function (string $malo) {
    config(['selecto.google_analytics.id' => 'G-TEST123456', 'selecto.google_ads.id' => $malo]);

    expect(GoogleAds::id())->toBeNull();
    $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->where('selecto.google_ads', null));
})->with(['G-ABCD123456', 'AW-12', 'AW-1234567890123456789', 'AW-12345678<script>', '', 'GTM-ABC123']);

it('Google Ads se ignora si no hay también Google Analytics (Publicidad es una categoría añadida a Analítica)', function () {
    config(['selecto.google_analytics.id' => null, 'selecto.google_ads.id' => 'AW-123456789']);

    expect(GoogleAds::id())->toBeNull()->and(GoogleAds::conversiones())->toBe([]);
    $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->where('selecto.google_ads', null));
});

it('descarta las etiquetas de conversión con forma inválida y no deja pasar eventos raros', function () {
    config([
        'selecto.google_analytics.id' => 'G-TEST123456',
        'selecto.google_ads.id' => 'AW-123456789',
        'selecto.google_ads.conversiones' => 'form_submit=AbC123xyz-1,Evento Raro=ABCDEFG,phone_click=corta,email_click=bien_Etiqueta9,x=ABCDEFGH,wa=AB CD EFGH',
    ]);

    expect(GoogleAds::conversiones())->toBe(['form_submit' => 'AbC123xyz-1', 'email_click' => 'bien_Etiqueta9']);
});

it('con Analytics y Ads a la vez la CSP no repite orígenes', function () {
    config(['selecto.google_analytics.id' => 'G-TEST123456', 'selecto.google_ads.id' => 'AW-123456789']);

    $csp = (string) $this->get('/')->assertOk()->headers->get('Content-Security-Policy');
    expect(substr_count(directivaAds($csp, 'script-src'), 'googletagmanager'))->toBe(1)
        ->and(directivaAds($csp, 'connect-src'))->toContain('https://*.google-analytics.com')->toContain('https://*.doubleclick.net');
});
