<?php

use App\Support\Leads;

it('separa un email del campo único teléfono o email', function () {
    expect(Leads::separarContacto(' ana@example.com '))->toBe(['email' => 'ana@example.com', 'phone' => null]);
});

it('separa un teléfono del campo único teléfono o email', function () {
    expect(Leads::separarContacto('684 743 250'))->toBe(['email' => null, 'phone' => '684 743 250']);
    expect(Leads::separarContacto('+34 684-743-250'))->toBe(['email' => null, 'phone' => '+34 684-743-250']);
});

it('rechaza valores que no son ni teléfono ni email', function () {
    expect(Leads::separarContacto('hola'))->toBe(['email' => null, 'phone' => null]);
    expect(Leads::separarContacto('12345'))->toBe(['email' => null, 'phone' => null]);
    expect(Leads::separarContacto(''))->toBe(['email' => null, 'phone' => null]);
    expect(Leads::esTelefono('600 000 000 ext 2'))->toBeFalse();
});

it('incluye los motivos nuevos de la auditoría', function () {
    expect(Leads::MOTIVOS)->toHaveKeys(['empezar_autonomo', 'ecommerce']);
});
