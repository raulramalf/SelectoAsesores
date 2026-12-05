<?php

use Inertia\Testing\AssertableInertia as Assert;

it('sirve las páginas públicas con su componente', function (string $ruta, string $componente) {
    $this->get($ruta)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component($componente));
})->with([
    ['/', 'Public/Home'],
    ['/servicios', 'Public/Services'],
    ['/nosotros', 'Public/About'],
    ['/autonomos', 'Public/Landing/Autonomos'],
    ['/ecommerce', 'Public/Landing/Ecommerce'],
    ['/contacto', 'Public/Contact'],
    ['/reserva', 'Public/Appointment'],
    ['/test-orden-fiscal', 'Public/Recursos/TestFiscal'],
    ['/aviso-legal', 'Public/Legal/LegalNotice'],
    ['/politica-de-privacidad', 'Public/Legal/PrivacyPolicy'],
    ['/politica-de-cookies', 'Public/Legal/CPInfo'],
]);

it('indica en el Aviso legal el dominio real aunque APP_URL sea de pruebas (nunca localhost)', function () {
    config(['app.url' => 'http://localhost:8000']);

    $this->get('/aviso-legal')->assertInertia(fn (Assert $page) => $page
        ->where('selecto.sitio', 'www.selectoasesores.es'));

    // Ningún texto que se muestra en las tres páginas legales puede llevar una dirección local o de pruebas.
    // (El bloque «seo» —canonical e imagen social— sí sigue a APP_URL a propósito: en producción es el dominio real.)
    foreach (['/aviso-legal', '/politica-de-privacidad', '/politica-de-cookies'] as $ruta) {
        $this->get($ruta)->assertInertia(function (Assert $page) {
            $props = $page->toArray()['props'];
            unset($props['seo'], $props['ziggy']);
            $props = json_encode($props, JSON_UNESCAPED_UNICODE);
            expect($props)->not->toMatch('~localhost|127\.0\.0\.1|\.test\b|\.local\b~i');
        });
    }
});

it('comparte un único teléfono y email reales y ningún enlace social vacío', function () {
    config(['selecto.contacto.instagram' => '', 'selecto.contacto.linkedin' => '']);

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('selecto.contacto.email', 'info@selectoasesores.es')
        ->where('selecto.contacto.telefono', '684743250')
        ->where('selecto.contacto.instagram', null)
        ->where('selecto.contacto.linkedin', null)
    );
});

it('publica por defecto la tarifa especial de 200 € de pago único para nuevos autónomos, sin fecha de fin', function () {
    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('selecto.oferta.precio', 200)
        ->where('selecto.oferta.pago', 'unico')
        ->where('selecto.oferta.meses', null)
        ->where('selecto.oferta.hasta', null)
        ->where('selecto.oferta.condiciones', 'Para nuevas altas, sin permanencia.'));
});

it('retira la oferta si se apaga o si su fecha de fin ya ha pasado', function () {
    config(['selecto.oferta.activa' => false]);
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('selecto.oferta', null));

    config(['selecto.oferta.activa' => true, 'selecto.oferta.hasta' => now()->subDay()->toDateString()]);
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('selecto.oferta', null));

    config(['selecto.oferta.hasta' => now()->addDays(10)->toDateString()]);
    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('selecto.oferta.hasta', now()->addDays(10)->toDateString()));
});

it('admite la oferta como cuota mensual durante unos meses y descarta valores no válidos', function () {
    config(['selecto.oferta.pago' => 'mes', 'selecto.oferta.meses' => 3]);
    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('selecto.oferta.pago', 'mes')
        ->where('selecto.oferta.meses', 3));

    config(['selecto.oferta.pago' => 'otra-cosa', 'selecto.oferta.meses' => null]);
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('selecto.oferta.pago', 'unico'));

    config(['selecto.oferta.precio' => 0]);
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('selecto.oferta', null));
});

it('pinta title, description, canonical y robots en el HTML del servidor', function () {
    $this->get('/autonomos')
        ->assertOk()
        ->assertSee('<link inertia="canonical" rel="canonical"', false)
        ->assertSee('name="description"', false)
        ->assertSee('Alta y gestión fiscal para autónomos', false);
});

it('mantiene la calculadora apagada hasta verificar los parámetros', function () {
    config(['selecto.funciones.calculadora' => false]);

    $this->get('/calculadora-autonomos')->assertNotFound();
    $this->postJson('/calculadora-autonomos/calcular', ['ingresos' => 40000, 'gastos' => 10000])->assertNotFound();
});

it('calcula el caso de aceptación cuando la calculadora está activada', function () {
    config(['selecto.funciones.calculadora' => true]);

    $this->get('/calculadora-autonomos')->assertOk();
    $this->postJson('/calculadora-autonomos/calcular', ['ingresos' => 40000, 'gastos' => 10000])
        ->assertOk()
        ->assertJsonPath('cuota_mensual', 427.21)
        ->assertJsonPath('irpf_total', 4509.51)
        ->assertJsonPath('te_queda_mensual', 1697);
});

it('valida los campos de la calculadora', function () {
    config(['selecto.funciones.calculadora' => true]);

    $this->postJson('/calculadora-autonomos/calcular', [])->assertStatus(422)->assertJsonValidationErrors(['ingresos', 'gastos']);
});

it('enlaza por defecto a la página de empresa de LinkedIn y la declara en los datos estructurados', function () {
    $this->get('/contacto')->assertInertia(fn (Assert $page) => $page
        ->where('selecto.contacto.linkedin', 'https://www.linkedin.com/company/selecto-asesores/')
        ->where('selecto.contacto.instagram', null));

    $html = $this->get('/')->getContent();
    expect($html)->toContain('https://www.linkedin.com/company/selecto-asesores/');
});
