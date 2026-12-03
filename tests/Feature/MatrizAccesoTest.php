<?php

use App\Models\Appointment;
use App\Models\Document;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Matriz de acceso rol × ruta. Decisión explícita: los asesores ven a TODOS los clientes
 * (el despacho trabaja como un solo equipo); el administrador, además, puede gestionar
 * cuentas del equipo. Un cliente solo ve lo suyo. Cualquier cambio aquí debe ser deliberado.
 */

const CLIENTE = ['cliente'];
const EQUIPO = ['asesor', 'admin'];

function usuarioDe(string $rol): User
{
    return User::factory()->create(['role' => $rol]);
}

dataset('rutas', [
    // [método, URL, roles con acceso]
    'cliente: inicio' => ['GET', '/dashboard', CLIENTE],
    'cliente: citas' => ['GET', '/dashboard/citas', CLIENTE],
    'cliente: documentos' => ['GET', '/dashboard/documentos', CLIENTE],
    'cliente: perfil' => ['GET', '/dashboard/perfil', CLIENTE],
    'cliente: reservar (ver)' => ['GET', '/dashboard/reserva', CLIENTE],
    'cliente: reservar (enviar)' => ['POST', '/dashboard/reserva', CLIENTE],
    'equipo: inicio' => ['GET', '/admin', EQUIPO],
    'equipo: análisis' => ['GET', '/admin/analisis', EQUIPO],
    'equipo: citas' => ['GET', '/admin/citas', EQUIPO],
    'equipo: documentos' => ['GET', '/admin/documentos', EQUIPO],
    'equipo: perfil' => ['GET', '/admin/perfil', EQUIPO],
    'equipo: noticias' => ['GET', '/admin/noticias', EQUIPO],
    'equipo: aprobar noticia' => ['PATCH', '/admin/noticias/999999/aprobar', EQUIPO],
    'equipo: borrar noticia' => ['DELETE', '/admin/noticias/999999', EQUIPO],
    'equipo: vaciar noticias' => ['DELETE', '/admin/noticias/limpiar', EQUIPO],
    'equipo: clientes' => ['GET', '/admin/clientes', EQUIPO],
    'equipo: ficha de cliente' => ['GET', '/admin/clientes/999999', EQUIPO],
    'equipo: alta de cliente' => ['POST', '/admin/clientes', EQUIPO],
    'equipo: baja de cliente' => ['DELETE', '/admin/clientes/999999', EQUIPO],
    'equipo: subir documento' => ['POST', '/admin/documentos', EQUIPO],
    'equipo: borrar documento' => ['DELETE', '/admin/documentos/999999', EQUIPO],
    'equipo: crear cita' => ['POST', '/admin/citas', EQUIPO],
    'equipo: cambiar estado de cita' => ['PATCH', '/admin/citas/999999/estado', EQUIPO],
    'equipo: borrar cita' => ['DELETE', '/admin/citas/999999', EQUIPO],
]);

it('un invitado es enviado al inicio de sesión en todas las rutas privadas', function (string $metodo, string $url) {
    $this->call($metodo, $url)->assertRedirect('/login');
})->with('rutas');

it('cada rol solo entra donde le corresponde', function (string $metodo, string $url, array $permitidos) {
    foreach (['cliente', 'asesor', 'admin'] as $rol) {
        $respuesta = $this->actingAs(usuarioDe($rol))->call($metodo, $url);

        if (in_array($rol, $permitidos, true)) {
            expect($respuesta->getStatusCode())->not->toBe(403, "$rol no debería recibir 403 en $metodo $url")
                ->and($respuesta->isRedirect('/login'))->toBeFalse()
                ->and($respuesta->getStatusCode())->toBeLessThan(500, "$metodo $url devolvió un error de servidor");
        } else {
            expect($respuesta->getStatusCode())->toBe(403, "$rol debería recibir 403 en $metodo $url");
        }
    }
})->with('rutas');

it('las rutas del webhook y las públicas no exigen sesión', function (string $url) {
    $this->get($url)->assertSuccessful();
})->with(['/', '/servicios', '/contacto', '/reserva', '/login', '/register', '/noticias', '/sitemap.xml', '/robots.txt']);

it('un cliente solo ve sus propias citas y documentos', function () {
    $yo = usuarioDe('cliente');
    $otro = usuarioDe('cliente');
    $asesor = usuarioDe('asesor');

    $miCita = Appointment::create(['client_id' => $yo->id, 'advisor_id' => $asesor->id, 'reason' => 'asesoria_fiscal', 'date' => now()->addDays(3), 'time' => '10:00', 'status' => 'pendiente']);
    $suCita = Appointment::create(['client_id' => $otro->id, 'advisor_id' => $asesor->id, 'reason' => 'contabilidad', 'date' => now()->addDays(4), 'time' => '11:00', 'status' => 'pendiente']);
    $miDoc = Document::create(['user_id' => $yo->id, 'name' => 'Mío', 'type' => 'otro', 'url' => 'documentos/a.pdf', 'size' => 1024, 'uploaded_by' => 'Asesor']);
    $suDoc = Document::create(['user_id' => $otro->id, 'name' => 'Ajeno', 'type' => 'otro', 'url' => 'documentos/b.pdf', 'size' => 1024, 'uploaded_by' => 'Asesor']);

    $this->actingAs($yo)->get('/dashboard/citas')->assertInertia(fn (Assert $p) => $p
        ->has('citas', 1)->where('citas.0.id', $miCita->id));

    $this->actingAs($yo)->get('/dashboard/documentos')->assertInertia(fn (Assert $p) => $p
        ->has('documentos', 1)->where('documentos.0.id', $miDoc->id));

    // y no puede descargar el ajeno
    $this->actingAs($yo)->get(route('documentos.descargar', $suDoc))->assertForbidden();
    expect($suCita->client_id)->not->toBe($yo->id);
});

it('los datos compartidos con el navegador no incluyen secretos del usuario', function () {
    $usuario = usuarioDe('cliente');
    $usuario->forceFill([
        'two_factor_secret' => 'SECRETO-2FA',
        'remember_token' => 'TOKEN-RECUERDO',
    ])->save();

    $respuesta = $this->actingAs($usuario)->get('/dashboard')->assertOk();
    $html = $respuesta->getContent();

    foreach (['SECRETO-2FA', 'TOKEN-RECUERDO', $usuario->password] as $secreto) {
        expect($html)->not->toContain($secreto);
    }

    $respuesta->assertInertia(fn (Assert $p) => $p
        ->where('auth.user.email', $usuario->email)
        ->missing('auth.user.password')
        ->missing('auth.user.remember_token')
        ->missing('auth.user.two_factor_secret'));
});

it('la reserva del cliente no falla aunque aún no haya asesores', function () {
    $cliente = usuarioDe('cliente');

    $this->actingAs($cliente)->post('/dashboard/reserva', [
        'reason' => 'asesoria_fiscal',
        'date' => now()->addDays(5)->format('Y-m-d'),
        'time' => '09:00',
    ])->assertRedirect(route('client.citas'));

    expect(Appointment::where('client_id', $cliente->id)->count())->toBe(1);
});

it('la reserva del cliente valida la hora', function () {
    $this->actingAs(usuarioDe('cliente'))->post('/dashboard/reserva', [
        'reason' => 'asesoria_fiscal',
        'date' => now()->addDays(5)->format('Y-m-d'),
        'time' => 'mediodía',
    ])->assertSessionHasErrors('time');
});
