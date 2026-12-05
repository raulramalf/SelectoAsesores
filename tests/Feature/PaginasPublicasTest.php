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

it('enlaza por defecto al LinkedIn y al Instagram de la empresa y los declara en los datos estructurados', function () {
    $this->get('/contacto')->assertInertia(fn (Assert $page) => $page
        ->where('selecto.contacto.linkedin', 'https://www.linkedin.com/company/selecto-asesores/')
        ->where('selecto.contacto.instagram', 'https://www.instagram.com/selectoasesores/'));

    $html = $this->get('/')->getContent();
    expect($html)->toContain('https://www.linkedin.com/company/selecto-asesores/')
        ->and($html)->toContain('https://www.instagram.com/selectoasesores/');
});

it('permite ocultar cada red con off o con una URL vacía', function () {
    config(['selecto.contacto.instagram' => '', 'selecto.contacto.linkedin' => '']);

    $this->get('/contacto')->assertInertia(fn (Assert $page) => $page
        ->where('selecto.contacto.linkedin', null)
        ->where('selecto.contacto.instagram', null));
});

it('muestra la foto de Alejandro y su LinkedIn personal, y los declara en los datos estructurados', function () {
    $this->get('/nosotros')->assertInertia(fn (Assert $page) => $page
        ->where('selecto.fundador.foto', '/images/alejandro-ramirez-288.webp')
        ->where('selecto.fundador.linkedin', 'https://www.linkedin.com/in/alejandro-ram%C3%ADrez-alfaro-28a040189/'));

    // La foto existe de verdad y pesa poco (se sirve en todas las páginas con su perfil)
    $foto = public_path('images/alejandro-ramirez-288.webp');
    expect(is_file($foto))->toBeTrue()->and(filesize($foto))->toBeLessThan(40_000);

    $html = $this->get('/')->getContent();
    expect($html)->toContain('alejandro-ram%C3%ADrez-alfaro-28a040189')
        ->and($html)->toContain('/images/alejandro-ramirez-288.webp');
});

it('el LinkedIn personal de Alejandro se puede ocultar con off', function () {
    config(['selecto.fundador.linkedin' => '']);

    $this->get('/nosotros')->assertInertia(fn (Assert $page) => $page->where('selecto.fundador.linkedin', null));
});

it('anuncia el seguro de responsabilidad civil sin inventar aseguradora ni cobertura', function () {
    // Por defecto se publica que existe, pero ni la aseguradora ni la cobertura se inventan
    $this->get('/aviso-legal')->assertInertia(fn (Assert $page) => $page
        ->where('selecto.seguro.aseguradora', null)
        ->where('selecto.seguro.cobertura', null));

    config(['selecto.seguro.aseguradora' => 'Aseguradora de Prueba, S.A.', 'selecto.seguro.cobertura' => 'España']);

    $this->get('/aviso-legal')->assertInertia(fn (Assert $page) => $page
        ->where('selecto.seguro.aseguradora', 'Aseguradora de Prueba, S.A.')
        ->where('selecto.seguro.cobertura', 'España'));

    config(['selecto.seguro.activo' => false]);

    $this->get('/aviso-legal')->assertInertia(fn (Assert $page) => $page->where('selecto.seguro', null));
});

it('muestra el logotipo del PAE solo cuando existe el fichero oficial y todo el sello se puede ocultar', function () {
    $ruta = public_path('images/financiacion/pae.png');
    $copia = $ruta.'.test-bak';

    // El fichero oficial ya está en el proyecto: se aparta mientras dura la prueba y se devuelve siempre
    if (is_file($ruta)) {
        rename($ruta, $copia);
    }

    try {
        // Sin fichero oficial el pie muestra la etiqueta de texto (nunca un logotipo inventado)
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('selecto.pae.logo', null));

        // PNG mínimo válido de 2 × 1 píxeles
        file_put_contents($ruta, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAIAAAABCAYAAAD0In+KAAAAD0lEQVR4nGP8z8Dwn4EIAAAXBAH+DYmNtAAAAABJRU5ErkJggg=='));

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('selecto.pae.logo.src', '/images/financiacion/pae.png')
            ->where('selecto.pae.logo.width', 2)
            ->where('selecto.pae.logo.height', 1));

        config(['selecto.pae.activo' => false]);
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('selecto.pae', null));
    } finally {
        @unlink($ruta);
        if (is_file($copia)) {
            rename($copia, $ruta);
        }
    }
});

it('el logotipo oficial de la Red PAE está en el proyecto y se publica en el pie', function () {
    $ruta = public_path('images/financiacion/pae.png');

    expect(is_file($ruta))->toBeTrue()->and(filesize($ruta))->toBeLessThan(60_000);

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('selecto.pae.logo.src', '/images/financiacion/pae.png')
        ->where('selecto.pae.logo.width', 424)
        ->where('selecto.pae.logo.height', 73));
});

it('la financiación pública vive en la política de privacidad y ya no en Nosotros', function () {
    $this->get('/politica-de-privacidad')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Public/Legal/PrivacyPolicy')
        ->where('selecto.funciones.subvencion', true));
});

it('la cabecera de Servicios usa la foto de la balanza de la justicia, ligera y en los dos tamaños', function () {
    foreach ([900, 1600] as $ancho) {
        $ruta = public_path("images/fotos/justicia-{$ancho}.webp");
        expect(is_file($ruta))->toBeTrue()->and(filesize($ruta))->toBeLessThan(80_000);
    }

    $fuente = file_get_contents(resource_path('js/Pages/Public/Services.vue'));
    expect($fuente)->toContain('foto="justicia"')->and($fuente)->not->toContain('foto="documentos"');
});
