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

it('comparte un único teléfono y email reales y ningún enlace social vacío', function () {
    config(['selecto.contacto.instagram' => '', 'selecto.contacto.linkedin' => '']);

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('selecto.contacto.email', 'info@selectoasesores.es')
        ->where('selecto.contacto.telefono', '684743250')
        ->where('selecto.contacto.instagram', null)
        ->where('selecto.contacto.linkedin', null)
    );
});

it('no publica oferta ni precio tachado por defecto', function () {
    config(['selecto.oferta.activa' => false]);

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
